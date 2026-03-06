<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php"); exit();
}

// --- DELETE USER ---
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id !== $_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM Users WHERE id=:id")->execute(['id'=>$del_id]);
    }
    header("Location: manage_users.php"); exit();
}

$stmt = $pdo->query("SELECT id, email, role, created_at FROM Users ORDER BY role, email");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users – BAAMS</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>
<div class="page-layout">
<aside class="sidebar">
    <div class="sidebar-logo"><div class="logo-icon">🎓</div><div class="logo-text">BAAMS <span>Admin Panel</span></div></div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label" data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span></a>
        <div class="nav-section-title">MANAGEMENT</div>
        <a class="nav-btn active" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label" data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span></a>
        <a class="nav-btn" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</span></a>
        <a class="nav-btn" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label" data-en="Invite Students" data-ku="بانگهێشتکردنی قوتابیان">Invite Students</span></a>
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
        <div class="topbar-title" data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</div>
        <span class="card-badge"><?php echo count($users); ?> Users</span>
    </div>
    <div class="page-content">
        <div class="card">
            <div class="card-header">
                <div class="card-title">👥 <span data-en="All Users" data-ku="هەموو بەکارهێنەران">All Users</span></div>
                <a href="create_user.php" class="btn btn-primary btn-sm">➕ Create User</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-en="User" data-ku="بەکارهێنەر">User</th>
                            <th data-en="Role" data-ku="ڕۆڵ">Role</th>
                            <th data-en="Joined" data-ku="بەژووونی">Joined</th>
                            <th data-en="Actions" data-ku="کردارەکان">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="td-name">
                                    <div class="td-avatar"><?php echo strtoupper(substr($u['email'],0,1)); ?></div>
                                    <div><?php echo htmlspecialchars($u['email']); ?></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo strtolower($u['role']); ?>"><?php echo $u['role']; ?></span>
                            </td>
                            <td style="color:var(--text-secondary); font-size:12px;"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                            <td style="display:flex; gap:6px;">
                                <a href="edit_user.php?id=<?php echo $u['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="manage_users.php?delete=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?')">🗑</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
<script src="../script.js"></script>
</body>
</html>