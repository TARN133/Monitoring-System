#!/bin/bash

# Настройки SMTP-сервера и почтового аккаунта
SMTP_SERVER="smtps://smtp.mail.ru:465" 
SENDER_EMAIL="vladislav.lieshukov@mail.ru"         # От кого (ваша почта)
SENDER_PASSWORD="QLhx7th6DwGFr72tqqbp" # Пароль от почты (или спец. пароль для приложений)
RECEIVER_EMAIL="diplom.devops@mail.ru"        # Кому (почта получателя)

# Принимаем имя упавшей машины и причину от оркестратора
FAILED_MACHINE="$1"
REASON="$2"

# Если имя не передано (скрипт запустили руками), ставим заглушку
if [ -z "$FAILED_MACHINE" ]; then
    FAILED_MACHINE="Неизвестный сервер"
fi

# Если причина не передана, ставим дефолтную
if [ -z "$REASON" ]; then
    REASON="Узел полностью недоступен по сети (SSH не отвечает)."
fi

# Данные письма
SUBJECT="Авария! Сбой машины $FAILED_MACHINE"
BODY="Привет!\n\nМониторинг зафиксировал проблему на узле: $FAILED_MACHINE.\nПричина: $REASON\n\nПожалуйста, проверьте состояние виртуальной машины!"

# Создаем временный файл для формирования правильной структуры письма
TEMP_FILE=$(mktemp)

# Записываем заголовки (Кому, От кого, Тема письма, Кодировка UTF-8)
echo "To: $RECEIVER_EMAIL" > "$TEMP_FILE"
echo "From: $SENDER_EMAIL" >> "$TEMP_FILE"
echo "Subject: $SUBJECT" >> "$TEMP_FILE"
echo "Content-Type: text/plain; charset=utf-8" >> "$TEMP_FILE"
echo "" >> "$TEMP_FILE" # Пустая строка строго обязательна (отделяет заголовки от текста)

# Записываем сам текст письма (-e позволяет использовать символы переноса строки \n)
echo -e "$BODY" >> "$TEMP_FILE"

# Непосредственно отправка письма с помощью стандартной утилиты curl
curl --url "$SMTP_SERVER" \
     --ssl-reqd \
     --mail-from "$SENDER_EMAIL" \
     --mail-rcpt "$RECEIVER_EMAIL" \
     --user "$SENDER_EMAIL:$SENDER_PASSWORD" \
     --upload-file "$TEMP_FILE"

# Удаляем временный файл за собой
rm -f "$TEMP_FILE"
