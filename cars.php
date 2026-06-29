<?php
require_once 'config.php';
check_auth();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Автомобили - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>Управление автомобилями</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Список автомобилей</h5>
                    <div>
                        <a href="all_cars_map.php" class="btn btn-success me-2">
                            <i class="fas fa-map"></i> Карта всех автомобилей
                        </a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCarModal">
                            <i class="fas fa-plus"></i> Добавить автомобиль
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="carsTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Марка</th>
                                <th>Модель</th>
                                <th>Год</th>
                                <th>Тип</th>
                                <th>VIN</th>
                                <th>Номер</th>
                                <th>Ставка (в день)</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM cars ORDER BY id DESC");
                            $cars = $stmt->fetchAll();
                            foreach ($cars as $car):
                            ?>
                                <tr>
                                    <td><?php echo $car['id']; ?></td>
                                    <td><?php echo htmlspecialchars($car['brand']); ?></td>
                                    <td><?php echo htmlspecialchars($car['model']); ?></td>
                                    <td><?php echo $car['year']; ?></td>
                                    <td><?php switch($car['type']) {
                                                case 'sedan': echo 'Седан'; break;
                                                case 'suv': echo 'Внедорожник'; break;
                                                case 'hatchback': echo 'Хэтчбек'; break;
                                                case 'coupe': echo 'Купе'; break;
                                                case 'convertible': echo 'Кабриолет'; break;
                                                case 'minivan': echo 'Минивэн'; break;
                                            }; ?></td>
                                    <td><?php echo htmlspecialchars($car['vin']); ?></td>
                                    <td><?php echo htmlspecialchars($car['license_plate']); ?></td>
                                    <td><?php echo number_format($car['daily_rate'], 2); ?> руб.</td>
                                    <td>
                                        <span class="badge 
                                            <?php 
                                            switch($car['status']) {
                                                case 'available': echo 'bg-success'; break;
                                                case 'rented': echo 'bg-warning'; break;
                                                case 'maintenance': echo 'bg-info'; break;
                                                case 'unavailable': echo 'bg-danger'; break;
                                                case 'decommissioned': echo 'bg-secondary'; break;
                                            }
                                            ?>
                                        "><?php switch($car['status']) {
                                                case 'available': echo 'Доступен'; break;
                                                case 'rented': echo 'Арендован'; break;
                                                case 'maintenance': echo 'На обслуживании'; break;
                                                case 'unavailable': echo 'Недоступен'; break;
                                                case 'decommissioned': echo 'Списан'; break;
                                            }; ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning edit-car" data-id="<?php echo $car['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                        <button class="btn btn-sm btn-danger delete-car" data-id="<?php echo $car['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($car['status'] != 'decommissioned'): ?>
                                        <a href="car_location.php?id=<?php echo $car['id']; ?>" class="btn btn-sm btn-info" title="Отслеживание">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="rentals.php?car_id=<?php echo $car['id']; ?>" class="btn btn-sm btn-info" title="Показать аренды автомобиля">
                                            <i class="fas fa-history"></i>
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

    <!-- Модальное окно добавления автомобиля -->
    <div class="modal fade" id="addCarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="car_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Добавить автомобиль</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Марка *</label>
                            <input type="text" class="form-control" name="brand" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Модель *</label>
                            <input type="text" class="form-control" name="model" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Год выпуска *</label>
                            <input type="number" class="form-control" name="year" min="2000" max="2030" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Тип *</label>
                            <select class="form-control" name="type" required>
                                <option value="sedan">Седан</option>
                                <option value="suv">Внедорожник</option>
                                <option value="hatchback">Хэтчбек</option>
                                <option value="coupe">Купе</option>
                                <option value="convertible">Кабриолет</option>
                                <option value="minivan">Минивэн</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">VIN *</label>
                            <input type="text" class="form-control" name="vin" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Госномер *</label>
                            <input type="text" class="form-control" name="license_plate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ставка за день (руб) *</label>
                            <input type="number" step="0.01" class="form-control" name="daily_rate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус *</label>
                            <select class="form-control" name="status" required>
                                <option value="available">Доступен</option>
                                <option value="rented">Арендован</option>
                                <option value="maintenance">На обслуживании</option>
                                <option value="unavailable">Недоступен</option>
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

    <!-- Модальное окно редактирования автомобиля -->
    <div class="modal fade" id="editCarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="car_actions.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Редактировать автомобиль</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editCarId">
                        <div class="mb-3">
                            <label class="form-label">Марка *</label>
                            <input type="text" class="form-control" name="brand" id="editBrand" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Модель *</label>
                            <input type="text" class="form-control" name="model" id="editModel" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Год выпуска *</label>
                            <input type="number" class="form-control" name="year" id="editYear" min="2000" max="2030" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Тип *</label>
                            <select class="form-control" name="type" id="editType" required>
                                <option value="sedan">Седан</option>
                                <option value="suv">Внедорожник</option>
                                <option value="hatchback">Хэтчбек</option>
                                <option value="coupe">Купе</option>
                                <option value="convertible">Кабриолет</option>
                                <option value="minivan">Минивэн</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">VIN *</label>
                            <input type="text" class="form-control" name="vin" id="editVin" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Госномер *</label>
                            <input type="text" class="form-control" name="license_plate" id="editLicensePlate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ставка за день (руб) *</label>
                            <input type="number" step="0.01" class="form-control" name="daily_rate" id="editDailyRate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус *</label>
                            <select class="form-control" name="status" id="editStatus" required>
                                <option value="available">Доступен</option>
                                <option value="rented">Арендован</option>
                                <option value="maintenance">На обслуживании</option>
                                <option value="unavailable">Недоступен</option>
                                <option value="decommissioned">Списан</option>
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
            $('#carsTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/ru.json'
                }
            });
            
            $('.edit-car').click(function() {
                var carId = $(this).data('id');
                $.ajax({
                    url: 'car_actions.php',
                    type: 'GET',
                    data: { action: 'get', id: carId },
                    success: function(response) {
                        var car = JSON.parse(response);
                        $('#editCarId').val(car.id);
                        $('#editBrand').val(car.brand);
                        $('#editModel').val(car.model);
                        $('#editYear').val(car.year);
                        $('#editType').val(car.type);
                        $('#editVin').val(car.vin);
                        $('#editLicensePlate').val(car.license_plate);
                        $('#editDailyRate').val(car.daily_rate);
                        $('#editStatus').val(car.status);
                        $('#editCarModal').modal('show');
                    }
                });
            });

            $('.delete-car').click(function() {
                if (confirm('Вы уверены, что хотите удалить этот автомобиль?')) {
                    var carId = $(this).data('id');
                    window.location.href = 'car_actions.php?action=delete&id=' + carId;
                }
            });
        });
    </script>
</body>
</html>