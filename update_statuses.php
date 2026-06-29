<?php
require_once 'config.php';

// Обновление статусов просроченных аренд
$stmt = $pdo->prepare("
    UPDATE rentals 
    SET status = 'overdue' 
    WHERE status = 'active' 
    AND expected_end_date < CURDATE()
");
$stmt->execute();

$updated = $stmt->rowCount();

if ($updated > 0) {
    log_action(1, 'AUTO_UPDATE_STATUS', 'rentals', 0, null, "Updated $updated rentals to overdue");
    
    echo "Updated $updated rentals to overdue status\n";
} else {
    echo "No rentals to update\n";
}