<?php
require_once 'config.php';
check_auth();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        // Создание новой аренды
        $client_id = $_POST['client_id'];
        $car_id = $_POST['car_id'];
        $start_date = $_POST['start_date'];
        $expected_end_date = $_POST['expected_end_date'];
        $daily_rate = $_POST['daily_rate'];
        $discount_rate = $_POST['discount_rate'];
        $notes = $_POST['notes'];

        $start = new DateTime($start_date);
        $end = new DateTime($expected_end_date);
        $days = $start->diff($end)->days + 1;
        
        $base_amount = $days * $daily_rate;
        $discount_amount = $base_amount * $discount_rate / 100;
        $total_amount = $base_amount - $discount_amount;
        
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO rentals (client_id, car_id, manager_id, start_date, expected_end_date, 
                                  total_days, daily_rate, discount_amount, total_amount, notes) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $client_id, $car_id, $_SESSION['manager_id'], $start_date, $expected_end_date,
                $days, $daily_rate, $discount_amount, $total_amount, $notes
            ]);
            
            $rental_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?");
            $stmt->execute([$car_id]);

            $stmt = $pdo->prepare("
                UPDATE rentals 
                SET status = 'active' 
                WHERE status = 'overdue' 
                AND expected_end_date >= CURDATE()
            ");
            $stmt->execute();
            
            $pdo->commit();
            
            log_action($_SESSION['manager_id'], 'ADD_RENTAL', 'rentals', $rental_id, null, 
                      "Client: $client_id, Car: $car_id, Start: $start_date, End: $expected_end_date, Amount: $total_amount");
            
            $_SESSION['success'] = 'Аренда успешно создана';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Ошибка при создании аренды: ' . $e->getMessage();
        }
        
    } elseif ($action == 'edit') {
        // Редактирование аренды
        $id = $_POST['id'];
        $expected_end_date = $_POST['expected_end_date'];
        $notes = $_POST['notes'];

        $stmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ?");
        $stmt->execute([$id]);
        $rental = $stmt->fetch();
            
        if (!$rental) {
            throw new Exception('Аренда не найдена');
        }

        $car_id = $rental['car_id'];

        $start_date = $rental['start_date'];
        $daily_rate = $rental['daily_rate'];
        $client_id = $rental['client_id'];
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$client_id]);
        $client_info = $stmt->fetch();
        $discount_rate = $client_info['discount_rate'];
        
        if ($old_rental['expected_end_date'] != $expected_end_date) {
            $start = new DateTime($start_date);
            $end = new DateTime($expected_end_date);
            $days = $start->diff($end)->days + 1;
            
            $base_amount = $days * $daily_rate;
            $discount_amount = $base_amount * $discount_rate / 100;
            $total_amount = $base_amount - $discount_amount;
            $stmt = $pdo->prepare("UPDATE rentals SET expected_end_date = ?, total_days = ?, discount_amount = ?, total_amount = ?, notes = ? WHERE id = ?");
            $stmt->execute([$expected_end_date, $days, $discount_amount, $total_amount, $notes, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE rentals SET notes = ? WHERE id = ?");
            $stmt->execute([$notes, $id]);
        }

        $stmt = $pdo->prepare("
            UPDATE rentals 
            SET status = 'active' 
            WHERE status = 'overdue' 
            AND expected_end_date >= CURDATE()
        ");
        $stmt->execute();

        $stmt = $pdo->prepare("
            UPDATE rentals 
            SET status = 'overdue' 
            WHERE status = 'active' 
            AND expected_end_date < CURDATE()
        ");
        $stmt->execute();
        
        log_action($_SESSION['manager_id'], 'UPDATE_RENTAL', 'rentals', $id, json_decode($old_rental), 
                  "Expected End: $expected_end_date, Notes: $notes");
        
        $_SESSION['success'] = 'Аренда успешно обновлена';
    }
    
    header('Location: rentals.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'];
    
    if ($action == 'view') {
        // Просмотр деталей аренды
        $id = $_GET['id'];
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   c.last_name, c.first_name, c.middle_name, c.phone, c.email, c.discount_rate,
                   car.brand, car.model, car.year, car.license_plate, car.vin,
                   m.full_name as manager_name
            FROM rentals r
            JOIN clients c ON r.client_id = c.id
            JOIN cars car ON r.car_id = car.id
            JOIN managers m ON r.manager_id = m.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $rental = $stmt->fetch();
        
        if ($rental) {
            echo '
            <div class="row">
                <div class="col-md-6">
                    <h6>Информация о клиенте</h6>
                    <p><strong>ФИО:</strong> ' . htmlspecialchars($rental['last_name'] . ' ' . $rental['first_name'] . ' ' . $rental['middle_name']) . '</p>
                    <p><strong>Телефон:</strong> ' . htmlspecialchars($rental['phone']) . '</p>
                    <p><strong>Email:</strong> ' . htmlspecialchars($rental['email']) . '</p>
                    <p><strong>Скидка:</strong> ' . $rental['discount_rate'] . '%</p>
                </div>
                <div class="col-md-6">
                    <h6>Информация об автомобиле</h6>
                    <p><strong>Марка/Модель:</strong> ' . htmlspecialchars($rental['brand'] . ' ' . $rental['model']) . '</p>
                    <p><strong>Год:</strong> ' . $rental['year'] . '</p>
                    <p><strong>Госномер:</strong> ' . htmlspecialchars($rental['license_plate']) . '</p>
                    <p><strong>VIN:</strong> ' . htmlspecialchars($rental['vin']) . '</p>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-6">
                    <h6>Детали аренды</h6>
                    <p><strong>Дата начала:</strong> ' . $rental['start_date'] . '</p>
                    <p><strong>Ожидаемый возврат:</strong> ' . $rental['expected_end_date'] . '</p>
                    <p><strong>Фактический возврат:</strong> ' . ($rental['actual_end_date'] ?: '—') . '</p>
                    <p><strong>Статус:</strong> <span class="badge ' . ($rental['status'] == 'active' ? 'bg-success' : ($rental['status'] == 'overdue' ? 'bg-danger' : 'bg-secondary')) . '">' . ($rental['status'] == 'active' ? 'Активная' : ($rental['status'] == 'overdue' ? 'Просроченная' : 'Завершённая')) . '</span></p>
                </div>
                <div class="col-md-6">
                    <h6>Финансовая информация</h6>
                    <p><strong>Ставка за день:</strong> ' . number_format($rental['daily_rate'], 2) . ' руб.</p>
                    <p><strong>Количество дней:</strong> ' . $rental['total_days'] . '</p>
                    <p><strong>Скидка:</strong> ' . number_format($rental['discount_amount'], 2) . ' руб.</p>
                    <p><strong>Штрафы:</strong> ' . number_format($rental['fine_amount'], 2) . ' руб.</p>
                    <p><strong>Итого без штрафов:</strong> <strong>' . number_format($rental['total_amount'], 2) . ' руб.</strong></p>
                    <p><strong>ВСЕГО:</strong> <strong>' . number_format(($rental['total_amount'] + $rental['fine_amount']), 2) . ' руб.</strong></p>
                </div>
            </div>';
            if ($rental['notes']) {
                echo '<div class="row mt-3"><div class="col-12"><h6>Примечания</h6><p>' . htmlspecialchars($rental['notes']) . '</p></div></div>';
            }
        } else {
            echo '<div class="alert alert-danger">Аренда не найдена</div>';
        }
        exit();
        
    } elseif ($action == 'complete') {
        // Завершение аренды
        $id = $_GET['id'];
        
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ?");
            $stmt->execute([$id]);
            $rental = $stmt->fetch();
            
            if (!$rental) {
                throw new Exception('Аренда не найдена');
            }
            $actual_end_date = date('Y-m-d');
            $start_date = $rental['start_date'];
            $daily_rate = $rental['daily_rate'];
            $client_id = $rental['client_id'];
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$client_id]);
            $client_info = $stmt->fetch();
            $discount_rate = $client_info['discount_rate'];
            
            $start = new DateTime($start_date);
            $end = new DateTime($actual_end_date);
            $days = $start->diff($end)->days + 1;
            
            $base_amount = $days * $daily_rate;
            $discount_amount = $base_amount * $discount_rate / 100;
            $total_amount = $base_amount - $discount_amount;
            $stmt = $pdo->prepare("UPDATE rentals SET actual_end_date = ?, status = 'completed', total_days = ?, total_amount = ? WHERE id = ?");
            $stmt->execute([$actual_end_date, $days, $total_amount, $id]);
            
            $stmt = $pdo->prepare("UPDATE cars SET status = 'available' WHERE id = ?");
            $stmt->execute([$rental['car_id']]);
            
            $pdo->commit();
            
            log_action($_SESSION['manager_id'], 'COMPLETE_RENTAL', 'rentals', $id, null, "Actual End: $actual_end_date");
            
            $_SESSION['success'] = 'Аренда успешно завершена';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Ошибка при завершении аренды: ' . $e->getMessage();
        }
        
        header('Location: rentals.php');
        exit();
        
    } elseif ($action == 'get_rental_details') {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT notes FROM rentals WHERE id = ?");
        $stmt->execute([$id]);
        $rental = $stmt->fetch();
        
        if ($rental) {
            echo json_encode($rental);
        } else {
            echo json_encode(['notes' => '']);
        }
        exit();
    }
}