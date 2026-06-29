<?php
require_once 'config.php';
check_auth();
check_admin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        // Добавление менеджера
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $stmt = $pdo->prepare("SELECT id FROM managers WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Пользователь с таким логином уже существует';
            header('Location: managers.php');
            exit();
        }
        
        $stmt = $pdo->prepare("INSERT INTO managers (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $full_name, $email, $role]);
        
        $manager_id = $pdo->lastInsertId();
        
        log_action($_SESSION['manager_id'], 'ADD_MANAGER', 'managers', $manager_id, null, 
                  "Username: $username, Full Name: $full_name, Role: $role");
        
        $_SESSION['success'] = 'Менеджер успешно добавлен';
        
    } elseif ($action == 'edit') {
        // Редактирование менеджера
        $id = $_POST['id'];
        $username = $_POST['username'];
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $stmt = $pdo->prepare("SELECT * FROM managers WHERE id = ?");
        $stmt->execute([$id]);
        $old_manager = $stmt->fetch();
        $stmt = $pdo->prepare("SELECT id FROM managers WHERE username = ? AND id != ?");
        $stmt->execute([$username, $id]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Пользователь с таким логином уже существует';
            header('Location: managers.php');
            exit();
        }
        
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE managers SET username = ?, password = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $password, $full_name, $email, $role, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE managers SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $full_name, $email, $role, $id]);
        }
        
        log_action($_SESSION['manager_id'], 'UPDATE_MANAGER', 'managers', $id, json_encode($old_manager), 
                  "Username: $username, Full Name: $full_name, Role: $role");
        
        $_SESSION['success'] = 'Данные менеджера обновлены';
    }
    
    header('Location: managers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'];
    $id = $_GET['id'];
    
    if ($action == 'get') {
        // Получение данных менеджера для редактирования
        $stmt = $pdo->prepare("SELECT id, username, full_name, email, role FROM managers WHERE id = ?");
        $stmt->execute([$id]);
        $manager = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($manager);
        exit();
        
    } elseif ($action == 'activate') {
        // Активация менеджера
        $stmt = $pdo->prepare("UPDATE managers SET is_active = TRUE WHERE id = ?");
        $stmt->execute([$id]);
        
        log_action($_SESSION['manager_id'], 'ACTIVATE_MANAGER', 'managers', $id, null, null);
        
        $_SESSION['success'] = 'Менеджер активирован';
        
    } elseif ($action == 'deactivate') {
        // Деактивация менеджера
        $stmt = $pdo->prepare("UPDATE managers SET is_active = FALSE WHERE id = ?");
        $stmt->execute([$id]);
        
        log_action($_SESSION['manager_id'], 'DEACTIVATE_MANAGER', 'managers', $id, null, null);
        
        $_SESSION['success'] = 'Менеджер деактивирован';
    }
    
    header('Location: managers.php');
    exit();
}