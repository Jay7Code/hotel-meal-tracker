<?php
// ============================================================
// reports.php — Meal Reports with Date Range & Department Filter
// Shows meal summary cards, employee meal status, and scan log
// Supports CSV export, date range, and department filtering
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

require_once __DIR__ . '/config/auth.php'; // Load authentication helper functions
require_once __DIR__ . '/config/db.php'; // Load database connection helper
requireLogin(); // Redirect to login.php if admin is not authenticated

$db = getDB(); // Get the PDO database connection

// --- Read filter parameters from URL query string ---
$startDate = $_GET['start'] ?? $_GET['date'] ?? date('Y-m-d'); // Start date filter (defaults to today)
$endDate = $_GET['end'] ?? $_GET['date'] ?? date('Y-m-d'); // End date filter (defaults to today)
$department = $_GET['department'] ?? ''; // Department filter (empty string = all departments)

// Validate date formats — reset to today if format is invalid
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) { // Check start date matches YYYY-MM-DD format
    $startDate = date('Y-m-d'); // Reset to today if invalid
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) { // Check end date matches YYYY-MM-DD format
    $endDate = date('Y-m-d'); // Reset to today if invalid
}

$isSingleDay = ($startDate === $endDate); // Boolean: true if viewing a single day, false if range
$isToday = ($startDate === date('Y-m-d') && $endDate === date('Y-m-d')); // Boolean: true if viewing today

// --- Get list of all departments for the filter dropdown ---
$departments = $db->query( // Query the database for unique department names
    'SELECT DISTINCT department FROM employees WHERE is_active = 1 ORDER BY department' // Only active employees, sorted alphabetically
)->fetchAll(PDO::FETCH_COLUMN); // Fetch as a flat array of department name strings

// --- Summary counts: how many of each meal were served (with optional department filter) ---
$summarySQL = 'SELECT ms.meal_name, COUNT(*) AS total  -- Count meals grouped by type
               FROM meal_logs ml                       -- From the meal_logs table
               JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id  -- Join to get meal names
               JOIN employees e ON e.id = ml.employee_id  -- Join employees for department filtering
               WHERE ml.scan_date BETWEEN ? AND ?'; // Filter by date range
$summaryParams = [$startDate, $endDate]; // Parameters for the prepared statement

if ($department !== '') { // If a specific department filter is selected
    $summarySQL .= ' AND e.department = ?'; // Add department condition to the WHERE clause
    $summaryParams[] = $department; // Add department value to parameters array
}
$summarySQL .= ' GROUP BY ms.meal_name ORDER BY ms.start_time'; // Group results by meal type, order by time

$stmtSummary = $db->prepare($summarySQL); // Prepare the SQL statement
$stmtSummary->execute($summaryParams); // Execute with the parameter values
$summaryRaw = $stmtSummary->fetchAll(); // Fetch all result rows

// Build meal counts as an associative array with defaults of 0
$meals = ['Breakfast' => 0, 'Lunch' => 0, 'Dinner' => 0]; // Initialize all meal counts to zero
$mealIcons = ['Breakfast' => '🌅', 'Lunch' => '☀️', 'Dinner' => '🌙']; // Emoji icons for each meal type
$mealColors = [ // Tailwind CSS color classes for each meal type
    'Breakfast' => ['bg' => 'bg-gold-300/15', 'text' => 'text-gold-300', 'border' => 'border-gold-300/25'], // Gold colors for Breakfast
    'Lunch' => ['bg' => 'bg-forest-300/15', 'text' => 'text-forest-300', 'border' => 'border-forest-300/25'], // Green colors for Lunch
    'Dinner' => ['bg' => 'bg-purple-400/15', 'text' => 'text-purple-300', 'border' => 'border-purple-400/25'], // Purple colors for Dinner
];
foreach ($summaryRaw as $row) { // Loop through the query results
    if (array_key_exists($row['meal_name'], $meals)) { // Check if it's a known meal type
        $meals[$row['meal_name']] = (int)$row['total']; // Update the count for this meal type
    }
}
$grandTotal = array_sum($meals); // Calculate the grand total of all meals served

