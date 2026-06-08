<?php
// api_rfid.php
header('Content-Type: application/json');

// Получаем данные от терминала (через GET запрос от скрипта)
$machine_name = trim($_GET['machine_name'] ?? '');
$card_number = trim($_GET['card'] ?? '');

if (empty($machine_name) || empty($card_number)) {
    http_response_code(400);
    echo json_encode(['error' => 'Параметры machine_name и card обязательны']);
    exit;
}

$host = 'localhost';
$user = 'server';
$pass = 'server';

try {
    // Подключаемся к MySQL
    $pdo = new PDO("mysql:host=$host;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Получаем уникальный machine_id этого терминала из базы TERMINALS
    $stmtId = $pdo->prepare("SELECT machine_id FROM TERMINALS.TERMINALS WHERE machine_name = ?");
    $stmtId->execute([$machine_name]);
    $machine_id = $stmtId->fetchColumn();

    if ($machine_id === false) {
        $machine_id = 0; // Если вдруг терминала еще нет в базе
    }

    // 2. Форматируем время и дату строго по вашему ТЗ
    $log_time = date('H:i:s'); // Часы:Минуты:Секунды
    $log_date = date('d-m');   // День-Месяц

    // 3. Записываем в базу данных RFID.RFID
    $stmt = $pdo->prepare("INSERT INTO RFID.RFID (log_time, log_date, machine_id, machine_name, card_number) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$log_time, $log_date, $machine_id, $machine_name, $card_number]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
