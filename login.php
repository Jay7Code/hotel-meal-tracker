<?php
// ============================================================
// login.php — Admin Login Page
// Authenticates admin users and redirects to Dashboard
// John Hay Hotels Employee Meal Tracker v1.0
// ============================================================

session_start(); // Start the PHP session for login tracking
require_once __DIR__ . '/config/db.php'; // Load database connection helper

// If already logged in, redirect to dashboard immediately
if (!empty($_SESSION['admin_id'])) { // Check if admin session exists
  header('Location: dashboard.php'); // Redirect to dashboard (changed from reports.php)
  exit; // Stop script execution
}

$error = ''; // Initialize error message as empty

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Check if form was submitted via POST
  $username = trim($_POST['username'] ?? ''); // Get and trim submitted username
  $password = $_POST['password'] ?? ''; // Get submitted password

  if ($username !== '' && $password !== '') { // Validate both fields are filled
    $db = getDB(); // Get database connection
    $stmt = $db->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1'); // Look up admin by username
    $stmt->execute([$username]); // Execute query with submitted username
    $admin = $stmt->fetch(); // Fetch the admin record (or null)

    // Verify password against stored bcrypt hash
    if ($admin && password_verify($password, $admin['password_hash'])) { // Check if credentials match
      $_SESSION['admin_id'] = $admin['id']; // Store admin ID in session
      $_SESSION['admin_username'] = $username; // Store admin username in session
      session_regenerate_id(true); // Regenerate session ID to prevent fixation attacks
      header('Location: dashboard.php'); // Redirect to dashboard on success
      exit; // Stop script execution
    }
  }
  $error = 'Invalid username or password.'; // Set error message for failed login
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
<title>Admin Login — John Hay Hotels Employee Meal Tracker</title>  <!-- Page title shown in browser tab -->
<script src="https://cdn.tailwindcss.com"></script>  <!-- Tailwind CSS framework loaded from CDN -->
<script>
  // Custom Tailwind color palette matching John Hay Hotels branding
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          forest:  { 50:'#f0fdf4', 100:'#dcfce7', 200:'#bbf7d0', 300:'#6EBF8B', 400:'#40916C', 500:'#2D6A4F', 600:'#1B4332', 700:'#143328', 800:'#0D261D', 900:'#081C15' },  // Forest green palette (brand primary)
          gold:    { 50:'#FFF9E6', 100:'#FFF0BF', 200:'#FFE699', 300:'#D4AF37', 400:'#C9A84C', 500:'#B8941F', 600:'#9A7B0F', 700:'#7D6300' },  // Gold accent palette
          ivory:   { 50:'#FEFDF8', 100:'#FBF8EF', 200:'#F5F0E1', 300:'#EDE5D0' },  // Ivory/cream palette
        }
      }
    }
  }
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">  <!-- Preconnect to Google Fonts for faster loading -->
<!-- Google Fonts: Playfair Display for headings, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', sans-serif; }     /* Default body font — clean sans-serif */
  h1, h2, h3 { font-family: 'Playfair Display', serif; }  /* Headings use elegant premium serif font */
  .glass-card {                                   /* Glassmorphism card style for the login box */
    background: rgba(27,67,50,0.85);              /* Semi-transparent dark green background */
    border: 1px solid rgba(212,175,55,0.25);      /* Subtle gold border */
    backdrop-filter: blur(20px);                  /* Frosted glass blur effect */
    box-shadow: 0 25px 60px rgba(0,0,0,.4), inset 0 1px 0 rgba(255,255,255,.05);  /* Deep shadow + subtle top highlight */
  }
  .btn-gold {                                     /* Gold gradient button style */
    background: linear-gradient(135deg, #D4AF37, #C9A84C, #B8941F);  /* Three-stop gold gradient */
    box-shadow: 0 4px 15px rgba(212,175,55,.4);   /* Gold glow shadow */
    transition: all .2s;                          /* Smooth transition for hover effect */
  }
  .btn-gold:hover {                               /* Button hover state */
    box-shadow: 0 6px 25px rgba(212,175,55,.6);   /* Stronger glow on hover */
    transform: translateY(-1px);                  /* Slight lift effect */
  }
  input:focus { outline: none; }                  /* Remove default browser focus outline (custom focus styles used instead) */
  .pine-pattern {                                 /* Subtle repeating pine tree background texture */
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M30 10L20 30h8L22 50h16L32 30h8z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }
</style>
</head>
<!-- Page body: centered flexbox layout with pine pattern overlay on dark forest green gradient -->
<body class="min-h-screen flex items-center justify-center px-4 pine-pattern" style="background: linear-gradient(160deg, #081C15 0%, #1B4332 35%, #143328 65%, #0D261D 100%);">

  <!-- Decorative ambient elements for visual depth -->
  <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-gold-300 to-transparent opacity-60"></div>  <!-- Top gold accent line -->
  <div class="absolute top-20 left-1/4 w-72 h-72 bg-forest-500 rounded-full opacity-10 blur-3xl pointer-events-none"></div>  <!-- Green ambient glow (top-left) -->
  <div class="absolute bottom-20 right-1/4 w-80 h-80 bg-gold-300 rounded-full opacity-5 blur-3xl pointer-events-none"></div>  <!-- Gold ambient glow (bottom-right) -->

  <!-- ==================== LOGIN CARD ==================== -->
  <div class="glass-card rounded-3xl w-full max-w-md p-10 z-10">  <!-- Main login card with glassmorphism effect -->

    <!-- Hotel Logo & Header section -->
    <div class="text-center mb-8">
      <!-- Gold pine tree crest — brand logo icon -->
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl border-2 border-gold-300/40 mb-5" style="background: linear-gradient(135deg, rgba(212,175,55,0.15), rgba(212,175,55,0.05));">  <!-- Rounded gold-tinted container -->
        <svg class="w-10 h-10 text-gold-300" fill="currentColor" viewBox="0 0 24 24">  <!-- Pine tree SVG icon in gold -->
          <path d="M12 2L8 8h3L7 14h3l-4 8h12l-4-8h3l-4-6h3L12 2z"/>  <!-- Pine tree shape path -->
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-ivory-100 tracking-wide">John Hay Hotels</h1>  <!-- Main brand heading -->
      <!-- Decorative divider line with subtitle -->
      <div class="flex items-center justify-center gap-3 mt-2 mb-1">
        <span class="h-px w-8 bg-gold-300/40"></span>  <!-- Left decorative gold line -->
        <span class="text-gold-300 text-xs tracking-[0.25em] uppercase font-medium">Employee Meal Tracker</span>  <!-- Subtitle text -->
        <span class="h-px w-8 bg-gold-300/40"></span>  <!-- Right decorative gold line -->
      </div>
      <p class="text-forest-300/70 text-xs mt-3">Administrative Portal — Authorized Personnel Only</p>  <!-- Access restriction notice -->
    </div>

    <!-- Error message display (shown only when login fails) -->
    <?php if ($error): ?>  <!-- Check if there's a login error to display -->
    <div class="bg-red-900/30 border border-red-500/30 text-red-300 text-sm rounded-xl px-4 py-3 mb-6 flex items-center gap-2">  <!-- Red error alert banner -->
      <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">  <!-- Warning circle icon -->
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v4.5a.75.75 0 001.5 0v-4.5zm-.75 7a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
      </svg>
      <?php echo htmlspecialchars($error); ?>  <!-- Display sanitized error message text -->
    </div>
    <?php
endif; ?>

    <!-- ==================== LOGIN FORM ==================== -->
    <form method="POST" action="login.php" class="space-y-5">  <!-- POST form submits to itself -->
      <!-- Username field -->
      <div>
        <label class="block text-forest-300/80 text-xs font-medium mb-2 tracking-wider uppercase">Username</label>  <!-- Username label -->
        <input id="username" name="username" type="text" autocomplete="username" required
               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
               class="w-full bg-forest-900/60 border border-forest-400/30 text-ivory-100 placeholder-forest-400/50 rounded-xl px-4 py-3.5 text-sm transition focus:border-gold-300/60 focus:bg-forest-900/80 focus:ring-1 focus:ring-gold-300/20"
               placeholder="Enter username">  <!-- Input preserves submitted username on error; styled with focus effects -->
      </div>
      <!-- Password field -->
      <div>
        <label class="block text-forest-300/80 text-xs font-medium mb-2 tracking-wider uppercase">Password</label>  <!-- Password label -->
        <input id="password" name="password" type="password" autocomplete="current-password" required
               class="w-full bg-forest-900/60 border border-forest-400/30 text-ivory-100 placeholder-forest-400/50 rounded-xl px-4 py-3.5 text-sm transition focus:border-gold-300/60 focus:bg-forest-900/80 focus:ring-1 focus:ring-gold-300/20"
               placeholder="••••••••">  <!-- Password input masked with dots placeholder -->
      </div>
      <!-- Submit button -->
      <button type="submit" id="login-btn"
              class="btn-gold w-full text-forest-900 font-semibold rounded-xl py-3.5 text-sm tracking-wide">
        Sign In  <!-- Button text -->
      </button>
    </form>

    <!-- Footer section with hotel location -->
    <div class="mt-8 pt-5 border-t border-forest-400/15 text-center">  <!-- Divider line above footer -->
      <p class="text-forest-400/50 text-[10px] tracking-widest uppercase">
        🏔️ Camp John Hay · Baguio City  <!-- Hotel location text -->
      </p>
    </div>
  </div>

</body>
</html>