// Detect if extra_rice column exists (migration may not have been run yet)
$hasExtraRice = false;
try {
    $db->query('SELECT extra_rice FROM meal_logs LIMIT 0');
    $hasExtraRice = true;
}
catch (PDOException $e) {
}
$riceCol = $hasExtraRice ? ', ml.extra_rice' : ''; // Only select extra_rice if it exists

// --- Extra rice count ---
$extraRiceCount = 0; // Default to 0
try {
    $extraRiceSQL = 'SELECT COUNT(*) FROM meal_logs ml JOIN employees e ON e.id = ml.employee_id WHERE ml.scan_date BETWEEN ? AND ? AND ml.extra_rice = 1';
    $extraRiceParams = [$startDate, $endDate];
    if ($department !== '') {
        $extraRiceSQL .= ' AND e.department = ?';
        $extraRiceParams[] = $department;
    }
    $stmtRice = $db->prepare($extraRiceSQL);
    $stmtRice->execute($extraRiceParams);
    $extraRiceCount = (int)$stmtRice->fetchColumn();
}
catch (PDOException $e) { /* extra_rice column may not exist yet */
}

// --- Per-employee meal status: shows which meals each employee has claimed ---
$shiftEntitlements = [ // Define which meals each shift type is entitled to
    'Morning' => ['Breakfast', 'Lunch'], // Morning shift gets Breakfast and Lunch
    'Afternoon' => ['Lunch', 'Dinner'], // Afternoon shift gets Lunch and Dinner
    'Night' => ['Dinner', 'Breakfast'], // Night shift gets Dinner and Breakfast
    'Flexible' => ['Breakfast', 'Lunch', 'Dinner'], // Flexible shift gets all three meals
];

// Query all active employees, optionally filtered by department
$empSQL = 'SELECT id, name, department, shift FROM employees WHERE is_active = 1'; // Base query for active employees
$empParams = []; // Initialize empty parameters array
if ($department !== '') { // If department filter is active
    $empSQL .= ' AND department = ?'; // Add department condition to WHERE clause
    $empParams[] = $department; // Add department to parameters
}
$empSQL .= ' ORDER BY name'; // Sort employees alphabetically by name
$stmtEmp = $db->prepare($empSQL); // Prepare the employee query
$stmtEmp->execute($empParams); // Execute with parameters
$allEmployees = $stmtEmp->fetchAll(); // Fetch all matching employee records

// Get all meal logs for the date range to check who ate what
$empLogSQL = "SELECT ml.employee_id, ms.meal_name, ml.scanned_at{$riceCol}
              FROM meal_logs ml
              JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
              WHERE ml.scan_date BETWEEN ? AND ?";
$empLogParams = [$startDate, $endDate]; // Date range parameters

$stmtEmpLogs = $db->prepare($empLogSQL); // Prepare the meal log query
$stmtEmpLogs->execute($empLogParams); // Execute with date range
$empLogsRaw = $stmtEmpLogs->fetchAll(); // Fetch all meal log records

// Build a lookup map: empMealMap[employee_id][meal_name] = scanned_at timestamp
$empMealMap = []; // Initialize empty lookup map
foreach ($empLogsRaw as $log) { // Loop through all meal log records
    $empMealMap[$log['employee_id']][$log['meal_name']] = [
        'scanned_at' => $log['scanned_at'],
        'extra_rice' => $log['extra_rice'] ?? 0,
    ]; // Map employee+meal to scan details including extra rice
}

// --- Detailed scan log: the full list of scans (bottom table) ---
$logSQL = "SELECT e.name, e.department, e.shift, ms.meal_name, ml.scan_date, ml.scanned_at{$riceCol}
           FROM meal_logs ml
           JOIN employees e ON e.id = ml.employee_id
           JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
           WHERE ml.scan_date BETWEEN ? AND ?";
