<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// ---- Real Stats from DB ----
$teacher_count  = $pdo->query("SELECT COUNT(*) FROM Users WHERE role='Teacher'")->fetchColumn();
$student_count  = $pdo->query("SELECT COUNT(*) FROM Users WHERE role='Student'")->fetchColumn();
$class_count    = $pdo->query("SELECT COUNT(*) FROM Classrooms")->fetchColumn();
$post_count     = $pdo->query("SELECT COUNT(*) FROM Posts")->fetchColumn();

// ---- Chart Data ----
// Users by role
$admin_count = $pdo->query("SELECT COUNT(*) FROM Users WHERE role='Admin'")->fetchColumn();
// Members per classroom (top 6)
$cls_stmt = $pdo->query("
    SELECT c.name,
        (SELECT COUNT(*) FROM Classroom_Members cm WHERE cm.classroom_id=c.id AND cm.status='Joined') as members
    FROM Classrooms c ORDER BY members DESC LIMIT 6
");
$classes_chart = $cls_stmt->fetchAll(PDO::FETCH_ASSOC);
$class_labels  = json_encode(array_column($classes_chart, 'name'));
$class_vals    = json_encode(array_map('intval', array_column($classes_chart, 'members')));
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard – BAAMS</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<!-- Animated background orbs -->
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

<div class="page-layout">

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">BAAMS <span data-en="Admin Panel" data-ku="پەنێڵی بەڕێوەبەر">Admin Panel</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title" data-en="OVERVIEW" data-ku="گشتی">OVERVIEW</div>
        <a class="nav-btn active" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label" data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span></a>

        <div class="nav-section-title" data-en="MANAGEMENT" data-ku="بەڕێوەبردن">MANAGEMENT</div>
        <a class="nav-btn" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label" data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span></a>
        <a class="nav-btn" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</span></a>
        <a class="nav-btn" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label" data-en="Invite Students" data-ku="بانگهێشتکردنی قوتابیان">Invite Students</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">🛡️</div>
            <div class="user-info">
                <div class="user-name">Administrator</div>
                <div class="user-role" data-en="Admin" data-ku="بەڕێوەبەر">Admin</div>
            </div>
        </div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span></button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </div>
</aside>

<!-- MAIN -->
<div class="main-content">
    <div class="top-bar">
        <div>
            <div class="topbar-title" data-en="Admin Dashboard" data-ku="داشبۆردی بەڕێوەبەر">Admin Dashboard</div>
        </div>
    </div>

    <div class="page-content">

        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="stat-header">
                    <div class="stat-icon-wrap c1">👨‍🏫</div>
                    <span class="stat-change up">+Active</span>
                </div>
                <div class="stat-value"><?php echo $teacher_count; ?></div>
                <div class="stat-label" data-en="Teachers" data-ku="مامۆستایان">Teachers</div>
                <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c1" style="width:70%"></div></div></div>
            </div>
            <div class="stat-card c2">
                <div class="stat-header">
                    <div class="stat-icon-wrap c2">🎓</div>
                    <span class="stat-change up">+Active</span>
                </div>
                <div class="stat-value"><?php echo $student_count; ?></div>
                <div class="stat-label" data-en="Students" data-ku="قوتابیان">Students</div>
                <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c2" style="width:85%"></div></div></div>
            </div>
            <div class="stat-card c3">
                <div class="stat-header">
                    <div class="stat-icon-wrap c3">🏫</div>
                    <span class="stat-change up">+Active</span>
                </div>
                <div class="stat-value"><?php echo $class_count; ?></div>
                <div class="stat-label" data-en="Classrooms" data-ku="پۆلەکان">Classrooms</div>
                <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c3" style="width:60%"></div></div></div>
            </div>
            <div class="stat-card c4">
                <div class="stat-header">
                    <div class="stat-icon-wrap c4">📝</div>
                    <span class="stat-change up">Posts</span>
                </div>
                <div class="stat-value"><?php echo $post_count; ?></div>
                <div class="stat-label" data-en="Total Posts" data-ku="کۆی پۆستەکان">Total Posts</div>
                <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c4" style="width:50%"></div></div></div>
            </div>
        </div>

        <!-- CHARTS -->
        <div class="grid-2" style="margin-bottom:22px;">
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">📊 <span data-en="Users by Role" data-ku="بەکارهێنەران بەپێی ڕۆڵ">Users by Role</span></div>
                        <div class="card-subtitle" data-en="Distribution of system users" data-ku="دابەشبوونی بەکارهێنەراکان">Distribution of system users</div>
                    </div>
                    <span class="card-badge"><?php echo ($teacher_count + $student_count + $admin_count); ?> Total</span>
                </div>
                <div class="chart-container" style="height:220px;">
                    <canvas id="usersChart"></canvas>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">🏫 <span data-en="Members per Classroom" data-ku="ئەندامان بەپێی پۆل">Members per Classroom</span></div>
                        <div class="card-subtitle" data-en="Student enrollment distribution" data-ku="دابەشبوونی تۆمارکردنی قوتابیان">Student enrollment distribution</div>
                    </div>
                    <span class="card-badge"><?php echo $class_count; ?> Classes</span>
                </div>
                <div class="chart-container" style="height:220px;">
                    <canvas id="classesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <div class="card-title">⚡ <span data-en="Quick Actions" data-ku="کردارە خێراکان">Quick Actions</span></div>
            </div>
            <div style="padding:20px;">
                <div class="quick-grid">
                    <a class="quick-btn" href="manage_users.php">
                        <span class="quick-btn-icon">➕</span>
                        <div>
                            <div style="font-weight:700;" data-en="Add New User" data-ku="زیادکردنی بەکارهێنەری نوێ">Add New User</div>
                            <div style="font-size:11px; color:var(--text-secondary);" data-en="Create teacher or student account" data-ku="دروستکردنی ئەکاونتی مامۆستا یان قوتابی">Create teacher or student account</div>
                        </div>
                    </a>
                    <a class="quick-btn" href="manage_classrooms.php">
                        <span class="quick-btn-icon">🏫</span>
                        <div>
                            <div style="font-weight:700;" data-en="Manage Classrooms" data-ku="بەڕێوەبردنی پۆلەکان">Manage Classrooms</div>
                            <div style="font-size:11px; color:var(--text-secondary);" data-en="View and control all classes" data-ku="بینین و کۆنترۆڵکردنی هەموو پۆلەکان">View and control all classes</div>
                        </div>
                    </a>
                    <a class="quick-btn" href="invite_student.php">
                        <span class="quick-btn-icon">✉️</span>
                        <div>
                            <div style="font-weight:700;" data-en="Send Invite" data-ku="ناردنی بانگهێشتنامە">Send Invite</div>
                            <div style="font-size:11px; color:var(--text-secondary);" data-en="Add student to a classroom" data-ku="زیادکردنی قوتابی بۆ پۆلێک">Add student to a classroom</div>
                        </div>
                    </a>
                    <a class="quick-btn" href="manage_users.php">
                        <span class="quick-btn-icon">📊</span>
                        <div>
                            <div style="font-weight:700;" data-en="View All Users" data-ku="بینینی هەموو بەکارهێنەران">View All Users</div>
                            <div style="font-size:11px; color:var(--text-secondary);" data-en="Browse system accounts" data-ku="گەڕانی ئەکاونتەکانی سیستەم">Browse system accounts</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>
</div><!-- end page-layout -->

<script src="../script.js"></script>
<script>
const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
const textColor = isDark ? '#8888bb' : '#5555aa';

Chart.defaults.color = textColor;
Chart.defaults.font.family = "'Inter', sans-serif";

// --- Users Doughnut ---
new Chart(document.getElementById('usersChart'), {
    type: 'doughnut',
    data: {
        labels: ['Admins', 'Teachers', 'Students'],
        datasets: [{
            data: [<?php echo $admin_count; ?>, <?php echo $teacher_count; ?>, <?php echo $student_count; ?>],
            backgroundColor: ['rgba(108,99,255,0.8)','rgba(0,212,255,0.8)','rgba(0,230,118,0.8)'],
            borderColor: ['#6c63ff','#00d4ff','#00e676'],
            borderWidth: 2,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false, cutout: '68%',
        plugins: { legend: { position: 'bottom', labels: { padding: 16, boxWidth: 12, borderRadius: 4 } } }
    }
});

// --- Classes Bar ---
new Chart(document.getElementById('classesChart'), {
    type: 'bar',
    data: {
        labels: <?php echo $class_labels; ?>,
        datasets: [{
            label: 'Members',
            data: <?php echo $class_vals; ?>,
            backgroundColor: 'rgba(108,99,255,0.7)',
            borderColor: '#6c63ff',
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor }, ticks: { maxRotation: 30 } },
            y: { grid: { color: gridColor }, beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});
</script>
</body>
</html>