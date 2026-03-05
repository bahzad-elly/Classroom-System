<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Fetch real stats from DB
$teachers_count = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'Teacher'")->fetchColumn();
$students_count = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'Student'")->fetchColumn();
$classes_count  = $pdo->query("SELECT COUNT(*) FROM Classrooms")->fetchColumn();
$posts_count    = $pdo->query("SELECT COUNT(*) FROM Posts")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BAAMS</title>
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
            <a class="nav-btn active" href="dashboard.php">
                <span class="nav-icon">🏠</span>
                <span data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span>
            </a>
            <a class="nav-btn" href="manage_users.php">
                <span class="nav-icon">👥</span>
                <span data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span>
            </a>
            <a class="nav-btn" href="manage_classrooms.php">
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
            <h1 data-en="Dashboard Overview" data-ku="ئیمایی داشبۆرد">Dashboard Overview</h1>
        </div>

        <div class="page-content">
            <div class="page-header">
                <h1 data-en="Welcome, Administrator 👋" data-ku="بەخێربێیت، بەڕێوەبەر 👋">Welcome, Administrator 👋</h1>
                <p data-en="Here's a summary of your institution." data-ku="ئەمەش کورتێکی دامەزراوەکەتە.">Here's a summary of your institution.</p>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple">👨‍🏫</div>
                    <div class="stat-info">
                        <h3><?php echo $teachers_count; ?></h3>
                        <p data-en="Total Teachers" data-ku="کۆی مامۆستایان">Total Teachers</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon cyan">🎓</div>
                    <div class="stat-info">
                        <h3><?php echo $students_count; ?></h3>
                        <p data-en="Total Students" data-ku="کۆی قوتابیان">Total Students</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">🏫</div>
                    <div class="stat-info">
                        <h3><?php echo $classes_count; ?></h3>
                        <p data-en="Active Classrooms" data-ku="پۆلە چالاکەکان">Active Classrooms</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">📄</div>
                    <div class="stat-info">
                        <h3><?php echo $posts_count; ?></h3>
                        <p data-en="Posts & Materials" data-ku="پۆستەکان و مەتریالەکان">Posts & Materials</p>
                    </div>
                </div>
            </div>

            <!-- Quick Access -->
            <div class="section-title">⚡ <span data-en="Quick Actions" data-ku="کردارەکانی خێرا">Quick Actions</span></div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px,1fr)); gap: 16px;">
                <a href="manage_users.php" class="panel" style="padding: 22px; text-decoration: none; display: flex; align-items: center; gap: 14px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div class="stat-icon purple" style="margin:0;">👥</div>
                    <div>
                        <div style="font-weight:700; font-size:14px;" data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</div>
                        <div style="font-size:12px; color:var(--text-muted);" data-en="Add, edit, delete accounts" data-ku="زیادکردن، دەستکاری، سڕینەوە">Add, edit, delete accounts</div>
                    </div>
                </a>
                <a href="manage_classrooms.php" class="panel" style="padding: 22px; text-decoration: none; display: flex; align-items: center; gap: 14px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div class="stat-icon green" style="margin:0;">🏫</div>
                    <div>
                        <div style="font-weight:700; font-size:14px;" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</div>
                        <div style="font-size:12px; color:var(--text-muted);" data-en="View and manage all classes" data-ku="بینین و بەڕێوەبردنی پۆلەکان">View and manage all classes</div>
                    </div>
                </a>
                <a href="invite_student.php" class="panel" style="padding: 22px; text-decoration: none; display: flex; align-items: center; gap: 14px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div class="stat-icon cyan" style="margin:0;">✉️</div>
                    <div>
                        <div style="font-weight:700; font-size:14px;" data-en="Invite Students" data-ku="داواکردنی قوتابیان">Invite Students</div>
                        <div style="font-size:12px; color:var(--text-muted);" data-en="Send classroom invitations" data-ku="ناردنی بانگهێشتی پۆل">Send classroom invitations</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
<script src="../script.js"></script>
</body>
</html>