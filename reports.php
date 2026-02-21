<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
requireLogin();

$db = getDB();

$filterDate = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $filterDate = date('Y-m-d');
}
$isToday = ($filterDate === date('Y-m-d'));

// --- Summary counts ---
$stmtSummary = $db->prepare(
    'SELECT ms.meal_name, COUNT(*) AS total
     FROM meal_logs ml
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
     WHERE ml.scan_date = ?
     GROUP BY ms.meal_name
     ORDER BY ms.start_time'
);
$stmtSummary->execute([$filterDate]);
$summaryRaw = $stmtSummary->fetchAll();

$meals = ['Breakfast' => 0, 'Lunch' => 0, 'Dinner' => 0];
$mealIcons = ['Breakfast' => '🌅', 'Lunch' => '☀️', 'Dinner' => '🌙'];
$mealColors = [
    'Breakfast' => ['bg' => 'bg-gold-300/15', 'text' => 'text-gold-300', 'border' => 'border-gold-300/25'],
    'Lunch' => ['bg' => 'bg-forest-300/15', 'text' => 'text-forest-300', 'border' => 'border-forest-300/25'],
    'Dinner' => ['bg' => 'bg-purple-400/15', 'text' => 'text-purple-300', 'border' => 'border-purple-400/25'],
];
foreach ($summaryRaw as $row) {
    if (array_key_exists($row['meal_name'], $meals)) {
        $meals[$row['meal_name']] = (int)$row['total'];
    }
}
$grandTotal = array_sum($meals);

// --- Per-employee meal status ---
$shiftEntitlements = [
    'Morning' => ['Breakfast', 'Lunch'],
    'Afternoon' => ['Lunch', 'Dinner'],
    'Night' => ['Dinner', 'Breakfast'],
    'Flexible' => ['Breakfast', 'Lunch', 'Dinner'],
];

$allEmployees = $db->query(
    'SELECT id, name, department, shift FROM employees WHERE is_active = 1 ORDER BY name'
)->fetchAll();

// Get all meal logs for the selected date, keyed by employee_id + meal_name
$stmtEmpLogs = $db->prepare(
    'SELECT ml.employee_id, ms.meal_name, ml.scanned_at
     FROM meal_logs ml
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
     WHERE ml.scan_date = ?'
);
$stmtEmpLogs->execute([$filterDate]);
$empLogsRaw = $stmtEmpLogs->fetchAll();

$empMealMap = [];
foreach ($empLogsRaw as $log) {
    $empMealMap[$log['employee_id']][$log['meal_name']] = $log['scanned_at'];
}

// --- Detailed scan log ---
$stmtLogs = $db->prepare(
    'SELECT e.name, e.department, e.shift, ms.meal_name, ml.scan_date, ml.scanned_at
     FROM meal_logs ml
     JOIN employees      e  ON e.id  = ml.employee_id
     JOIN meal_schedules ms ON ms.id = ml.meal_schedule_id
     WHERE ml.scan_date = ?
     ORDER BY ml.scanned_at DESC'
);
$stmtLogs->execute([$filterDate]);
$logs = $stmtLogs->fetchAll();

