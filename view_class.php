<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if (!isset($_GET['id'])) { die("Classroom ID not provided."); }
$class_id = (int)$_GET['id'];

// Fetch Classroom Details
$stmt = $pdo->prepare("SELECT c.*, u.email AS teacher_email FROM Classrooms c JOIN Users u ON c.teacher_id = u.id WHERE c.id = :id LIMIT 1");
$stmt->execute(['id' => $class_id]);
$classroom = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$classroom) { die("Classroom not found."); }

// Fetch member count
$member_count = $pdo->prepare("SELECT COUNT(*) FROM Classroom_Members WHERE classroom_id = :cid AND status = 'Joined'");
$member_count->execute(['cid' => $class_id]);
$member_count = (int)$member_count->fetchColumn();

$success_message = '';
$error_message = '';

// --- CREATE ASSIGNMENT (Teacher Only) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_assignment']) && $role === 'Teacher') {
    $title    = trim($_POST['title']);
    $desc     = trim($_POST['description']);
    $due_date = trim($_POST['due_date']);

    if (!empty($title) && !empty($due_date)) {
        try {
            $pdo->prepare("INSERT INTO Assignments (classroom_id, teacher_id, title, description, due_date) VALUES (:cid, :tid, :title, :desc, :due)")
                ->execute(['cid' => $class_id, 'tid' => $user_id, 'title' => $title, 'desc' => $desc, 'due' => $due_date]);
            $success_message = "Assignment posted successfully!";
        } catch (PDOException $e) {
            $error_message = "Error creating assignment. Make sure the Assignments table exists (run migration.sql).";
        }
    } else {
        $error_message = "Title and due date are required.";
    }
}

// --- CREATE POST / FILE UPLOAD (Teacher Only) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_post']) && $role === 'Teacher') {
    $content = trim($_POST['content']);
    $file_path = null;
    $type = 'text';

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
        $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        if (in_array($file_ext, $allowed_ext)) {
            $new_file_name = uniqid() . '.' . $file_ext;
            $dest_path = 'uploads/' . $new_file_name;
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $dest_path)) {
                $file_path = $dest_path;
                $type = ($file_ext === 'pdf') ? 'pdf' : 'image';
            } else { $error_message = "Error uploading the file."; }
        } else { $error_message = "Invalid file type. Only PDFs and Images are allowed."; }
    }

    if (empty($error_message) && (!empty($content) || $file_path)) {
        $pdo->prepare("INSERT INTO Posts (classroom_id, user_id, type, content, file_path) VALUES (:class_id, :user_id, :type, :content, :file_path)")
            ->execute(['class_id' => $class_id, 'user_id' => $user_id, 'type' => $type, 'content' => $content, 'file_path' => $file_path]);
        $success_message = "Material posted successfully!";
    }
}

