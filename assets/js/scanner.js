// ============================================================
// scanner.js — Canteen QR Scanner Logic
// Handles QR scanning, API calls, overlays, extra rice, scan
// history, and live scan feed
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

const OVERLAY_DURATION = 5000;                   // How long (ms) the success/error overlay stays visible (5 seconds)
const PROCESS_URL = 'process_scan.php';          // Backend endpoint for processing scans
const FEED_URL = 'api/recent_scans.php';         // Backend endpoint for recent scan feed
const EXTRA_RICE_URL = 'api/extra_rice.php';     // Backend endpoint for extra rice toggle
const MEAL_ICONS = { Breakfast: '🌅', Lunch: '☀️', Dinner: '🌙' };  // Emoji icons per meal type

let scanner = null;                              // Html5Qrcode scanner instance (initialized later)
let isProcessing = false;                        // Flag to prevent double-processing during overlay display
let currentLogId = null;                         // Current meal log ID (used for extra rice toggle)

// --- DOM Element References ---
const overlaySuccess = document.getElementById('overlay-success');  // Success overlay container
const overlayError = document.getElementById('overlay-error');      // Error overlay container
const mealBadge = document.getElementById('meal-badge');            // Active meal period badge in header
const clockEl = document.getElementById('clock');                   // Live clock display in header

// ==================== LIVE CLOCK ====================
// Updates the clock display every second
function updateClock() {
    const now = new Date();                      // Get current date/time
    clockEl.textContent = now.toLocaleTimeString('en-PH', {  // Format for Philippine locale
        hour: '2-digit',                         // 2-digit hours
        minute: '2-digit',                       // 2-digit minutes
        second: '2-digit'                        // 2-digit seconds
    });
}
updateClock();                                   // Run immediately on page load
setInterval(updateClock, 1000);                  // Update every 1 second

// ==================== MEAL PERIOD DETECTION ====================
// Define meal time windows (must match database meal_schedules)
const MEAL_WINDOWS = [
    { name: 'Breakfast', icon: '🌅', start: '06:00', end: '10:59' },  // Breakfast: 6 AM - 11 AM
    { name: 'Lunch', icon: '☀️', start: '11:00', end: '16:59' },      // Lunch: 11 AM - 5 PM
    { name: 'Dinner', icon: '🌙', start: '17:00', end: '22:00' },     // Dinner: 5 PM - 10 PM
];

// Returns the currently active meal, or null if no meal is being served
function getActiveMeal() {
    const now = new Date();                      // Get current date/time
    const hhmm = now.getHours().toString().padStart(2, '0') + ':' +  // Format hours with leading zero
        now.getMinutes().toString().padStart(2, '0');         // Format minutes with leading zero
    return MEAL_WINDOWS.find(m => hhmm >= m.start && hhmm <= m.end) || null;  // Find matching meal window
}

// Updates the meal period badge in the header
function updateMealBadge() {
    const m = getActiveMeal();                   // Check which meal is active
    if (m) {                                     // If a meal is currently being served
        mealBadge.className = 'text-xs font-bold px-3 py-1.5 rounded-full bg-forest-500 text-ivory-50 border border-forest-400/30';  // Active style (green)
        mealBadge.textContent = m.icon + ' ' + m.name + ' time';  // Show meal name with icon (e.g. "🌅 Breakfast time")
    } else {                                     // If no meal is being served
        mealBadge.className = 'text-xs font-bold px-3 py-1.5 rounded-full bg-forest-600/50 text-forest-300/60 border border-forest-400/15';  // Inactive style (dim)
        mealBadge.textContent = '⏸ No meal period';  // Show "No meal period" text
    }
}
updateMealBadge();                               // Run immediately on page load
setInterval(updateMealBadge, 30000);             // Re-check every 30 seconds

// ==================== OVERLAY HELPERS ====================
// Shows a specific overlay (success or error) and hides the other
function showOverlay(el) {
    overlaySuccess.classList.add('hidden');       // Hide success overlay
    overlayError.classList.add('hidden');         // Hide error overlay
    el.classList.remove('hidden');                // Show the target overlay
    el.classList.add('visible');                  // Make it visible (triggers CSS transition)
}

