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

// --- LOGIC: Accept an Invite ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accept_invite'])) {
    $class_id = $_POST['class_id'];
    try {
        // Change status to Joined
        $stmt = $pdo->prepare("UPDATE Classroom_Members SET status = 'Joined' WHERE classroom_id = :cid AND user_id = :uid");
        $stmt->execute(['cid' => $class_id, 'uid' => $student_id]);
        
        // Mark all notifications for this student as read when they accept
        $pdo->prepare("UPDATE Notifications SET is_read = 1 WHERE user_id = :uid")->execute(['uid' => $student_id]);
        
        $success_message = "You have officially joined the class!";
    } catch(PDOException $e) {
        $error_message = "Error accepting the invite.";
    }
}

// --- LOGIC: Join with Code (Existing Feature) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_class'])) {
    $join_code = trim($_POST['join_code']);
    if (!empty($join_code)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM Classrooms WHERE join_code = :join_code LIMIT 1");
            $stmt->execute(['join_code' => $join_code]);
            $classroom = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($classroom) {
                $check_stmt = $pdo->prepare("SELECT * FROM Classroom_Members WHERE classroom_id = :class_id AND user_id = :student_id");
                $check_stmt->execute(['class_id' => $classroom['id'], 'student_id' => $student_id]);
                
                if ($check_stmt->rowCount() > 0) {
                    $error_message = "You are already enrolled or invited to this class.";
                } else {
                    $insert_stmt = $pdo->prepare("INSERT INTO Classroom_Members (classroom_id, user_id, status) VALUES (:class_id, :student_id, 'Joined')");
                    $insert_stmt->execute(['class_id' => $classroom['id'], 'student_id' => $student_id]);
                    $success_message = "Successfully joined the classroom!";
                }
            } else {
                $error_message = "Invalid join code.";
            }
        } catch(PDOException $e) {
            $error_message = "An error occurred.";
        }
    }
}

