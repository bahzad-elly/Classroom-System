<?php
session_start();
require 'db.php'; 

$error_message = '';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        // Prepare a statement to find the user by email
        $stmt = $pdo->prepare("SELECT id, password_hash, role FROM Users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify the user exists and the password matches
        // Note: password_verify expects passwords to be hashed in the DB using password_hash()
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // Store user details in the session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            // Redirect the user based on their specific role to the new folders
            if ($user['role'] === 'Admin') {
                header("Location: admin/dashboard.php");
                exit();
            } elseif ($user['role'] === 'Teacher') {
                header("Location: teacher/dashboard.php");
                exit();
            } elseif ($user['role'] === 'Student') {
                header("Location: students/dashboard.php");
                exit();
            }
        } else {
            $error_message = "Invalid email or password.";
        }
    } else {
        $error_message = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAAMS - Index</title>
    <style>
        /* style.css */

/* Define Light Mode Variables (Default) */
:root {
    --bg-color: #f4f7f6;
    --container-bg: #ffffff;
    --text-color: #333333;
    --input-border: #cccccc;
    --btn-bg: #0056b3;
    --btn-hover: #004494;
    --btn-text: #ffffff;
}

/* Define Dark Mode Variables */
[data-theme="dark"] {
    --bg-color: #121212;
    --container-bg: #1e1e1e;
    --text-color: #e0e0e0;
    --input-border: #444444;
    --btn-bg: #375a7f;
    --btn-hover: #2b4764;
}

/* Global Styles */
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background-color: var(--bg-color);
    color: var(--text-color);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    transition: background-color 0.3s ease, color 0.3s ease;
}

/* Login Container */
.login-container {
    background-color: var(--container-bg);
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 400px;
    transition: background-color 0.3s ease;
}

h2 {
    text-align: center;
    margin-bottom: 20px;
}

/* Form Inputs */
.input-group {
    margin-bottom: 15px;
}

label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

input[type="email"],
input[type="password"] {
    width: 100%;
    padding: 10px;
    border: 1px solid var(--input-border);
    border-radius: 5px;
    background-color: var(--bg-color);
    color: var(--text-color);
    outline: none;
    transition: border 0.3s ease, background-color 0.3s ease;
}

input[type="email"]:focus,
input[type="password"]:focus {
    border-color: var(--btn-bg);
}

/* Login Button */
button[type="submit"] {
    width: 100%;
    padding: 10px;
    background-color: var(--btn-bg);
    color: var(--btn-text);
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    margin-top: 10px;
    transition: background-color 0.3s ease;
}

button[type="submit"]:hover {
    background-color: var(--btn-hover);
}

/* UI Controls (Theme & Lang) */
.ui-controls {
    display: flex;
    justify-content: space-between;
    margin-top: 25px;
    border-top: 1px solid var(--input-border);
    padding-top: 15px;
}

.ui-controls button {
    background: none;
    border: 1px solid var(--input-border);
    color: var(--text-color);
    padding: 5px 10px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
}

.ui-controls button:hover {
    background-color: var(--bg-color);
}
    </style>
</head>
<body>

    <div class="login-container">
        <h2 id="login-title">System Entry</h2>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-alert" style="color: red; margin-bottom: 15px;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="input-group">
                <label for="email" id="label-email">Email:</label>
                <input type="email" name="email" id="email" required>
            </div>
            
            <div class="input-group">
                <label for="password" id="label-password">Password:</label>
                <input type="password" name="password" id="password" required>
            </div>
            
            <button type="submit" name="login" id="btn-login">Enter</button>
        </form>

        <div class="ui-controls">
            <button id="theme-toggle">🌙 Dark Mode</button>
            <button id="lang-toggle">🌐 English / کوردی</button>
        </div>
    </div>

    <script src="script.js">
        // script.js

// Grab the HTML element and the buttons
const htmlElement = document.documentElement;
const themeToggleBtn = document.getElementById('theme-toggle');
const langToggleBtn = document.getElementById('lang-toggle');

// Elements that need text translation
const loginTitle = document.getElementById('login-title');
const labelEmail = document.getElementById('label-email');
const labelPassword = document.getElementById('label-password');
const btnLogin = document.getElementById('btn-login');

// Dictionary for English and Kurdish text
const translations = {
    en: {
        title: "System Entry",
        email: "Email:",
        password: "Password:",
        button: "Enter",
        dir: "ltr"
    },
    ku: {
        title: "چوونە ژوورەوەی سیستەم",
        email: "ئیمەیڵ:",
        password: "تێپەڕەوشە:",
        button: "چوونە ژوورەوە",
        dir: "rtl"
    }
};

// --- 1. Theme Toggle Logic ---
themeToggleBtn.addEventListener('click', () => {
    let currentTheme = htmlElement.getAttribute('data-theme');
    
    if (currentTheme === 'light') {
        htmlElement.setAttribute('data-theme', 'dark');
        themeToggleBtn.innerText = '☀️ Light Mode';
    } else {
        htmlElement.setAttribute('data-theme', 'light');
        themeToggleBtn.innerText = '🌙 Dark Mode';
    }
});

// --- 2. Language Toggle Logic ---
langToggleBtn.addEventListener('click', () => {
    let currentLang = htmlElement.getAttribute('data-lang');
    let newLang = currentLang === 'en' ? 'ku' : 'en';
    
    // Update the language attribute
    htmlElement.setAttribute('data-lang', newLang);
    
    // Change text direction (RTL for Kurdish, LTR for English)
    htmlElement.setAttribute('dir', translations[newLang].dir);
    
    // Update all the text on the page
    loginTitle.innerText = translations[newLang].title;
    labelEmail.innerText = translations[newLang].email;
    labelPassword.innerText = translations[newLang].password;
    btnLogin.innerText = translations[newLang].button;
});
    </script>
</body>
</html>