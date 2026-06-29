<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-car"></i> <?php echo SITE_NAME; ?>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt"></i> Главная</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="cars.php"><i class="fas fa-car"></i> Автомобили</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Клиенты</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="rentals.php"><i class="fas fa-key"></i> Аренда</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="fines.php"><i class="fas fa-exclamation-triangle"></i> Штрафы</a>
                </li>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-cog"></i> Администрирование
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="managers.php"><i class="fas fa-user-cog"></i> Менеджеры</a></li>
                        <li><a class="dropdown-item" href="logs.php"><i class="fas fa-history"></i> Логи системы</a></li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
            
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><span class="dropdown-item-text">Роль: <?php echo $_SESSION['role']; ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выход</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>