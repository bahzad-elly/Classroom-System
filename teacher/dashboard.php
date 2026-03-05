<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../index.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// --- CREATE CLASSROOM ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_class'])) {
    $class_name = trim($_POST['class_name']);
    $class_desc = trim($_POST['class_desc']);

    if (!empty($class_name)) {
        $join_code = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
        try {
            $stmt = $pdo->prepare("INSERT INTO Classrooms (name, description, join_code, teacher_id) VALUES (:name, :description, :join_code, :teacher_id)");
            $stmt->execute(['name' => $class_name, 'description' => $class_desc, 'join_code' => $join_code, 'teacher_id' => $teacher_id]);
            header("Location: dashboard.php");
            exit();
        } catch(PDOException $e) {
            $error_message = "Error creating classroom. Please try again.";
        }
    } else {
        $error_message = "Classroom name is required.";
    }
}

// --- FETCH CLASSROOMS with member count ---
$stmt = $pdo->prepare("
    SELECT c.*,
        (SELECT COUNT(*) FROM Classroom_Members cm WHERE cm.classroom_id = c.id AND cm.status = 'Joined') AS member_count
    FROM Classrooms c
    WHERE c.teacher_id = :teacher_id
    ORDER BY c.id DESC
");
$stmt->execute(['teacher_id' => $teacher_id]);
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - BAAMS</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="page-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2><span class="logo-icon">🎓</span> BAAMS</h2>
            <p data-en="Teacher Panel" data-ku="پەنێڵی مامۆستا">Teacher Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a class="nav-btn active" href="dashboard.php">
                <span class="nav-icon">🏠</span>
                <span data-en="My Classrooms" data-ku="پۆلەکانم">My Classrooms</span>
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

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Create Classroom -->
            <div class="panel">
                <div class="panel-header">
                    <h3>➕ <span data-en="Create a New Classroom" data-ku="دروستکردنی پۆلێکی نوێ">Create a New Classroom</span></h3>
                </div>
                <div class="panel-body">
                    <form action="dashboard.php" method="POST">
                        <div class="form-group">
                            <label data-en="Classroom Name" data-ku="ناوی پۆل">Classroom Name</label>
                            <input type="text" name="class_name" placeholder="e.g., Mathematics 101" required>
                        </div>
                        <div class="form-group">
                            <label data-en="Description (optional)" data-ku="وەسف (ئارەزووی)">Description (optional)</label>
                            <textarea name="class_desc" rows="3" placeholder="Brief description of this class..."></textarea>
                        </div>
                        <button type="submit" name="create_class" class="btn btn-primary">
                            🏫 <span data-en="Create Classroom" data-ku="دروستکردنی پۆل">Create Classroom</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Active Classrooms Grid -->
            <div class="section-title">
                📚 <span data-en="Your Active Classrooms" data-ku="پۆلە چالاکەکانت">Your Active Classrooms</span>
                <span style="font-size:14px; color:var(--text-muted); font-weight:400; margin-left:8px;">(<?php echo count($classrooms); ?>)</span>
            </div>

            <?php if (count($classrooms) > 0): ?>
                <div class="class-grid">
                    <?php foreach ($classrooms as $class): ?>
                        <div class="class-card">
                            <div class="class-card-header">
                                <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                                <div class="member-count">👥 <?php echo (int)$class['member_count']; ?> <?php echo $class['member_count'] == 1 ? 'member' : 'members'; ?></div>
                            </div>
                            <div class="class-card-body">
                                <p><?php echo htmlspecialchars($class['description'] ?: 'No description provided.'); ?></p>
                                <div class="class-code-box"><?php echo htmlspecialchars($class['join_code']); ?></div>
                                <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-full">
                                    🚪 <span data-en="Enter Classroom" data-ku="چوونەژوورەوەی پۆل">Enter Classroom</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🏫</div>
                    <h3 data-en="No Classrooms Yet" data-ku="هێشتا پۆلێک نیە">No Classrooms Yet</h3>
                    <p data-en="Create your first classroom using the form above." data-ku="پۆلی یەکەمت بدرووست بکە بەمەشێوە.">Create your first classroom using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="../script.js"></script>
</body>
</html>