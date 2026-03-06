<?php
session_start();
require 'db.php';

// SECURITY: Only Teacher or Admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Teacher' && $_SESSION['role'] !== 'Admin')) {
    header("Location: index.php");
    exit();
}

$assignment_id = (int)($_GET['assignment_id'] ?? 0);
$class_id      = (int)($_GET['class_id'] ?? 0);

if (!$assignment_id || !$class_id) {
    header("Location: index.php");
    exit();
}

// Fetch assignment details
$a_stmt = $pdo->prepare("SELECT a.*, c.name AS class_name FROM Assignments a JOIN Classrooms c ON a.classroom_id = c.id WHERE a.id = :id LIMIT 1");
$a_stmt->execute(['id' => $assignment_id]);
$assignment = $a_stmt->fetch(PDO::FETCH_ASSOC);
if (!$assignment) { die("Assignment not found."); }

// Fetch all students in the classroom
$students_stmt = $pdo->prepare("
    SELECT u.id, u.email, s.first_name, s.last_name
    FROM Classroom_Members cm
    JOIN Users u ON cm.user_id = u.id
    LEFT JOIN Students s ON u.id = s.user_id
    WHERE cm.classroom_id = :cid AND cm.status = 'Joined' AND u.role = 'Student'
    ORDER BY u.email ASC
");
$students_stmt->execute(['cid' => $class_id]);
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all submissions for this assignment
$sub_stmt = $pdo->prepare("SELECT * FROM Assignment_Submissions WHERE assignment_id = :aid");
$sub_stmt->execute(['aid' => $assignment_id]);
$raw_submissions = $sub_stmt->fetchAll(PDO::FETCH_ASSOC);

// Map submissions by student_id
$submissions_map = [];
foreach ($raw_submissions as $sub) {
    $submissions_map[$sub['student_id']] = $sub;
}

$submitted_count = count($raw_submissions);
$total_students  = count($students);
$pending_count   = $total_students - $submitted_count;

$is_overdue = strtotime($assignment['due_date']) < time();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions – <?php echo htmlspecialchars($assignment['title']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>.sub-wrap{max-width:900px;margin:0 auto;padding:32px 20px;position:relative;z-index:1;}</style>
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>
    <div class="sub-wrap">
        <a href="view_class.php?id=<?php echo $class_id; ?>" class="back-link">← Back to Classroom</a>

        <!-- Assignment Info Hero -->
        <div class="classroom-hero" style="margin-bottom:24px;">
            <div style="font-size:12px; font-weight:700; opacity:0.7; text-transform:uppercase; letter-spacing:1px; margin-bottom:6px;">
                📋 Assignment — <?php echo htmlspecialchars($assignment['class_name']); ?>
            </div>
            <h1 style="font-size:22px;"><?php echo htmlspecialchars($assignment['title']); ?></h1>
            <?php if (!empty($assignment['description'])): ?>
                <p><?php echo htmlspecialchars($assignment['description']); ?></p>
            <?php endif; ?>
            <div class="hero-meta">
                <div class="hero-stat">📅 Due: <?php echo date('M j, Y · g:i A', strtotime($assignment['due_date'])); ?></div>
                <div class="hero-stat"><?php echo $is_overdue ? '🔴 Overdue' : '🟢 Active'; ?></div>
            </div>
        </div>

        <!-- Submission Stats -->
        <div class="submissions-stats">
            <div class="sub-stat">
                <div class="sub-stat-icon">👥</div>
                <div>
                    <div class="sub-stat-val"><?php echo $total_students; ?></div>
                    <div class="sub-stat-label">Total Students</div>
                </div>
            </div>
            <div class="sub-stat" style="border-color: rgba(22,163,74,0.3);">
                <div class="sub-stat-icon">✅</div>
                <div>
                    <div class="sub-stat-val" style="color:#15803d;"><?php echo $submitted_count; ?></div>
                    <div class="sub-stat-label">Submitted</div>
                </div>
            </div>
            <div class="sub-stat" style="border-color: rgba(245,158,11,0.3);">
                <div class="sub-stat-icon">⏳</div>
                <div>
                    <div class="sub-stat-val" style="color:#d97706;"><?php echo $pending_count; ?></div>
                    <div class="sub-stat-label">Not Submitted</div>
                </div>
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="panel">
            <div class="panel-header">
                <h3>📥 Student Submissions</h3>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Status</th>
                        <th>Answer / Comment</th>
                        <th>File</th>
                        <th>Submitted At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($students) > 0): ?>
                        <?php foreach ($students as $student):
                            $sub = $submissions_map[$student['id']] ?? null;
                            $name = !empty($student['first_name']) ? htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) : '<span style="color:var(--text-muted);">—</span>';
                        ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; font-size:14px;"><?php echo $name; ?></div>
                                    <div style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars($student['email']); ?></div>
                                </td>
                                <td>
                                    <?php if ($sub): ?>
                                        <span class="submission-status submitted">✅ Submitted</span>
                                    <?php else: ?>
                                        <span class="submission-status pending">⏳ Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width:240px; word-break:break-word; font-size:13px; color:var(--text-muted);">
                                    <?php echo $sub ? (empty($sub['comment']) ? '<em>No text</em>' : nl2br(htmlspecialchars($sub['comment']))) : '—'; ?>
                                </td>
                                <td>
                                    <?php if ($sub && !empty($sub['file_path'])): ?>
                                        <a href="<?php echo htmlspecialchars($sub['file_path']); ?>" target="_blank" class="btn btn-outline btn-sm">📥 Download</a>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:13px;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px; color:var(--text-muted);">
                                    <?php echo $sub ? date('M j, Y g:i A', strtotime($sub['submitted_at'])) : '—'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">👥</div>
                                    <h3>No Students in This Class</h3>
                                    <p>Students need to join the classroom first.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
