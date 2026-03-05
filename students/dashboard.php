<?php
session_start();
require '../db.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// --- ACCEPT INVITE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accept_invite'])) {
    $class_id = $_POST['class_id'];
    try {
        $pdo->prepare("UPDATE Classroom_Members SET status = 'Joined' WHERE classroom_id = :cid AND user_id = :uid")
            ->execute(['cid' => $class_id, 'uid' => $student_id]);
        $pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE user_id = :uid")
            ->execute(['uid' => $student_id]);
        $success_message = "You have officially joined the class!";
    } catch(PDOException $e) {
        $error_message = "Error accepting the invite.";
    }
}

// --- JOIN WITH CODE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_class'])) {
    $join_code = trim($_POST['join_code']);
    if (!empty($join_code)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM Classrooms WHERE join_code = :join_code LIMIT 1");
            $stmt->execute(['join_code' => $join_code]);
            $classroom = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($classroom) {
                $check = $pdo->prepare("SELECT * FROM Classroom_Members WHERE classroom_id = :class_id AND user_id = :student_id");
                $check->execute(['class_id' => $classroom['id'], 'student_id' => $student_id]);
                if ($check->rowCount() > 0) {
                    $error_message = "You are already enrolled or invited to this class.";
                } else {
                    $pdo->prepare("INSERT INTO Classroom_Members (classroom_id, user_id, status) VALUES (:class_id, :student_id, 'Joined')")
                        ->execute(['class_id' => $classroom['id'], 'student_id' => $student_id]);
                    $success_message = "Successfully joined the classroom!";
                }
            } else {
                $error_message = "Invalid join code. Please check and try again.";
            }
        } catch(PDOException $e) {
            $error_message = "An error occurred.";
        }
    }
}

// --- NOTIFICATIONS ---
$notif_stmt = $pdo->prepare("SELECT * FROM Notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
$notif_stmt->execute(['uid' => $student_id]);
$notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

$unread_count = $pdo->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :uid AND is_read = 0");
$unread_count->execute(['uid' => $student_id]);
$unread_count = $unread_count->fetchColumn();

// --- ENROLLED CLASSES with member count ---
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.description, u.email as teacher_email, cm.status,
        (SELECT COUNT(*) FROM Classroom_Members cm2 WHERE cm2.classroom_id = c.id AND cm2.status = 'Joined') AS member_count
    FROM Classrooms c
    JOIN Classroom_Members cm ON c.id = cm.classroom_id
    JOIN Users u ON c.teacher_id = u.id
    WHERE cm.user_id = :student_id
    ORDER BY cm.status ASC, cm.joined_at DESC
");
$stmt->execute(['student_id' => $student_id]);
$enrolled_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - BAAMS</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="page-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2><span class="logo-icon">🎓</span> BAAMS</h2>
            <p data-en="Student Panel" data-ku="پەنێڵی قوتابی">Student Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a class="nav-btn active" href="dashboard.php">
                <span class="nav-icon">📚</span>
                <span data-en="My Classes" data-ku="پۆلەکانم">My Classes</span>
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
            <h1 data-en="My Learning Space" data-ku="شوێنی فێربوونم">My Learning Space</h1>
            <div class="top-bar-right">
                <div style="position:relative;">
                    <button class="notification-bell" onclick="toggleNotifs()" title="Notifications">
                        🔔
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown" id="notifBox">
                        <div class="notif-header" data-en="Notifications" data-ku="ئاگادارکردنەوەکان">Notifications</div>
                        <?php if (count($notifications) > 0): ?>
                            <?php foreach ($notifications as $notif): ?>
                                <div class="notif-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>">
                                    <?php echo htmlspecialchars($notif['message']); ?>
                                    <span class="notif-time"><?php echo date('M j, g:i a', strtotime($notif['created_at'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="notif-item" style="color:var(--text-muted); font-style:italic;" data-en="No new notifications." data-ku="هیچ ئاگادارکردنەوەیەکی نوێ نیە.">No new notifications.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Join with Code -->
            <div class="panel" style="margin-bottom: 24px;">
                <div class="panel-header">
                    <h3>🔑 <span data-en="Join a Classroom" data-ku="چوونەژوورەوەی پۆلێک">Join a Classroom</span></h3>
                </div>
                <div class="panel-body">
                    <form action="dashboard.php" method="POST">
                        <div class="join-code-input-wrap">
                            <input type="text" name="join_code" placeholder="Enter 6-character class code" required maxlength="6" style="text-transform:uppercase; font-size:16px; letter-spacing:4px;">
                            <button type="submit" name="join_class" class="btn btn-success">
                                ➕ <span data-en="Join" data-ku="پێوەبەندبە">Join</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Classes Grid -->
            <div class="section-title">
                📖 <span data-en="Your Classes & Invites" data-ku="پۆلەکانت و بانگهێشتنامەکان">Your Classes & Invites</span>
                <span style="font-size:14px; color:var(--text-muted); font-weight:400; margin-left:8px;">(<?php echo count($enrolled_classes); ?>)</span>
            </div>

            <?php if (count($enrolled_classes) > 0): ?>
                <div class="class-grid">
                    <?php foreach ($enrolled_classes as $class): ?>
                        <div class="class-card <?php echo $class['status'] === 'Invited' ? 'invited' : ''; ?>">
                            <div class="class-card-header">
                                <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                                <div class="member-count">👥 <?php echo (int)$class['member_count']; ?> <?php echo $class['member_count'] == 1 ? 'member' : 'members'; ?></div>
                            </div>
                            <div class="class-card-body">
                                <div class="teacher-tag">👨‍🏫 <?php echo htmlspecialchars($class['teacher_email']); ?></div>
                                <p><?php echo htmlspecialchars($class['description'] ?: 'No description provided.'); ?></p>

                                <?php if ($class['status'] === 'Invited'): ?>
                                    <div style="background: rgba(245,158,11,0.1); border: 1px solid #f59e0b; border-radius: 8px; padding: 8px 12px; font-size:12px; color: #d97706; margin-bottom: 12px; font-weight:600;">
                                        📨 <span data-en="You've been invited!" data-ku="بانگهێشتت کراوە!">You've been invited!</span>
                                    </div>
                                    <form action="dashboard.php" method="POST">
                                        <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                        <button type="submit" name="accept_invite" class="btn btn-warning btn-full">
                                            ✅ <span data-en="Accept Invite" data-ku="قبوڵکردنی بانگهێشتنامە">Accept Invite</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-full">
                                        🚪 <span data-en="Enter Class" data-ku="چوونەژوورەوەی پۆل">Enter Class</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📚</div>
                    <h3 data-en="No Classes Yet" data-ku="هێشتا پۆلێک نیە">No Classes Yet</h3>
                    <p data-en="Enter a class code above or wait for an invitation from your teacher." data-ku="کۆدی پۆل بنووسە یان چاوەڕێی بانگهێشتنامەی مامۆستات بکە.">Enter a class code above or wait for an invitation from your teacher.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="../script.js"></script>
<script>
    function toggleNotifs() {
        const box = document.getElementById('notifBox');
        box.classList.toggle('open');
    }
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const box = document.getElementById('notifBox');
        if (!e.target.closest('.notification-bell') && !e.target.closest('#notifBox')) {
            box.classList.remove('open');
        }
    });
</script>
</body>
</html>