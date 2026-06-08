<?php
session_start();

// Если уже авторизован, перенаправляем на главную
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Хардкодим учетные записи
    $users = [
        'user' => 'user',
        'admin' => 'admin'
    ];

    if (isset($users[$username]) && $users[$username] === $password) {
        $_SESSION['user'] = $username;
        header("Location: index.php");
        exit;
    } else {
        $error = "Неверный логин или пароль!";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Мониторинг сети</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=2.1">
</head>
<body style="display: flex; justify-content: center; align-items: center; min-height: 100vh;">

    <div class="login-container">
        <div class="header" style="text-align: center; margin-bottom: 30px;">
            <h1>Авторизация</h1>
            <p>Система мониторинга серверов</p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg" style="display: block; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="login-form">
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <input type="text" id="username" name="username" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;" required>
            </div>
            
            <div class="form-group" style="margin-top: 15px;">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;" required>
            </div>

            <button type="submit" class="btn active" style="width: 100%; margin-top: 25px; justify-content: center;">Войти</button>
        </form>
    </div>

</body>
</html>