$logParams = [$startDate, $endDate]; // Date range parameters

if ($department !== '') { // If department filter is active
    $logSQL .= ' AND e.department = ?'; // Add department condition to WHERE clause
    $logParams[] = $department; // Add department to parameters
}
$logSQL .= ' ORDER BY ml.scanned_at DESC'; // Sort by most recent scan first

$stmtLogs = $db->prepare($logSQL); // Prepare the scan log query
$stmtLogs->execute($logParams); // Execute with parameters
$logs = $stmtLogs->fetchAll(); // Fetch all scan log entries

// Get admin username from session for display in the navigation bar
$adminUsername = htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); // Sanitize username for HTML output

// Build CSV export URL with the current active filters applied
$csvUrl = 'export_csv.php?start=' . urlencode($startDate) . '&end=' . urlencode($endDate); // Base CSV download URL
if ($department !== '') { // If department filter is active
    $csvUrl .= '&department=' . urlencode($department); // Append department parameter to CSV URL
}
?>
<!-- ============================================================ -->
<!-- HTML output begins here                                      -->
<!-- ============================================================ -->
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">                          <!-- Character encoding for proper text display -->
<meta name="viewport" content="width=device-width, initial-scale=1.0">  <!-- Mobile responsive viewport settings -->
<!-- Dynamic page title showing the date or date range being viewed -->
<title>Reports — <?php echo date('M j, Y', strtotime($startDate)); ?><?php echo $isSingleDay ? '' : ' to ' . date('M j, Y', strtotime($endDate)); ?> | John Hay Hotels</title>
<script src="https://cdn.tailwindcss.com"></script>  <!-- Tailwind CSS framework loaded from CDN -->
<script>
// Custom Tailwind color palette matching John Hay Hotels branding
tailwind.config = { theme: { extend: { colors: {
  forest: {50:'#f0fdf4',100:'#dcfce7',200:'#bbf7d0',300:'#6EBF8B',400:'#40916C',500:'#2D6A4F',600:'#1B4332',700:'#143328',800:'#0D261D',900:'#081C15'},  // Forest green palette (primary brand color)
  gold:   {50:'#FFF9E6',100:'#FFF0BF',200:'#FFE699',300:'#D4AF37',400:'#C9A84C',500:'#B8941F',600:'#9A7B0F',700:'#7D6300'},  // Gold accent palette (premium look)
  ivory:  {50:'#FEFDF8',100:'#FBF8EF',200:'#F5F0E1',300:'#EDE5D0'},  // Ivory/cream palette (text and backgrounds)
}}}}
</script>
<!-- Google Fonts: Playfair Display for headings, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif}             /* Default body font — clean sans-serif */
h1,h2,h3{font-family:'Playfair Display',serif}   /* Headings use elegant serif font */
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2)}  /* Semi-transparent glassmorphism card */
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}  /* Gold gradient button with glow shadow */
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}  /* Button hover: stronger glow + slight lift */
/* Print-friendly styles: hide navigation elements and use white background for printing */
@media print{.no-print{display:none!important}body{background:#fff!important;color:#1a1a1a!important}.card{background:#f9f9f9!important;border:1px solid #ddd!important}table{color:#1a1a1a!important}th,td{border:1px solid #ccc}h1,h2,p,span{color:#1a1a1a!important}}
</style>
</head>
<!-- Page body with dark forest green diagonal gradient background -->
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<!-- Decorative top gold accent line spanning full width -->
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>

<!-- ==================== NAVIGATION BAR ==================== -->
<nav class="no-print bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">  <!-- Sticky glassmorphism navbar, hidden when printing -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">  <!-- Centered container with responsive padding -->
<!-- Left side: Hotel logo and page identifier -->
<div class="flex items-center gap-3">
<!-- Pine tree logo icon inside a gold-tinted rounded container -->
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)">
<svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg>  <!-- Pine tree SVG icon -->
</div>
<div>
<span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span>  <!-- Brand name text -->
<span class="text-forest-300/50 text-xs ml-2">Management Reports</span>  <!-- Page identifier label -->
</div>
</div>
<!-- Right side: Admin username and navigation links -->
<div class="flex items-center gap-2 sm:gap-4 flex-wrap">
<span class="text-forest-300/40 text-sm hidden sm:inline"><?php echo $adminUsername; ?></span>  <!-- Show admin username on desktop (hidden on mobile) -->
<a href="dashboard.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Dashboard</a>  <!-- Link to Dashboard page -->
<a href="add_employee.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">HR Portal</a>  <!-- Link to HR Portal (employee management) -->
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-3 sm:px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>  <!-- Sign out button with hover effect -->
</div></div></nav>

<!-- ==================== MAIN CONTENT AREA ==================== -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 sm:space-y-10">

<!-- Page header showing the report title and active date/department filters -->
<div class="flex flex-col gap-4">
<div>
<h1 class="text-2xl sm:text-3xl font-bold text-ivory-50">Meal Report</h1>  <!-- Main page title -->
<p class="text-forest-300/60 mt-1">Viewing data for
<?php if ($isSingleDay): ?>  <!-- If viewing a single day, show the full date -->
<span class="text-gold-300 font-medium"><?php echo date('l, F j, Y', strtotime($startDate)); ?></span>  <!-- e.g. "Friday, February 21, 2026" -->
<?php
else: ?>  <!-- If viewing a date range, show both dates in shorter format -->
<span class="text-gold-300 font-medium"><?php echo date('M j, Y', strtotime($startDate)); ?> — <?php echo date('M j, Y', strtotime($endDate)); ?></span>  <!-- e.g. "Feb 21, 2026 — Feb 28, 2026" -->
<?php
endif; ?>
<?php if ($department !== ''): ?>  <!-- If a department filter is active, show which department -->
<span class="ml-2 text-forest-300/50">· Department: <span class="text-gold-300"><?php echo htmlspecialchars($department); ?></span></span>
<?php
endif; ?>
</p>
</div>

<!-- ==================== FILTER CONTROLS ==================== -->
<div class="no-print flex flex-wrap items-end gap-3">  <!-- Filter bar, hidden when printing -->
<!-- Date and department filter form -->
<form method="GET" action="reports.php" class="flex flex-wrap items-end gap-2 sm:gap-3">  <!-- Submits filters via URL query parameters -->
<!-- Start date picker input -->
<div>
<label class="block text-forest-300/50 text-[10px] font-medium mb-1 uppercase tracking-wider">From</label>  <!-- "From" label for start date -->
<input type="date" name="start" value="<?php echo htmlspecialchars($startDate); ?>" max="<?php echo date('Y-m-d'); ?>"
       class="bg-forest-800/80 border border-forest-400/25 text-ivory-100 rounded-xl px-3 py-2 text-sm focus:border-gold-300/50 focus:outline-none transition">  <!-- Date input with max set to today -->
</div>
<!-- End date picker input -->
<div>
<label class="block text-forest-300/50 text-[10px] font-medium mb-1 uppercase tracking-wider">To</label>  <!-- "To" label for end date -->
<input type="date" name="end" value="<?php echo htmlspecialchars($endDate); ?>" max="<?php echo date('Y-m-d'); ?>"
       class="bg-forest-800/80 border border-forest-400/25 text-ivory-100 rounded-xl px-3 py-2 text-sm focus:border-gold-300/50 focus:outline-none transition">  <!-- Date input with max set to today -->
</div>
<!-- Department filter dropdown -->
<div>
<label class="block text-forest-300/50 text-[10px] font-medium mb-1 uppercase tracking-wider">Department</label>  <!-- Department label -->
<select name="department" class="bg-forest-800/80 border border-forest-400/25 text-ivory-100 rounded-xl px-3 py-2 text-sm focus:border-gold-300/50 focus:outline-none transition">  <!-- Department dropdown select -->
<option value="" class="bg-forest-800">All Departments</option>  <!-- Default option: show all departments -->
<?php foreach ($departments as $dept): ?>  <!-- Loop through each department from the database -->
<option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $department === $dept ? 'selected' : ''; ?> class="bg-forest-800">
<?php echo htmlspecialchars($dept); ?>  <!-- Display department name as option text -->
</option>
<?php
endforeach; ?>
</select>
</div>
<!-- Apply filter button -->
<button type="submit" class="btn-gold text-forest-900 px-4 py-2 rounded-xl text-sm font-medium transition">Filter</button>  <!-- Gold button to submit the filter form -->
</form>
<!-- Quick action buttons (outside the form) -->
<a href="reports.php?start=<?php echo date('Y-m-d'); ?>&end=<?php echo date('Y-m-d'); ?>" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-xl transition text-ivory-200">Today</a>  <!-- Quick link to reset to today's date -->
<a href="<?php echo htmlspecialchars($csvUrl); ?>" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-xl transition text-ivory-200 flex items-center gap-1.5">
<span>📥</span> Export CSV  <!-- Download button to export current view as CSV file -->
</a>
<button onclick="window.print()" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-xl transition text-ivory-200">Print</button>  <!-- Button to open browser print dialog -->
</div>
</div>

<!-- ==================== MEAL SUMMARY CARDS ==================== -->
<!-- Grid of cards showing counts for Breakfast, Lunch, Dinner, Extra Rice, and Total -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 sm:gap-5">  <!-- Responsive grid: 2 mobile, 5 desktop -->
<?php foreach ($meals as $mealName => $count):
    $c = $mealColors[$mealName]; ?>  <!-- Loop through each meal type with its color config -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md <?php echo $c['border']; ?>">  <!-- Meal count card -->
<div class="text-2xl sm:text-3xl mb-2"><?php echo $mealIcons[$mealName]; ?></div>  <!-- Meal emoji icon -->
<p class="text-xs <?php echo $c['text']; ?> font-medium tracking-wider uppercase"><?php echo $mealName; ?></p>  <!-- Meal name -->
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $count; ?></p>  <!-- Meal count -->
</div>
<?php
endforeach; ?>
<!-- Extra Rice card -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md border-gold-300/15">
<div class="text-2xl sm:text-3xl mb-2">🍚</div>  <!-- Rice emoji -->
<p class="text-xs text-gold-300/80 font-medium tracking-wider uppercase">Extra Rice</p>
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $extraRiceCount; ?></p>
</div>
<!-- Total meals served card -->
<div class="card rounded-2xl p-4 sm:p-6 backdrop-blur-md border-gold-300/25">
<div class="text-2xl sm:text-3xl mb-2">🍽️</div>  <!-- Plate emoji icon for total -->
<p class="text-xs text-gold-300 font-medium tracking-wider uppercase">Total Meals</p>
<p class="text-3xl sm:text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $grandTotal; ?></p>
</div></div>

<!-- ==================== EMPLOYEE MEAL STATUS TABLE ==================== -->
<!-- Shows each employee's entitled meals and whether they have been claimed -->
<div class="card rounded-2xl overflow-hidden backdrop-blur-md">  <!-- Card container for the employee status table -->
<div class="px-4 sm:px-6 py-5 border-b border-forest-400/15">  <!-- Card header with title -->
<h2 class="font-semibold text-lg text-ivory-100">Employee Meal Status <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($allEmployees); ?> employees)</span></h2>  <!-- Title showing employee count -->
<p class="text-forest-400/50 text-xs mt-1">Shows each employee's entitled meals and whether they have been claimed.</p>  <!-- Description text -->
</div>
<div class="overflow-x-auto">  <!-- Horizontal scroll wrapper for mobile responsiveness -->
<table class="w-full text-sm">  <!-- Full-width data table -->
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">  <!-- Table header with dark background -->
<tr>
<th class="px-4 sm:px-5 py-4 text-left font-medium">Employee</th>  <!-- Employee name column header -->
<th class="px-4 sm:px-5 py-4 text-left font-medium">Department</th>  <!-- Department column header -->
<th class="px-4 sm:px-5 py-4 text-left font-medium">Shift</th>  <!-- Shift column header -->
<th class="px-4 sm:px-5 py-4 text-center font-medium">🌅 Breakfast</th>  <!-- Breakfast status column header -->
<th class="px-4 sm:px-5 py-4 text-center font-medium">☀️ Lunch</th>  <!-- Lunch status column header -->
<th class="px-4 sm:px-5 py-4 text-center font-medium">🌙 Dinner</th>  <!-- Dinner status column header -->
</tr>
</thead>
<tbody class="divide-y divide-forest-400/10">  <!-- Table body with row dividers -->
<?php foreach ($allEmployees as $emp): // Loop through each employee record
    $shift = $emp['shift']; // Get this employee's shift type
    $entitled = $shiftEntitlements[$shift] ?? ['Breakfast', 'Lunch', 'Dinner']; // Get which meals this shift is entitled to
    $empLogs = $empMealMap[$emp['id']] ?? []; // Get this employee's meal logs for the period (empty array if none)
