#!/bin/bash

echo "Перезапуск службы MariaDB..."
sudo systemctl restart mariadb

# Проверяем статус после перезапуска
if systemctl is-active --quiet mariadb; then
    echo "Успешно! MariaDB работает."
else
    echo "Внимание! Произошла ошибка при запуске MariaDB."
    # Выводим последние ошибки для диагностики
    sudo journalctl -u mariadb --no-pager | tail -n 10
fi
