let selectorId = 'vehicleSelect';
let vehicles = [];

function setSelectorId(id) {
    selectorId = id;
}

function loadVehicles() {
    var xhr = new XMLHttpRequest();

    xhr.onload = function () {
        if (this.status === 200) {
            vehicles = JSON.parse(this.responseText);
            populateVehicleSelector();
        } else if (this.status === 401) {
            window.location.href = 'logout.php';
        }
    }

    xhr.open('GET', '/api/vehicles.php');
    xhr.send();
}

function populateVehicleSelector() {
    const selector = document.getElementById(selectorId);
    selector.innerHTML = '<option value="">-- Select a Vehicle --</option>';

    vehicles.forEach(vehicle => {
        const option = document.createElement('option');
        option.value = vehicle.vehicleid;

        if (vehicle.isdefault) {
            option.selected = true;
        }

        option.textContent = `${vehicle.year} ${vehicle.make} ${vehicle.model}`;
        selector.appendChild(option);
    });

    var event = new Event('change');
    selector.dispatchEvent(event);
}

function getSelectedVehicle() {
    const vehicleId = document.getElementById(selectorId).value;
    return vehicles.find(v => v.vehicleid == vehicleId);
}

function calculatePowerUse(startPercent, stopPercent, batteryCapacity, chargeloss) {
    return ((batteryCapacity * stopPercent) - (batteryCapacity * startPercent)) * (1 + chargeloss);
}

function calculateBatteryUse(startPercent, lastPercent, batteryCapacity) {
    return (lastPercent - startPercent) * batteryCapacity;
}

function calculateDuration(startDateTime, endDateTime) {
    try {
        const start = new Date(startDateTime);
        const end = new Date(endDateTime);
        const durationMs = end - start;
        if (durationMs <= 0) return 0;
        return durationMs / (1000 * 60);
    } catch (e) {
        return 0;
    }
}

function calculateChargeRate(powerUse, durationMinutes, chargeloc) {
    return durationMinutes > 0 && chargeloc === 'Home'  ? (powerUse / (durationMinutes / 60)) : 0;
}

function calculateMilesPerKwh(mileage, startmileage, powerUse) {
    return powerUse > 0 ? ((mileage - startmileage) / powerUse) : 0;
}

function calculateCost(powerUse, costPerKwh, chargeloc) {
    console.log(powerUse, costPerKwh, chargeloc);
    return chargeloc === 'Home' ? powerUse * costPerKwh : 0.52; /* this will vary for public, but is a reasonable estimate */
}