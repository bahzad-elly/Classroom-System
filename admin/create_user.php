<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php"); exit();
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $email    = trim($_POST['email']);
    $role     = trim($_POST['role']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm_password']);
    $fullname = trim($_POST['fullname'] ?? '');

    // Validate
    if (empty($email) || empty($role) || empty($password)) {
        $error = "Email, role, and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!in_array($role, ['Admin', 'Teacher', 'Student'])) {
        $error = "Invalid role selected.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check duplicate email
        $check = $pdo->prepare("SELECT id FROM Users WHERE email = :email LIMIT 1");
        $check->execute(['email' => $email]);
        if ($check->fetch()) {
            $error = "A user with this email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare("INSERT INTO Users (email, role, password_hash, created_at) VALUES (:e, :r, :p, NOW())");
            $ins->execute(['e' => $email, 'r' => $role, 'p' => $hash]);
            $success = "User <strong>" . htmlspecialchars($email) . "</strong> created successfully as <strong>" . htmlspecialchars($role) . "</strong>.";
            // Reset fields on success
            $email = $role = $password = $confirm = $fullname = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User – BAAMS Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* ── Role Selector Cards ── */
        .role-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 6px;
        }
        .role-card {
            position: relative;
            cursor: pointer;
        }
        .role-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .role-card label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 18px 12px;
            border-radius: 14px;
            border: 2px solid var(--border);
            background: var(--card-bg);
            cursor: pointer;
            transition: all .25s ease;
            text-align: center;
            user-select: none;
        }
        .role-card label:hover {
            border-color: var(--accent);
            background: rgba(99,102,241,.07);
            transform: translateY(-2px);
        }
        .role-card input[type="radio"]:checked + label {
            border-color: var(--accent);
            background: rgba(99,102,241,.18);
            box-shadow: 0 0 0 3px rgba(99,102,241,.25);
        }
        .role-icon {
            font-size: 2rem;
            line-height: 1;
        }
        .role-name {
            font-weight: 700;
            font-size: 13px;
            color: var(--text-primary);
        }
        .role-desc {
            font-size: 11px;
            color: var(--text-secondary);
            line-height: 1.4;
        }

        /* Per-role accent colours */
        .role-card.role-student input:checked + label {
            border-color: #10b981;
            background: rgba(16,185,129,.14);
            box-shadow: 0 0 0 3px rgba(16,185,129,.22);
        }
        .role-card.role-teacher input:checked + label {
            border-color: #f59e0b;
            background: rgba(245,158,11,.14);
            box-shadow: 0 0 0 3px rgba(245,158,11,.22);
        }
        .role-card.role-admin input:checked + label {
            border-color: #ef4444;
            background: rgba(239,68,68,.14);
            box-shadow: 0 0 0 3px rgba(239,68,68,.22);
        }

        /* Role badge on selected summary */
        .selected-role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 20px;
            margin-left: 8px;
        }

        /* Password strength bar */
        .pw-strength-bar {
            height: 4px;
            border-radius: 4px;
            background: var(--border);
            margin-top: 6px;
            overflow: hidden;
        }
        .pw-strength-fill {
            height: 100%;
            border-radius: 4px;
            width: 0%;
            transition: width .3s, background .3s;
        }
        .pw-strength-label {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        @media (max-width: 540px) {
            .role-selector { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
        }

        .section-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-secondary);
            letter-spacing: .06em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-secondary);
            font-size: 16px;
            padding: 4px;
            line-height: 1;
        }
        .input-wrap {
            position: relative;
        }
        .input-wrap input {
            padding-right: 40px;
        }
    </style>
</head>
<body>
<div class="bg-orbs">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<div class="page-layout">
<!-- ══ Sidebar ══ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">BAAMS <span>Admin Panel</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label" data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span></a>
        <div class="nav-section-title">MANAGEMENT</div>
        <a class="nav-btn active" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label" data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span></a>
        <a class="nav-btn" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</span></a>
        <a class="nav-btn" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label" data-en="Invite Students" data-ku="بانگهێشتکردنی قوتابیان">Invite Students</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">🛡️</div>
            <div class="user-info">
                <div class="user-name">Administrator</div>
                <div class="user-role">Admin</div>
            </div>
        </div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
            <button id="lang-toggle"  class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 Logout</a>
    </div>
</aside>