// --- FETCH ASSIGNMENTS ---
$assignments = [];
try {
    $a_stmt = $pdo->prepare("SELECT * FROM Assignments WHERE classroom_id = :cid ORDER BY due_date ASC");
    $a_stmt->execute(['cid' => $class_id]);
    $assignments = $a_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { /* Table may not exist yet */ }

// --- FETCH POSTS ---
$stmt = $pdo->prepare("SELECT p.*, u.role, u.email FROM Posts p JOIN Users u ON p.user_id = u.id WHERE p.classroom_id = :class_id ORDER BY p.created_at DESC");
$stmt->execute(['class_id' => $class_id]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Determine back link
$back_url = ($role === 'Teacher') ? 'teacher/dashboard.php' : (($role === 'Admin') ? 'admin/manage_classrooms.php' : 'students/dashboard.php');

// Helper: submission check per student per assignment
function getSubmission($pdo, $assignment_id, $student_id) {
    try {
        $s = $pdo->prepare("SELECT * FROM Assignment_Submissions WHERE assignment_id = :aid AND student_id = :sid");
        $s->execute(['aid' => $assignment_id, 'sid' => $student_id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return false; }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($classroom['name']); ?> - BAAMS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: var(--bg-gradient); background-attachment: fixed; min-height: 100vh; }
        .class-wrap { max-width: 900px; margin: 0 auto; padding: 32px 20px; }
    </style>
</head>
<body>
    <div class="class-wrap">
        <a href="<?php echo $back_url; ?>" class="back-link">← Back to Dashboard</a>

        <!-- Classroom Hero -->
        <div class="classroom-hero">
            <h1><?php echo htmlspecialchars($classroom['name']); ?></h1>
            <p><?php echo htmlspecialchars($classroom['description'] ?: 'Welcome to the classroom!'); ?></p>
            <div class="hero-meta">
                <div class="hero-stat">👥 <?php echo $member_count; ?> <?php echo $member_count == 1 ? 'Member' : 'Members'; ?></div>
                <div class="hero-stat">📋 <?php echo count($assignments); ?> <?php echo count($assignments) == 1 ? 'Assignment' : 'Assignments'; ?></div>
                <?php if ($role === 'Teacher'): ?>
                    <div class="hero-stat">🔑 <?php echo htmlspecialchars($classroom['join_code']); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- =================== TEACHER TOOLS =================== -->
        <?php if ($role === 'Teacher'): ?>

            <!-- Assignment Form -->
            <div class="post-form" style="border-left: 4px solid var(--btn-bg);">
                <h3 style="font-size:15px; font-weight:800; margin-bottom:14px; color:var(--btn-bg);">📋 Create Assignment / Homework</h3>
                <form action="view_class.php?id=<?php echo $class_id; ?>" method="POST">
                    <div class="form-group">
                        <label>Assignment Title *</label>
                        <input type="text" name="title" placeholder="e.g., Chapter 3 Essay, Math Homework #4" required>
                    </div>
                    <div class="form-group">
                        <label>Instructions / Description</label>
                        <textarea name="description" rows="3" placeholder="Explain what students need to do..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>📅 Due Date & Time *</label>
                        <input type="datetime-local" name="due_date" required min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                    <button type="submit" name="create_assignment" class="btn btn-primary">
                        📋 Post Assignment
                    </button>
                </form>
            </div>

            <!-- Post Material Form -->
            <div class="post-form">
                <h3 style="font-size:15px; font-weight:700; margin-bottom:14px;">📌 Post Material or Announcement</h3>
                <form action="view_class.php?id=<?php echo $class_id; ?>" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <textarea name="content" rows="3" placeholder="Share something with your class..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Attach File (PDF, JPG, PNG)</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.gif" style="padding:8px;">
                    </div>
                    <button type="submit" name="create_post" class="btn btn-primary">
                        📤 Post to Classroom
                    </button>
                </form>
            </div>

        <?php endif; ?>

        <!-- =================== ASSIGNMENTS SECTION =================== -->
        <?php if (count($assignments) > 0): ?>
            <div class="section-divider"><span>📋 Assignments & Homework (<?php echo count($assignments); ?>)</span></div>

            <?php foreach ($assignments as $assign):
                $now = time();
                $due = strtotime($assign['due_date']);
                $diff = $due - $now;
                $is_overdue = $diff < 0;
                $is_soon = !$is_overdue && $diff < 86400; // less than 24h

                // Format time remaining
                if ($is_overdue) {
                    $time_label = 'Overdue';
                } else {
                    $days = floor($diff / 86400);
                    $hrs  = floor(($diff % 86400) / 3600);
                    $mins = floor(($diff % 3600) / 60);
                    if ($days > 0) $time_label = "{$days}d {$hrs}h left";
                    elseif ($hrs > 0) $time_label = "{$hrs}h {$mins}m left";
                    else $time_label = "{$mins}m left";
                }
                $pill_class = $is_overdue ? 'overdue' : ($is_soon ? 'soon' : 'active');

                // Check student submission
                $my_submission = ($role === 'Student') ? getSubmission($pdo, $assign['id'], $user_id) : null;
                // Count total submissions for teachers
                $sub_count = 0;
                if ($role === 'Teacher') {
                    try {
                        $sc = $pdo->prepare("SELECT COUNT(*) FROM Assignment_Submissions WHERE assignment_id = :aid");
                        $sc->execute(['aid' => $assign['id']]);
                        $sub_count = $sc->fetchColumn();
                    } catch(PDOException $e) {}
                }
            ?>
                <div class="assignment-card <?php echo $is_overdue ? 'overdue' : ''; ?>" id="a<?php echo $assign['id']; ?>">
                    <div class="assignment-header">
                        <div class="assignment-title">📋 <?php echo htmlspecialchars($assign['title']); ?></div>
                        <div class="deadline-pill <?php echo $pill_class; ?>" 
                             data-due="<?php echo $assign['due_date']; ?>"
                             id="pill-<?php echo $assign['id']; ?>">
                            ⏰ <span class="countdown"><?php echo $time_label; ?></span>
                        </div>
                    </div>

                    <?php if (!empty($assign['description'])): ?>
                        <div class="assignment-desc"><?php echo nl2br(htmlspecialchars($assign['description'])); ?></div>
                    <?php endif; ?>

                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">
                        📅 Due: <strong><?php echo date('D, M j Y · g:i A', strtotime($assign['due_date'])); ?></strong>
                    </div>

                    <?php if ($role === 'Student'): ?>
                        <?php if ($my_submission): ?>
                            <div class="submission-status submitted">✅ Submitted on <?php echo date('M j, g:i A', strtotime($my_submission['submitted_at'])); ?></div>
                            <?php if (!empty($my_submission['comment'])): ?>
                                <div style="font-size:12px; color:var(--text-muted); margin-top:8px; background:var(--input-bg); border-radius:8px; padding:8px 12px;">
                                    💬 Your answer: <?php echo nl2br(htmlspecialchars($my_submission['comment'])); ?>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($is_overdue): ?>
                            <div class="submission-status pending">⛔ Deadline Passed — Not Submitted</div>
                        <?php else: ?>
                            <div class="submission-status pending">📤 Not submitted yet</div>
                            <div class="submit-form">
                                <form action="submit_assignment.php" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="assignment_id" value="<?php echo $assign['id']; ?>">
                                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                                    <label>Your Answer / Comment</label>
                                    <textarea name="comment" placeholder="Write your answer or notes here..."></textarea>
                                    <div class="submit-form-row">
                                        <input type="file" name="submission_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt">
                                        <button type="submit" name="submit_work" class="btn btn-success btn-sm">
                                            📤 Submit
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($role === 'Teacher'): ?>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <div class="submission-status submitted">📥 <?php echo $sub_count; ?> Submission<?php echo $sub_count != 1 ? 's' : ''; ?> received</div>
                            <a href="view_submissions.php?assignment_id=<?php echo $assign['id']; ?>&class_id=<?php echo $class_id; ?>" class="btn btn-outline btn-sm">
                                👁 View All Submissions
                            </a>
                        </div>

                    <?php elseif ($role === 'Admin'): ?>
                        <div class="submission-status pending">👁 Admin View — Read Only</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- =================== CLASS FEED =================== -->
        <div class="section-divider"><span>📝 Class Feed (<?php echo count($posts); ?>)</span></div>

        <?php if (count($posts) > 0): ?>
            <?php foreach ($posts as $post): ?>
                <div class="post-card">
                    <div class="post-meta">
                        <div class="post-avatar"><?php echo strtoupper(substr($post['email'], 0, 1)); ?></div>
                        <div class="post-meta-info">
                            <div class="author"><?php echo htmlspecialchars($post['email']); ?></div>
                            <div class="date"><?php echo date('M j, Y · g:i a', strtotime($post['created_at'])); ?></div>
                        </div>
                    </div>

                    <?php if (!empty($post['content'])): ?>
                        <div class="post-content"><?php echo nl2br(htmlspecialchars($post['content'])); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($post['file_path'])): ?>
                        <div class="file-attachment">
                            <?php if ($post['type'] === 'image'): ?>
                                <img src="<?php echo htmlspecialchars($post['file_path']); ?>" alt="Attached Image" style="max-width:100%; border-radius:8px;">
                            <?php elseif ($post['type'] === 'pdf'): ?>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <span style="font-size:28px;">📄</span>
                                    <div>
                                        <div style="font-weight:700; font-size:14px;">PDF Document</div>
                                        <a href="<?php echo htmlspecialchars($post['file_path']); ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top:6px;">📥 View / Download</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="comments-section">
                        <div style="font-size:12px; font-weight:700; color:var(--text-muted); margin-bottom:10px; text-transform:uppercase; letter-spacing:0.5px;">Comments</div>

                        <?php
                        $comment_stmt = $pdo->prepare("SELECT c.comment, c.created_at, u.email FROM Comments c JOIN Users u ON c.user_id = u.id WHERE c.post_id = :post_id ORDER BY c.created_at ASC");
                        $comment_stmt->execute(['post_id' => $post['id']]);
                        $comments = $comment_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>

                        <?php if (count($comments) > 0): ?>
                            <?php foreach ($comments as $cmt): ?>
                                <div class="comment-item">
                                    <div class="comment-avatar"><?php echo strtoupper(substr($cmt['email'], 0, 1)); ?></div>
                                    <div class="comment-bubble">
                                        <div class="author"><?php echo htmlspecialchars($cmt['email']); ?></div>
                                        <div class="text"><?php echo nl2br(htmlspecialchars($cmt['comment'])); ?></div>
                                        <span class="time"><?php echo date('M j, g:i a', strtotime($cmt['created_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="font-size:13px; color:var(--text-muted); font-style:italic;">No comments yet. Be the first!</p>
                        <?php endif; ?>

                        <form action="add_comment.php" method="POST" class="comment-form">
                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                            <input type="text" name="comment_text" placeholder="Write a comment..." required>
                            <button type="submit" class="btn btn-primary btn-sm">Send</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>No Posts Yet</h3>
                <p>The teacher hasn't posted any materials yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="script.js"></script>
    <script>
    // Live countdown timers for assignment deadline pills
    function updateCountdowns() {
        document.querySelectorAll('.deadline-pill[data-due]').forEach(pill => {
            const due = new Date(pill.dataset.due.replace(' ', 'T'));
            const now = new Date();
            const diff = due - now;
            const countdown = pill.querySelector('.countdown');
            if (!countdown) return;

            if (diff <= 0) {
                pill.className = 'deadline-pill overdue';
                countdown.textContent = 'Overdue';
                return;
            }

            const days = Math.floor(diff / 86400000);
            const hrs  = Math.floor((diff % 86400000) / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const secs = Math.floor((diff % 60000) / 1000);

            let label;
            if (days > 0) label = `${days}d ${hrs}h left`;
            else if (hrs > 0) label = `${hrs}h ${mins}m left`;
            else label = `${mins}m ${secs}s left`;

            countdown.textContent = label;

            // Update pill color class
            if (diff < 86400000) {  // < 24h
                pill.className = 'deadline-pill soon';
            } else {
                pill.className = 'deadline-pill active';
            }
        });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 1000);
    </script>
</body>
</html>