?>
<tr class="hover:bg-forest-500/10 transition">  <!-- Table row with hover highlight effect -->
<td class="px-4 sm:px-5 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($emp['name']); ?></td>  <!-- Employee full name -->
<td class="px-4 sm:px-5 py-4 text-forest-300/60"><?php echo htmlspecialchars($emp['department']); ?></td>  <!-- Department name -->
<td class="px-4 sm:px-5 py-4"><span class="px-2 py-1 rounded-lg text-xs font-semibold bg-gold-300/15 text-gold-300 border border-gold-300/20"><?php echo htmlspecialchars($shift); ?></span></td>  <!-- Shift type displayed as a gold badge -->
<?php foreach (['Breakfast', 'Lunch', 'Dinner'] as $mealType): // Loop through each meal type column
        $isEntitled = in_array($mealType, $entitled, true); // Check entitlement
        $mealData = $empLogs[$mealType] ?? null; // Get meal data if claimed
        $ateAt = $mealData ? ($mealData['scanned_at'] ?? $mealData) : null; // Get scan time (handle both old and new format)
        $hasRice = $mealData ? ($mealData['extra_rice'] ?? 0) : 0; // Check if extra rice was claimed
?>
<td class="px-4 sm:px-5 py-4 text-center">  <!-- Meal status cell -->
<?php if (!$isEntitled): ?>  <!-- Not entitled -->
    <span class="text-forest-400/25 text-xs">—</span>
