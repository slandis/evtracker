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

$q = "SELECT vehicleid, year, make, model, batcap, usablebatcap, startmileage, enabled, isdefault FROM vehicles WHERE user = :user";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername()]);
$vehicles = $stmt->fetchAll(\PDO::FETCH_ASSOC);

$q = "SELECT chargelevel, costkwh, chargeloss FROM settings WHERE user = :user";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername()]);
$settings = $stmt->fetch(\PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EV Tracker .: My Garage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/../src/Templates/navbar.inc.php'; ?>

    <div class="grid-container">
        <div class="grid-header">
            <h1>My Garage</h1>
            <div>
                <button class="btn btn-add-row" id="addRowBtn">+ Add Vehicle</button>
                <button class="btn btn-save" id="saveBtn">Save</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-striped table-borderless mb-0">
                <thead>
                    <tr>
                        <th class="hidden-field">VehicleID</th>
                        <th>Year</th>
                        <th>Make</th>
                        <th>Model</th>
                        <th>Battery Capacity (kWh)</th>
                        <th>Usable Battery (kWh)</th>
                        <th>Start Mileage</th>
                        <th>Enabled</th>
                        <th>Default</th>
                        <th>Action</th>
                        <th class="hidden-field">Changed</th>
                    </tr>
                </thead>
                <tbody id="gridBody">
                    <?php foreach ($vehicles as $row): ?>
                    <tr>
                        <td class="hidden-field" data-field="VehicleID"><?= htmlspecialchars($row['vehicleid']) ?></td>
                        <td class="editable-cell" data-field="year"><?= htmlspecialchars($row['year']) ?></td>
                        <td class="editable-cell" data-field="make"><?= htmlspecialchars($row['make']) ?></td>
                        <td class="editable-cell" data-field="model"><?= htmlspecialchars($row['model']) ?></td>
                        <td class="editable-cell" data-field="batteryCapacity"><?= htmlspecialchars($row['batcap']) ?></td>
                        <td class="editable-cell" data-field="usableBattery"><?= htmlspecialchars($row['usablebatcap']) ?></td>
                        <td class="editable-cell" data-field="startMileage"><?= htmlspecialchars($row['startmileage']) ?></td>
                        <td class="editable-cell" data-field="enabled"><?= $row['enabled'] ? 'Yes' : 'No' ?></td>
                        <td class="editable-cell" data-field="isDefault"><?= $row['isdefault'] ? 'Yes' : 'No' ?></td>
                        <td><button class="delete-btn">Delete</button></td>
                        <td class="hidden-field" data-field="Dirty">No</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="hint-text">💡 Double-click on any cell to edit its value</div>
    </div>

    <div class="grid-container" style="margin-top: 40px;">
        <div class="grid-header">
            <h1>Global Settings</h1>
            <button class="btn btn-save" id="saveSettingsBtn">Save Settings</button>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-striped table-borderless mb-0">
                <thead>
                    <tr>
                        <th>Setting</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody id="settingsBody">
                    <tr>
                        <td>Home Charging Level</td>
                        <td class="editable-cell" data-field="homeChargingLevel"><?php echo $settings['chargelevel'] ?? 'Level 2'; ?></td>
                    </tr>
                    <tr>
                        <td>Home Cost/kWh</td>
                        <td class="editable-cell" data-field="homeCostPerKwh"><?php echo $settings['costkwh'] ?? '0.16'; ?></td>
                    </tr>
                    <tr>
                        <td>Charging Loss (%)</td>
                        <td class="editable-cell" data-field="homeChargingLoss"><?php echo $settings['chargeloss'] * 100 ?? '5'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="hint-text">💡 Double-click on any cell to edit its value</div>
    </div>

    <script>
        let hasChanges = false;
        let currentEditingCell = null;

        // Add new blank row
        function addNewRow() {
            const tbody = document.getElementById('gridBody');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td class="hidden-field" data-field="VehicleID"></td>
                <td class="editable-cell" data-field="year"></td>
                <td class="editable-cell" data-field="make"></td>
                <td class="editable-cell" data-field="model"></td>
                <td class="editable-cell" data-field="batteryCapacity"></td>
                <td class="editable-cell" data-field="usableBattery"></td>
                <td class="editable-cell" data-field="startMileage"></td>
                <td class="editable-cell" data-field="enabled"></td>
                <td class="editable-cell" data-field="isDefault"></td>
                <td><button class="delete-btn">Delete</button></td>
                <td class="hidden-field" data-field="Dirty">Yes</td>
            `;
            tbody.appendChild(newRow);
            attachEventListeners(newRow);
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
                if (confirm('Are you sure you want to delete this vehicle?')) {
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

            // Create appropriate input element
            let inputHTML = '';
            
            if (field === 'year' || field === 'batteryCapacity' || field === 'usableBattery' || field === 'startMileage') {
                inputHTML = `<input type="number" value="${originalValue}" step="0.1">`;
            } else if (field === 'enabled' || field === 'isDefault') {
                inputHTML = `<select>
                    <option value="">Select</option>
                    <option value="Yes" ${originalValue === 'Yes' ? 'selected' : ''}>Yes</option>
                    <option value="No" ${originalValue === 'No' ? 'selected' : ''}>No</option>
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

        // Add Row button handler
        document.getElementById('addRowBtn').addEventListener('click', function() {
            addNewRow();
        });

        // Save button handler
        document.getElementById('saveBtn').addEventListener('click', function() {
            const gridData = [];
            const rows = document.querySelectorAll('#gridBody tr');
            
            rows.forEach(row => {
                const rowData = {};
                const cells = row.querySelectorAll('.editable-cell, .hidden-field');
                cells.forEach(cell => {
                    rowData[cell.dataset.field] = cell.textContent;
                });
                gridData.push(rowData);
            });

            var jsonData = JSON.stringify(gridData);
            
            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                if (msg.code == 401) {
                    console.log('Unauthorized - Redirecting');
                    window.location.href = 'logout.php';
                } else {
                    ;
                }
            }

            xhr.open('POST', '/api/vehicles.php');
            xhr.setRequestHeader('Content-type', 'application/json');
            xhr.send(jsonData);
            
            hasChanges = false;
            this.disabled = true;
        });

        // Initialize event listeners for all existing rows
        const initialRows = document.querySelectorAll('#gridBody tr');
        initialRows.forEach(row => {
            attachEventListeners(row);
        });

        // Disable save button initially
        document.getElementById('saveBtn').disabled = true;
    </script>

    <script>
        let settingsHasChanges = false;
        let settingsCurrentEditingCell = null;

        // Attach event listeners to settings table
        function attachSettingsEventListeners() {
            const editableCells = document.querySelectorAll('#settingsBody .editable-cell');

            editableCells.forEach(cell => {
                cell.addEventListener('dblclick', function(e) {
                    if (settingsCurrentEditingCell) {
                        cancelSettingsEdit();
                    }
                    beginSettingsEdit(this);
                });
            });
        }

        function beginSettingsEdit(cell) {
            const field = cell.dataset.field;
            const originalValue = cell.textContent;
            settingsCurrentEditingCell = cell;

            // Create appropriate input element
            let inputHTML = '';

            if (field === 'homeChargingLevel') {
                inputHTML = `<select>
                    <option value="Level 1" ${originalValue === 'Level 1' ? 'selected' : ''}>Level 1</option>
                    <option value="Level 2" ${originalValue === 'Level 2' ? 'selected' : ''}>Level 2</option>
                </select>`;
            } else if (field === 'homeCostPerKwh') {
                inputHTML = `<input type="number" value="${originalValue}" step="0.01" min="0">`;
            } else if (field == "chargingLoss") {
                inputHTML = `<input type="number" value="${originalValue}" step="0.1" min="0" max="100">`;
            }

            cell.classList.add('editing');
            cell.innerHTML = inputHTML;

            const input = cell.querySelector('input, select');
            input.focus();
            if (input.type === 'text') {
                input.select();
            }

            function saveSettingsEdit() {
                const newValue = input.value;
                if (newValue !== originalValue) {
                    cell.textContent = newValue;
                    settingsHasChanges = true;
                    document.getElementById('saveSettingsBtn').disabled = false;
                } else {
                    cell.textContent = originalValue;
                }
                cell.classList.remove('editing');
                settingsCurrentEditingCell = null;
            }

            function cancelSettingsEdit() {
                cell.textContent = originalValue;
                cell.classList.remove('editing');
                settingsCurrentEditingCell = null;
            }

            input.addEventListener('blur', saveSettingsEdit);
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    saveSettingsEdit();
                } else if (e.key === 'Escape') {
                    cancelSettingsEdit();
                }
            });
        }

        function cancelSettingsEdit() {
            if (settingsCurrentEditingCell) {
                settingsCurrentEditingCell.classList.remove('editing');
                settingsCurrentEditingCell = null;
            }
        }

        // Save Settings button handler
        document.getElementById('saveSettingsBtn').addEventListener('click', function() {
            const settingsData = {};
            const rows = document.querySelectorAll('#settingsBody tr');

            rows.forEach(row => {
                const settingName = row.cells[0].textContent;
                const settingValue = row.cells[1].textContent;

                if (settingName === 'Home Charging Level') {
                    settingsData.homeChargingLevel = settingValue;
                } else if (settingName === 'Home Cost/kWh') {
                    settingsData.homeCostPerKwh = parseFloat(settingValue);
                }
            });

            var jsonData = JSON.stringify(settingsData);

            console.log('Saved settings:', settingsData);
            console.log('JSON settings:', jsonData);

            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                console.log(this.responseText);
                var msg = JSON.parse(this.responseText);

                if (msg.code == 401) {
                    console.log('Unauthorized - Redirecting');
                    window.location.href = 'logout.php';
                } else {
                    alert('Settings saved successfully!');
                }
            }

            xhr.open('POST', '/api/settings.php');
            xhr.setRequestHeader('Content-type', 'application/json');
            xhr.send(jsonData);

            settingsHasChanges = false;
            this.disabled = true;
        });

        // Initialize settings event listeners
        attachSettingsEventListeners();

        // Disable settings save button initially
        document.getElementById('saveSettingsBtn').disabled = true;
    </script>
    
    <script>
        var garage = document.getElementById("garage");
        garage.classList.add('active');
        garage.setAttribute("aria-current", "page");
        
        var home = document.getElementById("home");
        home.classList.remove('active');
        home.setAttribute("aria-current","none");
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
