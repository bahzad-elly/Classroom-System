<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// Fetch user info
$stmt = $pdo->prepare("SELECT email, role FROM Users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Back link based on role
$back_url = ($role === 'Teacher') ? 'teacher/dashboard.php' : (($role === 'Admin') ? 'admin/dashboard.php' : 'students/dashboard.php');

$success_message = '';

// Handle profile update (future: could add name/password fields)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    $success_message = "Settings saved successfully!";
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings – BAAMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

<div class="page-layout">
<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">BAAMS <span>Classroom</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">NAVIGATION</div>
        <a class="nav-btn" href="<?php echo $back_url; ?>"><span class="nav-icon">🏠</span><span class="nav-label">Dashboard</span></a>
        <a class="nav-btn active" href="settings.php"><span class="nav-icon">⚙️</span><span class="nav-label">Settings</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?php echo $role === 'Teacher' ? '👨‍🏫' : ($role === 'Admin' ? '🛡️' : '🎓'); ?></div>
            <div class="user-info">
                <div class="user-name" style="font-size:12px; word-break:break-all;"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($role); ?> · Online</div>
            </div>
        </div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span></button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="logout.php" style="margin-top:10px;">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </div>
</aside>

<!-- MAIN -->
<div class="main-content">
    <div class="top-bar">
        <div class="topbar-title">⚙️ Settings</div>
    </div>

    <div class="page-content">
        <?php if ($success_message): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <div class="settings-grid">

            <!-- Profile Card -->
            <div class="card settings-card">
                <div class="card-header">
                    <div class="card-title">👤 <span data-en="Profile Information" data-ku="زانیاری پرۆفایل">Profile Information</span></div>
                </div>
                <div class="settings-body">
                    <div class="settings-profile-row">
                        <div class="settings-avatar">
                            <?php echo strtoupper(substr($user['email'], 0, 1)); ?>
                        </div>
                        <div>
                            <div style="font-weight:700; font-size:16px;"><?php echo htmlspecialchars($user['email']); ?></div>
                            <div style="margin-top:4px;">
                                <span class="settings-role-badge role-<?php echo strtolower($role); ?>">
                                    <?php echo $role === 'Teacher' ? '👨‍🏫' : ($role === 'Admin' ? '🛡️' : '🎓'); ?>
                                    <?php echo htmlspecialchars($role); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:20px;">
                        <label data-en="Email Address" data-ku="ئیمەیڵ">Email Address</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="opacity:0.6; cursor:not-allowed;">
                        <small style="color:var(--text-muted); font-size:11px;">Contact an admin to change your email.</small>
                    </div>
                </div>
            </div>

            <!-- Appearance Card -->
            <div class="card settings-card">
                <div class="card-header">
                    <div class="card-title">🎨 <span data-en="Appearance" data-ku="دیمەن">Appearance</span></div>
                </div>
                <div class="settings-body">
                    <div class="settings-row">
                        <div class="settings-row-info">
                            <div class="settings-row-label">🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span></div>
                            <div class="settings-row-desc" data-en="Use a dark color scheme" data-ku="رەنگدانەی تاریک بەکاربهێنە">Use a dark color scheme</div>
                        </div>
                        <label class="settings-toggle">
                            <input type="checkbox" id="theme-toggle-check" checked>
                            <span class="settings-toggle-slider"></span>
                        </label>
                    </div>

                    <div class="settings-divider"></div>

                    <div class="settings-row">
                        <div class="settings-row-info">
                            <div class="settings-row-label">🌐 <span data-en="Kurdish Language" data-ku="زمانی کوردی">Kurdish Language</span></div>
                            <div class="settings-row-desc" data-en="Switch interface to Kurdish" data-ku="ڕووکار بگۆڕە بۆ کوردی">Switch interface to Kurdish</div>
                        </div>
                        <label class="settings-toggle">
                            <input type="checkbox" id="lang-toggle-check">
                            <span class="settings-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Account Card -->
            <div class="card settings-card">
                <div class="card-header">
                    <div class="card-title">🔒 <span data-en="Account" data-ku="ئەکاونت">Account</span></div>
                </div>
                <div class="settings-body">
                    <div class="settings-row">
                        <div class="settings-row-info">
                            <div class="settings-row-label" data-en="Account Role" data-ku="ڕۆڵی ئەکاونت">Account Role</div>
                            <div class="settings-row-desc"><?php echo htmlspecialchars($role); ?> — read-only</div>
                        </div>
                        <span class="settings-role-badge role-<?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
                    </div>
                    <div class="settings-divider"></div>
                    <div style="margin-top:16px;">
                        <a href="logout.php" class="btn btn-outline" style="color:#ff4757; border-color:#ff4757; width:100%; text-align:center; display:block;">
                            🚪 <span data-en="Sign Out" data-ku="دەرچوون">Sign Out</span>
                        </a>
                    </div>
                </div>
            </div>

        </div><!-- /settings-grid -->
    </div>
</div>
</div>

<script src="script.js"></script>
<script>
// Sync theme toggle checkbox with current theme
const themeCheck = document.getElementById('theme-toggle-check');
const langCheck  = document.getElementById('lang-toggle-check');
const html = document.documentElement;

themeCheck.checked = html.getAttribute('data-theme') !== 'light';
langCheck.checked  = html.getAttribute('data-lang') === 'ku';

themeCheck.addEventListener('change', () => {
    const newTheme = themeCheck.checked ? 'dark' : 'light';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('baams-theme', newTheme);
});

langCheck.addEventListener('change', () => {
    const newLang = langCheck.checked ? 'ku' : 'en';
    html.setAttribute('data-lang', newLang);
    localStorage.setItem('baams-lang', newLang);
    document.querySelectorAll('[data-en][data-ku]').forEach(el => {
        el.textContent = el.getAttribute('data-' + newLang) || el.textContent;
    });
});
</script>
</body>
</html>