// Hides both overlays
function hideOverlays() {
    overlaySuccess.classList.remove('visible');   // Remove visible class from success overlay
    overlayError.classList.remove('visible');     // Remove visible class from error overlay
    overlaySuccess.classList.add('hidden');       // Add hidden class to success overlay
    overlayError.classList.add('hidden');         // Add hidden class to error overlay
}

// ==================== EXTRA RICE TOGGLE ====================
// Sends a request to toggle extra rice for the current meal log
async function toggleExtraRice() {
    if (!currentLogId) return;                   // No log ID means no meal to add rice to

    const btn = document.getElementById('extra-rice-btn');  // Get the extra rice button element
    btn.disabled = true;                         // Disable button to prevent double-clicks
    btn.textContent = '⏳ Adding...';            // Show loading state

    try {
        const res = await fetch(EXTRA_RICE_URL, {  // Send POST request to extra rice API
            method: 'POST',                      // Use POST method
            headers: { 'Content-Type': 'application/json' },  // Send as JSON
            body: JSON.stringify({ log_id: currentLogId }),    // Send the log_id
        });
        const data = await res.json();           // Parse the JSON response

        if (data.status === 'success') {         // If extra rice was toggled successfully
            if (data.extra_rice) {               // If extra rice was ADDED
                btn.textContent = '✅ Extra Rice Added';  // Show success state
                btn.className = 'w-full mt-3 px-6 py-3 rounded-xl text-sm font-bold transition bg-green-600/30 text-green-300 border border-green-500/30 cursor-default';  // Green success style
            } else {                             // If extra rice was REMOVED (toggled off)
                btn.textContent = '🍚 Extra Rice';  // Reset button text
                btn.disabled = false;            // Re-enable button
                btn.className = 'w-full mt-3 px-6 py-3 rounded-xl text-sm font-bold transition cursor-pointer hover:scale-[1.02] active:scale-95 bg-gold-300/20 text-gold-300 border border-gold-300/30 hover:bg-gold-300/30';  // Gold style
            }
            refreshFeed();                       // Refresh the scan feed to show updated rice status
        } else {                                 // If there was an error
            btn.textContent = '❌ Failed';        // Show error state
            setTimeout(() => {                   // Reset button after 2 seconds
                btn.textContent = '🍚 Extra Rice';
                btn.disabled = false;
            }, 2000);
        }
    } catch (err) {                              // Handle network errors
        btn.textContent = '❌ Connection Error';   // Show connection error
        setTimeout(() => {                       // Reset button after 2 seconds
            btn.textContent = '🍚 Extra Rice';
            btn.disabled = false;
        }, 2000);
    }
}

// Make toggleExtraRice available globally for onclick handler
window.toggleExtraRice = toggleExtraRice;

// ==================== DISMISS SUCCESS OVERLAY ====================
// Called when canteen staff taps the "Done" button on the success overlay
function dismissSuccess() {
    hideOverlays();                              // Hide all overlays
    isProcessing = false;                        // Allow new scans to be processed
}
window.dismissSuccess = dismissSuccess;          // Make available for onclick handler

