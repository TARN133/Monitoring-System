<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION['user'] === 'admin');
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сервер для мониторинга сети</title>
    <!-- Подключаем шрифт Inter и стили -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=2.2">
</head>

<body>

    <div class="dashboard-container">
        <div class="header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1>Аналитика</h1>
                <p>Мониторинг серверов в реальном времени</p>
            </div>
            <div>
                <button class="btn" style="background-color: rgba(248, 113, 113, 0.15); border-color: rgba(248, 113, 113, 0.4); color: #fca5a5;" onclick="window.location.href='logout.php'">Выйти</button>
            </div>
        </div>

        <div class="controls">
            <button class="btn active" id="btn-cpu" onclick="switchTab('cpu')">CPU</button>
            <button class="btn" id="btn-ram" onclick="switchTab('ram')">RAM</button>
            <button class="btn" id="btn-hdd" onclick="switchTab('hdd')">HDD</button>
            <div style="margin-left: auto; display: flex; gap: 10px;">
                <?php if ($isAdmin): ?>
                    <button class="btn" style="background-color: rgba(139, 92, 246, 0.15); border-color: rgba(139, 92, 246, 0.4); color: #c4b5fd;" onclick="openAddModal()">Добавить терминал</button>
                <?php endif; ?>
                <button class="btn" style="background-color: rgba(139, 92, 246, 0.15); border-color: rgba(139, 92, 246, 0.4); color: #c4b5fd;" onclick="window.location.href='charts.php'">Графики</button>
            </div>
        </div>

        <div id="error-box" class="error-msg"></div>

        <div class="table-container">
            <table id="data-table">
                <thead id="table-head">
                    <!-- Заголовки таблицы генерируются JS -->
                </thead>
                <tbody id="table-body">
                    <!-- Строки таблицы генерируются JS -->
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($isAdmin): ?>
    <!-- Модальное окно добавления терминала -->
    <div id="add-modal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <h2 style="margin-top: 0;">Добавить новый терминал</h2>
            <div id="modal-error" class="error-msg" style="display: none; margin-bottom: 15px;"></div>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label>ID терминала</label>
                <input type="number" id="add-id" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>Имя пользователя SSH</label>
                <input type="text" id="add-user" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>IP-адрес</label>
                <input type="text" id="add-ip" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;">
            </div>
            <div class="form-group" style="margin-bottom: 25px;">
                <label>Имя терминала</label>
                <input type="text" id="add-name" class="select-box" style="width: 100%; box-sizing: border-box; margin-top: 5px;">
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button class="btn" onclick="closeAddModal()">Отмена</button>
                <button class="btn" style="background-color: rgba(16, 185, 129, 0.2); border-color: #10b981; color: #10b981;" onclick="submitNewTerminal()">Сохранить</button>
            </div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('add-modal').style.display = 'flex';
            document.getElementById('modal-error').style.display = 'none';
        }

        function closeAddModal() {
            document.getElementById('add-modal').style.display = 'none';
            document.getElementById('add-id').value = '';
            document.getElementById('add-user').value = '';
            document.getElementById('add-ip').value = '';
            document.getElementById('add-name').value = '';
        }

        async function submitNewTerminal() {
            const id = document.getElementById('add-id').value;
            const user = document.getElementById('add-user').value;
            const ip = document.getElementById('add-ip').value;
            const name = document.getElementById('add-name').value;

            if (!id || !user || !ip || !name) {
                const errBox = document.getElementById('modal-error');
                errBox.innerText = 'Пожалуйста, заполните все поля.';
                errBox.style.display = 'block';
                return;
            }

            const formData = new FormData();
            formData.append('machine_id', id);
            formData.append('ssh_user', user);
            formData.append('ip_address', ip);
            formData.append('machine_name', name);

            try {
                const res = await fetch('api_add_terminal.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.error) {
                    const errBox = document.getElementById('modal-error');
                    errBox.innerText = data.error;
                    errBox.style.display = 'block';
                } else if (data.success) {
                    closeAddModal();
                    alert('Терминал успешно добавлен!');
                    fetchData(); // Перерисовываем таблицу
                }
            } catch (err) {
                const errBox = document.getElementById('modal-error');
                errBox.innerText = 'Ошибка сети при добавлении.';
                errBox.style.display = 'block';
            }
        }
    </script>
    <?php endif; ?>

    <script>
        let currentTab = 'cpu';

        // Функция переключения вкладок
        function switchTab(tab) {
            currentTab = tab;

            // Переключаем стили кнопок
            document.getElementById('btn-cpu').classList.remove('active');
            document.getElementById('btn-ram').classList.remove('active');
            document.getElementById('btn-hdd').classList.remove('active');
            document.getElementById('btn-' + tab).classList.add('active');

            // Сразу запрашиваем новые данные
            fetchData();
        }

        // Функция отрисовки полоски загрузки
        function renderUsageBar(percentage, isError = false) {
            if (isError) {
                return `
                <div class="usage-bar-bg">
                    <div class="usage-bar-error"></div>
                </div>
                `;
            }

            let color = '#34d399'; // Зеленый для нормы
            if (percentage > 60) color = '#fbbf24'; // Желтый для предупреждения
            if (percentage > 90) color = '#f87171'; // Красный для критического уровня

            return `
            <div class="usage-bar-bg">
                <div class="usage-bar-fill" style="width: ${percentage}%; background: ${color}; box-shadow: 0 0 10px ${color}80;"></div>
            </div>
        `;
        }

        function getBadgeHtml(kiosk, rfid) {
            kiosk = parseInt(kiosk);
            rfid = parseInt(rfid);
            if (isNaN(kiosk) || isNaN(rfid)) return '<span class="status-badge" style="background: rgba(148, 163, 184, 0.2); color: #94a3b8;">N/A</span>';
            if (kiosk === 1 && rfid === 1) return '<span class="status-badge badge-ok">OK</span>';
            if (kiosk === 0 && rfid === 1) return '<span class="status-badge badge-error">Kiosk</span>';
            if (kiosk === 1 && rfid === 0) return '<span class="status-badge badge-error">RFID</span>';
            return '<span class="status-badge badge-error">Kiosk/RFID</span>';
        }

        // Функция получения данных из PHP (AJAX)
        function fetchData() {
            document.getElementById('error-box').style.display = 'none';

            fetch('api.php?type=' + currentTab)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showError(data.error);
                        return;
                    }
                    renderTable(data, currentTab);
                })
                .catch(error => {
                    showError('Ошибка связи с сервером. Файл api.php недоступен.');
                    console.error(error);
                });
        }

        // Функция отрисовки таблицы
        function renderTable(data, type) {
            const thead = document.getElementById('table-head');
            const tbody = document.getElementById('table-body');

            thead.innerHTML = '';
            tbody.innerHTML = '';

            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 40px; color: var(--text-muted);">Данные в базе пока отсутствуют</td></tr>';
                return;
            }

            if (type === 'cpu') {
                thead.innerHTML = `
                <tr>
                    <th style="width: 20%">Имя Машины</th>
                    <th style="width: 15%">Kiosk/RFID</th>
                    <th style="width: 45%">Использование CPU</th>
                    <th style="width: 20%">Последнее Обновление</th>
                </tr>
            `;

                data.forEach(row => {
                    // Теперь данные по CPU - это число, а -1 значит ошибку или оффлайн
                    let cpuUsage = parseFloat(row.cpu_usage);
                    let isError = (cpuUsage < 0 || isNaN(cpuUsage));
                    let percentage = isError ? 0 : cpuUsage;
                    
                    let displayInfo = isError ? '<span style="color: #f87171; font-weight:600;">Загрузка: Ошибка</span>' : `<span style="font-weight:600">Загрузка: ${percentage}%</span>`;

                    tbody.innerHTML += `
                    <tr>
                        <td class="text-highlight">${row.machine_name}</td>
                        <td>${getBadgeHtml(row.kiosk, row.rfid)}</td>
                        <td>
                            ${displayInfo}
                            ${renderUsageBar(percentage, isError)}
                        </td>
                        <td style="color: var(--text-muted); font-size: 0.9rem;">${row.log_time}</td>
                    </tr>
                `;
                });
            } else if (type === 'ram') {
                thead.innerHTML = `
                <tr>
                    <th style="width: 20%">Имя Машины</th>
                    <th style="width: 15%">Kiosk/RFID</th>
                    <th style="width: 45%">Использование RAM</th>
                    <th style="width: 20%">Последнее Обновление</th>
                </tr>
            `;

                data.forEach(row => {
                    let total = parseInt(row.total_mb);
                    let used = parseInt(row.used_mb);
                    let free = parseInt(row.free_mb);
                    let percentage = (total > 0) ? Math.round((used / total) * 100) : 0;

                    let isError = (total === 0);
                    let displayInfo = isError ? `
                        <div style="display: flex; justify-content: space-between; font-weight:600; color: #f87171;">
                            <span>Занято: Ошибка</span>
                            <span>Всего: Ошибка</span>
                        </div>
                    ` : `
                        <div style="display: flex; justify-content: space-between; font-weight:600">
                            <span>Занято: ${used} MB</span>
                            <span style="color: var(--text-muted)">Всего: ${total} MB</span>
                        </div>
                    `;

                    tbody.innerHTML += `
                    <tr>
                        <td class="text-highlight">${row.machine_name}</td>
                        <td>${getBadgeHtml(row.kiosk, row.rfid)}</td>
                        <td>
                            ${displayInfo}
                            ${renderUsageBar(percentage, isError)}
                        </td>
                        <td style="color: var(--text-muted); font-size: 0.9rem;">${row.log_time}</td>
                    </tr>
                `;
                });
            } else if (type === 'hdd') {
                thead.innerHTML = `
                <tr>
                    <th style="width: 20%">Имя Машины</th>
                    <th style="width: 15%">Kiosk/RFID</th>
                    <th style="width: 45%">Использование Диска</th>
                    <th style="width: 20%">Последнее Обновление</th>
                </tr>
            `;

                data.forEach(row => {
                    let total = parseInt(row.total_mb);
                    let used = parseInt(row.used_mb);
                    let free = parseInt(row.free_mb);
                    let percentage = (total > 0) ? Math.round((used / total) * 100) : 0;

                    let isError = (total === 0);
                    let totalGB = (total / 1024).toFixed(1);
                    let usedGB = (used / 1024).toFixed(1);
                    let freeGB = (free / 1024).toFixed(1);

                    let displayInfo = isError ? `
                        <div style="display: flex; justify-content: space-between; font-weight:600; color: #f87171;">
                            <span>Занято: Ошибка</span>
                            <span>Всего: Ошибка</span>
                        </div>
                    ` : `
                        <div style="display: flex; justify-content: space-between; font-weight:600">
                            <span>Занято: ${usedGB} GB</span>
                            <span style="color: var(--text-muted)">Всего: ${totalGB} GB</span>
                        </div>
                    `;

                    tbody.innerHTML += `
                    <tr>
                        <td class="text-highlight">${row.machine_name}</td>
                        <td>${getBadgeHtml(row.kiosk, row.rfid)}</td>
                        <td>
                            ${displayInfo}
                            ${renderUsageBar(percentage, isError)}
                        </td>
                        <td style="color: var(--text-muted); font-size: 0.9rem;">${row.log_time}</td>
                    </tr>
                `;
                });
            }
        }

        // Вывод ошибок на экран
        function showError(msg) {
            const errBox = document.getElementById('error-box');
            errBox.innerText = msg;
            errBox.style.display = 'block';
        }

        // Первый запрос при загрузке страницы
        fetchData();

        // Авто-обновление данных каждые 5 секунд
        setInterval(fetchData, 5000);

    </script>

</body>

</html>