<!-- ══ Main Content ══ -->
<div class="main-content">
    <div class="top-bar">
        <div style="display:flex; align-items:center; gap:12px;">
            <a class="back-link" href="manage_users.php" style="margin:0; font-size:14px;">← Back</a>
            <div class="topbar-title" data-en="Create New User" data-ku="دروستکردنی بەکارهێنەری نوێ">Create New User</div>
        </div>
        <span class="card-badge">Admin Only</span>
    </div>

    <div class="page-content">
        <div class="card" style="max-width:620px; margin:0 auto;">
            <div class="card-header">
                <div>
                    <div class="card-title">➕ Create New User</div>
                    <div class="card-subtitle">Fill in the details and choose a role</div>
                </div>
            </div>

            <div style="padding:24px 28px;">

                <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom:20px;">
                    ✅ <?php echo $success; ?>
                    <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="manage_users.php" class="btn btn-outline btn-sm">👥 View All Users</a>
                        <a href="create_user.php" class="btn btn-primary btn-sm">➕ Create Another</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom:20px;">⚠️ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="create_user.php" method="POST" id="createUserForm" autocomplete="off">

                    <!-- ── Step 1: Choose Role ── -->
                    <div style="margin-bottom:24px;">
                        <div class="section-label">Step 1 · Choose Role</div>
                        <div class="role-selector">

                            <!-- Student -->
                            <div class="role-card role-student">
                                <input type="radio" id="role_student" name="role" value="Student"
                                    <?php echo (($_POST['role'] ?? '') === 'Student') ? 'checked' : ''; ?>>
                                <label for="role_student">
                                    <span class="role-icon">🎓</span>
                                    <span class="role-name">Student</span>
                                    <span class="role-desc">Can join classes &amp; submit assignments</span>
                                </label>
                            </div>

                            <!-- Teacher -->
                            <div class="role-card role-teacher">
                                <input type="radio" id="role_teacher" name="role" value="Teacher"
                                    <?php echo (($_POST['role'] ?? '') === 'Teacher') ? 'checked' : ''; ?>>
                                <label for="role_teacher">
                                    <span class="role-icon">👨‍🏫</span>
                                    <span class="role-name">Teacher</span>
                                    <span class="role-desc">Can create classrooms &amp; grade work</span>
                                </label>
                            </div>

                            <!-- Admin -->
                            <div class="role-card role-admin">
                                <input type="radio" id="role_admin" name="role" value="Admin"
                                    <?php echo (($_POST['role'] ?? '') === 'Admin') ? 'checked' : ''; ?>>
                                <label for="role_admin">
                                    <span class="role-icon">🛡️</span>
                                    <span class="role-name">Admin</span>
                                    <span class="role-desc">Full system access &amp; user management</span>
                                </label>
                            </div>

                        </div>
                        <div id="roleHint" style="font-size:12px; color:var(--text-secondary); min-height:18px;"></div>
                    </div>

                    <!-- ── Step 2: Account Info ── -->
                    <div style="margin-bottom:20px;">
                        <div class="section-label">Step 2 · Account Information</div>
                        <div class="form-group">
                            <label for="email_field">Email Address <span style="color:#ef4444;">*</span></label>
                            <input type="email" id="email_field" name="email"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="user@example.com" required autocomplete="off">
                        </div>
                    </div>

                    <!-- ── Step 3: Password ── -->
                    <div style="margin-bottom:24px;">
                        <div class="section-label">Step 3 · Set Password</div>
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="pw_field">Password <span style="color:#ef4444;">*</span></label>
                                <div class="input-wrap">
                                    <input type="password" id="pw_field" name="password"
                                           placeholder="Min. 6 characters" required autocomplete="new-password">
                                    <button type="button" class="toggle-pw" onclick="togglePw('pw_field',this)">👁</button>
                                </div>
                                <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
                                <div class="pw-strength-label" id="pwStrengthLabel"></div>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="confirm_field">Confirm Password <span style="color:#ef4444;">*</span></label>
                                <div class="input-wrap">
                                    <input type="password" id="confirm_field" name="confirm_password"
                                           placeholder="Re-enter password" required autocomplete="new-password">
                                    <button type="button" class="toggle-pw" onclick="togglePw('confirm_field',this)">👁</button>
                                </div>
                                <div id="pwMatchMsg" style="font-size:11px; margin-top:5px; min-height:16px;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Submit ── -->
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" name="create_user" class="btn btn-primary" style="flex:1; min-width:140px;" id="submitBtn">
                            ✅ Create User
                        </button>
                        <a href="manage_users.php" class="btn btn-outline" style="flex:1; min-width:140px; text-align:center;">
                            ✕ Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quick info cards -->
        <div style="max-width:620px; margin:18px auto 0; display:grid; grid-template-columns:repeat(3,1fr); gap:12px;">
            <div class="card" style="padding:16px; text-align:center;">
                <div style="font-size:1.6rem; margin-bottom:6px;">🎓</div>
                <div style="font-weight:700; font-size:13px; color:#10b981;">Student</div>
                <div style="font-size:11px; color:var(--text-secondary); margin-top:4px;">Join classes, submit work, track grades</div>
            </div>
            <div class="card" style="padding:16px; text-align:center;">
                <div style="font-size:1.6rem; margin-bottom:6px;">👨‍🏫</div>
                <div style="font-weight:700; font-size:13px; color:#f59e0b;">Teacher</div>
                <div style="font-size:11px; color:var(--text-secondary); margin-top:4px;">Manage classrooms &amp; grade assignments</div>
            </div>
            <div class="card" style="padding:16px; text-align:center;">
                <div style="font-size:1.6rem; margin-bottom:6px;">🛡️</div>
                <div style="font-weight:700; font-size:13px; color:#ef4444;">Admin</div>
                <div style="font-size:11px; color:var(--text-secondary); margin-top:4px;">Full system access &amp; user management</div>
            </div>
        </div>
    </div>
