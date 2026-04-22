<?php
// quiz/admin/heather.php (header include)
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QAdmin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>QAdmin</h2>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    📊 Dashboard
                </a>
                <a href="category.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'category.php' ? 'active' : ''; ?>">
                    📚 Quiz Category
                </a>
                <a href="quizquestion.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'quizquestion.php' ? 'active' : ''; ?>">
                    ❓ Quiz Q&A
                </a>
                <a href="user.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'user.php' ? 'active' : ''; ?>">
                    👥 Users
                </a>
                <a href="result.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'result.php' ? 'active' : ''; ?>">
                    📈 Results
                </a>                
                <a href="feedback.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'feedback.php' ? 'active' : ''; ?>">
                    📄 feedback
                </a>
                <a href="banner.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'banner.php' ? 'active' : ''; ?>">
                    🖼️ Banner
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>
        </aside>
        <main class="main-content">