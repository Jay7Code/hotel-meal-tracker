<?php
// ============================================================
// dashboard.php — Admin Dashboard (Landing Page After Login)
// Shows today's meal stats, recent scans, and quick links
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

require_once __DIR__ . '/config/auth.php'; // Load authentication helper
require_once __DIR__ . '/config/db.php'; // Load database connection helper
requireLogin(); // Redirect to login if not authenticated

$db = getDB(); // Get the PDO database connection
$today = date('Y-m-d'); // Get today's date

// --- Meal counts for today ---
$stmtMeals = $db->prepare( // Prepare query for today's meal counts
    'SELECT ms.meal_name, COUNT(*) AS total     -- Count meals grouped by type
     FROM meal_logs ml                          -- From meal logs table
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id  -- Join meal names
     WHERE ml.scan_date = ?                     -- Today only
     GROUP BY ms.meal_name                      -- Group by meal type
     ORDER BY ms.start_time' // Order by meal time (breakfast first)
);
$stmtMeals->execute([$today]); // Execute with today's date
$mealCounts = $stmtMeals->fetchAll(); // Fetch all meal count rows

// Build associative array of meal counts with defaults of 0
$meals = ['Breakfast' => 0, 'Lunch' => 0, 'Dinner' => 0]; // Initialize all meals to 0
foreach ($mealCounts as $row) { // Loop through query results
    if (array_key_exists($row['meal_name'], $meals)) { // Check if it's a known meal type
        $meals[$row['meal_name']] = (int)$row['total']; // Set the count
    }
}
$grandTotal = array_sum($meals); // Calculate total meals served today

// --- Extra rice count for today ---
$extraRiceCount = 0; // Default to 0
try {
    $extraRiceCount = (int)$db->prepare( // Count extra rice claims today
        'SELECT COUNT(*) FROM meal_logs WHERE scan_date = ? AND extra_rice = 1'
    )->execute([$today]) ? (int)$db->query(
        "SELECT COUNT(*) FROM meal_logs WHERE scan_date = '$today' AND extra_rice = 1"
    )->fetchColumn() : 0;
}
catch (PDOException $e) { /* extra_rice column may not exist yet */
}

// --- Employee count ---
$empCount = (int)$db->query( // Count active employees
    'SELECT COUNT(*) FROM employees WHERE is_active = 1' // Only active employees
)->fetchColumn(); // Get the single count value

// --- Check if photo_path column exists ---
$hasPhotoCol = false; // Assume column doesn't exist
try {
    $db->query('SELECT photo_path FROM employees LIMIT 0'); // Test if column exists
    $hasPhotoCol = true; // Column exists!
}
catch (PDOException $e) { /* Column doesn't exist yet — that's okay */
}

// --- Recent 10 scans ---
$photoSelect = $hasPhotoCol ? 'e.photo_path,' : ''; // Include photo_path only if column exists
$extraRiceSelect = ''; // Extra rice column
try {
    $db->query('SELECT extra_rice FROM meal_logs LIMIT 0');
    $extraRiceSelect = 'ml.extra_rice,';
}
catch (PDOException $e) { /* extra_rice column may not exist yet */
}

$stmtRecent = $db->prepare( // Prepare query for recent scans
    "SELECT e.name, e.department, $photoSelect $extraRiceSelect ms.meal_name, ml.scanned_at
     FROM meal_logs ml
     JOIN employees e ON e.id = ml.employee_id
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
     WHERE ml.scan_date = ?
     ORDER BY ml.scanned_at DESC
     LIMIT 10"
);
$stmtRecent->execute([$today]); // Execute with today's date
$recentScans = $stmtRecent->fetchAll(); // Fetch recent scan rows

// --- Current meal period detection ---
$currentTime = date('H:i:s'); // Get current time as HH:MM:SS
$stmtMealPeriod = $db->prepare( // Check which meal is currently active
    'SELECT meal_name FROM meal_schedules       -- Get the meal name
     WHERE is_active = 1                        -- Only active schedules
       AND start_time <= ? AND end_time >= ?    -- Current time falls within window
     LIMIT 1' // At most one active meal
);
$stmtMealPeriod->execute([$currentTime, $currentTime]); // Execute with current time
$activeMeal = $stmtMealPeriod->fetchColumn(); // Get the active meal name (or false)

// Get admin username from session for display in navbar
$adminUsername = htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); // Sanitize for HTML output

