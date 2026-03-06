<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') { header("Location: ../index.php"); exit(); }
if (!isset($_GET['id'])) { header("Location: manage_users.php"); exit(); }
$edit_id = (int)$_GET['id'];

$success = $error = '';
$user    = $pdo->prepare("SELECT id, email, role FROM Users WHERE id=:id LIMIT 1");
$user->execute(['id'=>$edit_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
if (!$user) { header("Location: manage_users.php"); exit(); }

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_user'])) {
    $email = trim($_POST['email']);
    $role  = trim($_POST['role']);
    $pass  = trim($_POST['password']);
    if (!empty($email) && !empty($role)) {
        if (!empty($pass)) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE Users SET email=:e, role=:r, password_hash=:p WHERE id=:id")->execute(['e'=>$email,'r'=>$role,'p'=>$hash,'id'=>$edit_id]);
        } else {
            $pdo->prepare("UPDATE Users SET email=:e, role=:r WHERE id=:id")->execute(['e'=>$email,'r'=>$role,'id'=>$edit_id]);
        }
        $success = "User updated successfully!";
        $user['email'] = $email; $user['role'] = $role;
    } else { $error = "Email and role are required."; }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit User – BAAMS</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>
<div class="page-layout">
<aside class="sidebar">
    <div class="sidebar-logo"><div class="logo-icon">🎓</div><div class="logo-text">BAAMS <span>Admin Panel</span></div></div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label">Dashboard</span></a>
        <div class="nav-section-title">MANAGEMENT</div>
        <a class="nav-btn active" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label">Manage Users</span></a>
        <a class="nav-btn" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label">Classrooms</span></a>
        <a class="nav-btn" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label">Invite Students</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card"><div class="user-avatar">🛡️</div><div class="user-info"><div class="user-name">Administrator</div><div class="user-role">Admin</div></div></div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 Logout</a>
    </div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <a class="back-link" href="manage_users.php" style="margin-bottom:0; font-size:14px;">← Back</a>
        <div class="topbar-title">Edit User</div>
    </div>
    <div class="page-content">
        <div class="card" style="max-width:540px; margin:0 auto;">
            <div class="card-header">
                <div>
                    <div class="card-title">✏️ Edit User</div>
                    <div class="card-subtitle"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <span class="badge <?php echo strtolower($user['role']); ?>"><?php echo $user['role']; ?></span>
            </div>
            <div style="padding:22px;">
                <?php if ($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
                <?php if ($error):   ?><div class="alert alert-danger">⚠️ <?php echo $error; ?></div><?php endif; ?>
                <form action="edit_user.php?id=<?php echo $edit_id; ?>" method="POST">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="Admin"   <?php echo $user['role']==='Admin'   ?'selected':''; ?>>🛡️ Admin</option>
                            <option value="Teacher" <?php echo $user['role']==='Teacher' ?'selected':''; ?>>👨‍🏫 Teacher</option>
                            <option value="Student" <?php echo $user['role']==='Student' ?'selected':''; ?>>🎓 Student</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>New Password <span style="font-size:11px; font-weight:400; opacity:0.6;">(leave blank to keep existing)</span></label>
                        <input type="password" name="password" placeholder="••••••••">
                    </div>
                    <button type="submit" name="update_user" class="btn btn-primary btn-full">💾 Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<script src="../script.js"></script>
</body>
</html>