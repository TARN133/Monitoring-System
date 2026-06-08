#!/bin/bash

# Переходим в директорию, где лежит этот скрипт
cd "$(dirname "$0")" || exit

# Получаем список терминалов напрямую из базы данных Mariadb
mysql -u server -pserver -D TERMINALS -N -B -e "SELECT login_ssh, ip_addr, machine_name FROM TERMINALS;" | \
while IFS=$'\t' read -r RAW_USER RAW_IP RAW_NAME; do
    # Очищаем переменные от любых пробелов, табов и windows символов \r\n
    USERNAME=$(echo "$RAW_USER" | tr -d '\r\n\t ')
    IP_ADDRESS=$(echo "$RAW_IP" | tr -d '\r\n\t ')
    MACHINE_NAME=$(echo "$RAW_NAME" | tr -d '\r\n\t ')

    # Проверяем, что все важные переменные не пустые
    if [ -z "$USERNAME" ] || [ -z "$IP_ADDRESS" ] || [ -z "$MACHINE_NAME" ]; then
        continue
    fi

    # Проверяем доступность машины. Выполняем команду 'true'
    if ssh -n -o ConnectTimeout=5 "$USERNAME@$IP_ADDRESS" "true" < /dev/null > /dev/null 2>&1; then
        
        # --- Проверка процессов KioskBrowser и RFID ---
        # Проверяем киоск браузер (игнорируем регистр)
        KIOSK_BROWSER_UP=$(ssh -n -q -o ConnectTimeout=5 "$USERNAME@$IP_ADDRESS" "ps -eF | grep -i '/opt/kioskbrowser/kioskbrowser' | grep -v grep")
        
        KIOSK_STATUS=1
        if [ -z "$KIOSK_BROWSER_UP" ]; then
            KIOSK_STATUS=0
            TIMESTAMP=$(date '+%Y-%m-%d_%H:%M:%S')
            DIR="$(cd "$(dirname "$0")" && pwd)"
            echo "[$TIMESTAMP] [$MACHINE_NAME] Процесс KioskBrowser не запущен." >> "$DIR/ERROR.txt"
            ./send_mail.sh "$MACHINE_NAME" "Процесс KioskBrowser не запущен."
        fi
        
        # Проверяем скрипт логирования/Touch/RFID
        KIOSK_START_UP=$(ssh -n -q -o ConnectTimeout=5 "$USERNAME@$IP_ADDRESS" "ps -eF | grep -i '/opt/kioskbrowserstart' | grep -v grep")
        
        RFID_STATUS=1
        if [ -z "$KIOSK_START_UP" ]; then
            RFID_STATUS=0
            TIMESTAMP=$(date '+%Y-%m-%d_%H:%M:%S')
            DIR="$(cd "$(dirname "$0")" && pwd)"
            echo "[$TIMESTAMP] [$MACHINE_NAME] Процесс KioskBrowserStart (RFID/Touch) не запущен." >> "$DIR/ERROR.txt"
            ./send_mail.sh "$MACHINE_NAME" "Процесс KioskBrowserStart (RFID/Touch) не запущен."
        fi
        # ----------------------------------------------
        
        # Записываем статусы в БД TECHNICAL
        DB_TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')
        mysql -u server -pserver -D TECHNICAL -e "
CREATE TABLE IF NOT EXISTS TECHNICAL (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_time DATETIME,
    machine_id INT,
    machine_name VARCHAR(50),
    kiosk INT,
    rfid INT
);
INSERT INTO TECHNICAL (log_time, machine_id, machine_name, kiosk, rfid) VALUES ('$DB_TIMESTAMP', 
(SELECT machine_id FROM TERMINALS.TERMINALS WHERE machine_name='$MACHINE_NAME'), '$MACHINE_NAME', $KIOSK_STATUS, $RFID_STATUS);
"

        # Машина доступна, собираем метрики, передавая 3 аргумента
        ./RAM.sh "$USERNAME" "$IP_ADDRESS" "$MACHINE_NAME"
        ./CPU.sh "$USERNAME" "$IP_ADDRESS" "$MACHINE_NAME"
        ./HDD.sh "$USERNAME" "$IP_ADDRESS" "$MACHINE_NAME"
    else
        TIMESTAMP=$(date '+%Y-%m-%d_%H:%M:%S')
        DIR="$(cd "$(dirname "$0")" && pwd)"
        
        # Логируем ошибку о выключении конкретной машины
        echo "[$TIMESTAMP] [$MACHINE_NAME] Машина выключена (недоступна по SSH: $IP_ADDRESS)." >> "$DIR/ERROR.txt"
        
        # Отправляем письмо с указанием причины
        ./send_mail.sh "$MACHINE_NAME" "Узел полностью недоступен по сети (SSH не отвечает)."
        
        # Вызываем скрипты-сборщики с флагом OFFLINE вместо IP-адреса,
        # чтобы они принудительно записали нули в базу данных для этой машины.
        ./RAM.sh "$USERNAME" "OFFLINE" "$MACHINE_NAME"
        ./CPU.sh "$USERNAME" "OFFLINE" "$MACHINE_NAME"
        ./HDD.sh "$USERNAME" "OFFLINE" "$MACHINE_NAME"

        # Записываем оффлайн статусы в БД TECHNICAL
        DB_TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')
        mysql -u server -pserver -D TECHNICAL -e "
CREATE TABLE IF NOT EXISTS TECHNICAL (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_time DATETIME,
    machine_id INT,
    machine_name VARCHAR(50),
    kiosk INT,
    rfid INT
);
INSERT INTO TECHNICAL (log_time, machine_id, machine_name, kiosk, rfid) VALUES ('$DB_TIMESTAMP', (SELECT machine_id FROM TERMINALS.TERMINALS WHERE machine_name='$MACHINE_NAME'), '$MACHINE_NAME', 0, 0);
"
    fi
done
