#!/bin/bash

# Принимаем данные от оркестратора
KIOSK_USER="$1"
KIOSK_IP="$2"
KIOSK_NAME="$3"

if [ -z "$KIOSK_USER" ] || [ -z "$KIOSK_IP" ] || [ -z "$KIOSK_NAME" ]; then
    echo "Ошибка: не переданы аргументы."
    exit 1
fi

TIMESTAMP=$(date '+%Y-%m-%d_%H:%M:%S')

if [ "$KIOSK_IP" == "OFFLINE" ]; then
    # Если оркестратор передал OFFLINE, пишем -1 для обозначения ошибки
    CPU_USAGE="-1"
else
    # Делаем запрос через SSH
    CPU_USAGE=$(ssh -n -q -o ConnectTimeout=5 "$KIOSK_USER@$KIOSK_IP" "CPU_IDLE=\$(top -bn1 | grep -i 'Cpu(s)' | sed 's/.*, *\([0-9.]*\)%* *id.*/\1/'); 
    awk -v idle=\$CPU_IDLE 'BEGIN {printf \"%.1f\", 100 - idle}'" 2>/dev/null)

    # Проверка, удалось ли получить данные по ssh
    if [ -z "$CPU_USAGE" ]; then
        CPU_USAGE="-1"
    fi
fi

# Записываем данные в базу MariaDB
DB_TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')

# Подключаемся к MariaDB и выполняем SQL запрос
mysql -u server -pserver -D CPU -e "
CREATE TABLE IF NOT EXISTS CPU (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_time DATETIME,
    machine_id INT,
    machine_name VARCHAR(50),
    cpu_usage DECIMAL(5,2)
);
INSERT INTO CPU (log_time, machine_id, machine_name, cpu_usage) VALUES ('$DB_TIMESTAMP', 
(SELECT machine_id FROM TERMINALS.TERMINALS WHERE machine_name='$KIOSK_NAME'), '$KIOSK_NAME', $CPU_USAGE);
"
