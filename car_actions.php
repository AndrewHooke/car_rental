<?php
require_once 'config.php';
check_auth();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        // Добавление нового автомобиля
        $brand = $_POST['brand'];
        $model = $_POST['model'];
        $year = $_POST['year'];
        $type = $_POST['type'];
        $vin = $_POST['vin'];
        $license_plate = $_POST['license_plate'];
        $daily_rate = $_POST['daily_rate'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("SELECT id FROM cars WHERE vin = ? OR license_plate = ?");
        $stmt->execute([$vin, $license_plate]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Автомобиль с таким VIN или госномером уже существует';
            header('Location: cars.php');
            exit();
        }
        
        $stmt = $pdo->prepare("INSERT INTO cars (brand, model, year, type, vin, license_plate, daily_rate, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$brand, $model, $year, $type, $vin, $license_plate, $daily_rate, $status]);
        
        $car_id = $pdo->lastInsertId();
        log_action($_SESSION['manager_id'], 'ADD_CAR', 'cars', $car_id, null, 
                  "Brand: $brand, Model: $model, Year: $year, Type: $type, VIN: $vin, License: $license_plate, Rate: $daily_rate, Status: $status");
        
        $_SESSION['success'] = 'Автомобиль успешно добавлен';
        
    } elseif ($action == 'edit') {
        // Редактирование автомобиля
        $id = $_POST['id'];
        $brand = $_POST['brand'];
        $model = $_POST['model'];
        $year = $_POST['year'];
        $type = $_POST['type'];
        $vin = $_POST['vin'];
        $license_plate = $_POST['license_plate'];
        $daily_rate = $_POST['daily_rate'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $old_car = $stmt->fetch();
        $stmt = $pdo->prepare("SELECT id FROM cars WHERE (vin = ? OR license_plate = ?) AND id != ?");
        $stmt->execute([$vin, $license_plate, $id]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Автомобиль с таким VIN или госномером уже существует';
            header('Location: cars.php');
            exit();
        }
        
        $stmt = $pdo->prepare("UPDATE cars SET brand = ?, model = ?, year = ?, type = ?, vin = ?, 
                              license_plate = ?, daily_rate = ?, status = ? WHERE id = ?");
        $stmt->execute([$brand, $model, $year, $type, $vin, $license_plate, $daily_rate, $status, $id]);
        
        $new_values = "Brand: $brand, Model: $model, Year: $year, Type: $type, VIN: $vin, License: $license_plate, Rate: $daily_rate, Status: $status";
        log_action($_SESSION['manager_id'], 'UPDATE_CAR', 'cars', $id, $old_car, $new_values);
        
        $_SESSION['success'] = 'Автомобиль успешно обновлен';
    }
    
    header('Location: cars.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'];
    
    if ($action == 'get') {
        // Получение данных автомобиля для редактирования
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $car = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($car);
        exit();
        
    } elseif ($action == 'delete') {
        // Удаление автомобиля
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE car_id = ? AND status IN ('active', 'overdue')");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = 'Нельзя удалить автомобиль, у которого есть активные аренды';
            header('Location: cars.php');
            exit();
        }
        $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $car = $stmt->fetch();
        
        $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        
        log_action($_SESSION['manager_id'], 'DELETE_CAR', 'cars', $id, json_encode($car), null);
        
        $_SESSION['success'] = 'Автомобиль успешно удален';
        header('Location: cars.php');
        exit();
    }
}