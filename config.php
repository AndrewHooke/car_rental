<?php
session_start();

// Настройки базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'car_rental');
define('DB_USER', 'car_rental_user');
define('DB_PASS', 'car_rental_use');

// Настройки приложения
define('SITE_NAME', 'Система проката автомобилей');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST']);

// Подключение к базе данных
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

// Функция для логирования действий
function log_action($manager_id, $action, $table_name, $record_id, $old_values = null, $new_values = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO audit_logs (manager_id, action, table_name, record_id, old_values, new_values, ip_address) 
                          VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $manager_id, 
        $action, 
        $table_name, 
        $record_id, 
        $old_values, 
        $new_values,
        $_SERVER['REMOTE_ADDR']
    ]);
}

// Проверка авторизации
function check_auth() {
    if (!isset($_SESSION['manager_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Проверка роли администратора
function check_admin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = 'Недостаточно прав для выполнения этого действия';
        header('Location: index.php');
        exit();
    }
}
?>