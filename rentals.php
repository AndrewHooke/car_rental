<?php
require_once 'config.php';
check_auth();
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$car_id = isset($_GET['car_id']) ? intval($_GET['car_id']) : 0;
$has_filter = $client_id > 0 || $car_id > 0;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аренда - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Управление арендами</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Список аренд</h5>
                    <div>
                        <?php if ($has_filter): ?>
                        <a href="rentals.php" class="btn btn-warning me-2">
                            <i class="fas fa-times"></i> Сбросить фильтр
                        </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRentalModal">
                            <i class="fas fa-plus"></i> Новая аренда
                        </button>
                    </div>
                </div>
            </div>
            <?php if ($has_filter): ?>
                <div class="alert alert-info">
                    <i class="fas fa-filter"></i> 
                    <?php 
                    if ($client_id > 0) {
                        $stmt = $pdo->prepare("SELECT CONCAT(last_name, ' ', first_name, ' ', COALESCE(middle_name, '')) as client_name FROM clients WHERE id = ?");
                        $stmt->execute([$client_id]);
                        $client = $stmt->fetch();
                        echo "Показаны аренды клиента: <strong>" . htmlspecialchars($client['client_name']) . "</strong>";
                    } 
                    if ($car_id > 0) {
                        $stmt = $pdo->prepare("SELECT CONCAT(brand, ' ', model, ' (', license_plate, ')') as car_info FROM cars WHERE id = ?");
                        $stmt->execute([$car_id]);
                        $car = $stmt->fetch();
                        if ($client_id > 0) {
                            echo " и ";
                        }
                        echo "Показаны аренды автомобиля: <strong>" . htmlspecialchars($car['car_info']) . "</strong>";
                    }
                    ?>
                </div>
            <?php endif; ?>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="rentalsTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Клиент</th>
                                <th>Автомобиль</th>
                                <th>Начало</th>
                                <th>Ожидаемый конец</th>
                                <th>Фактический конец</th>
                                <th>Статус</th>
                                <th>Сумма (без штрафа)</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "
                                SELECT r.*, 
                                    c.last_name, c.first_name, c.middle_name,
                                    car.brand, car.model, car.license_plate,
                                    m.full_name as manager_name
                                FROM rentals r
                                JOIN clients c ON r.client_id = c.id
                                JOIN cars car ON r.car_id = car.id
                                JOIN managers m ON r.manager_id = m.id
                            ";

                            // Добавляем условия фильтрации, если есть
                            $conditions = [];
                            $params = [];

                            if ($client_id > 0) {
                                $conditions[] = "r.client_id = ?";
                                $params[] = $client_id;
                            }

                            if ($car_id > 0) {
                                $conditions[] = "r.car_id = ?";
                                $params[] = $car_id;
                            }

                            if (!empty($conditions)) {
                                $sql .= " WHERE " . implode(' AND ', $conditions);
                            }

                            $sql .= " ORDER BY r.created_at DESC";

                            if (!empty($params)) {
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute($params);
                                $rentals = $stmt->fetchAll();
                            } else {
                                $stmt = $pdo->query($sql);
                                $rentals = $stmt->fetchAll();
                            }
                            foreach ($rentals as $rental):
                            ?>
                                <tr>
                                    <td><?php echo $rental['id']; ?></td>
                                    <td><?php echo htmlspecialchars($rental['last_name'] . ' ' . $rental['first_name'] . ' ' . $rental['middle_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rental['brand'] . ' ' . $rental['model'] . ' (' . $rental['license_plate'] . ')'); ?></td>
                                    <td><?php echo $rental['start_date']; ?></td>
                                    <td><?php echo $rental['expected_end_date']; ?></td>
                                    <td><?php echo $rental['actual_end_date'] ?: '—'; ?></td>
                                    <td>
                                        <span class="badge 
                                            <?php echo $rental['status'] == 'active' ? 'bg-success' : 
                                                              ($rental['status'] == 'overdue' ? 'bg-danger' : 'bg-secondary'); ?>
                                        "><?php switch($rental['status']) {
                                                case 'active': echo 'Активная'; break;
                                                case 'completed': echo 'Завершённая'; break;
                                                case 'overdue': echo 'Просроченная'; break;
                                                case 'cancelled': echo 'Отменена'; break;
                                            } ?></span>
                                    </td>
                                    <td><?php echo number_format($rental['total_amount'], 2); ?> руб.</td>
                                    <td>
                                        <?php if (($rental['status'] == 'active') or ($rental['status'] == 'overdue')): ?>
                                            <button class="btn btn-sm btn-success complete-rental" data-id="<?php echo $rental['id']; ?>">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-info view-rental" data-id="<?php echo $rental['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if (($rental['status'] == 'active') or ($rental['status'] == 'overdue')): ?>
                                            <button class="btn btn-sm btn-warning edit-rental" data-id="<?php echo $rental['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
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

    <!-- Модальное окно новой аренды -->
    <div class="modal fade" id="addRentalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="rental_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Новая аренда</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Клиент *</label>
                                <select class="form-control" name="client_id" required id="clientSelect">
                                    <option value="">Выберите клиента</option>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM clients ORDER BY last_name, first_name");
                                    $clients = $stmt->fetchAll();
                                    foreach ($clients as $client):
                                    ?>
                                        <option value="<?php echo $client['id']; ?>" data-discount="<?php echo $client['discount_rate']; ?>">
                                            <?php echo htmlspecialchars($client['last_name'] . ' ' . $client['first_name'] . ' ' . $client['middle_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Автомобиль *</label>
                                <select class="form-control" name="car_id" required id="carSelect">
                                    <option value="">Выберите автомобиль</option>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM cars WHERE status = 'available' ORDER BY brand, model");
                                    $cars = $stmt->fetchAll();
                                    foreach ($cars as $car):
                                    ?>
                                        <option value="<?php echo $car['id']; ?>" data-rate="<?php echo $car['daily_rate']; ?>">
                                            <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' (' . $car['license_plate'] . ') - ' . number_format($car['daily_rate'], 2) . ' руб/день'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Дата начала *</label>
                                <input type="date" class="form-control" name="start_date" required id="startDate" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ожидаемая дата возврата *</label>
                                <input type="date" class="form-control" name="expected_end_date" required id="endDate">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Количество дней</label>
                                <input type="number" class="form-control" id="daysCount" readonly>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Ставка за день</label>
                                <input type="number" step="0.01" class="form-control" name="daily_rate" id="dailyRate" readonly>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Скидка (%)</label>
                                <input type="number" step="0.01" class="form-control" name="discount_rate" id="discountRate" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Предварительный расчет</label>
                                <div class="alert alert-info">
                                    <div>Сумма до скидки: <span id="baseAmount">0.00</span> руб.</div>
                                    <div>Скидка: <span id="discountAmount">0.00</span> руб.</div>
                                    <div><strong>Итого: <span id="totalAmount">0.00</span> руб.</strong></div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Примечания</label>
                            <textarea class="form-control" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Создать аренду</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно просмотра аренды -->
    <div class="modal fade" id="viewRentalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Детали аренды</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="rentalDetails">
                    <!-- Детали подгружаются через AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования аренды -->
    <div class="modal fade" id="editRentalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="rental_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Редактирование аренды</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editRentalId">
                        <div class="mb-3">
                            <label class="form-label">Ожидаемая дата возврата</label>
                            <input type="date" class="form-control" name="expected_end_date" id="editExpectedEndDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Примечания</label>
                            <textarea class="form-control" name="notes" id="editNotes" rows="3"></textarea>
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
            const urlParams = new URLSearchParams(window.location.search);
            const clientId = urlParams.get('client_id');
            const carId = urlParams.get('car_id');
            
            $('#rentalsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                },
                stateSave: true,
                stateDuration: -1,
                stateLoadParams: function(settings, data) {
                    if (clientId || carId) {
                        data.search.search = '';
                    }
                }
            });
            function calculateCost() {
                const startDate = new Date($('#startDate').val());
                const endDate = new Date($('#endDate').val());
                const dailyRate = parseFloat($('#dailyRate').val()) || 0;
                const discountRate = parseFloat($('#discountRate').val()) || 0;
                
                if (startDate && endDate && startDate <= endDate) {
                    const days = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
                    $('#daysCount').val(days);
                    
                    const baseAmount = days * dailyRate;
                    const discountAmount = baseAmount * discountRate / 100;
                    const totalAmount = baseAmount - discountAmount;
                    
                    $('#baseAmount').text(baseAmount.toFixed(2));
                    $('#discountAmount').text(discountAmount.toFixed(2));
                    $('#totalAmount').text(totalAmount.toFixed(2));
                }
            }

            $('#startDate, #endDate').change(calculateCost);
            
            $('#clientSelect').change(function() {
                const discount = $(this).find(':selected').data('discount') || 0;
                $('#discountRate').val(discount);
                calculateCost();
            });
            
            $('#carSelect').change(function() {
                const rate = $(this).find(':selected').data('rate') || 0;
                $('#dailyRate').val(rate);
                calculateCost();
            });
            $('#startDate').change(function() {
                $('#endDate').attr('min', $(this).val());
                if (!$('#endDate').val()) {
                    const startDate = new Date($(this).val());
                    startDate.setDate(startDate.getDate() + 1);
                    $('#endDate').val(startDate.toISOString().split('T')[0]);
                }
                calculateCost();
            });

            // Просмотр деталей аренды
            $('.view-rental').click(function() {
                var rentalId = $(this).data('id');
                $.ajax({
                    url: 'rental_actions.php',
                    type: 'GET',
                    data: { action: 'view', id: rentalId },
                    success: function(response) {
                        $('#rentalDetails').html(response);
                        $('#viewRentalModal').modal('show');
                    }
                });
            });

            // Редактирование аренды
            $('.edit-rental').click(function() {
                var rentalId = $(this).data('id');
                var row = $(this).closest('tr');
                var expectedEndDate = row.find('td:eq(4)').text().trim();
                var status = row.find('td:eq(6) .badge').text().trim();
                $('#editRentalId').val(rentalId);
                $('#editExpectedEndDate').val(expectedEndDate);
                $.ajax({
                    url: 'rental_actions.php',
                    type: 'GET',
                    data: { action: 'get_rental_details', id: rentalId },
                    success: function(response) {
                        var rentalData = JSON.parse(response);
                        $('#editNotes').val(rentalData.notes || '');
                    }
                });
                
                $('#editRentalModal').modal('show');
            });

            // Завершение аренды
            $('.complete-rental').click(function() {
                if (confirm('Вы уверены, что хотите завершить эту аренду?')) {
                    var rentalId = $(this).data('id');
                    window.location.href = 'rental_actions.php?action=complete&id=' + rentalId;
                }
            });
        });
    </script>
</body>
</html>