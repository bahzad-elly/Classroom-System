<?php
session_start();
require 'db.php';

// SECURITY: Ensure user is Admin or Teacher
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Teacher')) {
    header("Location: index.php");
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
            // 1. Check if student is already in the class or already invited
            $check_stmt = $pdo->prepare("SELECT status FROM Classroom_Members WHERE classroom_id = :cid AND user_id = :uid");
            $check_stmt->execute(['cid' => $class_id, 'uid' => $student_id]);
            $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $error_message = "This student is already " . $existing['status'] . " for this class.";
            } else {
                // 2. Add student to Classroom_Members with 'Invited' status
                $invite_stmt = $pdo->prepare("INSERT INTO Classroom_Members (classroom_id, user_id, status) VALUES (:cid, :uid, 'Invited')");
                $invite_stmt->execute(['cid' => $class_id, 'uid' => $student_id]);

                // 3. Fetch Class details for the notification message
                $class_stmt = $pdo->prepare("SELECT name, join_code FROM Classrooms WHERE id = :cid");
                $class_stmt->execute(['cid' => $class_id]);
                $class_data = $class_stmt->fetch(PDO::FETCH_ASSOC);

                // 4. Create the Notification
                $message = "You have been invited to join " . $class_data['name'] . ". The class code is: " . $class_data['join_code'];
                $notif_stmt = $pdo->prepare("INSERT INTO Notifications (user_id, message) VALUES (:uid, :msg)");
                $notif_stmt->execute(['uid' => $student_id, 'msg' => $message]);

                $success_message = "Invite and notification sent successfully!";
            }
        } catch(PDOException $e) {
            $error_message = "An error occurred while sending the invite.";
        }
    }
}

// --- LOGIC: Fetch Data for the Form Dropdowns ---
// Fetch Students
$student_stmt = $pdo->query("SELECT id, email FROM Users WHERE role = 'Student' ORDER BY email ASC");
$students = $student_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Classrooms (Admin sees all, Teacher sees only theirs)
if ($role === 'Admin') {
    $class_stmt = $pdo->query("SELECT id, name FROM Classrooms ORDER BY name ASC");
    $classrooms = $class_stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $class_stmt = $pdo->prepare("SELECT id, name FROM Classrooms WHERE teacher_id = :tid ORDER BY name ASC");
    $class_stmt->execute(['tid' => $user_id]);
    $classrooms = $class_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invite Students</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 40px; background-color: var(--bg-color); }
        .form-container { max-width: 500px; margin: 0 auto; background-color: var(--container-bg); padding: 30px; border-radius: 8px; border: 1px solid var(--input-border); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; }
        .form-group select { width: 100%; padding: 10px; border: 1px solid var(--input-border); border-radius: 5px; background-color: var(--bg-color); color: var(--text-color); }
        .btn-submit { background-color: var(--btn-bg); color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-size: 16px; }
        .btn-back { display: inline-block; margin-bottom: 20px; color: var(--btn-bg); text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <a href="<?php echo $role === 'Admin' ? 'admin/dashboard.php' : 'teacher/dashboard.php'; ?>" class="btn-back">← Back to Dashboard</a>

    <div class="form-container">
        <h2>Send Classroom Invite</h2>
        
        <?php if (!empty($success_message)): ?>
            <div style="color: green; margin-bottom: 15px;"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div style="color: red; margin-bottom: 15px;"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="invite_student.php" method="POST">
            <div class="form-group">
                <label>Select Classroom</label>
                <select name="class_id" required>
                    <option value="">-- Choose a Class --</option>
                    <?php foreach ($classrooms as $class): ?>
                        <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Select Student</label>
                <select name="student_id" required>
                    <option value="">-- Choose a Student --</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['email']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="send_invite" class="btn-submit">Send Invite</button>
        </form>
    </div>

</body>
</html>