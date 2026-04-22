<?php
// quiz/ready.php
session_start();
require_once 'admin/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header('Location: login.php');
    exit;
}

// Get category ID from URL
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Get category details
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND status = 'Public'");
$stmt->execute([$category_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('Location: index.php');
    exit;
}

// Get total questions in this category
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM quiz_questions WHERE category_id = ?");
$stmt->execute([$category_id]);
$total_questions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

if ($total_questions == 0) {
    header('Location: index.php?error=no_questions');
    exit;
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_phone = $_SESSION['user_phone'];
$user_bio = $_SESSION['user_bio'] ?? 'Quiz enthusiast';

// Handle profile image path
$profile_image_db = $_SESSION['user_profile'] ?? '';

if ($profile_image_db && !filter_var($profile_image_db, FILTER_VALIDATE_URL) && file_exists('uploads/' . $profile_image_db)) {
    $user_profile = 'uploads/' . $profile_image_db;
} elseif ($profile_image_db && filter_var($profile_image_db, FILTER_VALIDATE_URL)) {
    $user_profile = $profile_image_db;
} else {
    $user_profile = 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=128&name=' . urlencode($user_name);
}

// Get user statistics for dropdown
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_quizzes,
    SUM(attempted_questions) as total_attempted,
    SUM(correct_answers) as total_correct,
    SUM(obtained_marks) as total_obtained
    FROM quiz_results WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Ready to Start - Quiz App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .ready-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .ready-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .user-main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        .ready-content {
            background: white;
            border-radius: 30px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
            margin-top: 20px;
        }
        .category-card-large {
            text-align: center;
        }
        .category-icon-large {
            overflow: hidden;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .category-icon-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .icon-placeholder-large {
            font-size: 3rem;
        }
        .category-card-large h2 {
            font-size: 1.8rem;
            color: #1e293b;
            margin-bottom: 30px;
        }
        .quiz-info {
            background: #f8fafc;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #64748b;
        }
        .info-value {
            font-weight: 700;
            color: #1e293b;
        }
        .info-value.positive {
            color: #10b981;
        }
        .info-value.negative {
            color: #ef4444;
        }
        .ready-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }
        .btn-cancel {
            background: #ff9898;
            color: #dc2626;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-cancel:hover {
            background: #e2e8f0;
        }
        .btn-start {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-start:hover {
            transform: scale(1.05);
        }
        .dropdown-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .stat-item {
            text-align: center;
        }
        .stat-label {
            display: block;
            font-size: 0.7rem;
            color: #64748b;
            margin-bottom: 4px;
        }
        .stat-number {
            display: block;
            font-size: 1.1rem;
            font-weight: bold;
            color: #6366f1;
        }
        @media (max-width: 768px) {
            .ready-content {
                padding: 25px;
            }
            .category-card-large h2 {
                font-size: 1.4rem;
            }
            .ready-buttons {
                flex-direction: column;
            }
        }

                /* ===== GLASS EFFECT NAVBAR ===== */
.user-header {
    position: sticky;
    top: 0;
    z-index: 1000;

    /* Glass effect */
    background: rgb(0 65 126 / 48%);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);

    /* Border + shadow */
    border-bottom: 1px solid rgb(69 87 139 / 0%);
    box-shadow: -1px -14px 6px 20px rgb(0 0 0 / 48%);

    /* Optional spacing */
    padding: 10px 0;
}

/* Container alignment */
.header-container {
    max-width: 1200px;
    margin: auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

        .profile-link {
            display: block;
            text-align: center;
            background: #f1f5f9;
            color: #1e293b;
            text-decoration: none;
            padding: 10px;
            border-radius: 10px;
            font-weight: 500;
            margin-bottom: 10px;
            transition: background 0.2s;
        }
        .profile-link:hover {
            background: #e2e8f0;
        }
        .profile-name {
    color: #4b00ff;
}
.logo a {
    text-decoration: none;
    color: inherit;
}
    </style>
</head>
<body class="ready-body">
    <!-- Header with Profile -->
    <header class="user-header">
        <div class="header-container">
            <div class="logo">
    <a href="index.php" style="text-decoration: none; color: inherit;">
        <h1><i class="fas fa-clipboard-list"></i> Quiz App</h1>
    </a>
            </div>
            <div class="profile-dropdown">
                <div class="profile-trigger" onclick="toggleDropdown()">
                    <img src="<?php echo htmlspecialchars($user_profile); ?>" alt="Profile" class="profile-avatar">
                    <span class="profile-name"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
                <div class="dropdown-menu" id="profileDropdown">
                    <div class="dropdown-header">
                        <img src="<?php echo htmlspecialchars($user_profile); ?>" alt="Profile">
                        <div>
                            <h4><?php echo htmlspecialchars($user_name); ?></h4>
                            <p><?php echo htmlspecialchars($user_phone); ?></p>
                        </div>
                    </div>
                    <div class="dropdown-bio">
                        <p><?php echo htmlspecialchars($user_bio); ?></p>
                    </div>
                    <div class="dropdown-stats">
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-book"></i> Quizzes</span>
                            <span class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-check-circle"></i> Correct</span>
                            <span class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-star" style="color: gold;"></i> Score</span>
                            <span class="stat-number"><?php echo round($stats['total_obtained'] ?? 0); ?></span>
                        </div>
                    </div>
                    <div class="dropdown-actions">
                        <a href="index.php" class="profile-link"><i class="fas fa-home"></i> Home</a>
                        <a href="profile.php" class="profile-link"><i class="fas fa-user"></i> My Profile</a>
                        <a href="report.php" class="profile-link"><i class="fas fa-chart-bar"></i> My Report</a>
                        <a href="feedback.php" class="profile-link"><i class="fas fa-comment"></i> My Feedback</a>
                        <a href="scoreuserlist.php" class="profile-link"><i class="fas fa-trophy"></i> King</a>
                        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="user-main">
        <div class="ready-container">
            <!-- Main Content -->
            <div class="ready-content">
                <div class="category-card-large">
                    <div class="category-icon-large">
                        <?php if ($category['image'] && file_exists('admin/uploads/' . $category['image'])): ?>
                            <img src="admin/uploads/<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['title']); ?>">
                        <?php else: ?>
                            <div class="icon-placeholder-large"><i class="fas fa-book" style="color: #6366f1;"></i></div>
                        <?php endif; ?>
                    </div>
                    <h2><?php echo htmlspecialchars($category['title']); ?></h2>
                    
                    <div class="quiz-info">
                        <div class="info-item">
                            <span class="info-label">Total Questions:</span>
                            <span class="info-value"><?php echo $total_questions; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Positive Mark:</span>
                            <span class="info-value positive">+<?php echo $category['positive_mark']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Negative Mark:</span>
                            <span class="info-value negative">-<?php echo $category['negative_mark']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Time Limit:</span>
                            <span class="info-value"><?php echo $category['time_limit'] ? floor($category['time_limit']/60) . ' minutes' : 'No limit'; ?></span>
                        </div>
                    </div>

                    <div class="ready-buttons">
                        <a href="index.php" class="btn-cancel">Cancel</a>
                        <a href="quizing.php?category_id=<?php echo $category_id; ?>" class="btn-start">Start Quiz →</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Navigation for Mobile -->
        <nav class="bottom-nav">
            <a href="index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span class="nav-label">Home</span>
            </a>
            <a href="report.php" class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span class="nav-label">Report</span>
            </a>
            <a href="feedback.php" class="nav-item">
                <i class="fas fa-comment"></i>
                <span class="nav-label">Feedback</span>
            </a>
            <a href="scoreuserlist.php" class="nav-item active">
                <i class="fas fa-trophy"></i>
                <span class="nav-label">King</span>
            </a>
        </nav>
    </main>
<script>
// Disable Right Click (no alert)
document.addEventListener('contextmenu', e => e.preventDefault());

// Disable Inspect Keys
document.addEventListener('keydown', e => {
    if (
        e.key === "F12" || 
        (e.ctrlKey && e.shiftKey && ['I', 'J', 'C'].includes(e.key)) || 
        (e.ctrlKey && ['U', 'S', 'C'].includes(e.key))
    ) {
        e.preventDefault();
    }
});

// Disable Copy, Cut, Paste
document.addEventListener('copy', e => e.preventDefault());
document.addEventListener('cut', e => e.preventDefault());
document.addEventListener('paste', e => e.preventDefault());

// Disable Text Selection
document.addEventListener('selectstart', e => e.preventDefault());
</script>
    <script src="script.js"></script>
</body>
</html>