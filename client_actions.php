<?php
require_once 'config.php';
check_auth();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        // Добавление нового клиента
        $last_name = $_POST['last_name'];
        $first_name = $_POST['first_name'];
        $middle_name = $_POST['middle_name'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $registration_date = $_POST['registration_date'];
        $discount_rate = $_POST['discount_rate'];
        
        $stmt = $pdo->prepare("INSERT INTO clients (last_name, first_name, middle_name, address, phone, email, registration_date, discount_rate) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$last_name, $first_name, $middle_name, $address, $phone, $email, $registration_date, $discount_rate]);
        
        $client_id = $pdo->lastInsertId();
        log_action($_SESSION['manager_id'], 'ADD_CLIENT', 'clients', $client_id, null, 
                  "Name: $last_name $first_name $middle_name, Phone: $phone, Email: $email, Address: $address, Discount: $discount_rate%");
        
        $_SESSION['success'] = 'Клиент успешно добавлен';
        
    } elseif ($action == 'edit') {
        // Редактирование клиента
        $id = $_POST['id'];
        $last_name = $_POST['last_name'];
        $first_name = $_POST['first_name'];
        $middle_name = $_POST['middle_name'];
        $address = $_POST['address'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $registration_date = $_POST['registration_date'];
        $discount_rate = $_POST['discount_rate'];
        
        // Получаем старые значения для лога
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $old_client = $stmt->fetch();
        
        $stmt = $pdo->prepare("UPDATE clients SET last_name = ?, first_name = ?, middle_name = ?, address = ?, 
                              phone = ?, email = ?, registration_date = ?, discount_rate = ? WHERE id = ?");
        $stmt->execute([$last_name, $first_name, $middle_name, $address, $phone, $email, $registration_date, $discount_rate, $id]);
        
        $new_values = "Name: $last_name $first_name $middle_name, Phone: $phone, Email: $email, Address: $address, Discount: $discount_rate%";
        log_action($_SESSION['manager_id'], 'UPDATE_CLIENT', 'clients', $id, json_encode($old_client), $new_values);
        
        $_SESSION['success'] = 'Клиент успешно обновлен';
    }
    
    header('Location: clients.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'];
    
    if ($action == 'get') {
        // Получение данных клиента для редактирования
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($client);
        exit();
        
    } elseif ($action == 'delete') {
        // Удаление клиента
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE client_id = ? AND status IN ('active', 'overdue')");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = 'Нельзя удалить клиента, у которого есть активные аренды';
            header('Location: clients.php');
            exit();
        }
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $client = $stmt->fetch();
        
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        
        log_action($_SESSION['manager_id'], 'DELETE_CLIENT', 'clients', $id, json_encode($client), null);
        
        $_SESSION['success'] = 'Клиент успешно удален';
        header('Location: clients.php');
        exit();
    }
}