// --- LOGIC: Fetch Notifications ---
$notif_stmt = $pdo->prepare("SELECT * FROM Notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
$notif_stmt->execute(['uid' => $student_id]);
$notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

$unread_stmt = $pdo->prepare("SELECT COUNT(*) FROM Notifications WHERE user_id = :uid AND is_read = 0");
$unread_stmt->execute(['uid' => $student_id]);
$unread_count = $unread_stmt->fetchColumn();

// --- LOGIC: Fetch Enrolled/Invited Classrooms ---
$query = "
    SELECT c.id, c.name, c.description, u.email as teacher_email, cm.status 
    FROM Classrooms c
    JOIN Classroom_Members cm ON c.id = cm.classroom_id
    JOIN Users u ON c.teacher_id = u.id
    WHERE cm.user_id = :student_id
    ORDER BY cm.status ASC, cm.joined_at DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute(['student_id' => $student_id]);
$enrolled_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: flex; height: 100vh; margin: 0; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--container-bg); padding: 20px; border-right: 1px solid var(--input-border); display: flex; flex-direction: column; gap: 15px; }
        .main-content { flex-grow: 1; padding: 40px; background-color: var(--bg-color); overflow-y: auto; }
        .nav-btn, .logout-btn { padding: 10px; border-radius: 5px; cursor: pointer; text-align: left; border: 1px solid var(--input-border); background: transparent; color: var(--text-color); }
        .nav-btn:hover { background-color: var(--btn-bg); color: var(--btn-text); }
        .logout-btn { background-color: #dc3545; color: white; border: none; margin-top: auto; text-align: center; }
        
        .top-bar { display: flex; justify-content: flex-end; margin-bottom: 20px; position: relative; }
        .notification-bell { background: none; border: none; font-size: 24px; cursor: pointer; position: relative; }
        .notification-badge { background-color: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; position: absolute; top: -5px; right: -5px; }
        .notif-dropdown { display: none; position: absolute; top: 40px; right: 0; background-color: var(--container-bg); border: 1px solid var(--input-border); border-radius: 8px; width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 100; padding: 10px; }
        .notif-item { padding: 10px; border-bottom: 1px solid var(--input-border); font-size: 13px; }
        .notif-item:last-child { border-bottom: none; }
        .unread { font-weight: bold; background-color: rgba(0, 86, 179, 0.1); border-left: 3px solid var(--btn-bg); }

        .form-container { background-color: var(--container-bg); padding: 20px; border-radius: 8px; border: 1px solid var(--input-border); margin-bottom: 30px; display: flex; gap: 10px; }
        .form-container input { flex-grow: 1; padding: 10px; border: 1px solid var(--input-border); border-radius: 5px; background-color: var(--bg-color); color: var(--text-color); }
        .join-btn { background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        
        .class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .class-card { background-color: var(--container-bg); padding: 20px; border-radius: 8px; border: 1px solid var(--input-border); box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .class-card.invited { border: 2px solid #ffc107; background-color: rgba(255, 193, 7, 0.05); }
        .teacher-info { font-size: 12px; color: #888; margin-top: 10px; margin-bottom: 15px; }
        .enter-btn { display: block; width: 100%; padding: 10px; background-color: var(--btn-bg); color: var(--btn-text); text-align: center; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; }
        .accept-btn { background-color: #ffc107; color: #333; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Student Panel</h2>
        <button class="nav-btn" style="background-color: var(--btn-bg); color: var(--btn-text);">My Classes</button>
        <button class="logout-btn" onclick="window.location.href='../logout.php'">Logout</button>
    </div>

    <div class="main-content">
        
        <div class="top-bar">
            <button class="notification-bell" onclick="toggleNotifs()">
                🔔 
                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>
            
            <div class="notif-dropdown" id="notifBox">
                <h4 style="margin-bottom: 10px; border-bottom: 1px solid var(--input-border); padding-bottom: 5px;">Notifications</h4>
                <?php if (count($notifications) > 0): ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notif-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>">
                            <?php echo htmlspecialchars($notif['message']); ?>
                            <br><span style="font-size: 10px; color: #888;"><?php echo date('M j, g:i a', strtotime($notif['created_at'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="font-size: 12px; color: #888;">No new notifications.</p>
                <?php endif; ?>
            </div>
        </div>

        <h1>My Learning Space</h1>
        
        <?php if (!empty($success_message)): ?>
            <div style="color: #155724; background-color: #d4edda; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div style="color: #721c24; background-color: #f8d7da; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <h3>Join a Class</h3>
        <form class="form-container" action="dashboard.php" method="POST">
            <input type="text" name="join_code" placeholder="Enter 6-digit class code" required maxlength="6">
            <button type="submit" name="join_class" class="join-btn">Join</button>
        </form>

        <h3 style="margin-bottom: 15px;">Your Classes & Invites</h3>
        <div class="class-grid">
            <?php if (count($enrolled_classes) > 0): ?>
                <?php foreach ($enrolled_classes as $class): ?>
                    <div class="class-card <?php echo $class['status'] === 'Invited' ? 'invited' : ''; ?>">
                        <h2><?php echo htmlspecialchars($class['name']); ?></h2>
                        <div class="teacher-info">Teacher: <?php echo htmlspecialchars($class['teacher_email']); ?></div>
                        <p><?php echo htmlspecialchars($class['description']); ?></p>
                        
                        <?php if ($class['status'] === 'Invited'): ?>
                            <form action="dashboard.php" method="POST">
                                <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                <button type="submit" name="accept_invite" class="enter-btn accept-btn">Accept Invite</button>
                            </form>
                        <?php else: ?>
                            <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="enter-btn">Enter Class</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>You haven't joined any classes yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="../script.js"></script>
    <script>
        // Simple script to open and close the notification dropdown box
        function toggleNotifs() {
            const box = document.getElementById('notifBox');
            box.style.display = box.style.display === 'block' ? 'none' : 'block';
        }
    </script>
</body>
</html>