<?php
        elseif ($ateAt): ?>  <!-- Entitled AND claimed -->
    <div>
        <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold bg-green-500/20 text-green-300 border border-green-500/25">✓ Eaten</span>
        <?php if ($hasRice): ?><span class="inline-block ml-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-gold-300/20 text-gold-300 border border-gold-300/20">🍚 Rice</span><?php
            endif; ?>
        <p class="text-forest-300/50 text-[10px] mt-0.5"><?php echo date('h:i A', strtotime($ateAt)); ?></p>
    </div>
<?php
        else: ?>  <!-- Entitled but NOT claimed -->
    <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold bg-red-500/15 text-red-300/70 border border-red-500/20">✗ Not yet</span>
<?php
        endif; ?>
</td>
<?php
    endforeach; ?>  <!-- End of meal type column loop -->
</tr>
<?php
endforeach; ?>  <!-- End of employee row loop -->
<?php if (empty($allEmployees)): ?>  <!-- If no employees match the current filters -->
<tr><td colspan="6" class="px-5 py-14 text-center text-forest-400/40">No employees registered yet.</td></tr>  <!-- Empty state message spanning all columns -->
<?php
endif; ?>
</tbody></table></div></div>

<!-- ==================== DETAILED SCAN LOG TABLE ==================== -->
<!-- Complete chronological log of all meal scans for the selected period -->
<div class="card rounded-2xl overflow-hidden backdrop-blur-md">  <!-- Card container for the scan log -->
<div class="px-4 sm:px-6 py-5 border-b border-forest-400/15">  <!-- Card header -->
<h2 class="font-semibold text-lg text-ivory-100">Scan Log <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($logs); ?> scans)</span></h2>  <!-- Title showing total scan count -->
</div>
<div class="overflow-x-auto">  <!-- Horizontal scroll wrapper for mobile -->
<table class="w-full text-sm">  <!-- Full-width scan log table -->
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">  <!-- Table header row -->
<tr>
<th class="px-4 sm:px-6 py-4 text-left font-medium">#</th>  <!-- Row number column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Employee</th>  <!-- Employee name column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Department</th>  <!-- Department column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Shift</th>  <!-- Shift type column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Meal</th>  <!-- Meal type column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Rice</th>  <!-- Extra rice column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Date</th>  <!-- Scan date column -->
<th class="px-4 sm:px-6 py-4 text-left font-medium">Scanned At</th>  <!-- Exact scan time column -->
</tr>
</thead>
<tbody class="divide-y divide-forest-400/10">  <!-- Table body with row dividers -->
<?php foreach ($logs as $i => $log):
    $mc = $mealColors[$log['meal_name']] ?? $mealColors['Breakfast']; ?>  <!-- Loop through each scan log entry -->
