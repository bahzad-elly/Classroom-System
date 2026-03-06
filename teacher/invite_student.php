<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') { header("Location: ../index.php"); exit(); }

$teacher_id = $_SESSION['user_id'];
$success = $error = '';
$classrooms = $pdo->prepare("SELECT id, name FROM Classrooms WHERE teacher_id=:tid ORDER BY name");
$classrooms->execute(['tid'=>$teacher_id]);
$classrooms = $classrooms->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['send_invite'])) {
    $email    = trim($_POST['student_email']);
    $class_id = (int)$_POST['class_id'];
    if (!empty($email) && $class_id) {
        $student = $pdo->prepare("SELECT id FROM Users WHERE email=:e AND role='Student' LIMIT 1");
        $student->execute(['e'=>$email]);
        $student = $student->fetch(PDO::FETCH_ASSOC);
        if ($student) {
            $check = $pdo->prepare("SELECT id FROM Classroom_Members WHERE user_id=:uid AND classroom_id=:cid");
            $check->execute(['uid'=>$student['id'],'cid'=>$class_id]);
            if ($check->rowCount() > 0) {
                $error = "This student is already in that classroom.";
            } else {
                $pdo->prepare("INSERT INTO Classroom_Members (user_id, classroom_id, status) VALUES (:uid,:cid,'Invited')")
                    ->execute(['uid'=>$student['id'],'cid'=>$class_id]);
                $pdo->prepare("INSERT INTO Notifications (user_id, message) VALUES (:uid, :msg)")
                    ->execute(['uid'=>$student['id'],'msg'=>"You've been invited to a classroom!"]);
                $success = "Invitation sent successfully!";
            }
        } else { $error = "No student found with that email address."; }
    } else { $error = "Please fill in all fields."; }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invite Student – BAAMS</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>
<div class="page-layout">
<aside class="sidebar">
    <div class="sidebar-logo"><div class="logo-icon">🎓</div><div class="logo-text">BAAMS <span>Teacher Panel</span></div></div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label">My Classrooms</span></a>
        <div class="nav-section-title">TOOLS</div>
        <a class="nav-btn active" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label">Invite Students</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card"><div class="user-avatar">👨‍🏫</div><div class="user-info"><div class="user-name">Teacher</div><div class="user-role">Online</div></div></div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 Logout</a>
    </div>
</aside>
<div class="main-content">
    <div class="top-bar"><div class="topbar-title">Invite Students</div></div>
    <div class="page-content">
        <div class="card" style="max-width:520px; margin:0 auto;">
            <div class="card-header"><div class="card-title">✉️ <span data-en="Invite a Student" data-ku="بانگهێشتنامەی قوتابی">Invite a Student</span></div></div>
            <div style="padding:22px;">
                <?php if ($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
                <?php if ($error):   ?><div class="alert alert-danger">⚠️ <?php echo $error; ?></div><?php endif; ?>
                <form action="invite_student.php" method="POST">
                    <div class="form-group">
                        <label data-en="Student Email" data-ku="ئیمەیڵی قوتابی">Student Email</label>
                        <input type="email" name="student_email" placeholder="student@example.com" required>
                    </div>
                    <div class="form-group">
                        <label data-en="Select Classroom" data-ku="پۆل هەڵبژێرە">Select Classroom</label>
                        <select name="class_id" required>
                            <option value="">— Choose Classroom —</option>
                            <?php foreach ($classrooms as $cls): ?>
                                <option value="<?php echo $cls['id']; ?>"><?php echo htmlspecialchars($cls['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="send_invite" class="btn btn-primary btn-full">✉️ <span data-en="Send Invite" data-ku="ناردنی بانگهێشتنامە">Send Invite</span></button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<script src="../script.js"></script>
</body>
</html>