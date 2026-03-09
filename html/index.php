<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;
use JWT\Authenticate;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if (!$auth->validateJWT()) {
    header('Location: login.php');
    exit;
}

$pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

$q = "SELECT starttime, stoptime, startbat, stopbat, mileage, chargeloc, chargetype FROM sessions";
$stmt = $pdb->prepare($q);
$stmt->execute();
$charges = $stmt->fetchAll(\PDO::FETCH_ASSOC);

/* Get vehicles for this user */
$q = "SELECT vehicleid, make, model, isdefault FROM vehicles WHERE user = :user AND enabled = '1'";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername()]);
$vehicles = $stmt->fetchAll(\PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EV Tracker .: Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/../src/Templates/navbar.inc.php'; ?>

    <div class="dashboard-container">
        <div class="vehicle-selector">
            <label for="vehicleSelect">Select Vehicle:</label>
            <select id="vehicleSelect">
                <option value="">No vehicles available</option>
            </select>
            <div class="vehicle-info" id="vehicleInfo"></div>
        </div>

        <div class="metrics-row">
            <div class="metric-tile">
                <div class="metric-label">Avg Miles/kWh</div>
                <div id="avgMilesKWh" class="metric-value">4.2</div>
                <div class="metric-unit">mi/kWh</div>
            </div>
            <div class="metric-tile">
                <div class="metric-label">Avg kWh Used</div>
                <div id="avgKWhUsed" class="metric-value">18.5</div>
                <div class="metric-unit">kWh</div>
            </div>
            <div class="metric-tile">
                <div class="metric-label">Avg Battery Use</div>
                <div id="avgBatUse" class="metric-value">9.3</div>
                <div class="metric-unit">kWh</div>
            </div>
            <div class="metric-tile">
                <div class="metric-label">Avg Miles</div>
                <div id="avgMiles" class="metric-value">243.7</div>
                <div class="metric-unit">miles</div>
            </div>
            <div class="metric-tile">
                <div class="metric-label">Avg Charge Time</div>
                <div id="avgChargeTime" class="metric-value">2.1</div>
                <div class="metric-unit">minutes</div>
            </div>
        </div>

        <div class="charts-section">
            <div class="chart-container">
                <div class="chart-title">Charge Time & Charge Rate by Date</div>
                <div class="chart-wrapper">
                    <canvas id="chargeTimeRateChart"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <div class="chart-title">Battery Usage (kWh) & Miles/kWh</div>
                <div class="chart-wrapper">
                    <canvas id="batteryUsageChart"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <div class="chart-title">Cost ($) & Miles Driven</div>
                <div class="chart-wrapper">
                    <canvas id="costMilesChart"></canvas>
                </div>
            </div>
<!--
            <div class="chart-container">
                <div class="chart-title">Cost Per Charge by Date</div>
                <div class="chart-wrapper">
                    <canvas id="costPerChargeChart"></canvas>
                </div>
            </div>
        </div>
-->
    </div>

    <script src="/js/site.js"></script>

    <script>
        // Chart.js configuration for dark theme
        const chartConfig = {
            backgroundColor: 'rgba(0, 0, 0, 0)',
            borderColor: '#6c757d',
            textColor: '#adb5bd',
            gridColor: '#495057'
        };

        Chart.defaults.color = chartConfig.textColor;
        Chart.defaults.borderColor = chartConfig.borderColor;

        // Sample data by date
        const dates = ['2026-02-27', '2026-02-28', '2026-03-01', '2026-03-02', '2026-03-03', '2026-03-04', '2026-03-05'];

        // Chart 1: Charge Time & Charge Rate
        const ctx1 = document.getElementById('chargeTimeRateChart').getContext('2d');
        const chart1 = new Chart(ctx1, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Charge Time (mins)',
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        data: [2.5, 1.8, 2.1, 2.8, 1.5, 2.3, 2.0],
                        yAxisID: 'y',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#007bff'
                    }
                    ,
                    {
                        label: 'Charge Use (kWh)',
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        data: [8.2, 9.1, 9.3, 8.5, 9.8, 8.9, 9.4],
                        yAxisID: 'y1',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#28a745'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: { color: chartConfig.textColor }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { color: chartConfig.textColor }
                    },
                    x: {
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    }
                }
            }
        });

        // Chart 2: Charge kWh & Miles Between Charge
        const ctx2 = document.getElementById('batteryUsageChart').getContext('2d');
        const chart2 = new Chart(ctx2, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Battery Usage (kWh)',
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        data: [20.5, 16.4, 19.5, 23.8, 14.7, 20.4, 18.8],
                        yAxisID: 'y',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#ffc107'
                    },
                    {
                        label: 'Mile/kWh',
                        borderColor: '#17a2b8',
                        backgroundColor: 'rgba(23, 162, 184, 0.1)',
                        data: [245, 198, 234, 287, 156, 268, 215],
                        yAxisID: 'y1',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#17a2b8'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: { color: chartConfig.textColor }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { color: chartConfig.textColor }
                    },
                    x: {
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    }
                }
            }
        });

        // Chart 3: Battery Usage & Miles/kWh
        const ctx3 = document.getElementById('costMilesChart').getContext('2d');
        const chart3 = new Chart(ctx3, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Cost ($)',
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        data: [85, 78, 82, 87, 72, 84, 79],
                        yAxisID: 'y',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#dc3545'
                    },
                    {
                        label: 'Miles',
                        borderColor: '#6f42c1',
                        backgroundColor: 'rgba(111, 66, 193, 0.1)',
                        data: [4.1, 3.9, 4.3, 3.8, 4.5, 4.0, 4.2],
                        yAxisID: 'y1',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#6f42c1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: { color: chartConfig.textColor }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { color: chartConfig.textColor }
                    },
                    x: {
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    }
                }
            }
        });
