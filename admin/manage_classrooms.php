<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php"); exit();
}

// --- DELETE CLASSROOM ---
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM Classrooms WHERE id=:id")->execute(['id'=>$del_id]);
    header("Location: manage_classrooms.php"); exit();
}

$stmt = $pdo->query("
    SELECT c.id, c.name, c.description, c.join_code, u.email AS teacher_email,
        (SELECT COUNT(*) FROM Classroom_Members cm WHERE cm.classroom_id=c.id AND cm.status='Joined') AS member_count
    FROM Classrooms c JOIN Users u ON c.teacher_id=u.id ORDER BY c.id DESC
");
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classrooms – BAAMS</title>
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
        <a class="nav-btn" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label" data-en="Manage Users" data-ku="بەکارهێنەران">Manage Users</span></a>
        <a class="nav-btn active" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</span></a>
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
        <div class="topbar-title" data-en="Manage Classrooms" data-ku="بەڕێوەبردنی پۆلەکان">Manage Classrooms</div>
        <span class="card-badge"><?php echo count($classrooms); ?> Classes</span>
    </div>
    <div class="page-content">
        <div class="card">
            <div class="card-header">
                <div class="card-title">🏫 <span data-en="All Classrooms" data-ku="هەموو پۆلەکان">All Classrooms</span></div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-en="Classroom" data-ku="پۆل">Classroom</th>
                            <th data-en="Teacher" data-ku="مامۆستا">Teacher</th>
                            <th data-en="Members" data-ku="ئەندامان">Members</th>
                            <th data-en="Join Code" data-ku="کۆدی پێوەبەندین">Join Code</th>
                            <th data-en="Actions" data-ku="کردارەکان">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($classrooms) > 0): ?>
                            <?php foreach ($classrooms as $class): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;"><?php echo htmlspecialchars($class['name']); ?></div>
                                    <?php if ($class['description']): ?>
                                        <div style="font-size:12px; color:var(--text-secondary);"><?php echo htmlspecialchars($class['description']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:13px; color:var(--text-secondary);"><?php echo htmlspecialchars($class['teacher_email']); ?></td>
                                <td><span class="member-count-dark">👥 <?php echo (int)$class['member_count']; ?> members</span></td>
                                <td><span class="code-pill"><?php echo htmlspecialchars($class['join_code']); ?></span></td>
                                <td style="display:flex; gap:6px;">
                                    <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-sm">👁 Enter</a>
                                    <a href="manage_classrooms.php?delete=<?php echo $class['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this classroom and all its data?')">🗑</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">🏫</div><h3>No Classrooms Yet</h3></div></td></tr>
                        <?php endif; ?>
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