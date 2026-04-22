<?php
// quiz/congrats.php
session_start();
require_once 'admin/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header('Location: login.php');
    exit;
}

// Get last result
if (!isset($_SESSION['last_result_id'])) {
    header('Location: index.php');
    exit;
}

$result_id = $_SESSION['last_result_id'];
$stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE id = ? AND user_id = ?");
$stmt->execute([$result_id, $_SESSION['user_id']]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    header('Location: index.php');
    exit;
}

unset($_SESSION['last_result_id']);

// Get user info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_phone = $_SESSION['user_phone'];
$user_bio = $_SESSION['user_bio'] ?? 'Quiz enthusiast';

$profile_image_db = $_SESSION['user_profile'] ?? '';
if ($profile_image_db && !filter_var($profile_image_db, FILTER_VALIDATE_URL) && file_exists('uploads/' . $profile_image_db)) {
    $user_profile = 'uploads/' . $profile_image_db;
} elseif ($profile_image_db && filter_var($profile_image_db, FILTER_VALIDATE_URL)) {
    $user_profile = $profile_image_db;
} else {
    $user_profile = 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=128&name=' . urlencode($user_name);
}

// Get user statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_quizzes,
    SUM(attempted_questions) as total_attempted,
    SUM(correct_answers) as total_correct,
    SUM(obtained_marks) as total_obtained
    FROM quiz_results WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Format time
$minutes = floor($result['total_time'] / 60);
$seconds = $result['total_time'] % 60;
$time_taken = sprintf("%02d:%02d", $minutes, $seconds);

$score_percentage = ($result['obtained_marks'] / $result['total_marks']) * 100;
$score_percentage = min(100, max(0, $score_percentage));
$circumference = 282.74;
$dasharray = ($score_percentage / 100) * $circumference;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Quiz Results - Congratulations!</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .result-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .user-main {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        .congrats-section {
            text-align: center;
            margin-bottom: 30px;
        }
        .trophy-icon {
            font-size: 4rem;
            animation: bounce 1s ease infinite;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .congrats-section h1 {
            color: #f900ff;
            font-size: 2rem;
            margin: 10px 0;
        }
        .congrats-section p {
            color: rgb(255 84 84 / 90%);
            font-size: 1rem;
        }
        .result-card {
            background: white;
            border-radius: 30px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);

        }
        .result-card h2 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 25px;
        }
        .result-stats {
            text-align: left;
            margin-bottom: 30px;
        }
        .stat-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .stat-label {
            color: #64748b;
            font-weight: 500;
        }
        .stat-value {
            font-weight: 700;
            color: #1e293b;
        }
        .stat-value.correct {
            color: #10b981;
        }
        .stat-value.wrong {
            color: #ef4444;
        }
        .stat-value.highlight {
            font-size: 1.2rem;
            color: #6366f1;
        }
        .score-circle {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 20px auto;
        }
        .score-circle svg {
            width: 100%;
            height: 100%;
            transform: rotate(-90deg);
        }
        .score-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }
        .score-number {
            font-size: 2rem;
            font-weight: bold;
            color: #10b981;
        }
        .score-percent {
            font-size: 1rem;
            color: #64748b;
        }
        .result-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        .btn-home, .btn-retake {
            flex: 1;
            padding: 12px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
        }
        .btn-home {
            background: #f1f5f9;
            color: #64748b;
        }
        .btn-retake {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
        }
        .dropdown-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        @media (max-width: 768px) {
            .result-card {
                padding: 20px;
            }
            .result-buttons {
                flex-direction: column;
            }
            .congrats-section h1 {
                font-size: 1.5rem;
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
<body class="result-body">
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
                            <span class="stat-label"><i class="fas fa-chart-bar"></i> Quizzes</span>
                            <span class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-check-square" style="color:green;"></i> Correct</span>
                            <span class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-star" style="color:gold;"></i> Score</span>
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
        <!-- Congratulations Section -->
        <div class="congrats-section">
            <div class="trophy-icon"><i class="fas fa-trophy" style="color:gold;"></i></div>
            <h1>Congratulations!</h1>
            <p>You have successfully completed the quiz</p>
        </div>

        <!-- Result Card -->
        <div class="result-card">
            <h2><?php echo htmlspecialchars($result['category_name']); ?></h2>
            
            <div class="result-stats">
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-chart-bar"></i> Total Questions</div>
                    <div class="stat-value"><?php echo $result['total_questions']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-check-square" style="color:green;"></i> Attempted Questions</div>
                    <div class="stat-value"><?php echo $result['attempted_questions']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-times-circle" style="color:red;"></i> Unattempted Questions</div>
                    <div class="stat-value"><?php echo $result['unattempted_questions']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-check"></i> Correct Answers</div>
                    <div class="stat-value correct"><?php echo $result['correct_answers']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-xmark"></i> Wrong Answers</div>
                    <div class="stat-value wrong"><?php echo $result['wrong_answers']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-star" style="color:gold;"></i> Obtained Marks</div>
                    <div class="stat-value highlight"><?php echo $result['obtained_marks']; ?> / <?php echo $result['total_marks']; ?></div>
                </div>
                <div class="stat-row">
                    <div class="stat-label"><i class="fas fa-clock"></i> Time Taken</div>
                    <div class="stat-value"><?php echo $time_taken; ?></div>
                </div>
            </div>

            <!-- Score Percentage Circle -->
            <div class="score-circle">
                <svg viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="45" fill="none" stroke="#e2e8f0" stroke-width="8"/>
                    <circle cx="50" cy="50" r="45" fill="none" stroke="#10b981" stroke-width="8" 
                            stroke-dasharray="<?php echo $dasharray; ?> <?php echo $circumference; ?>" 
                            stroke-linecap="round"/>
                </svg>
                <div class="score-text">
                    <span class="score-number"><?php echo round($score_percentage); ?></span>
                    <span class="score-percent">%</span>
                </div>
            </div>

            <div class="result-buttons">
                <a href="index.php" class="btn-home"><i class="fas fa-home"></i> Go to Home</a>
                <a href="ready.php?category_id=<?php echo $result['category_id']; ?>" class="btn-retake"><i class="fas fa-sync-alt"></i> Retake Quiz</a>
            </div>
        </div>

        <!-- Bottom Navigation -->
        <nav class="bottom-nav">
            <a href="index.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span class="nav-label">Home</span>
            </a>
            <a href="profile.php" class="nav-item">
                <i class="fas fa-user"></i>
                <span class="nav-label">Profile</span>
            </a>
            <a href="report.php" class="nav-item">
                <i class="fas fa-file-alt"></i>
                <span class="nav-label">Report</span>
            </a>
        </nav>
    </main>

    <script src="script.js"></script>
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
</body>
</html>