<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type = isset($_GET['type']) ? $_GET['type'] : 'cpu';

$host = 'localhost';
$user = 'server';
$pass = 'server';
$db = 'CPU';
if ($type === 'ram') $db = 'RAM';
if ($type === 'hdd') $db = 'HDD';

try {
    // Подключаемся к нужной базе данных
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Делаем запрос, чтобы получить ТОЛЬКО самые последние записи для каждой машины
    if ($type === 'cpu') {
        $stmt = $pdo->query("
            SELECT t1.machine_name, t1.cpu_usage, DATE_FORMAT(t1.log_time, '%d-%m-%Y %H:%i:%s') as log_time, tech.kiosk, tech.rfid
            FROM CPU t1
            INNER JOIN (
                SELECT machine_id, MAX(log_time) as max_time
                FROM CPU
                GROUP BY machine_id
            ) t2 ON t1.machine_id = t2.machine_id AND t1.log_time = t2.max_time
            LEFT JOIN (
                SELECT t.machine_id, t.kiosk, t.rfid
                FROM TECHNICAL.TECHNICAL t
                INNER JOIN (
                    SELECT machine_id, MAX(log_time) as max_time
                    FROM TECHNICAL.TECHNICAL
                    GROUP BY machine_id
                ) tm ON t.machine_id = tm.machine_id AND t.log_time = tm.max_time
            ) tech ON t1.machine_id = tech.machine_id
            ORDER BY t1.machine_id ASC
        ");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($results);
    } elseif ($type === 'ram') {
        $stmt = $pdo->query("
            SELECT t1.machine_name, t1.total_mb, t1.used_mb, t1.free_mb, DATE_FORMAT(t1.log_time, '%d-%m-%Y %H:%i:%s') as log_time, tech.kiosk, tech.rfid
            FROM RAM t1
            INNER JOIN (
                SELECT machine_id, MAX(log_time) as max_time
                FROM RAM
                GROUP BY machine_id
            ) t2 ON t1.machine_id = t2.machine_id AND t1.log_time = t2.max_time
            LEFT JOIN (
                SELECT t.machine_id, t.kiosk, t.rfid
                FROM TECHNICAL.TECHNICAL t
                INNER JOIN (
                    SELECT machine_id, MAX(log_time) as max_time
                    FROM TECHNICAL.TECHNICAL
                    GROUP BY machine_id
                ) tm ON t.machine_id = tm.machine_id AND t.log_time = tm.max_time
            ) tech ON t1.machine_id = tech.machine_id
            ORDER BY t1.machine_id ASC
        ");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($results);
    } elseif ($type === 'hdd') {
        $stmt = $pdo->query("
            SELECT t1.machine_name, t1.total_mb, t1.used_mb, t1.free_mb, DATE_FORMAT(t1.log_time, '%d-%m-%Y %H:%i:%s') as log_time, tech.kiosk, tech.rfid
            FROM HDD t1
            INNER JOIN (
                SELECT machine_id, MAX(log_time) as max_time
                FROM HDD
                GROUP BY machine_id
            ) t2 ON t1.machine_id = t2.machine_id AND t1.log_time = t2.max_time
            LEFT JOIN (
                SELECT t.machine_id, t.kiosk, t.rfid
                FROM TECHNICAL.TECHNICAL t
                INNER JOIN (
                    SELECT machine_id, MAX(log_time) as max_time
                    FROM TECHNICAL.TECHNICAL
                    GROUP BY machine_id
                ) tm ON t.machine_id = tm.machine_id AND t.log_time = tm.max_time
            ) tech ON t1.machine_id = tech.machine_id
            ORDER BY t1.machine_id ASC
        ");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($results);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