// Meal display configuration (icons and colors per meal type)
$mealIcons = ['Breakfast' => '🌅', 'Lunch' => '☀️', 'Dinner' => '🌙']; // Emoji icons per meal
$mealColors = [ // Tailwind CSS color classes per meal type
    'Breakfast' => ['bg' => 'bg-gold-300/15', 'text' => 'text-gold-300', 'border' => 'border-gold-300/25'],
    'Lunch' => ['bg' => 'bg-forest-300/15', 'text' => 'text-forest-300', 'border' => 'border-forest-300/25'],
    'Dinner' => ['bg' => 'bg-purple-400/15', 'text' => 'text-purple-300', 'border' => 'border-purple-400/25'],
];
?>
<!-- HTML output begins here -->
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">                          <!-- Character encoding for proper text display -->
<meta name="viewport" content="width=device-width, initial-scale=1.0">  <!-- Mobile responsive viewport -->
<title>Dashboard — John Hay Hotels</title>       <!-- Page title shown in browser tab -->
<script src="https://cdn.tailwindcss.com"></script>  <!-- Tailwind CSS framework -->
<script>
// Tailwind configuration: custom color palette matching John Hay Hotels branding
tailwind.config = { theme: { extend: { colors: {
  forest: {50:'#f0fdf4',100:'#dcfce7',200:'#bbf7d0',300:'#6EBF8B',400:'#40916C',500:'#2D6A4F',600:'#1B4332',700:'#143328',800:'#0D261D',900:'#081C15'},  // Forest green palette
  gold:   {50:'#FFF9E6',100:'#FFF0BF',200:'#FFE699',300:'#D4AF37',400:'#C9A84C',500:'#B8941F',600:'#9A7B0F',700:'#7D6300'},  // Gold accent palette
  ivory:  {50:'#FEFDF8',100:'#FBF8EF',200:'#F5F0E1',300:'#EDE5D0'},  // Ivory/cream palette
}}}}
</script>
<!-- Google Fonts: Playfair Display for headings, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif}             /* Default body font */
h1,h2,h3{font-family:'Playfair Display',serif}   /* Headings use serif font */
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2);transition:transform .15s,box-shadow .15s}  /* Semi-transparent card style */
.card:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(0,0,0,.3)}  /* Card hover lift effect */
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}  /* Gold gradient button */
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}  /* Button hover glow */
</style>
</head>
<!-- Page body with dark forest green gradient background -->
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<!-- Top gold accent line -->
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>

<!-- ==================== NAVBAR ==================== -->
<nav class="bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">  <!-- Sticky glassmorphism navbar -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">  <!-- Centered container with responsive padding -->
<!-- Left side: Hotel logo and name -->
<div class="flex items-center gap-3">
<!-- Pine tree icon in gold circle -->
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)">
<svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg>  <!-- Pine tree SVG icon -->
</div>
<div>
<span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span>  <!-- Brand name -->
<span class="text-forest-300/50 text-xs ml-2">Dashboard</span>  <!-- Page identifier -->
</div>
</div>
<!-- Right side: Navigation links -->
<div class="flex items-center gap-2 sm:gap-4 flex-wrap">
<span class="text-forest-300/40 text-sm hidden sm:inline"><?php echo $adminUsername; ?></span>  <!-- Admin username (hidden on mobile) -->
<a href="reports.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Reports</a>  <!-- Reports page link -->
<a href="add_employee.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">HR Portal</a>  <!-- HR Portal link -->
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-3 sm:px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>  <!-- Logout button -->
</div>
</div>
</nav>

<!-- ==================== MAIN CONTENT ==================== -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8">

<!-- Page header with greeting and current date -->
<div>
<h1 class="text-2xl sm:text-3xl font-bold text-ivory-50">Dashboard</h1>  <!-- Page title -->
<p class="text-forest-300/60 mt-1">
<?php echo date('l, F j, Y'); ?>  <!-- Display current day and date (e.g. Friday, February 21, 2026) -->
<?php if ($activeMeal): ?>  <!-- Show active meal period badge if one is active -->
<span class="ml-3 inline-block px-3 py-1 rounded-full text-xs font-bold bg-forest-500 text-ivory-50 border border-forest-400/30">
<?php echo($mealIcons[$activeMeal] ?? '🍽️') . ' ' . htmlspecialchars($activeMeal) . ' time'; ?>  <!-- e.g. "🌅 Breakfast time" -->
</span>
<?php
endif; ?>
</p>
</div>