$adminUsername = htmlspecialchars($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports - <?php echo date('M j, Y', strtotime($filterDate)); ?> | John Hay Hotels</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: {
  forest: {50:'#f0fdf4',100:'#dcfce7',200:'#bbf7d0',300:'#6EBF8B',400:'#40916C',500:'#2D6A4F',600:'#1B4332',700:'#143328',800:'#0D261D',900:'#081C15'},
  gold:   {50:'#FFF9E6',100:'#FFF0BF',200:'#FFE699',300:'#D4AF37',400:'#C9A84C',500:'#B8941F',600:'#9A7B0F',700:'#7D6300'},
  ivory:  {50:'#FEFDF8',100:'#FBF8EF',200:'#F5F0E1',300:'#EDE5D0'},
}}}}
</script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif}
h1,h2,h3{font-family:'Playfair Display',serif}
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2)}
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}
@media print{.no-print{display:none!important}body{background:#fff!important;color:#1a1a1a!important}.card{background:#f9f9f9!important;border:1px solid #ddd!important}table{color:#1a1a1a!important}th,td{border:1px solid #ccc}h1,h2,p,span{color:#1a1a1a!important}}
</style>
</head>
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>

<!-- NAVBAR -->
<nav class="no-print bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">
<div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
<div class="flex items-center gap-3">
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)"><svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg></div>
<div><span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span><span class="text-forest-300/50 text-xs ml-2">Management Reports</span></div>
</div>
<div class="flex items-center gap-4">
<span class="text-forest-300/40 text-sm"><?php echo $adminUsername; ?></span>
<a href="add_employee.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">HR Portal</a>
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>
</div></div></nav>

<div class="max-w-7xl mx-auto px-6 py-10 space-y-10">

<!-- HEADER + DATE FILTER -->
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
<div>
<h1 class="text-3xl font-bold text-ivory-50">Meal Report</h1>
<p class="text-forest-300/60 mt-1">Viewing data for <span class="text-gold-300 font-medium"><?php echo date('l, F j, Y', strtotime($filterDate)); ?></span></p>
</div>
<div class="no-print flex items-center gap-3 flex-wrap">
<form method="GET" action="reports.php" class="flex items-center gap-2">
<input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" max="<?php echo date('Y-m-d'); ?>" class="bg-forest-800/80 border border-forest-400/25 text-ivory-100 rounded-xl px-4 py-2.5 text-sm focus:border-gold-300/50 focus:outline-none transition">
<button type="submit" class="btn-gold text-forest-900 px-4 py-2.5 rounded-xl text-sm font-medium transition">Filter</button>
</form>
<a href="reports.php?date=<?php echo date('Y-m-d'); ?>" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2.5 rounded-xl transition text-ivory-200">Today</a>
<button onclick="window.print()" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2.5 rounded-xl transition text-ivory-200">Print</button>
</div></div>

<!-- SUMMARY CARDS -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
<?php foreach ($meals as $mealName => $count):
    $c = $mealColors[$mealName]; ?>
<div class="card rounded-2xl p-6 backdrop-blur-md <?php echo $c['border']; ?>">
<div class="text-3xl mb-2"><?php echo $mealIcons[$mealName]; ?></div>
<p class="text-xs <?php echo $c['text']; ?> font-medium tracking-wider uppercase"><?php echo $mealName; ?></p>
<p class="text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $count; ?></p>
</div>
<?php
endforeach; ?>
<div class="card rounded-2xl p-6 backdrop-blur-md border-gold-300/25">
<div class="text-3xl mb-2">🍽️</div>
<p class="text-xs text-gold-300 font-medium tracking-wider uppercase">Total Meals</p>
<p class="text-4xl font-bold text-ivory-50 mt-1 font-sans"><?php echo $grandTotal; ?></p>
</div></div>

<!-- ================================================================
     EMPLOYEE MEAL STATUS TABLE
================================================================= -->
<div class="card rounded-2xl overflow-hidden backdrop-blur-md">
<div class="px-6 py-5 border-b border-forest-400/15">
<h2 class="font-semibold text-lg text-ivory-100">Employee Meal Status <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($allEmployees); ?> employees)</span></h2>
<p class="text-forest-400/50 text-xs mt-1">Shows each employee's entitled meals and whether they have been claimed.</p>
</div>
<div class="overflow-x-auto">
<table class="w-full text-sm">
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">
<tr>
<th class="px-5 py-4 text-left font-medium">Employee</th>
<th class="px-5 py-4 text-left font-medium">Department</th>
<th class="px-5 py-4 text-left font-medium">Shift</th>
<th class="px-5 py-4 text-center font-medium">🌅 Breakfast</th>
<th class="px-5 py-4 text-center font-medium">☀️ Lunch</th>
<th class="px-5 py-4 text-center font-medium">🌙 Dinner</th>
</tr>
</thead>
<tbody class="divide-y divide-forest-400/10">
<?php foreach ($allEmployees as $emp):
    $shift = $emp['shift'];
    $entitled = $shiftEntitlements[$shift] ?? ['Breakfast', 'Lunch', 'Dinner'];
    $empLogs = $empMealMap[$emp['id']] ?? [];