</div>
</div>

<script src="../script.js"></script>
<script>
// ── Role radio → hint text ──
const roleHints = {
    Student: '🎓 Students can enroll in classrooms, view assignments, and submit their work.',
    Teacher: '👨‍🏫 Teachers can create and manage classrooms, set assignments, and review student submissions.',
    Admin:   '🛡️ Admins have full access to manage users, classrooms, and all system settings.'
};
function updateRoleHint() {
    const sel = document.querySelector('input[name="role"]:checked');
    document.getElementById('roleHint').textContent = sel ? roleHints[sel.value] : '';
}
document.querySelectorAll('input[name="role"]').forEach(r => r.addEventListener('change', updateRoleHint));
updateRoleHint(); // init on page load

// ── Password visibility toggle ──
function togglePw(fieldId, btn) {
    const f = document.getElementById(fieldId);
    if (f.type === 'password') { f.type = 'text'; btn.textContent = '🙈'; }
    else                       { f.type = 'password'; btn.textContent = '👁'; }
}

// ── Password strength meter ──
const pwField = document.getElementById('pw_field');
const strengthFill  = document.getElementById('pwStrengthFill');
const strengthLabel = document.getElementById('pwStrengthLabel');
const strengthColors = ['', '#ef4444', '#f59e0b', '#3b82f6', '#10b981'];
const strengthNames  = ['', 'Weak', 'Fair', 'Good', 'Strong'];

function checkStrength(pw) {
    let score = 0;
    if (pw.length >= 6)  score++;
    if (pw.length >= 10) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw) || /\d/.test(pw)) score++;
    return Math.min(score, 4);
}

pwField.addEventListener('input', () => {
    const score = checkStrength(pwField.value);
    strengthFill.style.width  = (score * 25) + '%';
    strengthFill.style.background = strengthColors[score] || 'var(--border)';
    strengthLabel.textContent = pwField.value ? strengthNames[score] : '';
    strengthLabel.style.color = strengthColors[score] || 'var(--text-secondary)';
    checkMatch();
});

// ── Password match check ──
const confirmField = document.getElementById('confirm_field');
const matchMsg     = document.getElementById('pwMatchMsg');
function checkMatch() {
    if (!confirmField.value) { matchMsg.textContent = ''; return; }
    if (pwField.value === confirmField.value) {
        matchMsg.textContent = '✅ Passwords match';
        matchMsg.style.color = '#10b981';
    } else {
        matchMsg.textContent = '❌ Passwords do not match';
        matchMsg.style.color = '#ef4444';
    }
}
confirmField.addEventListener('input', checkMatch);

// ── Prevent submit if passwords mismatch ──
document.getElementById('createUserForm').addEventListener('submit', function(e) {
    if (!document.querySelector('input[name="role"]:checked')) {
        e.preventDefault();
        alert('Please select a role before creating the user.');
        return;
    }
    if (pwField.value !== confirmField.value) {
        e.preventDefault();
        alert('Passwords do not match. Please re-enter them.');
        confirmField.focus();
    }
});
</script>
</body>
</html>
