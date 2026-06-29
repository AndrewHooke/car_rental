<?php
require_once 'config.php';
check_auth();

// Получаем все автомобили кроме списанных
$stmt = $pdo->query("SELECT * FROM cars WHERE status != 'decommissioned' ORDER BY brand, model");
$cars = $stmt->fetchAll();

// Подсчитываем автомобили с координатами
$cars_with_coords = array_filter($cars, function($car) {
    return !empty($car['lat']) && !empty($car['lng']);
});
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карта всех автомобилей - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        #map {
            height: 600px;
            width: 100%;
            border-radius: 8px;
        }
        .car-list {
            max-height: 600px;
            overflow-y: auto;
        }
        .car-item {
            border-left: 4px solid #0d6efd;
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
        }
        .car-item.rented { border-left-color: #ffc107; }
        .car-item.maintenance { border-left-color: #0dcaf0; }
        .car-item.unavailable { border-left-color: #dc3545; }
        .status-badge {
            font-size: 0.75em;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="cars.php">Автомобили</a></li>
                <li class="breadcrumb-item active">Карта всех автомобилей</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Карта всех автомобилей</h2>
            <div>
                <a href="cars.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> К списку
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Список автомобилей</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="alert alert-info">
                                <i class="fas fa-car"></i> Всего: <?php echo count($cars); ?><br>
                                <i class="fas fa-map-marker-alt"></i> На карте: <?php echo count($cars_with_coords); ?>
                            </div>
                        </div>
                        
                        <div class="car-list">
                            <?php foreach ($cars as $car): ?>
                                <div class="car-item <?php echo $car['status']; ?>" 
                                     onclick="focusCar(<?php echo $car['id']; ?>, <?php echo $car['lat'] ?: 'null'; ?>, <?php echo $car['lng'] ?: 'null'; ?>)"
                                     style="cursor: pointer;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($car['license_plate']); ?></small>
                                        </div>
                                        <span class="badge status-badge 
                                            <?php 
                                            switch($car['status']) {
                                                case 'available': echo 'bg-success'; break;
                                                case 'rented': echo 'bg-warning'; break;
                                                case 'maintenance': echo 'bg-info'; break;
                                                case 'unavailable': echo 'bg-danger'; break;
                                            }
                                            ?>">
                                            <?php 
                                            switch($car['status']) {
                                                case 'available': echo 'Д'; break;
                                                case 'rented': echo 'А'; break;
                                                case 'maintenance': echo 'О'; break;
                                                case 'unavailable': echo 'Н'; break;
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <small>
                                            <?php if ($car['lat'] && $car['lng']): ?>
                                                <i class="fas fa-map-marker-alt text-success"></i> На карте
                                                <?php if ($car['coord_update']): ?>
                                                    <br><span class="text-muted"><?php echo date('H:i', strtotime($car['coord_update'])); ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <i class="fas fa-map-marker-alt text-muted"></i> Координат нет
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Карта</h5>
                    </div>
                    <div class="card-body">
                        <div id="map"></div>
                        <div class="mt-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Условные обозначения:</h6>
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="badge bg-success"><i class="fas fa-car"></i> Доступен</span>
                                        <span class="badge bg-warning"><i class="fas fa-car"></i> Арендован</span>
                                        <span class="badge bg-info"><i class="fas fa-car"></i> Обслуживание</span>
                                        <span class="badge bg-danger"><i class="fas fa-car"></i> Недоступен</span>
                                    </div>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="recenterMap()">
                                        <i class="fas fa-crosshairs"></i> Центрировать карту
                                    </button>
                                </div>
                            </div>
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
        var map;
        var markers = {};
        var bounds = L.latLngBounds();
        
        $(document).ready(function() {
            // Инициализация карты с центром в Кирове
            map = L.map('map').setView([58.6036, 49.6680], 10);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(map);
            
            // Добавляем маркеры для всех автомобилей с координатами
            <?php foreach ($cars as $car): ?>
                <?php if ($car['lat'] && $car['lng']): ?>
                    var lat = <?php echo $car['lat']; ?>;
                    var lng = <?php echo $car['lng']; ?>;
                    
                    var iconColor = '';
                    switch('<?php echo $car['status']; ?>') {
                        case 'available': iconColor = '#198754'; break;
                        case 'rented': iconColor = '#ffc107'; break;
                        case 'maintenance': iconColor = '#0dcaf0'; break;
                        case 'unavailable': iconColor = '#dc3545'; break;
                    }
                    
                    // Создаем кастомную иконку
                    var carIcon = L.divIcon({
                        html: `<div style="
                            background-color: ${iconColor};
                            color: white;
                            width: 40px;
                            height: 40px;
                            border-radius: 50%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            border: 2px solid white;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                        ">
                            <i class="fas fa-car" style="font-size: 18px;"></i>
                        </div>`,
                        className: 'car-marker',
                        iconSize: [40, 40],
                        iconAnchor: [20, 40]
                    });
                    
                    var marker = L.marker([lat, lng], {icon: carIcon}).addTo(map);
                    
                    marker.bindPopup(`
                        <div style="min-width: 200px;">
                            <h6><strong><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></strong></h6>
                            <p>
                                <strong>Госномер:</strong> <?php echo htmlspecialchars($car['license_plate']); ?><br>
                                <strong>Статус:</strong> 
                                <span class="badge 
                                    <?php 
                                    switch($car['status']) {
                                        case 'available': echo 'bg-success'; break;
                                        case 'rented': echo 'bg-warning'; break;
                                        case 'maintenance': echo 'bg-info'; break;
                                        case 'unavailable': echo 'bg-danger'; break;
                                    }
                                    ?>">
                                    <?php switch($car['status']) {
                                        case 'available': echo 'Доступен'; break;
                                        case 'rented': echo 'Арендован'; break;
                                        case 'maintenance': echo 'Обслуживание'; break;
                                        case 'unavailable': echo 'Недоступен'; break;
                                    }; ?>
                                </span><br>
                                <?php if ($car['coord_update']): ?>
                                    <strong>Обновлено:</strong> <?php echo date('d.m.Y H:i:s', strtotime($car['coord_update'])); ?><br>
                                <?php endif; ?>
                                <strong>Координаты:</strong> <?php echo number_format($car['lat'], 6); ?>, <?php echo number_format($car['lng'], 6); ?>
                            </p>
                            <a href="car_location.php?id=<?php echo $car['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-info-circle"></i> Подробнее
                            </a>
                        </div>
                    `);
                    
                    markers[<?php echo $car['id']; ?>] = marker;
                    bounds.extend([lat, lng]);
                <?php endif; ?>
            <?php endforeach; ?>
            
            // Если есть маркеры, устанавливаем границы карты
            if (Object.keys(markers).length > 0) {
                map.fitBounds(bounds, {padding: [50, 50]});
            }
        });
        
        function focusCar(carId, lat, lng) {
            if (lat && lng && markers[carId]) {
                map.setView([lat, lng], 15);
                markers[carId].openPopup();
            } else {
                alert('Координаты автомобиля не установлены');
            }
        }
        
        function recenterMap() {
            if (Object.keys(markers).length > 0) {
                map.fitBounds(bounds, {padding: [50, 50]});
            } else {
                map.setView([58.6036, 49.6680], 10);
            }
        }
    </script>
</body>
</html>