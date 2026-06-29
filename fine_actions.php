<?php
require_once 'config.php';
check_auth();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        // Добавление штрафа
        $rental_id = $_POST['rental_id'];
        $amount = $_POST['amount'];
        $reason = $_POST['reason'];
        
        $stmt = $pdo->prepare("INSERT INTO fines (rental_id, amount, reason) VALUES (?, ?, ?)");
        $stmt->execute([$rental_id, $amount, $reason]);
        
        $fine_id = $pdo->lastInsertId();
        $stmt = $pdo->prepare("UPDATE rentals SET fine_amount = fine_amount + ? WHERE id = ?");
        $stmt->execute([$amount, $rental_id]);
        
        log_action($_SESSION['manager_id'], 'ADD_FINE', 'fines', $fine_id, null, 
                  "Rental: $rental_id, Amount: $amount, Reason: $reason");
        
        $_SESSION['success'] = 'Штраф успешно добавлен';
        
        header('Location: fines.php');
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'];
    $id = $_GET['id'];
    
    if ($action == 'mark_paid') {
        // Отметка штрафа как оплаченного
        $stmt = $pdo->prepare("UPDATE fines SET paid = TRUE WHERE id = ?");
        $stmt->execute([$id]);
        
        log_action($_SESSION['manager_id'], 'MARK_FINE_PAID', 'fines', $id, null, null);
        
        $_SESSION['success'] = 'Штраф отмечен как оплаченный';
        
    } elseif ($action == 'delete') {
        // Удаление штрафа
        $stmt = $pdo->prepare("SELECT * FROM fines WHERE id = ?");
        $stmt->execute([$id]);
        $fine = $stmt->fetch();
        
        if ($fine) {
            $stmt = $pdo->prepare("UPDATE rentals SET fine_amount = fine_amount - ? WHERE id = ?");
            $stmt->execute([$fine['amount'], $fine['rental_id']]);
            $stmt = $pdo->prepare("DELETE FROM fines WHERE id = ?");
            $stmt->execute([$id]);
            
            log_action($_SESSION['manager_id'], 'DELETE_FINE', 'fines', $id, json_encode($fine), null);
            
            $_SESSION['success'] = 'Штраф успешно удален';
        }
    }
    
    header('Location: fines.php');
    exit();
}