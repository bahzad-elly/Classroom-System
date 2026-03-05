<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

$stmt = $pdo->query("
    SELECT c.id, c.name, c.description, c.join_code, u.email AS teacher_email,
        (SELECT COUNT(*) FROM Classroom_Members cm WHERE cm.classroom_id = c.id AND cm.status = 'Joined') AS member_count
    FROM Classrooms c 
    JOIN Users u ON c.teacher_id = u.id 
    ORDER BY c.id DESC
");
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classrooms - BAAMS Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="page-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2><span class="logo-icon">🎓</span> BAAMS</h2>
            <p data-en="Admin Panel" data-ku="پەنێڵی بەڕێوەبەر">Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a class="nav-btn" href="dashboard.php">
                <span class="nav-icon">🏠</span>
                <span data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span>
            </a>
            <a class="nav-btn" href="manage_users.php">
                <span class="nav-icon">👥</span>
                <span data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span>
            </a>
            <a class="nav-btn active" href="manage_classrooms.php">
                <span class="nav-icon">🏫</span>
                <span data-en="Manage Classrooms" data-ku="بەڕێوەبردنی پۆلەکان">Manage Classrooms</span>
            </a>
            <a class="nav-btn" href="invite_student.php">
                <span class="nav-icon">✉️</span>
                <span data-en="Invite Students" data-ku="داواکردنی قوتابیان">Invite Students</span>
            </a>
        </nav>
        <div class="sidebar-divider"></div>
        <div class="sidebar-controls">
            <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <h1 data-en="Classroom Management" data-ku="بەڕێوەبردنی پۆلەکان">Classroom Management</h1>
        </div>

        <div class="page-content">
            <div class="page-header">
                <p data-en="View all active classrooms and manage them system-wide." data-ku="هەموو پۆلە چالاکەکان ببینە و بەڕێوەیان ببە.">View all active classrooms and manage them system-wide.</p>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h3>🏫 <span data-en="All Classrooms" data-ku="هەموو پۆلەکان">(<?php echo count($classrooms); ?>) All Classrooms</span></h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-en="Class Name" data-ku="ناوی پۆل">Class Name</th>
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
                                        <strong><?php echo htmlspecialchars($class['name']); ?></strong>
                                        <?php if (!empty($class['description'])): ?>
                                            <br><span style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars($class['description']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:13px; color:var(--text-muted);"><?php echo htmlspecialchars($class['teacher_email']); ?></td>
                                    <td>
                                        <span class="member-count-dark">👥 <?php echo (int)$class['member_count']; ?> <?php echo $class['member_count'] == 1 ? 'member' : 'members'; ?></span>
                                    </td>
                                    <td><span class="code-pill"><?php echo htmlspecialchars($class['join_code']); ?></span></td>
                                    <td style="display:flex; gap:8px;">
                                        <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-sm">👁 Enter</a>
                                        <a href="delete_classroom.php?id=<?php echo $class['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this classroom? All posts and files will be permanently lost.');">🗑 Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <div class="empty-icon">🏫</div>
                                        <h3 data-en="No Classrooms Yet" data-ku="هێشتا پۆلێک نیە">No Classrooms Yet</h3>
                                        <p data-en="Teachers can create classrooms from their dashboard." data-ku="مامۆستایان دەتوانن پۆل لە داشبۆردیانەوە دروست بکەن.">Teachers can create classrooms from their dashboard.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="../script.js"></script>
</body>
</html>