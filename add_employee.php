<?php
// ============================================================
// add_employee.php — HR Portal (Employee Registration)
// Register new employees and generate their QR codes
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

require_once __DIR__ . '/config/auth.php'; // Load authentication helper functions (requireLogin, isLoggedIn)
require_once __DIR__ . '/config/db.php'; // Load database connection helper (getDB function)
requireLogin(); // Redirect to login.php if admin is not authenticated

$db = getDB(); // Get the PDO database connection instance
$success = null; // Track registration outcome: null = no attempt, true = success
$error = ''; // Error message string (empty = no error occurred)
$newEmp = null; // Store newly registered employee data for QR display (null = none)
$editingEmp = null;

// --- Handle Delete (Soft Delete) ---
if (isset($_GET['delete_id'])) {
    $stmt = $db->prepare('UPDATE employees SET is_active = 0 WHERE id = ?');
    $stmt->execute([$_GET['delete_id']]);
    header('Location: add_employee.php?deleted=1');
    exit;
}

// --- Handle Remove Photo ---
if (isset($_GET['remove_photo_id'])) {
    $stmt = $db->prepare('UPDATE employees SET photo_path = NULL WHERE id = ?');
    $stmt->execute([$_GET['remove_photo_id']]);
    header('Location: add_employee.php?edit_id=' . $_GET['remove_photo_id'] . '&photo_removed=1');
    exit;
}

// --- Handle Edit Fetch ---
if (isset($_GET['edit_id'])) {
    $stmt = $db->prepare('SELECT * FROM employees WHERE id = ? AND is_active = 1');
    $stmt->execute([$_GET['edit_id']]);
    $editingEmp = $stmt->fetch();
}

// --- Handle Registration / Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['employee_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $shift = trim($_POST['shift'] ?? '');
    $validShifts = ['Morning', 'Afternoon', 'Night', 'Flexible'];

    if ($name === '' || $department === '' || !in_array($shift, $validShifts, true)) {
        $error = 'Please fill in all fields correctly.';
    }
    else {
        try {
            $photoPath = $_POST['existing_photo'] ?? null;

            // Handle Photo Upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['photo']['tmp_name'];
                $fileName = $_FILES['photo']['name'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($fileExt, $allowedExts)) {
                    $newFileName = md5(time() . $fileName) . '.' . $fileExt;
                    $uploadDir = __DIR__ . '/uploads/photos/';
                    $destPath = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $photoPath = 'uploads/photos/' . $newFileName;
                    }
                    else {
                        $error = 'Error moving uploaded file.';
                    }
                }
                else {
                    $error = 'Invalid file type. Allowed: ' . implode(', ', $allowedExts);
                }
            }

            if ($error === '') {
                if ($id) {
                    // Update existing employee
                    $stmt = $db->prepare('UPDATE employees SET name = ?, department = ?, shift = ?, photo_path = ? WHERE id = ?');
                    $stmt->execute([$name, $department, $shift, $photoPath, $id]);
                    header('Location: add_employee.php?updated=1');
                    exit;
                }
                else {
                    // Register new employee
                    $uuid = bin2hex(random_bytes(16));
                    $stmt = $db->prepare('INSERT INTO employees (uuid, name, department, shift, photo_path) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$uuid, $name, $department, $shift, $photoPath]);

                    $newEmp = [
                        'uuid' => $uuid,
                        'name' => $name,
                        'department' => $department,
                        'shift' => $shift,
                        'qr_data' => 'EMP-' . $uuid,
                    ];
                    $success = true;
                }
            }
        }
        catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}

// --- Fetch all active employees for the display table ---
// --- Handle Messages ---
if (isset($_GET['deleted']))
    $success = 'Employee deactivated successfully.';
if (isset($_GET['updated']))
    $success = 'Employee updated successfully.';

