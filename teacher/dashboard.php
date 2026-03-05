<?php
session_start();
require '../db.php'; // Connect to the database

// SECURITY CHECK: Ensure the user is logged in and is a Teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: ../index.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// --- LOGIC: Create a New Classroom ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_class'])) {
    $class_name = trim($_POST['class_name']);
    $class_desc = trim($_POST['class_desc']);
    
    if (!empty($class_name)) {
        // Generate a random 6-character alphanumeric join code
        $join_code = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO Classrooms (name, description, join_code, teacher_id) VALUES (:name, :description, :join_code, :teacher_id)");
            $stmt->execute([
                'name' => $class_name,
                'description' => $class_desc,
                'join_code' => $join_code,
                'teacher_id' => $teacher_id
            ]);
            $success_message = "Classroom created successfully! Code: " . $join_code;
            
            // Redirect to refresh the page and prevent form resubmission
            header("Location: dashboard.php");
            exit();
        } catch(PDOException $e) {
            $error_message = "Error creating classroom. Please try again.";
        }
    } else {
        $error_message = "Classroom name is required.";
    }
}

// --- LOGIC: Fetch Existing Classrooms ---
$stmt = $pdo->prepare("SELECT * FROM Classrooms WHERE teacher_id = :teacher_id ORDER BY id DESC");
$stmt->execute(['teacher_id' => $teacher_id]);
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Dashboard Layout Styles */
        body {
            display: flex;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }
        .sidebar {
            width: 250px;
            background-color: var(--container-bg);
            padding: 20px;
            border-right: 1px solid var(--input-border);
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .main-content {
            flex-grow: 1;
            padding: 40px;
            background-color: var(--bg-color);
            overflow-y: auto;
            position: relative;
        }
        /* Top Navigation / Notification Area */
        .top-bar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .notification-bell {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            position: relative;
        }
        .notification-badge {
            background-color: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            position: absolute;
            top: -5px;
            right: -5px;
        }
        /* Buttons and Forms */
        .nav-btn, .logout-btn {
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
            text-align: left;
            border: 1px solid var(--input-border);
            background: transparent;
            color: var(--text-color);
        }
        .nav-btn:hover { background-color: var(--btn-bg); color: var(--btn-text); }
        .logout-btn { background-color: #dc3545; color: white; border: none; margin-top: auto; text-align: center; }
        
        .form-container {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            margin-bottom: 30px;
        }
        .form-container input, .form-container textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid var(--input-border);
            border-radius: 5px;
            background-color: var(--bg-color);
            color: var(--text-color);
        }
        
        /* Classroom Grid */
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .class-card {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .class-code {
            background-color: var(--bg-color);
            padding: 10px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
            border-radius: 5px;
            margin: 15px 0;
            border: 1px dashed var(--input-border);
        }
        .enter-btn {
            display: block;
            width: 100%;
            padding: 10px;
            background-color: var(--btn-bg);
            color: var(--btn-text);
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2 id="dash-title">Teacher Panel</h2>
        <button class="nav-btn" id="nav-classes">My Classrooms</button>
        <button class="nav-btn" id="nav-assignments">Assignments</button>
        
        <div class="ui-controls" style="flex-direction: column; gap: 10px; border: none;">
            <button id="theme-toggle">🌙 Dark Mode</button>
            <button id="lang-toggle">🌐 En / Ku</button>
        </div>

        <button class="logout-btn" onclick="window.location.href='../logout.php'" id="nav-logout">Logout</button>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <button class="notification-bell">
                🔔 <span class="notification-badge">3</span>
            </button>
        </div>

        <h1 id="welcome-text">Classroom Management</h1>
        
        <div class="form-container">
            <h3 id="create-title">Create a New Classroom</h3>
            <form action="dashboard.php" method="POST">
                <input type="text" name="class_name" placeholder="Classroom Name (e.g., Mathematics 101)" required>
                <textarea name="class_desc" placeholder="Brief Description (Optional)" rows="3"></textarea>
                <button type="submit" name="create_class" style="background-color: var(--btn-bg); color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">Create Class</button>
            </form>
        </div>

        <h3 id="active-title" style="margin-bottom: 15px;">Your Active Classrooms</h3>
        <div class="class-grid">
            <?php if (count($classrooms) > 0): ?>
                <?php foreach ($classrooms as $class): ?>
                    <div class="class-card">
                        <h2><?php echo htmlspecialchars($class['name']); ?></h2>
                        <p><?php echo htmlspecialchars($class['description']); ?></p>
                        <div class="class-code">
                            Code: <?php echo htmlspecialchars($class['join_code']); ?>
                        </div>
                        <a href="view_class.php?id=<?php echo $class['id']; ?>" class="enter-btn">Enter Classroom</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>You haven't created any classrooms yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="../script.js"></script>
    <script>
        const dashTitle = document.getElementById('dash-title');
        const welcomeText = document.getElementById('welcome-text');
        const createTitle = document.getElementById('create-title');
        const activeTitle = document.getElementById('active-title');
        
        const teacherTranslations = {
            en: { 
                dash: "Teacher Panel", 
                welcome: "Classroom Management",
                create: "Create a New Classroom",
                active: "Your Active Classrooms"
            },
            ku: { 
                dash: "پەنێڵی مامۆستا", 
                welcome: "بەڕێوەبردنی پۆلەکان",
                create: "پۆلێکی نوێ دروست بکە",
                active: "پۆلە چالاکەکانت"
            }
        };

        document.getElementById('lang-toggle').addEventListener('click', () => {
            setTimeout(() => {
                let currentLang = document.documentElement.getAttribute('data-lang');
                dashTitle.innerText = teacherTranslations[currentLang].dash;
                welcomeText.innerText = teacherTranslations[currentLang].welcome;
                createTitle.innerText = teacherTranslations[currentLang].create;
                activeTitle.innerText = teacherTranslations[currentLang].active;
            }, 50);
        });
    </script>
</body>
</html>