?>
<tr class="hover:bg-forest-500/10 transition">
<td class="px-5 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($emp['name']); ?></td>
<td class="px-5 py-4 text-forest-300/60"><?php echo htmlspecialchars($emp['department']); ?></td>
<td class="px-5 py-4"><span class="px-2 py-1 rounded-lg text-xs font-semibold bg-gold-300/15 text-gold-300 border border-gold-300/20"><?php echo htmlspecialchars($shift); ?></span></td>
<?php foreach (['Breakfast', 'Lunch', 'Dinner'] as $mealType):
        $isEntitled = in_array($mealType, $entitled, true);
        $ateAt = $empLogs[$mealType] ?? null;
?>
<td class="px-5 py-4 text-center">
<?php if (!$isEntitled): ?>
    <span class="text-forest-400/25 text-xs">—</span>
<?php
        elseif ($ateAt): ?>
    <div>
        <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold bg-green-500/20 text-green-300 border border-green-500/25">✓ Eaten</span>
        <p class="text-forest-300/50 text-[10px] mt-0.5"><?php echo date('h:i A', strtotime($ateAt)); ?></p>
    </div>
<?php
        else: ?>
    <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold bg-red-500/15 text-red-300/70 border border-red-500/20">✗ Not yet</span>
<?php
        endif; ?>
</td>
<?php
    endforeach; ?>
</tr>
<?php
endforeach; ?>
<?php if (empty($allEmployees)): ?>
<tr><td colspan="6" class="px-5 py-14 text-center text-forest-400/40">No employees registered yet.</td></tr>
<?php
endif; ?>
</tbody></table></div></div>

<!-- DETAILED LOG TABLE -->
<div class="card rounded-2xl overflow-hidden backdrop-blur-md">
<div class="px-6 py-5 border-b border-forest-400/15">
<h2 class="font-semibold text-lg text-ivory-100">Scan Log <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($logs); ?> scans)</span></h2>
</div>
<div class="overflow-x-auto">
<table class="w-full text-sm">
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">
<tr><th class="px-6 py-4 text-left font-medium">#</th><th class="px-6 py-4 text-left font-medium">Employee</th><th class="px-6 py-4 text-left font-medium">Department</th><th class="px-6 py-4 text-left font-medium">Shift</th><th class="px-6 py-4 text-left font-medium">Meal</th><th class="px-6 py-4 text-left font-medium">Date</th><th class="px-6 py-4 text-left font-medium">Scanned At</th></tr>
</thead>
<tbody class="divide-y divide-forest-400/10">
<?php foreach ($logs as $i => $log):
    $mc = $mealColors[$log['meal_name']] ?? $mealColors['Breakfast']; ?>
<tr class="hover:bg-forest-500/10 transition">
<td class="px-6 py-4 text-forest-400/40 font-mono text-xs"><?php echo $i + 1; ?></td>
<td class="px-6 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($log['name']); ?></td>
<td class="px-6 py-4 text-forest-300/60"><?php echo htmlspecialchars($log['department']); ?></td>
<td class="px-6 py-4 text-forest-300/50"><?php echo htmlspecialchars($log['shift']); ?></td>
<td class="px-6 py-4"><span class="px-2.5 py-1 rounded-lg text-xs font-semibold <?php echo $mc['bg'] . ' ' . $mc['text'] . ' border ' . $mc['border']; ?>"><?php echo htmlspecialchars($log['meal_name']); ?></span></td>
<td class="px-6 py-4 text-forest-300/50"><?php echo date('M j, Y', strtotime($log['scan_date'])); ?></td>
<td class="px-6 py-4 text-forest-300/50"><?php echo date('h:i:s A', strtotime($log['scanned_at'])); ?></td>
</tr>
<?php
endforeach; ?>
<?php if (empty($logs)): ?>
<tr><td colspan="7" class="px-6 py-14 text-center text-forest-400/40">No meal logs found for this date.</td></tr>
<?php
endif; ?>
</tbody></table></div></div>

</div>
<footer class="no-print text-center py-6 text-forest-400/30 text-xs tracking-widest uppercase">John Hay Hotels by LANDCO - Camp John Hay, Baguio City</footer>
</body></html>