// ==================== API RESPONSE HANDLER ====================
// Processes the scan result from the backend and shows appropriate overlay
function handleResult(data) {
    if (data.status === 'success') {             // If scan was approved
        currentLogId = data.log_id;              // Store the meal log ID for extra rice

        // --- Populate employee profile card ---
        document.getElementById('s-name').textContent = data.employee_name;  // Set employee name
        document.getElementById('s-dept').textContent = data.department;     // Set department
        document.getElementById('s-shift').textContent = data.shift + ' Shift';  // Set shift
        document.getElementById('s-meal').textContent = data.meal;           // Set meal name
        document.getElementById('s-meal-icon').textContent = MEAL_ICONS[data.meal] || '🍽️';  // Set meal icon
        document.getElementById('s-time').textContent = 'Scanned at ' + data.time;  // Set scan time

        // Show employee ID if provided
        const empIdEl = document.getElementById('s-emp-id');
        if (data.employee_id) {
            empIdEl.textContent = 'ID #' + data.employee_id;
        } else {
            empIdEl.textContent = '';
        }

        // Show employee photo or initials avatar
        const photoEl = document.getElementById('s-photo');      // Get photo element
        const initialsEl = document.getElementById('s-initials');  // Get initials avatar element
        if (data.photo) {                        // If employee has a photo
            photoEl.src = data.photo;            // Set the image source
            photoEl.classList.remove('hidden');   // Show the photo element
            initialsEl.classList.add('hidden');   // Hide the initials avatar
        } else {
            photoEl.classList.add('hidden');      // Hide the photo element
            initialsEl.classList.remove('hidden');  // Show the initials avatar
            initialsEl.textContent = data.employee_name ? data.employee_name.charAt(0).toUpperCase() : '?';
        }

        // Reset the extra rice button to default state
        const riceBtn = document.getElementById('extra-rice-btn');  // Get the extra rice button
        riceBtn.textContent = '🍚 Extra Rice';   // Reset text
        riceBtn.disabled = false;                // Enable button
        riceBtn.className = 'w-full mt-1 px-6 py-3 rounded-xl text-sm font-bold transition cursor-pointer hover:scale-[1.02] active:scale-95 bg-gold-300/20 text-gold-300 border border-gold-300/30 hover:bg-gold-300/30';  // Gold style

        showOverlay(overlaySuccess);             // Display the success overlay
        refreshFeed();                           // Immediately refresh the scan feed
        // NOTE: Success overlay does NOT auto-dismiss — staff taps "Done" when ready
    } else {                                     // If scan was rejected
        // Map error reasons to user-friendly titles and messages
        const reasons = {
            unknown_employee: { title: 'Unknown QR Code', msg: 'This badge is not registered in the system.' },
            outside_meal_hours: { title: 'Not Meal Time', msg: data.message || 'No meal is being served right now.' },
            already_eaten: { title: 'Already Claimed', msg: data.message || 'This employee already claimed this meal today.' },
            not_entitled: { title: 'Not Entitled', msg: data.message || 'This employee\'s shift does not include this meal.' },
            missing_uuid: { title: 'Invalid Scan', msg: 'The QR code could not be read. Please try again.' },
        };
        const mapped = reasons[data.reason] || { title: 'Scan Failed', msg: data.message || 'Unexpected error.' };  // Fallback for unknown errors
        document.getElementById('e-title').textContent = mapped.title;  // Set error title
        document.getElementById('e-msg').textContent = mapped.msg;      // Set error message
        showOverlay(overlayError);               // Display the error overlay

        // Show duplicate/rejected scans in the live feed so staff can see who tried
        if (data.reason === 'already_eaten' && data.employee_name) {
            const feedEl = document.getElementById('scan-feed');
            const icon = MEAL_ICONS[data.meal] || '🍽️';
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' });
            const entry = document.createElement('div');
            entry.className = 'flex items-center justify-between bg-red-900/20 rounded-lg px-3 py-2 border border-red-500/20';
            entry.innerHTML = `
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-6 h-6 rounded-full bg-red-600/30 flex items-center justify-center text-[10px] text-red-300 border border-red-500/20 shrink-0">${data.employee_name.charAt(0).toUpperCase()}</div>
                    <span class="text-red-200/80 text-xs font-medium truncate">${data.employee_name}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs">${icon}</span>
                    <span class="text-[9px] bg-red-500/20 text-red-300 px-1.5 py-0.5 rounded-md border border-red-500/20">❌ Already Claimed</span>
                    <span class="text-red-400/50 text-[10px]">${timeStr}</span>
                </div>`;
            feedEl.insertBefore(entry, feedEl.firstChild);  // Add to top of feed
        }

        // Auto-hide error overlay after the configured duration (5 seconds)
        setTimeout(() => {
            hideOverlays();                      // Hide all overlays
            isProcessing = false;                // Allow new scans to be processed
        }, OVERLAY_DURATION);
    }
}

