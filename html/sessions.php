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

//$pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

/* Get the global settings for this user */
//$q = "SELECT * FROM settings WHERE user = :user LIMIT 1";
//$stmt = $pdb->prepare($q);
//$stmt->execute([':user' => $auth->getUsername()]);
//$settings = $stmt->fetch(PDO::FETCH_OBJ);

/* Get all vehicles for this user to populate the dropdowns */
//$stmt = $pdb->prepare("SELECT vehicleid, make, model, isdefault FROM vehicles WHERE user = :user AND enabled = '1'");
//$stmt->execute([':user' => $auth->getUsername()]);
//$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

//$vehicleIds = [];

//foreach ($vehicles as $vehicle) {
//    $vehicleIds[] = $vehicle['vehicleid'];
//}

/* Get all charging sessions for these vehicles to populate the grid */
//$stmt = $pdb->prepare("SELECT * FROM sessions WHERE vehicleid IN (" . implode(',', array_fill(0, count($vehicleIds), '?')) . ")");
//$stmt->execute($vehicleIds);
//$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EV Tracker .: Charging Sessions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include_once __DIR__ . '/../src/Templates/navbar.inc.php'; ?>

    <div class="grid-container">
        <div class="grid-header">
            <h1>Charging Sessions</h1>
            <div>
                <button class="btn btn-add-row" id="addRowBtn">+ Add Row</button>
                <button class="btn btn-save" id="saveBtn">Save</button>
            </div>
        </div>

        <div class="vehicle-selector">
            <label for="vehicleSelect">Select Vehicle:</label>
            <select id="vehicleSelect">
                <option value="">-- Select a vehicle --</option>
            </select>

        </div>

        <div class="table-responsive">
            <table class="table table-dark table-striped table-borderless mb-0">
                <thead>
                    <tr>
                        <th class="hidden-field">ID</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Start %</th>
                        <th>Stop %</th>
                        <th>Mileage</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Pwr Use (kWh)</th>
                        <th>Chg Rate (kWh)</th>
                        <th>Miles</th>
                        <th>Miles/kWh</th>
                        <th>Bat Use (kWh)</th>
                        <th>Cost ($)</th>
                        <th>Action</th>
                        <th class="hidden-field">Start Mileage</th>
                        <th class="hidden-field">Last Battery</th>
                        <th class="hidden-field">Cost per kWh</th>
                        <th class="hidden-field">Battery Capacity</th>
                        <th class="hidden-field">Usable Battery</th>
                        <th class="hidden-field">Charge Loss</th>
                        <th class="hidden-field">Dirty</th>
                    </tr>
                </thead>
                <tbody id="gridBody">
                    <!-- Data rows will be populated here by JavaScript -->
                </tbody>
            </table>
        </div>
        <div class="hint-text">💡 Double-click on any cell to edit its value</div>
    </div>

    <script src="/js/site.js"></script>

    <script>
        let hasChanges = false;
        let currentEditingCell = null;
        let sessions = [];
        let selectedVehicle = null;

        // Add new blank row with current vehicle ID
        function addNewRow() {
            const vehicleId = document.getElementById('vehicleSelect').value;
            if (!vehicleId) {
                alert('Please select a vehicle first');
                return;
            }
            
            const tbody = document.getElementById('gridBody');
            const newRow = document.createElement('tr');
            newRow.setAttribute('data-vehicle-id', vehicleId);
            newRow.innerHTML = `
                <td class="hidden-field" data-field="id"></td>
                <td class="editable-cell" data-field="startDateTime"></td>
                <td class="editable-cell" data-field="endDateTime"></td>
                <td class="editable-cell" data-field="startPercent"></td>
                <td class="editable-cell" data-field="stopPercent"></td>
                <td class="editable-cell" data-field="mileage"></td>
                <td class="editable-cell" data-field="location"></td>
                <td class="editable-cell" data-field="type"></td>
                <td class="calculated-cell" data-calc="powerUse">-</td>
                <td class="calculated-cell" data-calc="chargeRate">-</td>
                <td class="calculated-cell" data-calc="miles">-</td>
                <td class="calculated-cell" data-calc="milesPerKwh">-</td>
                <td class="calculated-cell" data-calc="batteryUse">-</td>
                <td class="calculated-cell" data-calc="cost">-</td>
                <td class="hidden-field" data-field="startmileage"></td>
                <td class="hidden-field" data-field="lastbat"></td>
                <td class="hidden-field" data-field="costkwh"></td>
                <td class="hidden-field" data-field="batterycap"></td>
                <td class="hidden-field" data-field="usablebat"></td>
                <td class="hidden-field" data-field="chargeloss"></td>
                <td><button class="delete-btn">Delete</button></td>
                <td class="hidden-field" data-field="Dirty">Yes</td>
            `;
            tbody.appendChild(newRow);
            attachEventListeners(newRow);
        }

        // Recalculate all visible rows
        function recalculateVisibleRows() {
            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                if (this.status === 200) {
                    sessions = JSON.parse(this.responseText);
                   
                    const selector = document.getElementById('gridBody');

                    sessions.forEach(session => {
                        const row = document.createElement('tr');
                        row.setAttribute('data-vehicle-id', session.vehicleid);

                        row.innerHTML = `
                            <td class="hidden-field" data-field="id">${session.id}</td>
                            <td class="editable-cell" data-field="startDateTime">${session.starttime}</td>
                            <td class="editable-cell" data-field="endDateTime">${session.stoptime}</td>
                            <td class="editable-cell" data-field="startPercent">${(session.startbat * 100).toFixed(0)}</td>
                            <td class="editable-cell" data-field="stopPercent">${(session.stopbat * 100).toFixed(0)}</td>
                            <td class="editable-cell" data-field="mileage">${session.mileage}</td>
                            <td class="editable-cell" data-field="location">${session.chargeloc}</td>
                            <td class="editable-cell" data-field="type">${session.chargetype}</td>
                            <td class="calculated-cell" data-calc="powerUse">-</td>
                            <td class="calculated-cell" data-calc="chargeRate">-</td>
                            <td class="calculated-cell" data-calc="miles">-</td>
                            <td class="calculated-cell" data-calc="milesPerKwh">-</td>
                            <td class="calculated-cell" data-calc="batteryUse">-</td>
                            <td class="calculated-cell" data-calc="cost">-</td>
                            <td class="hidden-field" data-field="startmileage">${session.startmileage}</td>
                            <td class="hidden-field" data-field="lastbat">${session.lastbat}</td>
                            <td class="hidden-field" data-field="costkwh">${session.costkwh}</td>
                            <td class="hidden-field" data-field="batterycap">${session.batcap}</td>
                            <td class="hidden-field" data-field="usablebat">${session.usablebatcap}</td>
                            <td class="hidden-field" data-field="chargeloss">${session.chargeloss}</td>
                            <td><button class="delete-btn">Delete</button></td>
                            <td class="hidden-field" data-field="Dirty">No</td>
                        `;
                        selector.appendChild(row);
                        attachEventListeners(row);
                        calculateRowValues(row);
                    });
                } else if (this.status === 401) {
                    console.log('Unauthorized - Redirecting');
                    window.location.href = 'logout.php';
                } else if (this.status === 400) {
                    console.error('Error loading vehicles:', this.status);
                }
            }

            //console.log('Loading sessions for vehicle ID:', getSelectedVehicle()?.vehicleid);
            xhr.open('GET', '/api/sessions.php?vehicleid=' + getSelectedVehicle()?.vehicleid);
            xhr.send();
        }

        /*
         * Calculate all derived values for a given row based on its input fields.
         * For Public chargers we won't calculate some values due to unknowns
         * like cost per kWh and chargeloss, but for Home chargers we can calculate everything.
         */
        function calculateRowValues(row) {
            const startDateTime = row.querySelector('[data-field="startDateTime"]')?.textContent || '';
            const endDateTime = row.querySelector('[data-field="endDateTime"]')?.textContent || '';
            const startPercent = parseFloat(row.querySelector('[data-field="startPercent"]')?.textContent) / 100|| 0;
            const stopPercent = parseFloat(row.querySelector('[data-field="stopPercent"]')?.textContent) / 100|| 0;
            const mileage = parseInt(row.querySelector('[data-field="mileage"]')?.textContent) || 0;
            const startmileage = parseInt(row.querySelector('[data-field="startmileage"]')?.textContent) || 0;
            const lastbat = parseFloat(row.querySelector('[data-field="lastbat"]')?.textContent) || 0;
            const costkwh = parseFloat(row.querySelector('[data-field="costkwh"]')?.textContent) || 0;
            const batcap = parseFloat(row.querySelector('[data-field="batterycap"]')?.textContent) || 0;
            const usablebatcap = parseFloat(row.querySelector('[data-field="usablebat"]')?.textContent) || 0;
            const chargeloss = parseFloat(row.querySelector('[data-field="chargeloss"]')?.textContent) / 100 || 0;
            const chargeloc = row.querySelector('[data-field="location"]')?.textContent || '';

            const costPerKwh = parseFloat(row.querySelector('[data-field="costkwh"]')?.textContent) || 0;

            const powerUse = calculatePowerUse(startPercent, stopPercent, batcap, chargeloss);
            const batteryUse = calculateBatteryUse(startPercent, lastbat, batcap);

            const durationMinutes = calculateDuration(startDateTime, endDateTime);

            const chargeRate = calculateChargeRate(powerUse, durationMinutes, chargeloc);

            const cost = calculateCost(powerUse, costPerKwh, chargeloc);

            const milesPerKwh = calculateMilesPerKwh(mileage, startmileage, batteryUse);

            const calcCells = {
                'powerUse': powerUse.toFixed(1),
                'chargeRate': chargeRate.toFixed(1),
                'cost': cost.toFixed(2),
                'miles': (mileage - startmileage).toFixed(0),
                'milesPerKwh': milesPerKwh.toFixed(1),
                'batteryUse': batteryUse.toFixed(1)
            };

            for (const [key, value] of Object.entries(calcCells)) {
                const cell = row.querySelector(`[data-calc="${key}"]`);
                if (cell) {
                    cell.textContent = isFinite(value) ? value : '-';
                }
            }
        }

        // Attach event listeners to row
        function attachEventListeners(row) {
            const editableCells = row.querySelectorAll('.editable-cell');
            const deleteBtn = row.querySelector('.delete-btn');

            editableCells.forEach(cell => {
                cell.addEventListener('dblclick', function(e) {
                    if (currentEditingCell) {
                        cancelEdit();
                    }
                    beginEdit(this);
                });
            });

            deleteBtn.addEventListener('click', function() {
                if (confirm('Are you sure you want to delete this row?')) {
                    row.remove();
                    hasChanges = true;
                    document.getElementById('saveBtn').disabled = false;
                }
            });
        }

        function beginEdit(cell) {
            const field = cell.dataset.field;
            const originalValue = cell.textContent;
            currentEditingCell = cell;

            let inputHTML = '';
            
            if (field === 'startDateTime' || field === 'endDateTime') {
                inputHTML = `<input type="datetime-local" value="${originalValue}">`;
            } else if (field === 'location') {
                inputHTML = `<select>
                    <option value="">Select location</option>
                    <option value="Home" ${originalValue === 'Home' ? 'selected' : ''}>Home</option>
                    <option value="Public" ${originalValue === 'Public' ? 'selected' : ''}>Public</option>
                </select>`;
            } else if (field === 'type') {
                inputHTML = `<select>
                    <option value="">Select type</option>
                    <option value="Level 1" ${originalValue === 'Level 1' ? 'selected' : ''}>Level 1</option>
                    <option value="Level 2" ${originalValue === 'Level 2' ? 'selected' : ''}>Level 2</option>
                    <option value="DCFC" ${originalValue === 'DCFC' ? 'selected' : ''}>DCFC</option>
                    <option value="DCSFC" ${originalValue === 'DCSFC' ? 'selected' : ''}>DCSFC</option>
                </select>`;
            } else {
                inputHTML = `<input type="text" value="${originalValue}">`;
            }

            cell.classList.add('editing');
            cell.innerHTML = inputHTML;
            
            const input = cell.querySelector('input, select');
            input.focus();
            if (input.type === 'text') {
                input.select();
            }

            function saveEdit() {
                const newValue = input.value;
                if (newValue !== originalValue) {
                    cell.textContent = newValue;
                    hasChanges = true;
                    cell.parentElement.querySelector('.hidden-field[data-field="Dirty"]').textContent = 'Yes';
                    document.getElementById('saveBtn').disabled = false;
                    calculateRowValues(cell.closest('tr'));
                } else {
                    cell.textContent = originalValue;
                }
                cell.classList.remove('editing');
                currentEditingCell = null;
            }

            function cancelEdit() {
                cell.textContent = originalValue;
                cell.classList.remove('editing');
                currentEditingCell = null;
            }

            input.addEventListener('blur', saveEdit);
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    saveEdit();
                } else if (e.key === 'Escape') {
                    cancelEdit();
                }
            });
        }

        function cancelEdit() {
            if (currentEditingCell) {
                currentEditingCell.classList.remove('editing');
                currentEditingCell = null;
            }
        }

        // Vehicle selector change handler
        document.getElementById('vehicleSelect').addEventListener('change', function() {
            recalculateVisibleRows();
        });

        // Add Row button handler
        document.getElementById('addRowBtn').addEventListener('click', function() {
            addNewRow();
        });

        // Save button handler
        document.getElementById('saveBtn').addEventListener('click', function() {
            const gridData = [];
            const rows = document.querySelectorAll('#gridBody tr');
            
            rows.forEach(row => {
                const rowData = {
                    vehicleId: row.getAttribute('data-vehicle-id')
                };
                const cells = row.querySelectorAll('.editable-cell, .hidden-field');
                cells.forEach(cell => {
                    rowData[cell.dataset.field] = cell.textContent;
                });
                gridData.push(rowData);
            });

            var jsonData = JSON.stringify(gridData);

            console.log('Saved data:', gridData);
            console.log('JSON data:', jsonData);
            
            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                console.log(this.responseText);
                var msg = JSON.parse(this.responseText);

                if (msg.code == 401) {
                    console.log('Unauthorized - Redirecting');
                    window.location.href = 'logout.php';
                } else {
                    ;
                }
            }

            xhr.open('POST', '/api/sessions.php');
            xhr.setRequestHeader('Content-type', 'application/json');
            xhr.send(jsonData);
            
            hasChanges = false;
            this.disabled = true;
        });

        setSelectorId('vehicleSelect');

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', loadVehicles);
        } else {    
            loadVehicles();
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            //recalculateVisibleRows();

            const initialRows = document.querySelectorAll('#gridBody tr');
            initialRows.forEach(row => {
                attachEventListeners(row);
                calculateRowValues(row);
            });

            document.getElementById('saveBtn').disabled = true;
        });
    </script>

    <script>
        var page = document.getElementById("data");
        page.classList.add('active');
        page.setAttribute("aria-current", "page");
        
        var home = document.getElementById("home");
        home.classList.remove('active');
        home.setAttribute("aria-current","none");
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>