// --- Fetch all active employees for the display table ---
$employees = $db->query(
    'SELECT id, uuid, name, department, shift, photo_path, created_at
     FROM employees
     WHERE is_active = 1
     ORDER BY created_at DESC'
)->fetchAll();
?>
<!-- ============================================================ -->
<!-- HTML output begins here                                      -->
<!-- ============================================================ -->
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">                          <!-- Character encoding for proper text display -->
<meta name="viewport" content="width=device-width, initial-scale=1.0">  <!-- Mobile responsive viewport settings -->
<title>HR Portal - John Hay Hotels Employee Meal Tracker</title>  <!-- Page title shown in browser tab -->
<script src="https://cdn.tailwindcss.com"></script>  <!-- Tailwind CSS framework loaded from CDN -->
<script>
// Custom Tailwind color palette matching John Hay Hotels branding
tailwind.config = { theme: { extend: { colors: {
  forest: {50:'#f0fdf4',100:'#dcfce7',200:'#bbf7d0',300:'#6EBF8B',400:'#40916C',500:'#2D6A4F',600:'#1B4332',700:'#143328',800:'#0D261D',900:'#081C15'},  // Forest green palette (brand primary)
  gold:   {50:'#FFF9E6',100:'#FFF0BF',200:'#FFE699',300:'#D4AF37',400:'#C9A84C',500:'#B8941F',600:'#9A7B0F',700:'#7D6300'},  // Gold accent palette (premium look)
  ivory:  {50:'#FEFDF8',100:'#FBF8EF',200:'#F5F0E1',300:'#EDE5D0'},  // Ivory/cream palette (text and backgrounds)
}}}}
</script>
<!-- Google Fonts: Playfair Display for headings, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif}             /* Default body font — clean sans-serif */
h1,h2,h3{font-family:'Playfair Display',serif}   /* Headings use elegant serif font */
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2);transition:transform .15s,box-shadow .15s}  /* Semi-transparent glassmorphism card with hover transition */
.card:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(0,0,0,.3)}  /* Card hover: lift up with deeper shadow */
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}  /* Gold gradient button with glow */
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}  /* Button hover: stronger glow + slight lift */
@media print{.no-print{display:none!important}body{background:#fff!important}}  /* Print-friendly: hide non-essential elements and use white background */
</style>
</head>
<!-- Page body with dark forest green diagonal gradient background -->
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<!-- Decorative top gold accent line spanning full page width -->
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>

<!-- ==================== NAVIGATION BAR ==================== -->
<nav class="no-print bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">  <!-- Sticky glassmorphism navbar, hidden when printing -->
<div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">  <!-- Centered container with flexbox layout -->
<!-- Left side: Hotel branding with pine tree logo -->
<div class="flex items-center gap-3">
<!-- Pine tree logo icon in a gold-tinted rounded container -->
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)"><svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg></div>  <!-- SVG pine tree icon -->
<div><span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span><span class="text-forest-300/50 text-xs ml-2">HR Portal</span></div>  <!-- Brand name and page label -->
</div>
<!-- Right side: Navigation links -->
<div class="flex items-center gap-4">
<a href="dashboard.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Dashboard</a>  <!-- Link to Dashboard page -->
<a href="reports.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Reports</a>  <!-- Link to Reports page -->
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>  <!-- Sign out button -->
</div></div></nav>

<!-- ==================== MAIN CONTENT AREA ==================== -->
<div class="max-w-7xl mx-auto px-6 py-10 space-y-10">  <!-- Centered container with vertical spacing between sections -->

<!-- Page header with title and description -->
<div>
<h1 class="text-3xl font-bold text-ivory-50">Employee Registration</h1>  <!-- Main page heading -->
<p class="text-forest-300/60 mt-1">Add new team members and generate their meal identification QR codes.</p>  <!-- Subtitle describing the page purpose -->
</div>

<!-- Two-column layout: form on left, QR result on right -->
<div class="grid lg:grid-cols-2 gap-8">  <!-- Responsive grid: stacked on mobile, side-by-side on desktop -->

<!-- ==================== REGISTRATION FORM CARD ==================== -->
<div class="no-print card rounded-2xl p-8 backdrop-blur-md">
    <h2 class="text-xl font-semibold text-ivory-100 mb-6"><?php echo isset($editingEmp) ? 'Edit Employee' : 'New Employee'; ?></h2>

    <!-- Show success message -->
    <?php if ($success): ?>
    <div class="bg-green-900/30 border border-green-500/30 text-green-300 text-sm rounded-xl px-4 py-3 mb-5">
        <?php echo($success === true) ? 'Employee registered successfully!' : htmlspecialchars($success); ?>
    </div>
    <?php
endif; ?>

    <!-- Show error message if validation failed -->
    <?php if ($error): ?>
    <div class="bg-red-900/30 border border-red-500/30 text-red-300 text-sm rounded-xl px-4 py-3 mb-5"><?php echo htmlspecialchars($error); ?></div>
    <?php
endif; ?>

    <!-- Employee registration form -->
    <form method="POST" action="add_employee.php" enctype="multipart/form-data" class="space-y-5">
        <input type="hidden" name="employee_id" value="<?php echo $editingEmp['id'] ?? ''; ?>">
        <input type="hidden" name="existing_photo" value="<?php echo $editingEmp['photo_path'] ?? ''; ?>">

        <!-- Full Name input field -->
        <div>
            <label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Full Name</label>
            <input id="emp-name" name="name" type="text" required value="<?php echo htmlspecialchars($editingEmp['name'] ?? ''); ?>" placeholder="e.g. Maria Santos" class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 placeholder-forest-400/40 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
        </div>

        <!-- Department input field -->
        <div>
            <label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Department</label>
            <input id="emp-dept" name="department" type="text" required value="<?php echo htmlspecialchars($editingEmp['department'] ?? ''); ?>" placeholder="e.g. Housekeeping, F&B, Front Office" class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 placeholder-forest-400/40 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
        </div>

        <!-- Shift selection dropdown -->
        <div>
            <label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Shift</label>
            <select id="emp-shift" name="shift" required class="w-full bg-forest-900/60 border border-forest-400/25 rounded-xl px-4 py-3 text-sm text-ivory-100 focus:border-gold-300/50 focus:outline-none focus:ring-1 focus:ring-gold-300/20 transition">
                <option value="" class="bg-forest-800">-- Select Shift --</option>
                <?php foreach (['Morning', 'Afternoon', 'Night', 'Flexible'] as $s): ?>
                    <option value="<?php echo $s; ?>" class="bg-forest-800" <?php echo(isset($editingEmp) && $editingEmp['shift'] == $s) ? 'selected' : ''; ?>><?php echo $s; ?></option>
                <?php
endforeach; ?>
            </select>
        </div>

        <!-- Photo upload field -->
        <div>
            <label class="block text-forest-300/70 text-xs font-medium mb-2 tracking-wider uppercase">Employee Photo</label>
            <?php if (isset($editingEmp) && $editingEmp['photo_path']): ?>
                <div class="mb-3 flex items-center gap-3">
                    <img src="<?php echo htmlspecialchars($editingEmp['photo_path']); ?>" class="w-12 h-12 rounded-full object-cover border border-forest-400/20" alt="">
                    <span class="text-xs text-forest-400/50 italic">Currently has photo</span>
                </div>
            <?php
endif; ?>
            <input id="emp-photo" name="photo" type="file" accept="image/*" class="w-full text-xs text-forest-300/60 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-forest-600/40 file:text-forest-200 hover:file:bg-forest-600/60 transition">
            <?php if (isset($editingEmp) && $editingEmp['photo_path']): ?>
                <a href="add_employee.php?remove_photo_id=<?php echo $editingEmp['id']; ?>" onclick="return confirm('Remove this employee\'s photo?')" class="inline-block mt-2 text-xs text-red-400 hover:text-red-300 transition">✕ Remove current photo</a>
            <?php
endif; ?>
        </div>

        <!-- Submit button -->
        <button type="submit" id="register-btn" class="btn-gold w-full text-forest-900 font-semibold py-3 rounded-xl transition-all duration-200 text-sm tracking-wide">
            <?php echo isset($editingEmp) ? 'Update Employee' : 'Register and Generate QR'; ?>
        </button>

        <?php if (isset($editingEmp)): ?>
            <a href="add_employee.php" class="block text-center text-xs text-forest-400/60 hover:text-gold-300 transition mt-4">Cancel Edit</a>
        <?php
endif; ?>
    </form>
</div>

<!-- ==================== QR CODE RESULT / PLACEHOLDER ==================== -->
<?php if ($success && $newEmp): ?>  <!-- If registration was successful, show the QR code result -->
<div id="qr-result" class="card rounded-2xl p-8 flex flex-col items-center text-center backdrop-blur-md border-gold-300/30">  <!-- Success card with gold border and centered content -->
<div class="bg-forest-400/20 text-forest-300 text-sm font-semibold px-4 py-1.5 rounded-full mb-4 border border-forest-400/20">Employee Registered</div>  <!-- Success badge pill -->
<h3 class="text-2xl font-bold text-ivory-50 mb-1"><?php echo htmlspecialchars($newEmp['name']); ?></h3>  <!-- Display the registered employee's name -->
<p class="text-forest-300/60 text-sm mb-6"><?php echo htmlspecialchars($newEmp['department']); ?> - <?php echo htmlspecialchars($newEmp['shift']); ?> Shift</p>  <!-- Department and shift info -->
<!-- QR Code image generated via external QR API -->
<div class="bg-white rounded-2xl p-3 shadow-lg mb-4">  <!-- White container for QR code contrast -->
<img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($newEmp['qr_data']); ?>&margin=8&color=1B4332&bgcolor=FFFFFF" alt="QR Code" class="w-48 h-48">  <!-- QR code image from API with forest green color -->
</div>
<p class="text-forest-400/50 font-mono text-xs mb-6"><?php echo htmlspecialchars($newEmp['qr_data']); ?></p>  <!-- Raw QR data string (e.g. EMP-abc123...) -->
<button onclick="window.print()" id="print-qr-btn" class="no-print btn-gold text-forest-900 font-semibold px-6 py-3 rounded-xl transition text-sm">Print QR Badge</button>  <!-- Print button to print the QR badge -->
</div>
<?php
else: ?>  <!-- If no registration was made yet, show placeholder -->
<div class="card rounded-2xl p-8 flex flex-col items-center justify-center text-center backdrop-blur-md" style="border-style:dashed">  <!-- Dashed border indicates placeholder state -->
<!-- QR placeholder icon container -->
<div class="w-20 h-20 rounded-2xl flex items-center justify-center mb-4" style="background:rgba(64,145,108,0.1)">
<svg class="w-10 h-10 text-forest-400/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>  <!-- QR code outline SVG icon -->
</div>
<p class="text-forest-400/50 text-sm">QR code will appear here after registering an employee.</p>  <!-- Placeholder instructional text -->
</div>
<?php
endif; ?>
</div>

<!-- ==================== EMPLOYEE LIST TABLE ==================== -->
<div class="no-print card rounded-2xl overflow-hidden backdrop-blur-md">  <!-- Employee list card, hidden when printing -->
<div class="px-6 py-5 border-b border-forest-400/15 flex items-center justify-between">  <!-- Card header with title -->
<h2 class="font-semibold text-lg text-ivory-100">All Active Employees <span class="text-forest-400/50 font-normal text-sm font-sans">(<?php echo count($employees); ?>)</span></h2>  <!-- Title showing total active employee count -->
</div>
<div class="overflow-x-auto">  <!-- Horizontal scroll wrapper for mobile responsiveness -->
<table class="w-full text-sm">
<thead class="bg-forest-900/40 text-forest-300/60 uppercase text-xs tracking-wider">
<tr>
<th class="px-6 py-4 text-left font-medium">Photo</th>
<th class="px-6 py-4 text-left font-medium">Name</th>
<th class="px-6 py-4 text-left font-medium">Department</th>
<th class="px-6 py-4 text-left font-medium">Shift</th>
<th class="px-6 py-4 text-left font-medium">Registered</th>
<th class="px-6 py-4 text-center font-medium">Actions</th>
</tr>
</thead>
<tbody class="divide-y divide-forest-400/10">
<?php foreach ($employees as $emp): ?>
<tr class="hover:bg-forest-500/10 transition">
<td class="px-6 py-4">
    <div class="w-10 h-10 rounded-full border border-forest-400/20 overflow-hidden bg-forest-900/40">
        <?php if (isset($emp['photo_path']) && $emp['photo_path']): ?>
            <img src="<?php echo htmlspecialchars($emp['photo_path']); ?>" class="w-full h-full object-cover" alt="">
        <?php
    else: ?>
            <div class="w-full h-full flex items-center justify-center text-forest-400/30 text-[10px]">No Image</div>
        <?php
    endif; ?>
    </div>
</td>
<td class="px-6 py-4 font-medium text-ivory-100"><?php echo htmlspecialchars($emp['name']); ?></td>
<td class="px-6 py-4 text-forest-300/60"><?php echo htmlspecialchars($emp['department']); ?></td>
<td class="px-6 py-4"><span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gold-300/15 text-gold-300 border border-gold-300/20"><?php echo htmlspecialchars($emp['shift']); ?></span></td>
<td class="px-6 py-4 text-forest-300/50"><?php echo date('M j, Y', strtotime($emp['created_at'])); ?></td>
<td class="px-6 py-4 text-center space-x-1">
    <a href="javascript:showQR('<?php echo htmlspecialchars($emp['uuid']); ?>', '<?php echo addslashes($emp['name']); ?>')" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-forest-400/10 text-forest-300 hover:bg-forest-400/20 border border-forest-400/20 transition" title="View QR Code">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
    </a>
    <a href="add_employee.php?edit_id=<?php echo $emp['id']; ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gold-300/10 text-gold-300 hover:bg-gold-300/20 border border-gold-300/20 transition" title="Edit">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
    </a>
    <a href="javascript:confirmDelete(<?php echo $emp['id']; ?>, '<?php echo addslashes($emp['name']); ?>')" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-900/10 text-red-400 hover:bg-red-900/20 border border-red-500/20 transition" title="Deactivate">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
    </a>
</td>
</tr>
<?php
endforeach; ?>
<?php if (empty($employees)): ?>
<tr><td colspan="6" class="px-6 py-12 text-center text-forest-400/40">No employees registered yet.</td></tr>
<?php
endif; ?>
</tbody></table></div></div>

</div>
<!-- ==================== QR CODE MODAL ==================== -->
<div id="qr-modal" class="fixed inset-0 z-[999] hidden items-center justify-center" style="background:rgba(0,0,0,0.75);backdrop-filter:blur(4px)">
    <div class="bg-forest-800 border border-forest-400/20 rounded-2xl p-8 max-w-sm w-full text-center mx-4 shadow-2xl">
        <h3 id="qr-modal-name" class="text-xl font-bold text-ivory-50 mb-1" style="font-family:'Playfair Display',serif">Employee Name</h3>
        <p id="qr-modal-id" class="text-forest-400/50 font-mono text-[10px] mb-4"></p>
        <div class="bg-white rounded-2xl p-3 inline-block shadow-lg mb-4">
            <img id="qr-modal-img" src="" alt="QR Code" class="w-48 h-48">
        </div>
        <div class="flex gap-3">
            <button onclick="printQR()" class="flex-1 btn-gold text-forest-900 font-semibold py-3 rounded-xl transition text-sm">🖨️ Print QR Badge</button>
            <button onclick="closeQR()" class="flex-1 bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm py-3 rounded-xl transition text-ivory-200 font-semibold">Close</button>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    if (confirm('Are you sure you want to deactivate ' + name + '? They will no longer be able to scan for meals.')) {
        window.location.href = 'add_employee.php?delete_id=' + id;
    }
}
function showQR(uuid, name) {
    const qrData = 'EMP-' + uuid;
    document.getElementById('qr-modal-name').textContent = name;
    document.getElementById('qr-modal-id').textContent = qrData;
    document.getElementById('qr-modal-img').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrData) + '&margin=8&color=1B4332&bgcolor=FFFFFF';
    const modal = document.getElementById('qr-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeQR() {
    const modal = document.getElementById('qr-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
function printQR() {
    const printWin = window.open('', '_blank', 'width=400,height=500');
    const name = document.getElementById('qr-modal-name').textContent;
    const src = document.getElementById('qr-modal-img').src;
    const id = document.getElementById('qr-modal-id').textContent;
    printWin.document.write('<html><head><title>QR Badge - ' + name + '</title></head><body style="text-align:center;font-family:sans-serif;padding:40px"><h2>' + name + '</h2><img src="' + src + '" style="width:200px;height:200px"><p style="font-size:10px;color:#999">' + id + '</p><p style="font-size:12px">John Hay Hotels - Employee Meal Badge</p></body></html>');
    printWin.document.close();
    printWin.onload = function() { printWin.print(); };
}
</script>
<!-- Page footer with hotel branding and location -->
<footer class="no-print text-center py-6 text-gold-300/40 text-xs tracking-widest uppercase">John Hay Hotels by LANDCO - Camp John Hay, Baguio City</footer>
</body></html>