<!-- ==================== STATS CARDS ==================== -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-5">  <!-- Responsive grid: 2 cols mobile, 6 cols desktop -->

<!-- Meal count cards (Breakfast, Lunch, Dinner) -->
<?php foreach ($meals as $mealName => $count):
    $c = $mealColors[$mealName]; ?>  <!-- Loop through each meal type -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md <?php echo $c['border']; ?>">  <!-- Card with meal-specific border color -->
<div class="text-2xl sm:text-3xl mb-2"><?php echo $mealIcons[$mealName]; ?></div>  <!-- Meal emoji icon -->
<p class="text-xs <?php echo $c['text']; ?> font-medium tracking-wider uppercase"><?php echo $mealName; ?></p>  <!-- Meal name label -->
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $count; ?></p>  <!-- Meal count number -->
</div>
<?php
endforeach; ?>

<!-- Total meals card -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md border-gold-300/25">  <!-- Gold-bordered total card -->
<div class="text-2xl sm:text-3xl mb-2">🍽️</div>  <!-- Plate emoji icon -->
<p class="text-xs text-gold-300 font-medium tracking-wider uppercase">Total Meals</p>  <!-- Label -->
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $grandTotal; ?></p>  <!-- Total count -->
</div>

<!-- Extra Rice card -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md border-gold-300/15">  <!-- Gold-tinted extra rice card -->
<div class="text-2xl sm:text-3xl mb-2">🍚</div>  <!-- Rice bowl emoji icon -->
<p class="text-xs text-gold-300/80 font-medium tracking-wider uppercase">Extra Rice</p>  <!-- Label -->
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $extraRiceCount; ?></p>  <!-- Extra rice count -->
</div>

<!-- Active employees card -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md border-forest-300/25">  <!-- Green-bordered employee card -->
<div class="text-2xl sm:text-3xl mb-2">👥</div>  <!-- People emoji icon -->
<p class="text-xs text-forest-300 font-medium tracking-wider uppercase">Employees</p>  <!-- Label -->
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $empCount; ?></p>  <!-- Employee count -->
</div>
</div>

<!-- ==================== QUICK ACTIONS + RECENT SCANS ==================== -->
<div class="grid lg:grid-cols-3 gap-6">  <!-- 3-column layout on desktop -->

<!-- Quick Actions panel (left column) -->
<div class="card rounded-2xl p-6 backdrop-blur-md lg:col-span-1">  <!-- Takes 1 column -->
<h2 class="font-semibold text-lg text-ivory-100 mb-5">Quick Actions</h2>  <!-- Section title -->
<div class="space-y-3">  <!-- Vertical stack of action buttons -->
<!-- Open Scanner button -->
<a href="index.html" class="flex items-center gap-3 p-3 rounded-xl bg-forest-500/20 hover:bg-forest-500/30 border border-forest-400/15 transition group">
<div class="w-10 h-10 rounded-lg flex items-center justify-center bg-gold-300/15 border border-gold-300/20">  <!-- Icon container -->
<span class="text-lg">📷</span>  <!-- Camera icon -->
</div>
<div>
<p class="text-sm font-medium text-ivory-100 group-hover:text-gold-300 transition">Open Scanner</p>  <!-- Button label -->
<p class="text-xs text-forest-400/50">Canteen QR scanner</p>  <!-- Button description -->
</div>
</a>
<!-- View Reports button -->
<a href="reports.php" class="flex items-center gap-3 p-3 rounded-xl bg-forest-500/20 hover:bg-forest-500/30 border border-forest-400/15 transition group">
<div class="w-10 h-10 rounded-lg flex items-center justify-center bg-forest-300/15 border border-forest-300/20">
<span class="text-lg">📊</span>  <!-- Chart icon -->
</div>
<div>
<p class="text-sm font-medium text-ivory-100 group-hover:text-gold-300 transition">View Reports</p>  <!-- Button label -->
<p class="text-xs text-forest-400/50">Meal logs & analytics</p>  <!-- Description -->
</div>
</a>
<!-- HR Portal button -->
<a href="add_employee.php" class="flex items-center gap-3 p-3 rounded-xl bg-forest-500/20 hover:bg-forest-500/30 border border-forest-400/15 transition group">
<div class="w-10 h-10 rounded-lg flex items-center justify-center bg-forest-300/15 border border-forest-300/20">
<span class="text-lg">👤</span>  <!-- Person icon -->
</div>
<div>
<p class="text-sm font-medium text-ivory-100 group-hover:text-gold-300 transition">HR Portal</p>  <!-- Button label -->
<p class="text-xs text-forest-400/50">Manage employees</p>  <!-- Description -->
</div>
</a>
<!-- Export CSV button -->
<a href="export_csv.php?date=<?php echo $today; ?>" class="flex items-center gap-3 p-3 rounded-xl bg-forest-500/20 hover:bg-forest-500/30 border border-forest-400/15 transition group">
<div class="w-10 h-10 rounded-lg flex items-center justify-center bg-forest-300/15 border border-forest-300/20">
<span class="text-lg">📥</span>  <!-- Download icon -->
</div>
<div>
<p class="text-sm font-medium text-ivory-100 group-hover:text-gold-300 transition">Export Today's CSV</p>  <!-- Button label -->
<p class="text-xs text-forest-400/50">Download meal report</p>  <!-- Description -->
</div>
</a>
</div>
</div>

