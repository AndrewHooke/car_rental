<?php
require_once 'config.php';
check_auth();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <h2>Панель управления</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="row mt-4">
            <!-- Статистика -->
            <div class="col-md-3 mb-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4>
                                    <?php 
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h4>
                                <p>Доступные авто</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-car fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4>
                                    <?php 
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM clients");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h4>
                                <p>Клиенты</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4>
                                    <?php 
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'active' OR status = 'overdue'");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h4>
                                <p>Активные аренды</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-key fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-4">
                <div class="card text-white bg-danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4>
                                    <?php 
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'overdue'");
                                    echo $stmt->fetchColumn();
                                    ?>
                                </h4>
                                <p>Просроченные</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-exclamation-triangle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Быстрые действия -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Быстрые действия</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2 mb-2">
                                <a href="cars.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-car"></i><br>Автомобили
                                </a>
                            </div>
                            <div class="col-md-2 mb-2">
                                <a href="clients.php" class="btn btn-outline-success w-100">
                                    <i class="fas fa-users"></i><br>Клиенты
                                </a>
                            </div>
                            <div class="col-md-2 mb-2">
                                <a href="rentals.php" class="btn btn-outline-warning w-100">
                                    <i class="fas fa-key"></i><br>Аренда
                                </a>
                            </div>
                            <div class="col-md-2 mb-2">
                                <a href="fines.php" class="btn btn-outline-danger w-100">
                                    <i class="fas fa-exclamation-triangle"></i><br>Штрафы
                                </a>
                            </div>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                            <div class="col-md-2 mb-2">
                                <a href="managers.php" class="btn btn-outline-info w-100">
                                    <i class="fas fa-user-cog"></i><br>Менеджеры
                                </a>
                            </div>
                            <div class="col-md-2 mb-2">
                                <a href="logs.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-history"></i><br>Логи
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Последние аренды -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Последние аренды</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $stmt = $pdo->query("
                            SELECT r.*, c.brand, c.model, c.license_plate, 
                                   cl.last_name, cl.first_name, cl.middle_name
                            FROM rentals r
                            JOIN cars c ON r.car_id = c.id
                            JOIN clients cl ON r.client_id = cl.id
                            ORDER BY r.created_at DESC LIMIT 5
                        ");
                        $rentals = $stmt->fetchAll();
                        ?>
                        
                        <?php if ($rentals): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Клиент</th>
                                            <th>Автомобиль</th>
                                            <th>Начало</th>
                                            <th>Конец</th>
                                            <th>Статус</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rentals as $rental): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($rental['last_name'] . ' ' . $rental['first_name'] . ' ' . $rental['middle_name']); ?></td>
                                                <td><?php echo htmlspecialchars($rental['brand'] . ' ' . $rental['model'] . ' (' . $rental['license_plate'] . ')'); ?></td>
                                                <td><?php echo $rental['start_date']; ?></td>
                                                <td><?php echo $rental['expected_end_date']; ?></td>
                                                <td>
                                                    <span class="badge 
                                                        <?php echo $rental['status'] == 'active' ? 'bg-success' : 
                                                              ($rental['status'] == 'overdue' ? 'bg-danger' : 'bg-secondary'); ?>">
                                                        <?php switch($rental['status']) {
                                                            case 'active': echo 'Активная'; break;
                                                            case 'completed': echo 'Завершённая'; break;
                                                            case 'overdue': echo 'Просроченная'; break;
                                                            case 'cancelled': echo 'Отменена'; break;
                                                        } ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">В систему ещё не занесены аренды</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>