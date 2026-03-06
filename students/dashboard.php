<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../index.php"); exit();
}

$student_id = $_SESSION['user_id'];

// Fetch student email
$se = $pdo->prepare("SELECT email FROM Users WHERE id = :id");
$se->execute(['id' => $student_id]);
$student_email = $se->fetchColumn();

// --- ACCEPT INVITE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accept_invite'])) {
    $class_id_to_join = (int)$_POST['class_id'];
    $pdo->prepare("UPDATE Classroom_Members SET status='Joined', joined_at=NOW() WHERE user_id=:uid AND classroom_id=:cid AND status='Invited'")
        ->execute(['uid' => $student_id, 'cid' => $class_id_to_join]);
    header("Location: dashboard.php"); exit();
}

// --- JOIN BY CODE ---
$join_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_by_code'])) {
    $code = strtoupper(trim($_POST['join_code']));
    $cls  = $pdo->prepare("SELECT id FROM Classrooms WHERE join_code=:code LIMIT 1");
    $cls->execute(['code'=>$code]);
    $cls = $cls->fetch(PDO::FETCH_ASSOC);
    if ($cls) {
        $exists = $pdo->prepare("SELECT id FROM Classroom_Members WHERE user_id=:uid AND classroom_id=:cid");
        $exists->execute(['uid'=>$student_id,'cid'=>$cls['id']]);
        if (!$exists->rowCount()) {
            $pdo->prepare("INSERT INTO Classroom_Members (user_id, classroom_id, status) VALUES (:uid,:cid,'Joined')")
                ->execute(['uid'=>$student_id,'cid'=>$cls['id']]);
        }
        header("Location: dashboard.php"); exit();
    } else { $join_error = "Invalid class code. Please check and try again."; }
}

// --- FETCH CLASSES ---
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.description, u.email AS teacher_email, cm.status,
        (SELECT COUNT(*) FROM Classroom_Members cm2 WHERE cm2.classroom_id=c.id AND cm2.status='Joined') AS member_count,
        (SELECT COUNT(*) FROM Assignments a WHERE a.classroom_id=c.id) AS assignment_count
    FROM Classrooms c
    JOIN Classroom_Members cm ON c.id=cm.classroom_id
    JOIN Users u ON c.teacher_id=u.id
    WHERE cm.user_id=:sid ORDER BY cm.status ASC, cm.joined_at DESC
");
$stmt->execute(['sid'=>$student_id]);
$enrolled_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$joined_count  = count(array_filter($enrolled_classes, fn($c)=>$c['status']==='Joined'));
$invited_count = count(array_filter($enrolled_classes, fn($c)=>$c['status']==='Invited'));

// --- ASSIGNMENT STATS + TO DO LIST ---
$my_total_assignments = 0;
$my_submitted = 0;
$todo_items = [];

foreach ($enrolled_classes as $cls) {
    if ($cls['status'] !== 'Joined') continue;
    try {
        // Fetch all assignments for this class
        $aa = $pdo->prepare("SELECT * FROM Assignments WHERE classroom_id=:cid ORDER BY due_date ASC");
        $aa->execute(['cid'=>$cls['id']]);
        $class_assignments = $aa->fetchAll(PDO::FETCH_ASSOC);
        $my_total_assignments += count($class_assignments);

        foreach ($class_assignments as $asgn) {
            $sub = $pdo->prepare("SELECT id FROM Assignment_Submissions WHERE assignment_id=:aid AND student_id=:sid");
            $sub->execute(['aid'=>$asgn['id'],'sid'=>$student_id]);
            if ($sub->rowCount()) {
                $my_submitted++;
            } else {
                // Not submitted — add to to-do
                $todo_items[] = [
                    'class_name'  => $cls['name'],
                    'class_id'    => $cls['id'],
                    'title'       => $asgn['title'],
                    'due_date'    => $asgn['due_date'],
                    'assign_id'   => $asgn['id'],
                    'is_overdue'  => strtotime($asgn['due_date']) < time(),
                ];
            }
        }
    } catch(PDOException $e) {}
}
$my_pending = max(0, $my_total_assignments - $my_submitted);

