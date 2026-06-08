#!/bin/bash
SECRET=9yg34hq9ruydfu7rrhh7af

export DISPLAY=:0.0
xinput set-prop "Elo TouchSystems, Inc. Elo TouchSystems 2700 IntelliTouch(r) USB Touchmonitor Interface" --type=float "Coordinate Transformation Matrix" -1 0 1 0 -1 1 0 0 1

date >> /home/kiosk/restarttimelog

stty -F /dev/ttyUSB0 ispeed 9600 cs8 ixon

# Переменная для анти-спама
LAST_CARD=""

while true; do
    read -n 14 -t 1 LINE < /dev/ttyUSB0
    CARDSHORT=$(echo $LINE | cut -b9-)
    
    if [[ "$CARDSHORT" != "" ]]; then
        URL=https://k.psu.ru/infoterminal/infoterminal/card/$CARDSHORT
        
        #защита от повторного срабатывания
        if [[ "$CARDSHORT" != "$LAST_CARD" ]]; then
            LAST_CARD=$CARDSHORT
            
            # --- Отправка данных на ваш сервер (в фоне) ---
            # Замените IP_ВАШЕГО_СЕРВЕРА на реальный IP адрес!
            curl -s "http://10.10.48.14/api_rfid.php?machine_name=$HOSTNAME&card=$CARDSHORT" &
            # --------------------------------------------------------
        fi
        
        KIOSKURL="http://127.0.0.1:8080/setUrl?key=$SECRET&url=$URL"
        wget -qO /dev/null "$KIOSKURL"
    fi
    
    # Если за 1 секунду ничего не прочитали, сбрасываем LAST_CARD, 
    # чтобы ту же карту можно было приложить снова через пару секунд
    if [[ -z "$LINE" ]]; then
        LAST_CARD=""
    fi
done