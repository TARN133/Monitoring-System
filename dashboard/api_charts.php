<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$host = 'localhost';
$user = 'server';
$pass = 'server';

if (!isset($_GET['machine_id']) || !isset($_GET['timeframe'])) {
    echo json_encode(['error' => 'Отсутствуют обязательные параметры']);
    exit;
}

$machine_id = intval($_GET['machine_id']);
$timeframe = $_GET['timeframe']; // day, week, month, 6months

// Настраиваем группировку и интервал
switch ($timeframe) {
    case 'day':
        $interval = '1 DAY';
        $dateFormat = '%Y-%m-%d %H:00';
        break;
    case 'week':
        $interval = '7 DAY';
        $dateFormat = '%Y-%m-%d %H:00';
        break;
    case 'month':
        $interval = '1 MONTH';
        $dateFormat = '%Y-%m-%d';
        break;
    case '6months':
        $interval = '6 MONTH';
        $dateFormat = '%Y-%m-%d';
        break;
    default:
        $interval = '1 DAY';
        $dateFormat = '%Y-%m-%d %H:00';
}

$response = [
    'cpu' => [],
    'ram' => [],
    'hdd' => []
];

try {
    // Подключение к БД без указания конкретной базы (мы указываем базу в самом запросе)
    $pdo = new PDO("mysql:host=$host;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Запрос для CPU
    $stmtCPU = $pdo->prepare("
        SELECT DATE_FORMAT(log_time, :df) as time_label, ROUND(AVG(NULLIF(cpu_usage, -1)), 1) as avg_cpu
        FROM CPU.CPU
        WHERE machine_id = :mid AND log_time >= DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY time_label
        ORDER BY MAX(log_time) ASC
    ");
    $stmtCPU->execute(['df' => $dateFormat, 'mid' => $machine_id]);
    $response['cpu'] = $stmtCPU->fetchAll(PDO::FETCH_ASSOC);

    // Запрос для RAM
    $stmtRAM = $pdo->prepare("
        SELECT DATE_FORMAT(log_time, :df) as time_label, ROUND(AVG(used_mb), 0) as avg_used, ROUND(AVG(total_mb), 0) as avg_total
        FROM RAM.RAM
        WHERE machine_id = :mid AND log_time >= DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY time_label
        ORDER BY MAX(log_time) ASC
    ");
    $stmtRAM->execute(['df' => $dateFormat, 'mid' => $machine_id]);
    $response['ram'] = $stmtRAM->fetchAll(PDO::FETCH_ASSOC);

    // Запрос для HDD
    $stmtHDD = $pdo->prepare("
        SELECT DATE_FORMAT(log_time, :df) as time_label, ROUND(AVG(used_mb)/1024, 1) as avg_used_gb, ROUND(AVG(total_mb)/1024, 1) as avg_total_gb
        FROM HDD.HDD
        WHERE machine_id = :mid AND log_time >= DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY time_label
        ORDER BY MAX(log_time) ASC
    ");
    $stmtHDD->execute(['df' => $dateFormat, 'mid' => $machine_id]);
    $response['hdd'] = $stmtHDD->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($response);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