// --- NOTIFICATIONS ---
$notifs = $pdo->prepare("SELECT * FROM Notifications WHERE user_id=:uid ORDER BY created_at DESC LIMIT 10");
$notifs->execute(['uid'=>$student_id]);
$notifications = $notifs->fetchAll(PDO::FETCH_ASSOC);
$unread_count  = count(array_filter($notifications, fn($n)=>!$n['is_read']));
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard – BAAMS</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

<div class="page-layout">
<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">BAAMS <span data-en="Student Portal" data-ku="دەرگای قوتابی">Student Portal</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title" data-en="OVERVIEW" data-ku="گشتی">OVERVIEW</div>
        <a class="nav-btn" href="dashboard.php" id="nav-dashboard" onclick="showSection('dashboard',this)" ><span class="nav-icon">🏠</span><span class="nav-label" data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span></a>

        <div class="nav-section-title" data-en="CLASSES" data-ku="پۆلەکان">CLASSES</div>
        <a class="nav-btn" href="#enrolled" id="nav-enrolled" onclick="showSection('enrolled',this)"><span class="nav-icon">📚</span><span class="nav-label" data-en="Enrolled" data-ku="تۆمارکراوەکان">Enrolled</span><span class="nav-badge"><?php echo $joined_count; ?></span></a>
        <a class="nav-btn" href="#todo" id="nav-todo" onclick="showSection('todo',this)"><span class="nav-icon">✅</span><span class="nav-label" data-en="To Do" data-ku="ئەرکەکانم">To Do</span><?php if($my_pending>0): ?><span class="nav-badge pending-badge"><?php echo $my_pending; ?></span><?php endif; ?></a>

        <div class="nav-section-title" data-en="ACCOUNT" data-ku="ئەکاونت">ACCOUNT</div>
        <a class="nav-btn" href="../settings.php"><span class="nav-icon">⚙️</span><span class="nav-label" data-en="Settings" data-ku="ڕێکخستنەکان">Settings</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">🎓</div>
            <div class="user-info">
                <div class="user-name" style="font-size:12px; word-break:break-all;"><?php echo htmlspecialchars($student_email ?: 'Student'); ?></div>
                <div class="user-role">Student · Online</div>
            </div>
        </div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span></button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </div>
</aside>

