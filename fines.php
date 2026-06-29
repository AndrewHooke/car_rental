<?php
require_once 'config.php';
check_auth();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Штрафы - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Управление штрафами</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Список штрафов</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFineModal">
                        <i class="fas fa-plus"></i> Добавить штраф
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="finesTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Аренда</th>
                                <th>Клиент</th>
                                <th>Автомобиль</th>
                                <th>Сумма</th>
                                <th>Причина</th>
                                <th>Статус</th>
                                <th>Дата создания</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT f.*, r.id as rental_id,
                                       c.last_name, c.first_name, c.middle_name,
                                       car.brand, car.model, car.license_plate
                                FROM fines f
                                JOIN rentals r ON f.rental_id = r.id
                                JOIN clients c ON r.client_id = c.id
                                JOIN cars car ON r.car_id = car.id
                                ORDER BY f.created_at DESC
                            ");
                            $fines = $stmt->fetchAll();
                            foreach ($fines as $fine):
                            ?>
                                <tr>
                                    <td><?php echo $fine['id']; ?></td>
                                    <td>Аренда #<?php echo $fine['rental_id']; ?></td>
                                    <td><?php echo htmlspecialchars($fine['last_name'] . ' ' . $fine['first_name'] . ' ' . $fine['middle_name']); ?></td>
                                    <td><?php echo htmlspecialchars($fine['brand'] . ' ' . $fine['model'] . ' (' . $fine['license_plate'] . ')'); ?></td>
                                    <td><?php echo number_format($fine['amount'], 2); ?> руб.</td>
                                    <td><?php echo htmlspecialchars($fine['reason']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $fine['paid'] ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $fine['paid'] ? 'Оплачен' : 'Не оплачен'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $fine['created_at']; ?></td>
                                    <td>
                                        <?php if (!$fine['paid']): ?>
                                            <button class="btn btn-sm btn-success mark-paid" data-id="<?php echo $fine['id']; ?>">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-danger delete-fine" data-id="<?php echo $fine['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно добавления штрафа -->
    <div class="modal fade" id="addFineModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="fine_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Добавить штраф</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Аренда *</label>
                            <select class="form-control" name="rental_id" required>
                                <option value="">Выберите аренду</option>
                                <?php
                                $stmt = $pdo->query("
                                    SELECT r.id, c.last_name, c.first_name, car.brand, car.model
                                    FROM rentals r
                                    JOIN clients c ON r.client_id = c.id
                                    JOIN cars car ON r.car_id = car.id
                                    WHERE r.status IN ('active', 'overdue')
                                    ORDER BY r.created_at DESC
                                ");
                                $rentals = $stmt->fetchAll();
                                foreach ($rentals as $rental):
                                ?>
                                    <option value="<?php echo $rental['id']; ?>">
                                        Аренда #<?php echo $rental['id']; ?> - 
                                        <?php echo htmlspecialchars($rental['last_name'] . ' ' . $rental['first_name']); ?> - 
                                        <?php echo htmlspecialchars($rental['brand'] . ' ' . $rental['model']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Сумма штрафа *</label>
                            <input type="number" step="0.01" class="form-control" name="amount" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Причина *</label>
                            <textarea class="form-control" name="reason" required rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Добавить штраф</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#finesTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                }
            });

            // Отметка штрафа как оплаченного
            $('.mark-paid').click(function() {
                if (confirm('Отметить штраф как оплаченный?')) {
                    var fineId = $(this).data('id');
                    window.location.href = 'fine_actions.php?action=mark_paid&id=' + fineId;
                }
            });

            // Удаление штрафа
            $('.delete-fine').click(function() {
                if (confirm('Вы уверены, что хотите удалить этот штраф?')) {
                    var fineId = $(this).data('id');
                    window.location.href = 'fine_actions.php?action=delete&id=' + fineId;
                }
            });
        });
    </script>
</body>
</html>