<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../index.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success_message = $error_message = '';

// Fetch teacher email
$te = $pdo->prepare("SELECT email FROM Users WHERE id = :id");
$te->execute(['id' => $teacher_id]);
$teacher_email = $te->fetchColumn();

// --- CREATE CLASSROOM ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_class'])) {
    $class_name = trim($_POST['class_name']);
    $class_desc = trim($_POST['class_desc']);
    if (!empty($class_name)) {
        $join_code = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
        try {
            $pdo->prepare("INSERT INTO Classrooms (name, description, join_code, teacher_id) VALUES (:n,:d,:j,:t)")
                ->execute(['n' => $class_name, 'd' => $class_desc, 'j' => $join_code, 't' => $teacher_id]);
            header("Location: dashboard.php"); exit();
        } catch(PDOException $e) { $error_message = "Error creating classroom."; }
    } else { $error_message = "Classroom name is required."; }
}

// --- FETCH CLASSROOMS with stats ---
$stmt = $pdo->prepare("
    SELECT c.*,
        (SELECT COUNT(*) FROM Classroom_Members cm WHERE cm.classroom_id=c.id AND cm.status='Joined') AS member_count,
        (SELECT COUNT(*) FROM Assignments a WHERE a.classroom_id=c.id) AS assignment_count
    FROM Classrooms c WHERE c.teacher_id=:tid ORDER BY c.id DESC
");
$stmt->execute(['tid' => $teacher_id]);
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Chart data
$chart_labels      = json_encode(array_column($classrooms, 'name'));
$chart_members     = json_encode(array_map('intval', array_column($classrooms, 'member_count')));
$chart_assignments = json_encode(array_map('intval', array_column($classrooms, 'assignment_count')));

// Submission stats + To Do (submissions needing review = all received submissions)
$total_assigned  = 0;
$total_submitted = 0;
$todo_reviews    = []; // assignments with unread/unreviewed submissions

try {
    foreach ($classrooms as $cls) {
        $a = $pdo->prepare("SELECT * FROM Assignments WHERE classroom_id=:cid ORDER BY due_date ASC");
        $a->execute(['cid'=>$cls['id']]);
        $class_assignments = $a->fetchAll(PDO::FETCH_ASSOC);
        $total_assigned += count($class_assignments);

        foreach ($class_assignments as $asgn) {
            $s = $pdo->prepare("SELECT COUNT(*) FROM Assignment_Submissions WHERE assignment_id=:aid");
            $s->execute(['aid'=>$asgn['id']]);
            $sub_cnt = (int)$s->fetchColumn();
            $total_submitted += $sub_cnt;

            if ($sub_cnt > 0) {
                $todo_reviews[] = [
                    'class_name'   => $cls['name'],
                    'class_id'     => $cls['id'],
                    'assign_title' => $asgn['title'],
                    'assign_id'    => $asgn['id'],
                    'sub_count'    => $sub_cnt,
                    'due_date'     => $asgn['due_date'],
                ];
            }
        }
    }
} catch(PDOException $e) {}
$total_pending = max(0, $total_assigned - $total_submitted);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard – BAAMS</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

<div class="page-layout">
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="logo-text">BAAMS <span data-en="Teacher Panel" data-ku="پانێلی مامۆستا">Teacher Panel</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title" data-en="OVERVIEW" data-ku="گشتی">OVERVIEW</div>
        <a class="nav-btn" href="#" id="nav-dashboard" onclick="showSection('dashboard',this)"><span class="nav-icon">🏠</span><span class="nav-label" data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span></a>

        <div class="nav-section-title" data-en="CLASSES" data-ku="پۆلەکان">CLASSES</div>
        <a class="nav-btn" href="#teaching" id="nav-teaching" onclick="showSection('teaching',this)"><span class="nav-icon">📚</span><span class="nav-label" data-en="Teaching" data-ku="مامۆستایەتی">Teaching</span><span class="nav-badge"><?php echo count($classrooms); ?></span></a>
        <a class="nav-btn" href="#todo" id="nav-todo" onclick="showSection('todo',this)"><span class="nav-icon">📬</span><span class="nav-label" data-en="To Do" data-ku="چاوەڕوانی پێداچوونەوە">To Do</span><?php if(count($todo_reviews)>0): ?><span class="nav-badge pending-badge"><?php echo count($todo_reviews); ?></span><?php endif; ?></a>

        <div class="nav-section-title" data-en="TOOLS" data-ku="ئامرازەکان">TOOLS</div>
        <a class="nav-btn" href="invite_student.php"><span class="nav-icon">✉️</span><span class="nav-label" data-en="Invite Students" data-ku="بانگهێشتکردنی قوتابیان">Invite Students</span></a>

        <div class="nav-section-title" data-en="ACCOUNT" data-ku="ئەکاونت">ACCOUNT</div>
        <a class="nav-btn" href="../settings.php"><span class="nav-icon">⚙️</span><span class="nav-label" data-en="Settings" data-ku="ڕێکخستنەکان">Settings</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">👨‍🏫</div>
            <div class="user-info">
                <div class="user-name" style="font-size:12px; word-break:break-all;"><?php echo htmlspecialchars($teacher_email ?: 'Teacher'); ?></div>
                <div class="user-role">Teacher · Online</div>
            </div>
        </div>
        <div style="margin-top:10px; display:flex; flex-direction:column; gap:5px;">
            <button id="theme-toggle" class="control-btn">🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span></button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php" style="margin-top:10px;">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <div class="topbar-title" id="page-title" data-en="Teacher Dashboard" data-ku="داشبۆردی مامۆستا">Teacher Dashboard</div>
    </div>
    <div class="page-content">
        <?php if ($error_message): ?><div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div><?php endif; ?>

        <!-- ===================== DASHBOARD SECTION ===================== -->
        <div class="dash-section active" id="section-dashboard">
            <!-- STAT CARDS -->
            <div class="stats-grid">
                <div class="stat-card c1">
                    <div class="stat-header"><div class="stat-icon-wrap c1">🏫</div><span class="stat-change up">Active</span></div>
                    <div class="stat-value"><?php echo count($classrooms); ?></div>
                    <div class="stat-label" data-en="My Classrooms" data-ku="پۆلەکانم">My Classrooms</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c1" style="width:<?php echo min(100, count($classrooms)*10); ?>%"></div></div></div>
                </div>
                <div class="stat-card c2">
                    <div class="stat-header"><div class="stat-icon-wrap c2">👥</div><span class="stat-change up">Joined</span></div>
                    <div class="stat-value"><?php echo array_sum(array_column($classrooms, 'member_count')); ?></div>
                    <div class="stat-label" data-en="Total Members" data-ku="کۆی ئەندامان">Total Members</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c2" style="width:75%"></div></div></div>
                </div>
                <div class="stat-card c3">
                    <div class="stat-header"><div class="stat-icon-wrap c3">📋</div><span class="stat-change up">Posted</span></div>
                    <div class="stat-value"><?php echo array_sum(array_column($classrooms, 'assignment_count')); ?></div>
                    <div class="stat-label" data-en="Assignments" data-ku="ئەرکەکان">Assignments</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c3" style="width:55%"></div></div></div>
                </div>
                <div class="stat-card c4">
                    <div class="stat-header"><div class="stat-icon-wrap c4">✅</div><span class="stat-change up">Done</span></div>
                    <div class="stat-value"><?php echo $total_submitted; ?></div>
                    <div class="stat-label" data-en="Submissions" data-ku="ناردراوەکان">Submissions</div>
                    <div class="stat-progress"><div class="stat-progress-bar"><div class="stat-progress-fill c4" style="width:<?php echo $total_assigned > 0 ? round($total_submitted/$total_assigned*100) : 0; ?>%"></div></div></div>
                </div>
            </div>

            <!-- CHARTS -->
            <?php if (count($classrooms) > 0): ?>
            <div class="grid-2" style="margin-bottom:22px;">
                <div class="card">
                    <div class="card-header"><div><div class="card-title">👥 <span data-en="Members per Class" data-ku="ئەندامان بەپێی پۆل">Members per Class</span></div></div></div>
                    <div class="chart-container" style="height:200px;"><canvas id="membersChart"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-header"><div><div class="card-title">📋 <span data-en="Assignment Submissions" data-ku="ناردنی ئەرکەکان">Assignment Submissions</span></div></div></div>
                    <div class="chart-container" style="height:200px;"><canvas id="submissionsChart"></canvas></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- CREATE CLASS -->
            <div class="card" style="margin-bottom:22px;">
                <div class="card-header"><div class="card-title">➕ <span data-en="New Classroom" data-ku="پۆلێکی نوێ">New Classroom</span></div></div>
                <div style="padding:20px;">
                    <form action="dashboard.php" method="POST">
                        <div class="form-group">
                            <label data-en="Classroom Name" data-ku="ناوی پۆل">Classroom Name</label>
                            <input type="text" name="class_name" placeholder="e.g., Math 101" required>
                        </div>
                        <div class="form-group">
                            <label data-en="Description" data-ku="وەسف">Description</label>
                            <textarea name="class_desc" rows="3" placeholder="Brief description..."></textarea>
                        </div>
                        <button type="submit" name="create_class" class="btn btn-primary btn-full">🏫 <span data-en="Create" data-ku="دروستبکە">Create</span></button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===================== TEACHING SECTION ===================== -->
        <div class="dash-section" id="section-teaching">
            <div class="section-title">📚 <span data-en="Your Classrooms" data-ku="پۆلەکانت">Your Classrooms</span> <span style="font-size:13px; color:var(--text-muted); font-weight:400;">(<?php echo count($classrooms); ?>)</span></div>
            <?php if (count($classrooms) > 0): ?>
                <div class="class-grid" style="grid-template-columns:1fr;">
                    <?php foreach ($classrooms as $class): ?>
                    <div class="class-card">
                        <div class="class-card-header">
                            <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                            <div class="member-count">👥 <?php echo (int)$class['member_count']; ?> members</div>
                        </div>
                        <div class="class-card-body">
                            <p><?php echo htmlspecialchars($class['description'] ?: 'No description.'); ?></p>
                            <div class="class-code-box"><?php echo htmlspecialchars($class['join_code']); ?></div>
                            <div style="display:flex; gap:8px;">
                                <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn btn-primary" style="flex:1;">🚪 <span data-en="Enter" data-ku="بچۆ ژوورەوە">Enter</span></a>
                                <a href="invite_student.php" class="btn btn-outline btn-sm">✉️</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="empty-icon">🏫</div><h3 data-en="No Classrooms Yet" data-ku="هێشتا پۆلێک نیە">No Classrooms Yet</h3><p>Create your first classroom from the Dashboard.</p></div>
            <?php endif; ?>
        </div>

        <!-- ===================== TO DO SECTION ===================== -->
        <div class="dash-section" id="section-todo">
            <div class="section-title">📬 <span data-en="Submissions to Review" data-ku="ناردراوەکانی لێکۆڵینەوە">Submissions to Review</span> <span style="font-size:13px; color:var(--text-muted); font-weight:400;">(<?php echo count($todo_reviews); ?>)</span></div>

            <?php if (count($todo_reviews) > 0): ?>
                <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($todo_reviews as $review): ?>
                    <div class="todo-item">
                        <div class="todo-icon">📥</div>
                        <div class="todo-body">
                            <div class="todo-title"><?php echo htmlspecialchars($review['assign_title']); ?></div>
                            <div class="todo-class">📚 <?php echo htmlspecialchars($review['class_name']); ?></div>
                            <div class="todo-due">📅 Due: <?php echo date('D, M j · g:i A', strtotime($review['due_date'])); ?></div>
                        </div>
                        <div class="todo-right">
                            <div class="submission-status submitted" style="margin-bottom:8px;">📥 <?php echo $review['sub_count']; ?> submission<?php echo $review['sub_count']!==1?'s':''; ?></div>
                            <a href="../view_submissions.php?assignment_id=<?php echo $review['assign_id']; ?>&class_id=<?php echo $review['class_id']; ?>" class="btn btn-primary btn-sm">Review →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🎉</div>
                    <h3>All Reviewed!</h3>
                    <p>No submissions pending review right now.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
</div>

<script src="../script.js"></script>
<script>
function showSection(id, el) {
    document.querySelectorAll('.dash-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('section-' + id).classList.add('active');
    if (el) el.classList.add('active');
    const titles = {dashboard:'Teacher Dashboard', teaching:'My Classrooms', todo:'To Do — Reviews'};
    document.getElementById('page-title').textContent = titles[id] || 'Teacher Dashboard';
    return false;
}

showSection('dashboard', document.getElementById('nav-dashboard'));

const hash = window.location.hash;
if (hash === '#teaching') showSection('teaching', document.getElementById('nav-teaching'));
else if (hash === '#todo') showSection('todo', document.getElementById('nav-todo'));

const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = isDark ? '#8888bb' : '#5555aa';

<?php if (count($classrooms) > 0): ?>
new Chart(document.getElementById('membersChart'), {
    type: 'bar',
    data: {
        labels: <?php echo $chart_labels; ?>,
        datasets: [{ label: 'Members', data: <?php echo $chart_members; ?>,
            backgroundColor: 'rgba(0,212,255,0.6)', borderColor: '#00d4ff',
            borderWidth: 2, borderRadius: 8, borderSkipped: false }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}},
        scales: { x:{grid:{color:gridColor}}, y:{grid:{color:gridColor}, beginAtZero:true, ticks:{stepSize:1}} } }
});

new Chart(document.getElementById('submissionsChart'), {
    type: 'doughnut',
    data: {
        labels: ['Submitted', 'Pending'],
        datasets: [{ data: [<?php echo $total_submitted; ?>, <?php echo $total_pending; ?>],
            backgroundColor: ['rgba(0,230,118,0.8)', 'rgba(255,152,0,0.7)'],
            borderColor: ['#00e676','#ff9800'], borderWidth: 2, hoverOffset: 6 }]
    },
    options: { responsive:true, maintainAspectRatio:false, cutout:'65%',
        plugins:{ legend:{ position:'bottom', labels:{padding:12, boxWidth:12} } } }
});
<?php endif; ?>
</script>
</body>
</html>