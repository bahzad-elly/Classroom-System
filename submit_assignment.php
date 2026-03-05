<?php
session_start();
require 'db.php';

// SECURITY: Only logged-in students can submit
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit_work'])) {
    header("Location: index.php");
    exit();
}

$student_id    = $_SESSION['user_id'];
$assignment_id = (int)($_POST['assignment_id'] ?? 0);
$class_id      = (int)($_POST['class_id'] ?? 0);
$comment       = trim($_POST['comment'] ?? '');
$file_path     = null;

if (!$assignment_id || !$class_id) {
    header("Location: index.php");
    exit();
}

// Check the assignment exists and deadline hasn't passed
$a_stmt = $pdo->prepare("SELECT * FROM Assignments WHERE id = :id LIMIT 1");
$a_stmt->execute(['id' => $assignment_id]);
$assignment = $a_stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    header("Location: view_class.php?id=$class_id");
    exit();
}

if (strtotime($assignment['due_date']) < time()) {
    // Deadline passed — redirect with error
    header("Location: view_class.php?id=$class_id");
    exit();
}

// Check for duplicate submission
$check = $pdo->prepare("SELECT id FROM Assignment_Submissions WHERE assignment_id = :aid AND student_id = :sid");
$check->execute(['aid' => $assignment_id, 'sid' => $student_id]);
if ($check->rowCount() > 0) {
    header("Location: view_class.php?id=$class_id");
    exit();
}

// Handle file upload
if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
    $allowed_ext = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
    $file_ext = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
    if (in_array($file_ext, $allowed_ext)) {
        $new_name  = 'sub_' . $assignment_id . '_' . $student_id . '_' . uniqid() . '.' . $file_ext;
        $dest_path = 'uploads/' . $new_name;
        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $dest_path)) {
            $file_path = $dest_path;
        }
    }
}

// Insert submission
try {
    $pdo->prepare("INSERT INTO Assignment_Submissions (assignment_id, student_id, comment, file_path) VALUES (:aid, :sid, :comment, :file)")
        ->execute(['aid' => $assignment_id, 'sid' => $student_id, 'comment' => $comment, 'file' => $file_path]);
} catch (PDOException $e) {
    // Silent fail
}

header("Location: view_class.php?id=$class_id");
exit();
?>