<tr class="hover:bg-forest-500/10 transition">  <!-- Hoverable table row -->
<td class="px-4 sm:px-6 py-4 text-forest-400/40 font-mono text-xs"><?php echo $i + 1; ?></td>  <!-- Row number -->
<td class="px-4 sm:px-6 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($log['name']); ?></td>  <!-- Employee name -->
<td class="px-4 sm:px-6 py-4 text-forest-300/60"><?php echo htmlspecialchars($log['department']); ?></td>  <!-- Department -->
<td class="px-4 sm:px-6 py-4 text-forest-300/50"><?php echo htmlspecialchars($log['shift']); ?></td>  <!-- Shift -->
<td class="px-4 sm:px-6 py-4"><span class="px-2.5 py-1 rounded-lg text-xs font-semibold <?php echo $mc['bg'] . ' ' . $mc['text'] . ' border ' . $mc['border']; ?>"><?php echo htmlspecialchars($log['meal_name']); ?></span></td>  <!-- Meal badge -->
<td class="px-4 sm:px-6 py-4"><?php echo(!empty($log['extra_rice'])) ? '<span class="text-[10px] bg-gold-300/20 text-gold-300 px-1.5 py-0.5 rounded border border-gold-300/20">🍚 Yes</span>' : '<span class="text-forest-400/30 text-[10px]">—</span>'; ?></td>  <!-- Extra rice status -->
<td class="px-4 sm:px-6 py-4 text-forest-300/50"><?php echo date('M j, Y', strtotime($log['scan_date'])); ?></td>  <!-- Date -->
<td class="px-4 sm:px-6 py-4 text-forest-300/50"><?php echo date('h:i:s A', strtotime($log['scanned_at'])); ?></td>  <!-- Time -->
</tr>
<?php
endforeach; ?>  <!-- End of scan log loop -->
<?php if (empty($logs)): ?>  <!-- If no scan logs found for the selected period -->
<tr><td colspan="8" class="px-6 py-14 text-center text-forest-400/40">No meal logs found for this period.</td></tr>  <!-- Empty state message -->
<?php
endif; ?>
</tbody></table></div></div>

</div>
<!-- Page footer with hotel branding -->
<footer class="no-print text-center py-6 text-forest-400/30 text-xs tracking-widest uppercase">John Hay Hotels by LANDCO - Camp John Hay, Baguio City</footer>
</body></html>