/*
        // Chart 4: Cost Per Charge
        const ctx4 = document.getElementById('costPerChargeChart').getContext('2d');
        const chart4 = new Chart(ctx4, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Cost Per Charge ($)',
                        borderColor: '#20c997',
                        backgroundColor: 'rgba(32, 201, 151, 0.1)',
                        data: [4.92, 3.95, 4.71, 5.74, 3.53, 4.90, 4.52],
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5,
                        pointBackgroundColor: '#20c997'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: { color: chartConfig.textColor }
                    }
                },
                scales: {
                    y: {
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    },
                    x: {
                        grid: { color: chartConfig.gridColor },
                        ticks: { color: chartConfig.textColor }
                    }
                }
            }
        });
        */
    </script>

    <script>
        function getDataByVehicle() {
            const vehicleId = document.getElementById('vehicleSelect').value;

            chart1.data.labels = [];
            chart1.data.datasets[0].data = [];
            chart1.data.datasets[1].data = [];
            chart1.update();

            chart2.data.labels = [];
            chart2.data.datasets[0].data = [];
            chart2.data.datasets[1].data = [];
            chart2.update();

            chart3.data.labels = [];
            chart3.data.datasets[0].data = [];
            chart3.data.datasets[1].data = [];
            chart3.update();

            if (!vehicleId) {
                return;
            }

            // Make an AJAX request to fetch data for the selected vehicle
            const xhr = new XMLHttpRequest();
            //console.log(`Fetching data for vehicle ID: ${vehicleId}`);
            xhr.open('GET', `/api/sessions.php?vehicleid=${vehicleId}`);

            xhr.onload = function() {
                if (xhr.status === 200) {
                    const data = JSON.parse(xhr.responseText);

                    let avgmileskwh = [];
                    let avgkwhused = [];
                    let avgbatuse = [];
                    let avgmiles = [];
                    let avgchargetime = [];
                    
                    data.forEach(session => {
                        const starttime = new Date(session.starttime);
                        const stoptime = new Date(session.stoptime);
                        const chargeTime  = calculateDuration(session.starttime, session.stoptime);
                        avgchargetime.push(chargeTime);
                        const powerUse = calculatePowerUse(parseFloat(session.startbat), parseFloat(session.stopbat), parseFloat(session.batcap), parseFloat(session.chargeloss));
                        avgkwhused.push(powerUse);
                        const batUse = calculateBatteryUse(parseFloat(session.startbat), parseFloat(session.lastbat), parseFloat(session.batcap));
                        avgbatuse.push(batUse);
                        const milesPerKwh = calculateMilesPerKwh(parseFloat(session.mileage), parseFloat(session.startmileage), batUse);
                        avgmileskwh.push(milesPerKwh);
                        avgmiles.push(session.mileage - session.startmileage);

                        const cost = calculateCost(powerUse, session.costkwh, session.chargeloc);

                        chart1.data.labels.push(starttime.toLocaleDateString('en-US', { month: 'numeric', day: 'numeric' }) + ' ' + starttime.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }));
                        chart1.data.datasets[0].data.push(chargeTime);
                        chart1.data.datasets[1].data.push(powerUse);

                        chart2.data.labels.push(starttime.toLocaleDateString('en-US', { month: 'numeric', day: 'numeric' }) + ' ' + starttime.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }));
                        chart2.data.datasets[0].data.push(batUse);
                        chart2.data.datasets[1].data.push(milesPerKwh);

                        chart3.data.labels.push(starttime.toLocaleDateString('en-US', { month: 'numeric', day: 'numeric' }) + ' ' + starttime.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }));
                        chart3.data.datasets[0].data.push(cost);
                        chart3.data.datasets[1].data.push(session.mileage - session.startmileage);
                    });

                    document.getElementById('avgMilesKWh').textContent = (avgmileskwh.reduce((a, b) => a + b, 0) / avgmileskwh.length).toFixed(1);
                    document.getElementById('avgKWhUsed').textContent = (avgkwhused.reduce((a, b) => a + b, 0) / avgkwhused.length).toFixed(1);
                    document.getElementById('avgBatUse').textContent = (avgbatuse.reduce((a, b) => a + b, 0) / avgbatuse.length).toFixed(1);
                    document.getElementById('avgMiles').textContent = (avgmiles.reduce((a, b) => a + b, 0) / avgmiles.length).toFixed(1);
                    document.getElementById('avgChargeTime').textContent = (avgchargetime.reduce((a, b) => a + b, 0) / avgchargetime.length).toFixed(1);
                    
                    chart1.update();
                    chart2.update();
                    chart3.update();
                } else {
                    console.error('Failed to fetch vehicle data');
                }
             };
             xhr.send();
        
        }

        // Vehicle selector change handler
        document.getElementById('vehicleSelect').addEventListener('change', function() {
            getDataByVehicle();
        });

        setSelectorId('vehicleSelect');
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', loadVehicles);
        } else {    
            loadVehicles();
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>