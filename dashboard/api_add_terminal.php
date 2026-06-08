<?php
session_start();
header('Content-Type: application/json');

// Проверка на права администратора
if (!isset($_SESSION['user']) || $_SESSION['user'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Доступ запрещен. Только администратор может добавлять терминалы.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Ожидается POST запрос']);
    exit;
}

$machine_id = trim($_POST['machine_id'] ?? '');
$ssh_user = trim($_POST['ssh_user'] ?? '');
$ip_address = trim($_POST['ip_address'] ?? '');
$machine_name = trim($_POST['machine_name'] ?? '');

if (empty($machine_id) || empty($ssh_user) || empty($ip_address) || empty($machine_name)) {
    echo json_encode(['error' => 'Все поля обязательны для заполнения']);
    exit;
}

$host = 'localhost';
$user = 'server';
$pass = 'server';
$db = 'TERMINALS';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Проверка, не существует ли уже такая машина в БД
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM TERMINALS WHERE machine_name = ? OR machine_id = ?");
    $stmtCheck->execute([$machine_name, $machine_id]);
    if ($stmtCheck->fetchColumn() > 0) {
        echo json_encode(['error' => 'Терминал с таким именем или ID уже существует в базе данных']);
        exit;
    }

    // Запись всех полей напрямую в базу данных
    $stmt = $pdo->prepare("INSERT INTO TERMINALS (machine_id, machine_name, ip_addr, login_ssh) VALUES (?, ?, ?, ?)");
    $stmt->execute([$machine_id, $machine_name, $ip_address, $ssh_user]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
