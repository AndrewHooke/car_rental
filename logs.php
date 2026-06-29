<?php
require_once 'config.php';
check_auth();
check_admin();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи системы - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Логи системы</h2>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">История действий</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="logsTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Менеджер</th>
                                <th>Действие</th>
                                <th>Таблица</th>
                                <th>ID записи</th>
                                <th>Старые значения</th>
                                <th>Новые значения</th>
                                <th>IP адрес</th>
                                <th>Дата и время</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT l.*, m.username, m.full_name
                                FROM audit_logs l
                                JOIN managers m ON l.manager_id = m.id
                                ORDER BY l.created_at DESC
                            ");
                            $logs = $stmt->fetchAll();
                            foreach ($logs as $log):
                            ?>
                                <tr>
                                    <td><?php echo $log['id']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($log['full_name']); ?><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['username']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                                    <td><?php echo $log['record_id']; ?></td>
                                    <td>
                                        <?php if ($log['old_values']): ?>
                                            <button class="btn btn-sm btn-outline-secondary view-values" data-values='<?php echo htmlspecialchars($log['old_values']); ?>'>
                                                Показать
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['new_values']): ?>
                                            <button class="btn btn-sm btn-outline-primary view-values" data-values='<?php echo htmlspecialchars($log['new_values']); ?>'>
                                                Показать
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    <td><?php echo $log['created_at']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для просмотра значений -->
    <div class="modal fade" id="valuesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Данные</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <pre id="valuesContent" class="bg-light p-3 rounded"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#logsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                },
                order: [[0, 'desc']]
            });

            // Просмотр значений
            $('.view-values').click(function() {
                var values = $(this).data('values');
                try {
                    var parsed = JSON.parse(values);
                    $('#valuesContent').text(JSON.stringify(parsed, null, 2));
                } catch (e) {
                    $('#valuesContent').text(values);
                }
                $('#valuesModal').modal('show');
            });
        });
    </script>
</body>
</html>