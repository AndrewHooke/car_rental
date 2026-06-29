<?php
require_once 'config.php';

if (isset($_SESSION['manager_id'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM managers WHERE username = ? AND is_active = TRUE");
    $stmt->execute([$username]);
    $manager = $stmt->fetch();
    
    if ($manager && password_verify($password, $manager['password'])) {
        $_SESSION['manager_id'] = $manager['id'];
        $_SESSION['username'] = $manager['username'];
        $_SESSION['role'] = $manager['role'];
        $_SESSION['full_name'] = $manager['full_name'];
        
        log_action($manager['id'], 'LOGIN', 'managers', $manager['id'], null, null);
        
        header('Location: index.php');
        exit();
    } else {
        $error = "Неверное имя пользователя или пароль";
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .login-container { max-width: 400px; margin: 100px auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <h2 class="text-center mb-4">Вход в систему</h2>
            <h4 class="text-center text-muted mb-4"><?php echo SITE_NAME; ?></h4>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label">Имя пользователя</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Пароль</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Войти</button>
            </form>
            
            <div class="mt-3 text-center">
                <small class="text-muted">Тестовые учетные записи: admin / password</small>
            </div>
        </div>
    </div>
</body>
</html>