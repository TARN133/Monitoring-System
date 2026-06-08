<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Графики - Мониторинг сети</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=2.2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

    <div class="dashboard-container">
        <div class="header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1>Графики</h1>
                <p>Анализ метрик оборудования</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <button class="btn" style="background-color: rgba(139, 92, 246, 0.15); border-color: rgba(139, 92, 246, 0.4); color: #c4b5fd;" onclick="window.location.href='index.php'">Метрики</button>
                <button class="btn" style="background-color: rgba(248, 113, 113, 0.15); border-color: rgba(248, 113, 113, 0.4); color: #fca5a5;" onclick="window.location.href='logout.php'">Выйти</button>
            </div>
        </div>

        <div class="controls filters">
            <select id="machine-select" class="select-box" onchange="fetchCharts()">
                <option value="">Загрузка терминалов...</option>
            </select>
            <select id="timeframe-select" class="select-box" onchange="fetchCharts()">
                <option value="day">За сутки</option>
                <option value="week">За неделю</option>
                <option value="month">За месяц</option>
                <option value="6months">За 6 месяцев</option>
            </select>
        </div>

        <div id="error-box" class="error-msg" style="display: none;"></div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3>Загрузка CPU (%)</h3>
                <div class="chart-container">
                    <canvas id="cpuChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Использование RAM (MB)</h3>
                <div class="chart-container">
                    <canvas id="ramChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Использование Диска (GB)</h3>
                <div class="chart-container">
                    <canvas id="hddChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        let charts = {};

        // Общие настройки графиков под темную тему
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.font.family = 'Inter, sans-serif';

        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { color: '#e2e8f0' }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(148, 163, 184, 0.1)' },
                    ticks: { maxTicksLimit: 10 }
                },
                y: {
                    grid: { color: 'rgba(148, 163, 184, 0.1)' }
                }
            }
        };

        // Загружаем список терминалов при старте
        async function loadMachines() {
            try {
                const res = await fetch('api_machines.php');
                const data = await res.json();
                
                if (data.error) throw new Error(data.error);

                const select = document.getElementById('machine-select');
                select.innerHTML = '';
                
                if (data.length === 0) {
                    select.innerHTML = '<option value="">Нет данных</option>';
                    return;
                }

                data.forEach((m, idx) => {
                    const opt = document.createElement('option');
                    opt.value = m.machine_id;
                    opt.textContent = m.machine_name;
                    select.appendChild(opt);
                });

                // Загружаем графики для первой машины
                fetchCharts();
            } catch (err) {
                showError('Ошибка загрузки списка: ' + err.message);
            }
        }

        // Загрузка графиков
        async function fetchCharts() {
            const machineId = document.getElementById('machine-select').value;
            const timeframe = document.getElementById('timeframe-select').value;

            if (!machineId) return;

            hideError();

            try {
                const res = await fetch(`api_charts.php?machine_id=${machineId}&timeframe=${timeframe}`);
                const data = await res.json();

                if (data.error) throw new Error(data.error);

                renderChart('cpuChart', data.cpu, 'CPU Load (%)', 'avg_cpu', '#8b5cf6', 'rgba(139, 92, 246, 0.2)');
                
                renderMultiChart('ramChart', data.ram, 
                    { label: 'Used RAM (MB)', key: 'avg_used', color: '#f59e0b', bg: 'rgba(245, 158, 11, 0.2)' },
                    { label: 'Total RAM (MB)', key: 'avg_total', color: '#3b82f6', bg: 'rgba(59, 130, 246, 0.1)' }
                );

                renderMultiChart('hddChart', data.hdd, 
                    { label: 'Used HDD (GB)', key: 'avg_used_gb', color: '#10b981', bg: 'rgba(16, 185, 129, 0.2)' },
                    { label: 'Total HDD (GB)', key: 'avg_total_gb', color: '#3b82f6', bg: 'rgba(59, 130, 246, 0.1)' }
                );

            } catch (err) {
                showError('Ошибка загрузки данных: ' + err.message);
            }
        }

        // Отрисовка одинарного графика (для CPU)
        function renderChart(canvasId, dataset, label, key, borderColor, bgColor) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            
            const labels = dataset.map(d => d.time_label);
            const values = dataset.map(d => d[key]);

            if (charts[canvasId]) charts[canvasId].destroy();

            charts[canvasId] = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: label,
                        data: values,
                        borderColor: borderColor,
                        backgroundColor: bgColor,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2
                    }]
                },
                options: commonOptions
            });
        }

        // Отрисовка двойного графика (для RAM и HDD)
        function renderMultiChart(canvasId, dataset, d1, d2) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            
            const labels = dataset.map(d => d.time_label);
            
            if (charts[canvasId]) charts[canvasId].destroy();

            charts[canvasId] = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: d1.label,
                            data: dataset.map(d => d[d1.key]),
                            borderColor: d1.color,
                            backgroundColor: d1.bg,
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 2
                        },
                        {
                            label: d2.label,
                            data: dataset.map(d => d[d2.key]),
                            borderColor: d2.color,
                            backgroundColor: d2.bg,
                            borderWidth: 2,
                            borderDash: [5, 5],
                            fill: false,
                            tension: 0.3,
                            pointRadius: 0
                        }
                    ]
                },
                options: commonOptions
            });
        }

        function showError(msg) {
            const box = document.getElementById('error-box');
            box.innerText = msg;
            box.style.display = 'block';
        }

        function hideError() {
            document.getElementById('error-box').style.display = 'none';
        }

        // Запуск
        loadMachines();
    </script>
</body>
</html>