<!-- MAIN -->
<div class="main-content">
    <div class="top-bar">
        <div class="topbar-title" id="page-title" data-en="Student Dashboard" data-ku="داشبۆردی قوتابی">Student Dashboard</div>
        <!-- Notification bell -->
        <div style="position:relative;">
            <div class="notification-bell" id="notif-btn">
                🔔
                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </div>
            <div class="notif-dropdown" id="notif-dropdown">
                <div class="notif-header">📬 Notifications</div>
                <?php if (count($notifications) > 0): ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notif-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                            <?php echo htmlspecialchars($notif['message']); ?>
                            <span class="notif-time"><?php echo date('M j, g:i a', strtotime($notif['created_at'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notif-item"><em>No notifications yet.</em></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="page-content">
        <?php if ($join_error): ?><div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($join_error); ?></div><?php endif; ?>

        <!-- ===================== DASHBOARD SECTION ===================== -->
        <div class="dash-section active" id="section-dashboard">
            <!-- STAT CARDS -->
            <div class="stats-grid">
                <div class="stat-card c1">
                    <div class="stat-header"><div class="stat-icon-wrap c1">🏫</div><span class="stat-change up">Active</span></div>
                    <div class="stat-value"><?php echo $joined_count; ?></div>
                    <div class="stat-label" data-en="Classes Joined" data-ku="پۆلی پێوەبەستراو">Classes Joined</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c1" style="width:<?php echo min(100,$joined_count*15); ?>%"></div></div></div>
                </div>
                <div class="stat-card c2">
                    <div class="stat-header"><div class="stat-icon-wrap c2">✉️</div><span class="stat-change up">Pending</span></div>
                    <div class="stat-value"><?php echo $invited_count; ?></div>
                    <div class="stat-label" data-en="Invitations" data-ku="بانگهێشتنامەکان">Invitations</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c2" style="width:<?php echo min(100,$invited_count*20); ?>%"></div></div></div>
                </div>
                <div class="stat-card c3">
                    <div class="stat-header"><div class="stat-icon-wrap c3">📋</div><span class="stat-change up">Total</span></div>
                    <div class="stat-value"><?php echo $my_total_assignments; ?></div>
                    <div class="stat-label" data-en="Assignments" data-ku="ئەرکەکان">Assignments</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c3" style="width:<?php echo $my_total_assignments>0?min(100,$my_submitted/$my_total_assignments*100):0; ?>%"></div></div></div>
                </div>
                <div class="stat-card c4">
                    <div class="stat-header"><div class="stat-icon-wrap c4">✅</div><span class="stat-change up">Done</span></div>
                    <div class="stat-value"><?php echo $my_submitted; ?></div>
                    <div class="stat-label" data-en="Submitted" data-ku="ناردراوەکان">Submitted</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c4" style="width:<?php echo $my_total_assignments>0?min(100,$my_submitted/$my_total_assignments*100):0; ?>%"></div></div></div>
                </div>
            </div>

            <!-- CHARTS -->
            <div class="grid-2" style="margin-bottom:22px;">
                <div class="card">
                    <div class="card-header"><div class="card-title">🏫 <span data-en="Enrollment Status" data-ku="دۆخی تۆمارکردن">Enrollment Status</span></div></div>
                    <div class="chart-container" style="height:200px;"><canvas id="enrollChart"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-header"><div class="card-title">📋 <span data-en="My Assignments" data-ku="ئەرکەکانم">My Assignments</span></div></div>
                    <div class="chart-container" style="height:200px;"><canvas id="assignChart"></canvas></div>
                </div>
            </div>

            <!-- JOIN BY CODE -->
            <div class="card" style="margin-bottom:22px;">
                <div class="card-header"><div class="card-title">🔑 <span data-en="Join a Class" data-ku="پێوەبەستن بە پۆلێک">Join a Class</span></div></div>
                <div style="padding:20px;">
                    <form action="dashboard.php" method="POST">
                        <div class="form-group">
                            <label data-en="Enter Class Code" data-ku="کۆدی پۆل بنووسە">Enter Class Code</label>
                            <div class="join-code-input-wrap">
                                <input type="text" name="join_code" placeholder="ABC123" maxlength="8">
                                <button type="submit" name="join_by_code" class="btn btn-primary">🚀 Join</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===================== ENROLLED SECTION ===================== -->
        <div class="dash-section" id="section-enrolled">
            <div class="section-title">📚 <span data-en="Your Classes & Invites" data-ku="پۆلەکانت و بانگهێشتنامەکان">Your Classes &amp; Invites</span> <span style="font-size:13px; color:var(--text-muted); font-weight:400;">(<?php echo count($enrolled_classes); ?>)</span></div>
            <?php if (count($enrolled_classes) > 0): ?>
                <div class="class-grid" style="grid-template-columns:1fr;">
                <?php foreach ($enrolled_classes as $class): ?>
                    <div class="class-card <?php echo $class['status']==='Invited'?'invited':''; ?>">
                        <div class="class-card-header">
                            <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                            <div class="member-count">👥 <?php echo (int)$class['member_count']; ?> members</div>
                        </div>
                        <div class="class-card-body">
                            <div class="teacher-tag">👨‍🏫 <?php echo htmlspecialchars($class['teacher_email']); ?></div>
                            <p><?php echo htmlspecialchars($class['description'] ?: 'No description.'); ?></p>
                            <?php if ($class['status']==='Invited'): ?>
                                <div class="alert alert-danger" style="margin-bottom:12px;">📨 <span data-en="You've been invited!" data-ku="بانگهێشتت کراوە!">You've been invited!</span></div>
                                <form action="dashboard.php" method="POST" style="display:flex;gap:8px;">
                                    <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                    <button type="submit" name="accept_invite" class="btn btn-success" style="flex:1;">✅ Accept</button>
                                </form>
                            <?php else: ?>
                                <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-full">🚪 <span data-en="Enter Class" data-ku="بچۆ ژوورەوەی پۆل">Enter Class</span></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <h3 data-en="No Classes Yet" data-ku="هێشتا پۆلێک نیە">No Classes Yet</h3>
                    <p data-en="Enter a class code to join your first class." data-ku="کۆدی پۆل بنووسە بۆ پێوەبەستن بە پۆلی یەکەمت.">Enter a class code to join your first class.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ===================== TO DO SECTION ===================== -->
        <div class="dash-section" id="section-todo">
            <div class="section-title">✅ <span data-en="To Do — Pending Assignments" data-ku="ئەرکەکانی چاوەڕوان">To Do — Pending Assignments</span> <span style="font-size:13px; color:var(--text-muted); font-weight:400;">(<?php echo count($todo_items); ?>)</span></div>

            <?php if (count($todo_items) > 0): ?>
                <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($todo_items as $todo):
                    $due_ts   = strtotime($todo['due_date']);
                    $diff     = $due_ts - time();
                    $overdue  = $diff < 0;
                    $soon     = !$overdue && $diff < 86400;
                    if ($overdue) $tlabel = 'Overdue';
                    elseif ($diff < 3600) $tlabel = floor($diff/60).'m left';
                    elseif ($diff < 86400) $tlabel = floor($diff/3600).'h left';
                    else $tlabel = floor($diff/86400).'d left';
                ?>
                    <div class="todo-item <?php echo $overdue?'overdue':($soon?'soon':''); ?>">
                        <div class="todo-icon"><?php echo $overdue ? '⛔' : ($soon ? '⚠️' : '📋'); ?></div>
                        <div class="todo-body">
                            <div class="todo-title"><?php echo htmlspecialchars($todo['title']); ?></div>
                            <div class="todo-class">📚 <?php echo htmlspecialchars($todo['class_name']); ?></div>
                            <div class="todo-due">📅 Due: <?php echo date('D, M j · g:i A', $due_ts); ?></div>
                        </div>
                        <div class="todo-right">
                            <div class="deadline-pill <?php echo $overdue?'overdue':($soon?'soon':'active'); ?>">
                                ⏰ <?php echo $tlabel; ?>
                            </div>
                            <a href="../view_class.php?id=<?php echo $todo['class_id']; ?>#classwork" class="btn btn-primary btn-sm" style="margin-top:8px;">Go →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🎉</div>
                    <h3>All Caught Up!</h3>
                    <p>You have no pending assignments right now.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>

<script src="../script.js"></script>
<script>
// Notification toggle
const notifBtn = document.getElementById('notif-btn');
const notifDrop = document.getElementById('notif-dropdown');
if (notifBtn) notifBtn.addEventListener('click', () => notifDrop.classList.toggle('open'));
document.addEventListener('click', (e) => { if (!notifBtn?.contains(e.target)) notifDrop?.classList.remove('open'); });

// Section switching
function showSection(id, el) {
    document.querySelectorAll('.dash-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('section-' + id).classList.add('active');
    if (el) el.classList.add('active');
    const titles = {dashboard:'Student Dashboard', enrolled:'Enrolled Classes', todo:'To Do'};
    document.getElementById('page-title').textContent = titles[id] || 'Student Dashboard';
    return false;
}

// Show dashboard by default
showSection('dashboard', document.getElementById('nav-dashboard'));

// Handle URL hash
const hash = window.location.hash;
if (hash === '#enrolled') showSection('enrolled', document.getElementById('nav-enrolled'));
else if (hash === '#todo') showSection('todo', document.getElementById('nav-todo'));

const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = isDark ? '#8888bb' : '#5555aa';

new Chart(document.getElementById('enrollChart'), {
    type: 'doughnut',
    data: {
        labels: ['Joined', 'Invited'],
        datasets: [{ data: [<?php echo $joined_count; ?>, <?php echo $invited_count; ?>],
            backgroundColor: ['rgba(108,99,255,0.8)', 'rgba(255,152,0,0.7)'],
            borderColor: ['#6c63ff','#ff9800'], borderWidth:2, hoverOffset:6 }]
    },
    options: { responsive:true, maintainAspectRatio:false, cutout:'65%',
        plugins:{ legend:{position:'bottom', labels:{padding:14, boxWidth:12}} } }
});

new Chart(document.getElementById('assignChart'), {
    type: 'doughnut',
    data: {
        labels: ['Submitted', 'Pending'],
        datasets: [{ data: [<?php echo $my_submitted; ?>, <?php echo $my_pending; ?>],
            backgroundColor: ['rgba(0,230,118,0.8)', 'rgba(255,71,87,0.7)'],
            borderColor: ['#00e676','#ff4757'], borderWidth:2, hoverOffset:6 }]
    },
    options: { responsive:true, maintainAspectRatio:false, cutout:'65%',
        plugins:{ legend:{position:'bottom', labels:{padding:14, boxWidth:12}} } }
});
</script>
</body>
</html>