// ==================== SCAN PROCESSING ====================
// Sends the scanned UUID to the backend for processing
async function processUUID(rawValue) {
    if (isProcessing) return;                    // Ignore if already processing a scan
    isProcessing = true;                         // Set processing flag to prevent duplicates

    try {
        const res = await fetch(PROCESS_URL, {   // Send POST request to backend
            method: 'POST',                      // Use POST method
            headers: { 'Content-Type': 'application/json' },  // Send as JSON
            body: JSON.stringify({ uuid: rawValue.trim() }),   // Send the UUID in the request body
        });
        const data = await res.json();           // Parse the JSON response
        handleResult(data);                      // Process the result (show overlay)
    } catch (err) {                              // Handle network errors
        document.getElementById('e-title').textContent = 'Connection Error';  // Set error title
        document.getElementById('e-msg').textContent = 'Could not reach the server. Check Wi-Fi connection.';  // Set error message
        showOverlay(overlayError);               // Show error overlay
        setTimeout(() => { hideOverlays(); isProcessing = false; }, OVERLAY_DURATION);  // Auto-hide and reset
    }
}

// ==================== MANUAL ENTRY FALLBACK ====================
// Handles manual UUID entry when camera is unavailable
window.manualSubmit = function () {
    const val = document.getElementById('manual-uuid').value.trim();  // Get and trim the manually entered UUID
    if (!val) return;                            // Do nothing if empty
    document.getElementById('manual-uuid').value = '';  // Clear the input field
    processUUID(val);                            // Process the manually entered UUID
};

// Allow pressing Enter in the manual input field to submit
document.getElementById('manual-uuid')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') window.manualSubmit();  // Submit on Enter key press
});

// ==================== LIVE SCAN FEED ====================
// Fetches recent scans from the API and updates the feed display
async function refreshFeed() {
    try {
        const res = await fetch(FEED_URL);       // Call the recent scans API
        const data = await res.json();           // Parse JSON response
        const feedEl = document.getElementById('scan-feed');  // Get the feed container element

        if (!data.scans || data.scans.length === 0) {  // If no scans today
            feedEl.innerHTML = '<p class="text-forest-400/30 text-xs text-center py-3">No scans yet today</p>';  // Show empty state
            return;                              // Exit function
        }

        // Build HTML for each scan entry in the feed
        let html = '';                           // Initialize empty HTML string
        data.scans.forEach(s => {                // Loop through each scan
            const icon = MEAL_ICONS[s.meal] || '🍽️';  // Get meal icon
            const riceTag = s.extra_rice         // Check if extra rice was claimed
                ? '<span class="text-[9px] bg-gold-300/20 text-gold-300 px-1.5 py-0.5 rounded-md border border-gold-300/20 ml-1">🍚</span>'  // Gold rice badge
                : '';                            // No badge if no extra rice
            html += `<div class="flex items-center justify-between bg-forest-800/40 rounded-lg px-3 py-2 border border-forest-400/10">  <!-- Feed item container -->
                <div class="flex items-center gap-2 min-w-0">  <!-- Left side: avatar and name -->
                    ${s.photo
                    ? `<img src="${s.photo}" class="w-6 h-6 rounded-full object-cover border border-forest-400/20 shrink-0" alt="">`  // Employee photo
                    : `<div class="w-6 h-6 rounded-full bg-forest-600/50 flex items-center justify-center text-[10px] text-forest-300/50 border border-forest-400/20 shrink-0">${s.name.charAt(0).toUpperCase()}</div>`  // Initials avatar
                }
                    <span class="text-ivory-100 text-xs font-medium truncate">${s.name}</span>  <!-- Employee name -->
                </div>
                <div class="flex items-center gap-2 shrink-0">  <!-- Right side: meal, rice, and time -->
                    <span class="text-xs">${icon}</span>  <!-- Meal icon -->
                    ${riceTag}
                    <span class="text-forest-400/50 text-[10px]">${s.time}</span>  <!-- Scan time -->
                </div>
            </div>`;                             // End feed item
        });
        feedEl.innerHTML = html;                 // Replace feed content with new items
    } catch (e) {                                // Handle fetch errors silently
        console.error('Feed refresh error:', e);  // Log error to browser console
    }
}

refreshFeed();                                   // Load feed immediately on page load
setInterval(refreshFeed, 5000);                  // Auto-refresh feed every 5 seconds