<!-- Recent Scans panel (right 2 columns) -->
<div class="card rounded-2xl overflow-hidden backdrop-blur-md lg:col-span-2">  <!-- Takes 2 columns on desktop -->
<div class="px-6 py-5 border-b border-forest-400/15 flex items-center justify-between">  <!-- Section header -->
<h2 class="font-semibold text-lg text-ivory-100">Recent Scans</h2>  <!-- Title -->
<span id="live-dot" class="flex items-center gap-1.5 text-xs text-forest-300/50">  <!-- Live indicator -->
<span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span> Live  <!-- Animated green dot -->
</span>
</div>
<div class="overflow-x-auto">  <!-- Horizontal scroll wrapper for mobile -->
<table class="w-full text-sm" id="recent-scans-table">  <!-- Recent scans data table -->
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">  <!-- Table header -->
<tr>
<th class="px-4 sm:px-6 py-3 text-left font-medium">Employee</th>  <!-- Name column -->
<th class="px-4 sm:px-6 py-3 text-left font-medium">Department</th>  <!-- Department column -->
<th class="px-4 sm:px-6 py-3 text-left font-medium">Meal</th>  <!-- Meal type column -->
<th class="px-4 sm:px-6 py-3 text-left font-medium">Rice</th>  <!-- Extra rice column -->
<th class="px-4 sm:px-6 py-3 text-left font-medium">Time</th>  <!-- Scan time column -->
</tr>
</thead>
<tbody class="divide-y divide-forest-400/10" id="recent-scans-body">  <!-- Table body, updated by JS -->
<?php if (empty($recentScans)): ?>  <!-- Show message if no scans today -->
<tr><td colspan="5" class="px-6 py-10 text-center text-forest-400/40">No scans recorded today yet.</td></tr>
<?php
else: ?>
<?php foreach ($recentScans as $scan): ?>  <!-- Loop through each recent scan -->
<?php $mc = $mealColors[$scan['meal_name']] ?? $mealColors['Breakfast']; ?>  <!-- Get colors for this meal type -->
<tr class="hover:bg-forest-500/10 transition">  <!-- Hoverable table row -->
<td class="px-4 sm:px-6 py-3">  <!-- Employee cell with optional photo -->
<div class="flex items-center gap-2">
<?php        $photo = $scan['photo_path'] ?? null;        if ($photo && file_exists(__DIR__ . '/' . $photo)): ?>  <!-- Check if photo exists -->
<img src="<?php echo htmlspecialchars($photo); ?>" class="w-7 h-7 rounded-full object-cover border border-forest-400/20" alt="">  <!-- Employee photo thumbnail -->
<?php
        else: ?>
<div class="w-7 h-7 rounded-full bg-forest-600/50 flex items-center justify-center text-xs text-forest-300/50 border border-forest-400/20"><?php echo strtoupper(substr($scan['name'], 0, 1)); ?></div>  <!-- Initials avatar fallback -->
<?php
        endif; ?>
