<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') { header("Location: ../index.php"); exit(); }

$success = $error = '';
$students   = $pdo->query("SELECT id, email FROM Users WHERE role='Student' ORDER BY email")->fetchAll(PDO::FETCH_ASSOC);
$classrooms = $pdo->query("SELECT id, name FROM Classrooms ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['send_invite'])) {
    $student_id = (int)$_POST['student_id'];
    $class_id   = (int)$_POST['class_id'];
    if ($student_id && $class_id) {
        $check = $pdo->prepare("SELECT id FROM Classroom_Members WHERE user_id=:uid AND classroom_id=:cid");
        $check->execute(['uid'=>$student_id,'cid'=>$class_id]);
        if ($check->rowCount() > 0) {
            $error = "This student is already in that classroom.";
        } else {
            $pdo->prepare("INSERT INTO Classroom_Members (user_id, classroom_id, status) VALUES (:uid,:cid,'Invited')")
                ->execute(['uid'=>$student_id,'cid'=>$class_id]);
            $success = "Invitation sent successfully!";
        }
    } else { $error = "Please select both a student and a classroom."; }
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
    <div class="sidebar-logo"><div class="logo-icon">🎓</div><div class="logo-text">BAAMS <span>Admin Panel</span></div></div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php"><span class="nav-icon">🏠</span><span class="nav-label">Dashboard</span></a>
        <div class="nav-section-title">MANAGEMENT</div>
        <a class="nav-btn" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-label">Manage Users</span></a>
        <a class="nav-btn" href="manage_classrooms.php"><span class="nav-icon">🏫</span><span class="nav-label">Classrooms</span></a>
        <a class="nav-btn active" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label">Invite Students</span></a>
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
    <div class="top-bar"><div class="topbar-title" data-en="Invite Students" data-ku="بانگهێشتکردنی قوتابیان">Invite Students</div></div>
    <div class="page-content">
        <div class="card" style="max-width:520px; margin:0 auto;">
            <div class="card-header"><div class="card-title">✉️ <span data-en="Send Classroom Invite" data-ku="ناردنی بانگهێشتنامەی پۆل">Send Classroom Invite</span></div></div>
            <div style="padding:22px;">
                <?php if ($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
                <?php if ($error):   ?><div class="alert alert-danger">⚠️ <?php echo $error; ?></div><?php endif; ?>
                <form action="invite_student.php" method="POST">
                    <div class="form-group">
                        <label data-en="Select Student" data-ku="قوتابی هەڵبژێرە">Select Student</label>
                        <select name="student_id" required>
                            <option value="">— Choose Student —</option>
                            <?php foreach ($students as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['email']); ?></option>
                            <?php endforeach; ?>
                        </select>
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