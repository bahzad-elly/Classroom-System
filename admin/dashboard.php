<?php
session_start();

// SECURITY CHECK: If not logged in OR not an Admin, send them back to the index page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Specific styles for the dashboard layout to keep things clean */
        body {
            display: flex;
            align-items: flex-start;
            justify-content: flex-start;
            height: 100vh;
            padding: 0;
            margin: 0;
        }
        .sidebar {
            width: 250px;
            background-color: var(--container-bg);
            height: 100vh;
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
            height: 100vh;
            overflow-y: auto;
        }
        .nav-btn {
            background-color: transparent;
            color: var(--text-color);
            border: 1px solid var(--input-border);
            padding: 10px;
            text-align: left;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .nav-btn:hover {
            background-color: var(--btn-bg);
            color: var(--btn-text);
        }
        .logout-btn {
            margin-top: auto;
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        .logout-btn:hover {
            background-color: #c82333;
        }
        .dashboard-cards {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        .card {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            flex: 1;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2 id="dash-title">Admin Panel</h2>
        <button class="nav-btn" id="nav-users" onclick="window.location.href='manage_users.php'">Manage Users</button>
        <button class="nav-btn" onclick="window.location.href='manage_classrooms.php'">Manage Classrooms</button>
        <button class="nav-btn" id="nav-settings">System Settings</button>
        
        <div class="ui-controls" style="flex-direction: column; gap: 10px; border: none;">
            <button id="theme-toggle">🌙 Dark Mode</button>
            <button id="lang-toggle">🌐 En / Ku</button>
        </div>

        <button class="logout-btn" onclick="window.location.href='../logout.php'" id="nav-logout">Logout</button>
    </div>

    <div class="main-content">
        <h1 id="welcome-text">Welcome, Administrator</h1>
        <p id="sub-text">Overview of the management system.</p>

        <div class="dashboard-cards">
            <div class="card">
                <h3 id="card-teachers">Total Teachers</h3>
                <p>--</p>
            </div>
            <div class="card">
                <h3 id="card-students">Total Students</h3>
                <p>--</p>
            </div>
            <div class="card">
                <h3 id="card-classes">Active Classrooms</h3>
                <p>--</p>
            </div>
        </div>
    </div>

    <script src="../script.js"></script>
    <script>
        // Specific translation additions for the Admin Dashboard
        const dashTitle = document.getElementById('dash-title');
        const welcomeText = document.getElementById('welcome-text');
        
        const adminTranslations = {
            en: { dash: "Admin Panel", welcome: "Welcome, Administrator" },
            ku: { dash: "پەنێڵی بەڕێوەبەر", welcome: "بەخێربێیت، بەڕێوەبەر" }
        };

        document.getElementById('lang-toggle').addEventListener('click', () => {
            // Give the main script a tiny delay to update the HTML attribute first
            setTimeout(() => {
                let currentLang = document.documentElement.getAttribute('data-lang');
                dashTitle.innerText = adminTranslations[currentLang].dash;
                welcomeText.innerText = adminTranslations[currentLang].welcome;
            }, 50);
        });
    </script>
</body>
</html>