<span class="font-medium text-ivory-100"><?php echo htmlspecialchars($scan['name']); ?></span>  <!-- Employee name -->
</div>
</td>
<td class="px-4 sm:px-6 py-3 text-forest-300/60"><?php echo htmlspecialchars($scan['department']); ?></td>  <!-- Department -->
<td class="px-4 sm:px-6 py-3"><span class="px-2 py-0.5 rounded-lg text-xs font-semibold <?php echo $mc['bg'] . ' ' . $mc['text'] . ' border ' . $mc['border']; ?>"><?php echo htmlspecialchars($scan['meal_name']); ?></span></td>  <!-- Meal badge -->
<td class="px-4 sm:px-6 py-3"><?php echo(!empty($scan['extra_rice'])) ? '<span class="text-[10px] bg-gold-300/20 text-gold-300 px-1.5 py-0.5 rounded border border-gold-300/20">🍚 Yes</span>' : '<span class="text-forest-400/30 text-[10px]">—</span>'; ?></td>  <!-- Extra rice status -->
<td class="px-4 sm:px-6 py-3 text-forest-300/50"><?php echo date('h:i A', strtotime($scan['scanned_at'])); ?></td>  <!-- Formatted time -->
</tr>
<?php
    endforeach; ?>
<?php
endif; ?>
</tbody>
</table>
</div>
</div>

</div>
</div>

<!-- Page footer with branding -->
<footer class="text-center py-6 text-forest-400/30 text-xs tracking-widest uppercase">John Hay Hotels by LANDCO - Camp John Hay, Baguio City</footer>

<!-- ==================== LIVE REFRESH SCRIPT ==================== -->
<script>
// Meal type icons used for building dynamic table rows
const ICONS = { Breakfast: '🌅', Lunch: '☀️', Dinner: '🌙' };  // Map meal names to emojis

// Meal type color classes for styling dynamic badges
const COLORS = {  // Tailwind classes per meal type
    Breakfast: { bg: 'bg-gold-300/15',   text: 'text-gold-300',   border: 'border-gold-300/25' },
    Lunch:     { bg: 'bg-forest-300/15', text: 'text-forest-300', border: 'border-forest-300/25' },
    Dinner:    { bg: 'bg-purple-400/15', text: 'text-purple-300', border: 'border-purple-400/25' },
};

// Function to fetch recent scans from the API and update the table
async function refreshScans() {
    try {
        const res = await fetch('api/recent_scans.php');     // Call the recent scans API
        const data = await res.json();                       // Parse JSON response
        const tbody = document.getElementById('recent-scans-body');  // Get the table body element

        if (!data.scans || data.scans.length === 0) {        // Check if there are no scans
            tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-10 text-center text-forest-400/40">No scans recorded today yet.</td></tr>';  // Show empty message
            return;                                          // Exit function
        }

        // Build HTML rows from scan data
        let html = '';                                       // Initialize empty HTML string
        data.scans.forEach(s => {                            // Loop through each scan
            const mc = COLORS[s.meal] || COLORS.Breakfast;   // Get color config for this meal
            const avatar = s.photo                           // Check if employee has a photo
                ? `<img src="${s.photo}" class="w-7 h-7 rounded-full object-cover border border-forest-400/20" alt="">`  // Photo thumbnail
                : `<div class="w-7 h-7 rounded-full bg-forest-600/50 flex items-center justify-center text-xs text-forest-300/50 border border-forest-400/20">${s.name.charAt(0).toUpperCase()}</div>`;  // Initials fallback
            const riceTag = s.extra_rice ? '<span class="text-[10px] bg-gold-300/20 text-gold-300 px-1.5 py-0.5 rounded border border-gold-300/20">🍚 Yes</span>' : '<span class="text-forest-400/30 text-[10px]">—</span>';  // Extra rice badge
            html += `<tr class="hover:bg-forest-500/10 transition">  <!-- Hoverable row -->
                <td class="px-4 sm:px-6 py-3"><div class="flex items-center gap-2">${avatar}<span class="font-medium text-ivory-100">${s.name}</span></div></td>
                <td class="px-4 sm:px-6 py-3 text-forest-300/60">${s.department}</td>
                <td class="px-4 sm:px-6 py-3"><span class="px-2 py-0.5 rounded-lg text-xs font-semibold ${mc.bg} ${mc.text} border ${mc.border}">${s.meal}</span></td>
                <td class="px-4 sm:px-6 py-3">${riceTag}</td>
                <td class="px-4 sm:px-6 py-3 text-forest-300/50">${s.time}</td>
            </tr>`;                                          // Build row HTML
        });
        tbody.innerHTML = html;                              // Replace table body with new rows
    } catch (e) {                                            // Handle fetch errors silently
        console.error('Refresh error:', e);                  // Log error to console
    }
}

setInterval(refreshScans, 5000);                             // Auto-refresh every 5 seconds (5000ms)
</script>
</body>
</html>
