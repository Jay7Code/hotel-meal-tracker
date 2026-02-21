<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['admin_id'])) {
  header('Location: reports.php');
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($username !== '' && $password !== '') {
    $db = getDB();
    $stmt = $db->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
      $_SESSION['admin_id'] = $admin['id'];
      $_SESSION['admin_username'] = $username;
      session_regenerate_id(true);
      header('Location: reports.php');
      exit;
    }
  }
  $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — John Hay Hotels Employee Meal Tracker</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          forest:  { 50:'#f0fdf4', 100:'#dcfce7', 200:'#bbf7d0', 300:'#6EBF8B', 400:'#40916C', 500:'#2D6A4F', 600:'#1B4332', 700:'#143328', 800:'#0D261D', 900:'#081C15' },
          gold:    { 50:'#FFF9E6', 100:'#FFF0BF', 200:'#FFE699', 300:'#D4AF37', 400:'#C9A84C', 500:'#B8941F', 600:'#9A7B0F', 700:'#7D6300' },
          ivory:   { 50:'#FEFDF8', 100:'#FBF8EF', 200:'#F5F0E1', 300:'#EDE5D0' },
        }
      }
    }
  }
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', sans-serif; }
  h1, h2, h3 { font-family: 'Playfair Display', serif; }
  .glass-card {
    background: rgba(27,67,50,0.85);
    border: 1px solid rgba(212,175,55,0.25);
    backdrop-filter: blur(20px);
    box-shadow: 0 25px 60px rgba(0,0,0,.4), inset 0 1px 0 rgba(255,255,255,.05);
  }
  .btn-gold {
    background: linear-gradient(135deg, #D4AF37, #C9A84C, #B8941F);
    box-shadow: 0 4px 15px rgba(212,175,55,.4);
    transition: all .2s;
  }
  .btn-gold:hover {
    box-shadow: 0 6px 25px rgba(212,175,55,.6);
    transform: translateY(-1px);
  }
  input:focus { outline: none; }
  .pine-pattern {
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M30 10L20 30h8L22 50h16L32 30h8z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }
</style>
</head>
<body class="min-h-screen flex items-center justify-center px-4 pine-pattern" style="background: linear-gradient(160deg, #081C15 0%, #1B4332 35%, #143328 65%, #0D261D 100%);">

  <!-- Decorative elements -->
  <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-60"></div>
  <div class="absolute top-20 left-1/4 w-72 h-72 bg-forest-500 rounded-full opacity-10 blur-3xl pointer-events-none"></div>
  <div class="absolute bottom-20 right-1/4 w-80 h-80 bg-gold-300 rounded-full opacity-5 blur-3xl pointer-events-none"></div>

  <div class="glass-card rounded-3xl w-full max-w-md p-10 z-10">
    <!-- Hotel Logo & Header -->
    <div class="text-center mb-8">
      <!-- Gold pine tree crest -->
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl border-2 border-gold-300/40 mb-5" style="background: linear-gradient(135deg, rgba(212,175,55,0.15), rgba(212,175,55,0.05));">
        <svg class="w-10 h-10 text-gold-300" fill="currentColor" viewBox="0 0 24 24">
          <path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/>
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-ivory-100 tracking-wide">John Hay Hotels</h1>
      <div class="flex items-center justify-center gap-3 mt-2 mb-1">
        <span class="h-px w-8 bg-gold-300/40"></span>
        <span class="text-gold-300 text-xs tracking-[0.25em] uppercase font-medium">Employee Meal Tracker</span>
        <span class="h-px w-8 bg-gold-300/40"></span>
      </div>
      <p class="text-forest-300/70 text-xs mt-3">Administrative Portal — Authorized Personnel Only</p>
    </div>

    <?php if ($error): ?>
    <div class="bg-red-900/30 border border-red-500/30 text-red-300 text-sm rounded-xl px-4 py-3 mb-6 flex items-center gap-2">
      <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v4.5a.75.75 0 001.5 0v-4.5zm-.75 7a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
      </svg>
      <?php echo htmlspecialchars($error); ?>
    </div>
    <?php
endif; ?>

    <form method="POST" action="login.php" class="space-y-5">
      <div>
        <label class="block text-forest-300/80 text-xs font-medium mb-2 tracking-wider uppercase">Username</label>
        <input id="username" name="username" type="text" autocomplete="username" required
               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
               class="w-full bg-forest-900/60 border border-forest-400/30 text-ivory-100 placeholder-forest-400/50 rounded-xl px-4 py-3.5 text-sm transition focus:border-gold-300/60 focus:bg-forest-900/80 focus:ring-1 focus:ring-gold-300/20"
               placeholder="Enter username">
      </div>
      <div>
        <label class="block text-forest-300/80 text-xs font-medium mb-2 tracking-wider uppercase">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required
               class="w-full bg-forest-900/60 border border-forest-400/30 text-ivory-100 placeholder-forest-400/50 rounded-xl px-4 py-3.5 text-sm transition focus:border-gold-300/60 focus:bg-forest-900/80 focus:ring-1 focus:ring-gold-300/20"
               placeholder="••••••••">
      </div>
      <button type="submit" id="login-btn"
              class="btn-gold w-full text-forest-900 font-semibold rounded-xl py-3.5 text-sm tracking-wide">
        Sign In
      </button>
    </form>

    <div class="mt-8 pt-5 border-t border-forest-400/15 text-center">
      <p class="text-forest-400/50 text-[10px] tracking-widest uppercase">
        🏔️ Camp John Hay · Baguio City
      </p>
    </div>
  </div>

</body>
</html>
