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
    <title>Менеджеры - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Управление менеджерами</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Список менеджеров</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addManagerModal">
                        <i class="fas fa-plus"></i> Добавить менеджера
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="managersTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Логин</th>
                                <th>ФИО</th>
                                <th>Email</th>
                                <th>Роль</th>
                                <th>Статус</th>
                                <th>Дата регистрации</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM managers ORDER BY id");
                            $managers = $stmt->fetchAll();
                            foreach ($managers as $manager):
                            ?>
                                <tr>
                                    <td><?php echo $manager['id']; ?></td>
                                    <td><?php echo htmlspecialchars($manager['username']); ?></td>
                                    <td><?php echo htmlspecialchars($manager['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($manager['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $manager['role'] == 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                            <?php echo $manager['role']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $manager['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo $manager['is_active'] ? 'Активен' : 'Неактивен'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $manager['created_at']; ?></td>
                                    <td>
                                        <?php if ($manager['id'] != $_SESSION['manager_id']): ?>
                                            <button class="btn btn-sm btn-warning edit-manager" data-id="<?php echo $manager['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($manager['is_active']): ?>
                                                <button class="btn btn-sm btn-secondary deactivate-manager" data-id="<?php echo $manager['id']; ?>">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-success activate-manager" data-id="<?php echo $manager['id']; ?>">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно добавления менеджера -->
    <div class="modal fade" id="addManagerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="manager_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Добавить менеджера</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Логин *</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Пароль *</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ФИО *</label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Роль *</label>
                            <select class="form-control" name="role" required>
                                <option value="manager">Менеджер</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования менеджера -->
    <div class="modal fade" id="editManagerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="manager_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Редактировать менеджера</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editManagerId">
                        <div class="mb-3">
                            <label class="form-label">Логин *</label>
                            <input type="text" class="form-control" name="username" id="editUsername" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Новый пароль (оставьте пустым, чтобы не менять)</label>
                            <input type="password" class="form-control" name="password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ФИО *</label>
                            <input type="text" class="form-control" name="full_name" id="editFullName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="editEmail">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Роль *</label>
                            <select class="form-control" name="role" id="editRole" required>
                                <option value="manager">Менеджер</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Сохранить</button>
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
            $('#managersTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                }
            });

            // Редактирование менеджера
            $('.edit-manager').click(function() {
                var managerId = $(this).data('id');
                $.ajax({
                    url: 'manager_actions.php',
                    type: 'GET',
                    data: { action: 'get', id: managerId },
                    success: function(response) {
                        var manager = JSON.parse(response);
                        $('#editManagerId').val(manager.id);
                        $('#editUsername').val(manager.username);
                        $('#editFullName').val(manager.full_name);
                        $('#editEmail').val(manager.email);
                        $('#editRole').val(manager.role);
                        $('#editManagerModal').modal('show');
                    }
                });
            });

            // Активация/деактивация менеджера
            $('.activate-manager, .deactivate-manager').click(function() {
                var action = $(this).hasClass('activate-manager') ? 'activate' : 'deactivate';
                var managerId = $(this).data('id');
                var actionText = action == 'activate' ? 'активировать' : 'деактивировать';
                
                if (confirm('Вы уверены, что хотите ' + actionText + ' этого менеджера?')) {
                    window.location.href = 'manager_actions.php?action=' + action + '&id=' + managerId;
                }
            });
        });
    </script>
</body>
</html>