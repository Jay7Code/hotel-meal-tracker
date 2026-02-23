<?php
// ============================================================
// includes/header.php — Shared page header (navbar + <head>)
// Include this at the top of every authenticated page.
//
// Variables you can set BEFORE including this file:
//   $pageTitle  — text for the <title> tag    (default: 'John Hay Hotels')
//   $pageLabel  — small label next to logo    (default: '')
//   $extraHead  — any extra markup for <head> (default: '')
//   $noPrint    — set to false to keep navbar visible when printing (default: true)
// ============================================================

$pageTitle = $pageTitle ?? 'John Hay Hotels';
$pageLabel = $pageLabel ?? '';
$extraHead = $extraHead ?? '';
$noPrint = $noPrint ?? true;

// Admin username for the navbar
$adminUsername = htmlspecialchars($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($pageTitle); ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
// Custom Tailwind color palette matching John Hay Hotels branding
tailwind.config = { theme: { extend: { colors: {
  forest: {50:'#f0fdf4',100:'#dcfce7',200:'#bbf7d0',300:'#6EBF8B',400:'#40916C',500:'#2D6A4F',600:'#1B4332',700:'#143328',800:'#0D261D',900:'#081C15'},
  gold:   {50:'#FFF9E6',100:'#FFF0BF',200:'#FFE699',300:'#D4AF37',400:'#C9A84C',500:'#B8941F',600:'#9A7B0F',700:'#7D6300'},
  ivory:  {50:'#FEFDF8',100:'#FBF8EF',200:'#F5F0E1',300:'#EDE5D0'},
}}}}
</script>
<!-- Google Fonts: Playfair Display for headings, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif}
h1,h2,h3{font-family:'Playfair Display',serif}
.card{background:rgba(27,67,50,0.6);border:1px solid rgba(64,145,108,0.2);transition:transform .15s,box-shadow .15s}
.card:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(0,0,0,.3)}
.btn-gold{background:linear-gradient(135deg,#D4AF37,#C9A84C,#B8941F);box-shadow:0 4px 15px rgba(212,175,55,.35)}
.btn-gold:hover{box-shadow:0 6px 25px rgba(212,175,55,.55);transform:translateY(-1px)}
@media print{.no-print{display:none!important}body{background:#fff!important;color:#1a1a1a!important}.card{background:#f9f9f9!important;border:1px solid #ddd!important}table{color:#1a1a1a!important}th,td{border:1px solid #ccc}h1,h2,p,span{color:#1a1a1a!important}}
</style>
<?php echo $extraHead; ?>
</head>
<!-- Page body with dark forest green gradient background -->
<body class="min-h-screen text-ivory-100" style="background:linear-gradient(160deg,#081C15 0%,#1B4332 35%,#143328 65%,#0D261D 100%)">
<!-- Top gold accent line -->
<div class="absolute top-0 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-50"></div>

<!-- ==================== NAVBAR ==================== -->
<nav class="<?php echo $noPrint ? 'no-print ' : ''; ?>bg-forest-800/70 border-b border-forest-400/15 backdrop-blur-md sticky top-0 z-50">
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
<!-- Left side: Hotel logo and name -->
<div class="flex items-center gap-3">
<div class="w-9 h-9 rounded-xl flex items-center justify-center border border-gold-300/30" style="background:rgba(212,175,55,0.1)">
<svg class="w-5 h-5 text-gold-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/></svg>
</div>
<div>
<span class="font-semibold text-ivory-100 text-sm">John Hay Hotels</span>
<?php if ($pageLabel): ?>
<span class="text-forest-300/50 text-xs ml-2"><?php echo htmlspecialchars($pageLabel); ?></span>
<?php
endif; ?>
</div>
</div>
<!-- Right side: Navigation links -->
<div class="flex items-center gap-2 sm:gap-4 flex-wrap">
<span class="text-forest-300/40 text-sm hidden sm:inline"><?php echo $adminUsername; ?></span>
<a href="dashboard.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Dashboard</a>
<a href="reports.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">Reports</a>
<a href="add_employee.php" class="text-forest-300/60 hover:text-gold-300 text-sm transition">HR Portal</a>
<a href="logout.php" class="bg-forest-600/50 hover:bg-forest-600 border border-forest-400/20 text-sm px-3 sm:px-4 py-2 rounded-lg transition text-ivory-200">Sign Out</a>
</div>
</div>
</nav>
