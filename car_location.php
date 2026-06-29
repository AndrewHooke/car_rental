<?php
require_once 'config.php';
check_auth();

$car_id = $_GET['id'] ?? 0;
if (!$car_id) {
    header('Location: cars.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: cars.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отслеживание автомобиля - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        #map {
            height: 500px;
            width: 100%;
            border-radius: 8px;
        }
        .info-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="cars.php">Автомобили</a></li>
                <li class="breadcrumb-item active">Отслеживание</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Отслеживание автомобиля</h2>
            <div>
                <a href="cars.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Назад
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="info-box">
                    <h4>Информация об автомобиле</h4>
                    <table class="table">
                        <tr>
                            <td><strong>Марка:</strong></td>
                            <td><?php echo htmlspecialchars($car['brand']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Модель:</strong></td>
                            <td><?php echo htmlspecialchars($car['model']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Госномер:</strong></td>
                            <td><?php echo htmlspecialchars($car['license_plate']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Статус:</strong></td>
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
                                    ?>">
                                    <?php switch($car['status']) {
                                        case 'available': echo 'Доступен'; break;
                                        case 'rented': echo 'Арендован'; break;
                                        case 'maintenance': echo 'На обслуживании'; break;
                                        case 'unavailable': echo 'Недоступен'; break;
                                        case 'decommissioned': echo 'Списан'; break;
                                    }; ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Координаты:</strong></td>
                            <td>
                                <?php if ($car['lat'] && $car['lng']): ?>
                                    <?php echo number_format($car['lat'], 6); ?>, <?php echo number_format($car['lng'], 6); ?>
                                <?php else: ?>
                                    <span class="text-muted">Не установлены</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Обновлено:</strong></td>
                            <td>
                                <?php if ($car['coord_update']): ?>
                                    <?php echo date('d.m.Y H:i:s', strtotime($car['coord_update'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Нет данных</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Карта местоположения</h5>
                    </div>
                    <div class="card-body">
                        <div id="map"></div>
                        <div class="mt-3">
                            <p class="text-muted">
                                <i class="fas fa-info-circle"></i> Карта отображает текущее местоположение автомобиля.
                                <?php if (!$car['lat'] || !$car['lng']): ?>
                                    <span class="text-danger">Координаты не установлены.</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    
    <script>
        $(document).ready(function() {
            var lat = <?php echo $car['lat'] ? $car['lat'] : '58.6036'; ?>;
            var lng = <?php echo $car['lng'] ? $car['lng'] : '49.6680'; ?>;
            var hasCoords = <?php echo ($car['lat'] && $car['lng']) ? 'true' : 'false'; ?>;
            
            // Инициализация карты
            var map = L.map('map').setView([lat, lng], hasCoords ? 13 : 10);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(map);
            
            if (hasCoords) {
                // Добавляем маркер с автомобилем
                var carIcon = L.icon({
                    iconUrl: 'https://cdn-icons-png.flaticon.com/512/2251/2251874.png',
                    iconSize: [40, 40],
                    iconAnchor: [20, 40],
                    popupAnchor: [0, -40]
                });
                
                var marker = L.marker([lat, lng], {icon: carIcon}).addTo(map);
                marker.bindPopup(
                    "<b><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></b><br>" +
                    "Госномер: <?php echo htmlspecialchars($car['license_plate']); ?><br>" +
                    "Статус: <?php echo $car['status']; ?><br>" +
                    "Обновлено: <?php echo $car['coord_update'] ? date('H:i', strtotime($car['coord_update'])) : 'Нет данных'; ?>"
                ).openPopup();
                
                // Добавляем круг точности (в реальной системе будет зависеть от точности GPS)
                L.circle([lat, lng], {
                    color: 'blue',
                    fillColor: '#3388ff',
                    fillOpacity: 0.1,
                    radius: 100
                }).addTo(map);
            } else {
                // Если координат нет, показываем информационное сообщение
                L.marker([lat, lng]).addTo(map)
                    .bindPopup("Координаты автомобиля не установлены")
                    .openPopup();
            }
        });
    </script>
</body>
</html>