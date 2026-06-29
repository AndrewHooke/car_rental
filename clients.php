<?php
require_once 'config.php';
check_auth();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Клиенты - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Управление клиентами</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Список клиентов</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal">
                        <i class="fas fa-plus"></i> Добавить клиента
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="clientsTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Фамилия</th>
                                <th>Имя</th>
                                <th>Отчество</th>
                                <th>Телефон</th>
                                <th>Email</th>
                                <th>Адрес</th>
                                <th>Дата регистрации</th>
                                <th>Скидка (%)</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
                            $clients = $stmt->fetchAll();
                            foreach ($clients as $client):
                            ?>
                                <tr>
                                    <td><?php echo $client['id']; ?></td>
                                    <td><?php echo htmlspecialchars($client['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($client['first_name']); ?></td>
                                    <td><?php echo htmlspecialchars($client['middle_name']); ?></td>
                                    <td><?php echo htmlspecialchars($client['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($client['email']); ?></td>
                                    <td><?php echo htmlspecialchars($client['address']); ?></td>
                                    <td><?php echo $client['registration_date']; ?></td>
                                    <td><?php echo $client['discount_rate']; ?>%</td>
                                    <td>
                                        <button class="btn btn-sm btn-warning edit-client" data-id="<?php echo $client['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-client" data-id="<?php echo $client['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <a href="rentals.php?client_id=<?php echo $client['id']; ?>" class="btn btn-sm btn-info" title="Показать аренды клиента">
                                            <i class="fas fa-car"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно добавления клиента -->
    <div class="modal fade" id="addClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="client_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Добавить клиента</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Фамилия *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Имя *</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Отчество</label>
                            <input type="text" class="form-control" name="middle_name">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Адрес *</label>
                            <textarea class="form-control" name="address" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Телефон *</label>
                            <input type="text" class="form-control" name="phone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Дата регистрации *</label>
                            <input type="date" class="form-control" name="registration_date" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Скидка (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="discount_rate" value="0">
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

    <!-- Модальное окно редактирования клиента -->
    <div class="modal fade" id="editClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="client_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Редактировать клиента</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editClientId">
                        <div class="mb-3">
                            <label class="form-label">Фамилия *</label>
                            <input type="text" class="form-control" name="last_name" id="editLastName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Имя *</label>
                            <input type="text" class="form-control" name="first_name" id="editFirstName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Отчество</label>
                            <input type="text" class="form-control" name="middle_name" id="editMiddleName">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Адрес *</label>
                            <textarea class="form-control" name="address" id="editAddress" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Телефон *</label>
                            <input type="text" class="form-control" name="phone" id="editPhone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="editEmail">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Дата регистрации *</label>
                            <input type="date" class="form-control" name="registration_date" id="editRegistrationDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Скидка (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="discount_rate" id="editDiscountRate">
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
            $('#clientsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                }
            });

            // Обработка редактирования клиента
            $('.edit-client').click(function() {
                var clientId = $(this).data('id');
                $.ajax({
                    url: 'client_actions.php',
                    type: 'GET',
                    data: { action: 'get', id: clientId },
                    success: function(response) {
                        var client = JSON.parse(response);
                        $('#editClientId').val(client.id);
                        $('#editLastName').val(client.last_name);
                        $('#editFirstName').val(client.first_name);
                        $('#editMiddleName').val(client.middle_name);
                        $('#editAddress').val(client.address);
                        $('#editPhone').val(client.phone);
                        $('#editEmail').val(client.email);
                        $('#editRegistrationDate').val(client.registration_date);
                        $('#editDiscountRate').val(client.discount_rate);
                        $('#editClientModal').modal('show');
                    }
                });
            });

            // Обработка удаления клиента
            $('.delete-client').click(function() {
                if (confirm('Вы уверены, что хотите удалить этого клиента?')) {
                    var clientId = $(this).data('id');
                    window.location.href = 'client_actions.php?action=delete&id=' + clientId;
                }
            });
        });
    </script>
</body>
</html>