// ==================== SCAN HISTORY PANEL ====================
// Toggles the scan history modal open/closed
window.toggleScanHistory = function () {
    const modal = document.getElementById('history-modal');  // Get the history modal element
    if (modal.classList.contains('hidden')) {     // If modal is currently hidden
        loadScanHistory();                       // Load data first
        modal.classList.remove('hidden');         // Show the modal
        modal.classList.add('visible');           // Trigger CSS visibility transition
    } else {                                     // If modal is currently visible
        modal.classList.remove('visible');        // Hide the modal
        modal.classList.add('hidden');            // Set hidden class
    }
};

// Fetches and displays today's full scan history in the modal
async function loadScanHistory() {
    const container = document.getElementById('history-list');  // Get the history list container
    container.innerHTML = '<p class="text-forest-400/40 text-xs text-center py-6">Loading...</p>';  // Show loading state

    try {
        const res = await fetch(FEED_URL);       // Reuse the recent scans API
        const data = await res.json();           // Parse JSON response

        if (!data.scans || data.scans.length === 0) {  // If no scans today
            container.innerHTML = '<p class="text-forest-400/40 text-xs text-center py-6">No scans recorded today</p>';
            return;
        }

        let html = '';                           // Initialize HTML string for history list
        data.scans.forEach((s, i) => {           // Loop through each scan with index
            const icon = MEAL_ICONS[s.meal] || '🍽️';  // Get meal icon
            const riceTag = s.extra_rice         // Extra rice badge
                ? ' <span class="text-[9px] bg-gold-300/20 text-gold-300 px-1 py-0.5 rounded border border-gold-300/20">🍚 Rice</span>'
                : '';
            html += `<div class="flex items-center justify-between py-3 ${i > 0 ? 'border-t border-forest-400/10' : ''}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-forest-400/30 text-[10px] font-mono w-4 shrink-0">${i + 1}</span>
                    ${s.photo
                    ? `<img src="${s.photo}" class="w-8 h-8 rounded-full object-cover border border-forest-400/20 shrink-0" alt="">`
                    : `<div class="w-8 h-8 rounded-full bg-forest-600/50 flex items-center justify-center text-xs text-forest-300/50 border border-forest-400/20 shrink-0">${s.name.charAt(0).toUpperCase()}</div>`
                }
                    <div class="min-w-0">
                        <p class="text-ivory-100 text-sm font-medium truncate">${s.name}</p>
                        <p class="text-forest-400/50 text-[10px]">${s.department}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-sm">${icon}</span>
                    ${riceTag}
                    <span class="text-forest-400/50 text-xs font-mono">${s.time}</span>
                </div>
            </div>`;
        });
        container.innerHTML = html;              // Replace content with scan history
    } catch (err) {
        container.innerHTML = '<p class="text-red-400/60 text-xs text-center py-6">Failed to load history</p>';
    }
}

// ==================== CAMERA SCANNER ====================
// Initializes the QR code camera scanner
function startScanner() {
    scanner = new Html5Qrcode('qr-reader');      // Create scanner instance targeting the qr-reader div
    Html5Qrcode.getCameras().then(cameras => {   // Get list of available cameras
        if (!cameras || cameras.length === 0) return;  // Exit if no cameras found
        // Prefer back/rear camera on mobile devices, fallback to last camera
        const cam = cameras.find(c => /back|rear|environment/i.test(c.label)) || cameras[cameras.length - 1];
        scanner.start(
            cam.id,                              // Use selected camera's ID
            { fps: 10, qrbox: { width: 240, height: 240 }, aspectRatio: 1.0 },  // Scanner config: 10 FPS, 240x240 scan box
            (decodedText) => { processUUID(decodedText); },  // On successful decode: process the UUID
            () => { }                            // On decode failure: do nothing (expected behavior)
        ).catch(err => console.error('Camera error:', err));  // Log camera start errors
    }).catch(err => console.error('getCameras error:', err));  // Log camera enumeration errors
}

// Start scanner when DOM is ready
if (document.readyState !== 'loading') {         // If DOM is already loaded
    startScanner();                              // Start scanner immediately
} else {                                         // If DOM is still loading
    document.addEventListener('DOMContentLoaded', startScanner);  // Wait for DOM to load first
}
