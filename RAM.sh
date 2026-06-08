#!/bin/bash

# Принимаем данные от оркестратора
KIOSK_USER="$1"
KIOSK_IP="$2"
KIOSK_NAME="$3"

if [ -z "$KIOSK_USER" ] || [ -z "$KIOSK_IP" ] || [ -z "$KIOSK_NAME" ]; then
    echo "Ошибка: не переданы имя пользователя, IP адрес или имя машины."
    exit 1
fi

if [ "$KIOSK_IP" == "OFFLINE" ]; then
    # Если оркестратор передал OFFLINE, сразу пишем нули
    RAM_TOTAL=0
    RAM_USED=0
    RAM_FREE=0
else
    # Делаем запрос через SSH и получаем ровно три числа: Всего, Занято, Свободно (в мегабайтах)
    RAW_RAM_DATA=$(ssh -n -o ConnectTimeout=5 "$KIOSK_USER@$KIOSK_IP" "free -m | awk 'NR==2{print \$2, \$3, \$4}'" 2>/dev/null)

    # Проверка, удалось ли получить данные по ssh
    if [ -z "$RAW_RAM_DATA" ]; then
        # Если машина выключена, пишем нули
        RAM_TOTAL=0
        RAM_USED=0
        RAM_FREE=0
    else
        # Разбиваем полученную строку на три отдельные переменные
        read RAM_TOTAL RAM_USED RAM_FREE <<< "$RAW_RAM_DATA"
    fi
fi

# Записываем данные в базу MariaDB
DB_TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')

# Подключаемся к MariaDB и выполняем SQL запрос
mysql -u server -pserver -D RAM -e "
CREATE TABLE IF NOT EXISTS RAM (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_time DATETIME,
    machine_id INT,
    machine_name VARCHAR(50),
    total_mb INT,
    used_mb INT,
    free_mb INT
);
INSERT INTO RAM (log_time, machine_id, machine_name, total_mb, used_mb, free_mb) VALUES ('$DB_TIMESTAMP', (SELECT machine_id FROM TERMINALS.TERMINALS WHERE machine_name='$KIOSK_NAME'), '$KIOSK_NAME', $RAM_TOTAL, $RAM_USED, $RAM_FREE);
"
