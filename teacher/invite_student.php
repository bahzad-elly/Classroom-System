<?php
session_start();
require '../db.php';  // FIXED: was 'db.php', corrected to '../db.php'

// SECURITY: Ensure user is Admin or Teacher
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Teacher')) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success_message = '';
$error_message = '';

// --- LOGIC: Handle Sending the Invite ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_invite'])) {
    $class_id = $_POST['class_id'];
    $student_id = $_POST['student_id'];
 
    if (!empty($class_id) && !empty($student_id)) {
        try {
            $check_stmt = $pdo->prepare("SELECT status FROM Classroom_Members WHERE classroom_id = :cid AND user_id = :uid");
            $check_stmt->execute(['cid' => $class_id, 'uid' => $student_id]);
            $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $error_message = "This student is already " . $existing['status'] . " for this class.";
            } else {
                $pdo->prepare("INSERT INTO Classroom_Members (classroom_id, user_id, status) VALUES (:cid, :uid, 'Invited')")
                    ->execute(['cid' => $class_id, 'uid' => $student_id]);

                $class_stmt = $pdo->prepare("SELECT name, join_code FROM Classrooms WHERE id = :cid");
                $class_stmt->execute(['cid' => $class_id]);
                $class_data = $class_stmt->fetch(PDO::FETCH_ASSOC);

                $message = "You have been invited to join " . $class_data['name'] . ". The class code is: " . $class_data['join_code'];
                $pdo->prepare("INSERT INTO Notifications (user_id, message) VALUES (:uid, :msg)")
                    ->execute(['uid' => $student_id, 'msg' => $message]);

                $success_message = "Invite and notification sent successfully!";
            }
        } catch(PDOException $e) {
            $error_message = "An error occurred while sending the invite.";
        }
    }
}

// --- FETCH DROPDOWNS ---
$students = $pdo->query("SELECT id, email FROM Users WHERE role = 'Student' ORDER BY email ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($role === 'Admin') {
    $classrooms = $pdo->query("SELECT id, name FROM Classrooms ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $cs = $pdo->prepare("SELECT id, name FROM Classrooms WHERE teacher_id = :tid ORDER BY name ASC");
    $cs->execute(['tid' => $user_id]);
    $classrooms = $cs->fetchAll(PDO::FETCH_ASSOC);
}

$back_url = ($role === 'Admin') ? '../admin/dashboard.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invite Students - BAAMS</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { background: var(--bg-gradient); background-attachment: fixed; min-height: 100vh; }
        .invite-wrap { max-width: 560px; margin: 0 auto; padding: 40px 20px; }
    </style>
</head>
<body>
    <div class="invite-wrap">
        <a href="<?php echo $back_url; ?>" class="back-link">← <span data-en="Back to Dashboard" data-ku="گەڕانەوە بۆ داشبۆرد">Back to Dashboard</span></a>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header">
                <h3>✉️ <span data-en="Send Classroom Invite" data-ku="ناردنی بانگهێشتی پۆل">Send Classroom Invite</span></h3>
            </div>
            <div class="panel-body">
                <form action="invite_student.php" method="POST">
                    <div class="form-group">
                        <label data-en="Select Classroom" data-ku="پۆل هەڵبژێرە">Select Classroom</label>
                        <select name="class_id" required>
                            <option value="">-- Choose a Class --</option>
                            <?php foreach ($classrooms as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label data-en="Select Student" data-ku="قوتابی هەڵبژێرە">Select Student</label>
                        <select name="student_id" required>
                            <option value="">-- Choose a Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['email']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="send_invite" class="btn btn-primary btn-full">
                        📨 <span data-en="Send Invite" data-ku="بانگهێشتنامە بنێرە">Send Invite</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <script src="../script.js"></script>
</body>
</html>