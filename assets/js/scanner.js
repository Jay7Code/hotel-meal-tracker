// ============================================================
// scanner.js — Canteen QR Scanner Logic
// John Hay Hotels Employee Meal Tracker
// ============================================================

const OVERLAY_DURATION = 3500;
const PROCESS_URL = 'process_scan.php';
const MEAL_ICONS = { Breakfast: '🌅', Lunch: '☀️', Dinner: '🌙' };

let scanner = null;
let isProcessing = false;

const overlaySuccess = document.getElementById('overlay-success');
const overlayError = document.getElementById('overlay-error');
const mealBadge = document.getElementById('meal-badge');
const clockEl = document.getElementById('clock');

// Live Clock
function updateClock() {
    const now = new Date();
    clockEl.textContent = now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
updateClock();
setInterval(updateClock, 1000);

// Meal Period Badge — updated time windows
const MEAL_WINDOWS = [
    { name: 'Breakfast', icon: '🌅', start: '06:00', end: '11:00' },
    { name: 'Lunch', icon: '☀️', start: '11:30', end: '17:00' },
    { name: 'Dinner', icon: '🌙', start: '17:30', end: '23:00' },
];

function getActiveMeal() {
    const now = new Date();
    const hhmm = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
    return MEAL_WINDOWS.find(m => hhmm >= m.start && hhmm <= m.end) || null;
}

function updateMealBadge() {
    const m = getActiveMeal();
    if (m) {
        mealBadge.className = 'text-xs font-bold px-3 py-1.5 rounded-full bg-forest-500 text-ivory-50 border border-forest-400/30';
        mealBadge.textContent = m.icon + ' ' + m.name + ' time';
    } else {
        mealBadge.className = 'text-xs font-bold px-3 py-1.5 rounded-full bg-forest-600/50 text-forest-300/60 border border-forest-400/15';
        mealBadge.textContent = '⏸ No meal period';
    }
}
updateMealBadge();
setInterval(updateMealBadge, 30000);

// Overlay helpers
function showOverlay(el) {
    overlaySuccess.classList.add('hidden');
    overlayError.classList.add('hidden');
    el.classList.remove('hidden');
    el.classList.add('visible');
}
function hideOverlays() {
    overlaySuccess.classList.remove('visible');
    overlayError.classList.remove('visible');
    overlaySuccess.classList.add('hidden');
    overlayError.classList.add('hidden');
}

// Handle API response
function handleResult(data) {
    if (data.status === 'success') {
        document.getElementById('s-name').textContent = data.employee_name;
        document.getElementById('s-dept').textContent = data.department + ' · ' + data.shift + ' Shift';
        document.getElementById('s-meal').textContent = data.meal;
        document.getElementById('s-meal-icon').textContent = MEAL_ICONS[data.meal] || '🍽️';
        document.getElementById('s-time').textContent = 'Scanned at ' + data.time;
        showOverlay(overlaySuccess);
    } else {
        const reasons = {
            unknown_employee: { title: 'Unknown QR Code', msg: 'This badge is not registered in the system.' },
            outside_meal_hours: { title: 'Not Meal Time', msg: data.message || 'No meal is being served right now.' },
            already_eaten: { title: 'Already Claimed', msg: data.message || 'This employee already claimed this meal today.' },
            not_entitled: { title: 'Not Entitled', msg: data.message || 'This employee\'s shift does not include this meal.' },
            missing_uuid: { title: 'Invalid Scan', msg: 'The QR code could not be read. Please try again.' },
        };
        const mapped = reasons[data.reason] || { title: 'Scan Failed', msg: data.message || 'Unexpected error.' };
        document.getElementById('e-title').textContent = mapped.title;
        document.getElementById('e-msg').textContent = mapped.msg;
        showOverlay(overlayError);
    }

    setTimeout(() => {
        hideOverlays();
        isProcessing = false;
    }, OVERLAY_DURATION);
}

// POST UUID to backend
async function processUUID(rawValue) {
    if (isProcessing) return;
    isProcessing = true;

    try {
        const res = await fetch(PROCESS_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ uuid: rawValue.trim() }),
        });
        const data = await res.json();
        handleResult(data);
    } catch (err) {
        document.getElementById('e-title').textContent = 'Connection Error';
        document.getElementById('e-msg').textContent = 'Could not reach the server. Check Wi-Fi connection.';
        showOverlay(overlayError);
        setTimeout(() => { hideOverlays(); isProcessing = false; }, OVERLAY_DURATION);
    }
}

// Manual fallback
window.manualSubmit = function () {
    const val = document.getElementById('manual-uuid').value.trim();
    if (!val) return;
    document.getElementById('manual-uuid').value = '';
    processUUID(val);
};
document.getElementById('manual-uuid')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') window.manualSubmit();
});

// Start camera
function startScanner() {
    scanner = new Html5Qrcode('qr-reader');
    Html5Qrcode.getCameras().then(cameras => {
        if (!cameras || cameras.length === 0) return;
        const cam = cameras.find(c => /back|rear|environment/i.test(c.label)) || cameras[cameras.length - 1];
        scanner.start(
            cam.id,
            { fps: 10, qrbox: { width: 240, height: 240 }, aspectRatio: 1.0 },
            (decodedText) => { processUUID(decodedText); },
            () => { }
        ).catch(err => console.error('Camera error:', err));
    }).catch(err => console.error('getCameras error:', err));
}

if (document.readyState !== 'loading') {
    startScanner();
} else {
    document.addEventListener('DOMContentLoaded', startScanner);
}
