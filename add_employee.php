<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';
requireLogin();

$db      = getDB();
$success = null;
$error   = '';
$newEmp  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name']       ?? '');
    $department = trim($_POST['department'] ?? '');
    $shift      = trim($_POST['shift']      ?? '');
    $validShifts = ['Morning', 'Afternoon', 'Night', 'Flexible'];

    if ($name === '' || $department === '' || !in_array($shift, $validShifts, true)) {
        $error = 'Please fill in all fields correctly.';
    } else {
        $uuid = bin2hex(random_bytes(16));
        try {
            $stmt = $db->prepare('INSERT INTO employees (uuid, name, department, shift) VALUES (?, ?, ?, ?)');
            $stmt->execute([$uuid, $name, $department, $shift]);
            $newEmp = ['uuid' => $uuid, 'name' => $name, 'department' => $department, 'shift' => $shift, 'qr_data' => 'EMP-' . $uuid];
            $success = true;
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}

$employees = $db->query('SELECT id, uuid, name, department, shift, created_at FROM employees WHERE is_active = 1 ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HR Portal - John Hay Hotels Employee Meal Tracker</title>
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
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2);transition:transform .15s,box-shadow .15s}
.card:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(0,0,0,.3)}
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}
@media print{.no-print{display:none!important}body{background:#fff!important}}
</style>
</head>
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>
<nav class="no-print bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">
<div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
<div class="flex items-center gap-3">
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)"><svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg></div>
<div><span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span><span class="text-forest-300/50 text-xs ml-2">HR Portal</span></div>
</div>
<div class="flex items-center gap-4">
<a href="reports.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Reports</a>
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>
</div></div></nav>

<div class="max-w-7xl mx-auto px-6 py-10 space-y-10">
<div>
<h1 class="text-3xl font-bold text-ivory-50">Employee Registration</h1>
<p class="text-forest-300/60 mt-1">Add new team members and generate their meal identification QR codes.</p>
</div>

<div class="grid lg:grid-cols-2 gap-8">
<div class="no-print card rounded-2xl p-8 backdrop-blur-md">
<h2 class="text-xl font-semibold text-ivory-100 mb-6">New Employee</h2>
<?php if ($error): ?>
<div class="bg-red-900/30 border border-red-500/30 text-red-300 text-sm rounded-xl px-4 py-3 mb-5"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<form method="POST" action="add_employee.php" class="space-y-5">
<div>
<label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Full Name</label>
<input id="emp-name" name="name" type="text" required placeholder="e.g. Maria Santos" class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 placeholder-forest-400/40 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
</div>
<div>
<label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Department</label>
<input id="emp-dept" name="department" type="text" required placeholder="e.g. Housekeeping, F&B, Front Office" class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 placeholder-forest-400/40 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
</div>
<div>
<label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Shift</label>
<select id="emp-shift" name="shift" required class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
<option value="" class="bg-forest-800">-- Select Shift --</option>
<option value="Morning" class="bg-forest-800">Morning (6 AM - 2 PM)</option>
<option value="Afternoon" class="bg-forest-800">Afternoon (2 PM - 10 PM)</option>
<option value="Night" class="bg-forest-800">Night (10 PM - 6 AM)</option>
<option value="Flexible" class="bg-forest-800">Flexible</option>
</select>
</div>
<button type="submit" id="register-btn" class="btn-gold w-full text-forest-900 font-semibold py-3 rounded-xl transition-all duration-200 text-sm tracking-wide">Register and Generate QR</button>
</form>
</div>

<?php if ($success && $newEmp): ?>
<div id="qr-result" class="card rounded-2xl p-8 flex flex-col items-center text-center backdrop-blur-md border-gold-300/30">
<div class="bg-forest-400/20 text-forest-300 text-sm font-semibold px-4 py-1.5 rounded-full mb-4 border border-forest-400/20">Employee Registered</div>
<h3 class="text-2xl font-bold text-ivory-50 mb-1"><?php echo htmlspecialchars($newEmp['name']); ?></h3>
<p class="text-forest-300/60 text-sm mb-6"><?php echo htmlspecialchars($newEmp['department']); ?> - <?php echo htmlspecialchars($newEmp['shift']); ?> Shift</p>
<div class="bg-white rounded-2xl p-3 shadow-lg mb-4">
<img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($newEmp['qr_data']); ?>&margin=8&color=1B4332&bgcolor=FFFFFF" alt="QR Code" class="w-48 h-48">
</div>
<p class="text-forest-400/50 font-mono text-xs mb-6"><?php echo htmlspecialchars($newEmp['qr_data']); ?></p>
<button onclick="window.print()" id="print-qr-btn" class="no-print btn-gold text-forest-900 font-semibold px-6 py-3 rounded-xl transition text-sm">Print QR Badge</button>
</div>
<?php else: ?>
<div class="card rounded-2xl p-8 flex flex-col items-center justify-center text-center backdrop-blur-md" style="border-style:dashed">
<div class="w-20 h-20 rounded-2xl flex items-center justify-center mb-4" style="background:rgba(64,145,108,0.1)">
<svg class="w-10 h-10 text-forest-400/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
</div>
<p class="text-forest-400/50 text-sm">QR code will appear here after registering an employee.</p>
</div>
<?php endif; ?>
</div>

<div class="no-print card rounded-2xl overflow-hidden backdrop-blur-md">
<div class="px-6 py-5 border-b border-forest-400/15 flex items-center justify-between">
<h2 class="font-semibold text-lg text-ivory-100">All Active Employees <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($employees); ?>)</span></h2>
</div>
<div class="overflow-x-auto">
<table class="w-full text-sm">
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">
<tr><th class="px-6 py-4 text-left font-medium">Name</th><th class="px-6 py-4 text-left font-medium">Department</th><th class="px-6 py-4 text-left font-medium">Shift</th><th class="px-6 py-4 text-left font-medium">UUID</th><th class="px-6 py-4 text-left font-medium">Registered</th></tr>
</thead>
<tbody class="divide-y divide-forest-400/10">
<?php foreach ($employees as $emp): ?>
<tr class="hover:bg-forest-500/10 transition">
<td class="px-6 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($emp['name']); ?></td>
<td class="px-6 py-4 text-forest-300/60"><?php echo htmlspecialchars($emp['department']); ?></td>
<td class="px-6 py-4"><span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gold-300/15 text-gold-300 border border-gold-300/20"><?php echo htmlspecialchars($emp['shift']); ?></span></td>
<td class="px-6 py-4 font-mono text-xs text-forest-400/40"><?php echo htmlspecialchars(substr($emp['uuid'], 0, 16)); ?>...</td>
<td class="px-6 py-4 text-forest-300/50"><?php echo date('M j, Y', strtotime($emp['created_at'])); ?></td>
</tr>
<?php endforeach; ?>
<?php if (empty($employees)): ?>
<tr><td colspan="5" class="px-6 py-12 text-center text-forest-400/40">No employees registered yet.</td></tr>
<?php endif; ?>
</tbody></table></div></div>
</div>
<footer class="no-print text-center py-6 text-forest-400/30 text-xs tracking-widest uppercase">John Hay Hotels by LANDCO - Camp John Hay, Baguio City</footer>
</body></html>
