<?php
// quiz/profile.php
session_start();
require_once 'admin/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header('Location: login.php');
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
    $user_profile = 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=200&name=' . urlencode($user_name);
}

// Get user statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_quizzes,
    SUM(attempted_questions) as total_attempted,
    SUM(correct_answers) as total_correct,
    SUM(wrong_answers) as total_wrong,
    SUM(obtained_marks) as total_obtained,
    SUM(total_marks) as total_possible_marks
    FROM quiz_results WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all quiz results for this user
$stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate overall percentage
$overall_percentage = 0;
if ($stats['total_possible_marks'] > 0) {
    $overall_percentage = ($stats['total_obtained'] / $stats['total_possible_marks']) * 100;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>My Profile - Quiz App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        /* Profile Header Card */
        .profile-header-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .profile-avatar-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #6366f1;
            margin-bottom: 20px;
        }
        .profile-name {
            font-size: 2rem;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .profile-phone {
            color: #64748b;
            font-size: 1.1rem;
            margin-bottom: 15px;
        }
        .profile-bio {
            color: #475569;
            max-width: 500px;
            margin: 0 auto 20px;
            padding: 0 20px;
        }
        .profile-edit-btn {
            display: inline-block;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .profile-edit-btn:hover {
            transform: scale(1.05);
        }
        .other-link {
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
        .other-link:hover {
            background: #e2e8f0;
        }
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #6366f1;
        }
        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }
        .overall-score {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .overall-score .stat-number,
        .overall-score .stat-label {
            color: white;
        }
        /* Results Section */
        .results-section {
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .section-title {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        .result-card {
            background: #f8fafc;
            border-radius: 20px;
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .result-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .result-category {
            font-size: 1.2rem;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .result-date {
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: normal;
        }
        .result-stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .result-stat {
            text-align: center;
            flex: 1;
        }
        .result-stat-value {
            font-size: 1.1rem;
            font-weight: bold;
            display: block;
        }
        .result-stat-label {
            font-size: 0.7rem;
            color: #64748b;
        }
        .result-stat-value.correct {
            color: #10b981;
        }
        .result-stat-value.wrong {
            color: #ef4444;
        }
        .result-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
        }
        .score-text {
            font-weight: bold;
            color: #6366f1;
        }
        .percentage-badge {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .percentage-badge.low {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        .percentage-badge.medium {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        .no-results {
            text-align: center;
            padding: 50px;
            color: #94a3b8;
        }
        .dropdown-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        @media (max-width: 768px) {
            .profile-header-card {
                padding: 25px;
            }
            .profile-avatar-large {
                width: 100px;
                height: 100px;
            }
            .profile-name {
                font-size: 1.5rem;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .results-grid {
                grid-template-columns: 1fr;
            }
            .result-stats {
                flex-wrap: wrap;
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
.profile-name {
    color: #4b00ff;
}
.logo a {
    text-decoration: none;
    color: inherit;
}
    </style>
</head>
<body class="profile-body">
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
                            <span class="stat-label"><i class="fas fa-check-circle"></i> Correct</span>
                            <span class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-star" style="color: gold;"></i> Score</span>
                            <span class="stat-number"><?php echo round($stats['total_obtained'] ?? 0); ?></span>
                        </div>
                    </div>
                    <div class="dropdown-actions">
                        <a href="index.php" class="other-link"><i class="fas fa-home"></i> Home</a>
                        <a href="report.php" class="other-link"><i class="fas fa-chart-bar"></i> My Report</a>
                        <a href="feedback.php" class="other-link"><i class="fas fa-comment"></i> My Feedback</a>
                        <a href="scoreuserlist.php" class="other-link"><i class="fas fa-trophy"></i> King</a>
                        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="profile-container">
        <!-- Profile Header Card -->
        <div class="profile-header-card">
            <img src="<?php echo htmlspecialchars($user_profile); ?>" alt="Profile" class="profile-avatar-large">
            <h1 class="profile-name"><?php echo htmlspecialchars($user_name); ?></h1>
            <p class="profile-phone"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user_phone); ?></p>
            <p class="profile-bio"><?php echo nl2br(htmlspecialchars($user_bio)); ?></p>
            <a href="edit-profile.php" class="profile-edit-btn"><i class="fas fa-edit"></i> Edit Profile</a>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-book"></i></div>
                <div class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></div>
                <div class="stat-label">Total Quizzes</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></div>
                <div class="stat-label">Correct Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                <div class="stat-number"><?php echo $stats['total_wrong'] ?? 0; ?></div>
                <div class="stat-label">Wrong Answers</div>
            </div>
            <div class="stat-card overall-score">
                <div class="stat-icon"><i class="fas fa-star" style="color: gold;"></i></div>
                <div class="stat-number"><?php echo round($overall_percentage); ?>%</div>
                <div class="stat-label">Overall Score</div>
            </div>
        </div>

        <!-- Recent Results Section -->
        <div class="results-section">
            <h2 class="section-title"><i class="fas fa-chart-line"></i> Recent Quiz Results</h2>
            
            <?php if (count($results) > 0): ?>
                <div class="results-grid">
                    <?php foreach ($results as $result): 
                        $percentage = ($result['obtained_marks'] / $result['total_marks']) * 100;
                        $percentage_class = '';
                        if ($percentage >= 70) {
                            $percentage_class = '';
                        } elseif ($percentage >= 40) {
                            $percentage_class = 'medium';
                        } else {
                            $percentage_class = 'low';
                        }
                    ?>
                        <div class="result-card">
                            <div class="result-category">
                                <?php echo htmlspecialchars($result['category_name']); ?>
                                <span class="result-date"><?php echo date('M d, Y', strtotime($result['created_at'])); ?></span>
                            </div>
                            <div class="result-stats">
                                <div class="result-stat">
                                    <span class="result-stat-value"><?php echo $result['attempted_questions']; ?>/<?php echo $result['total_questions']; ?></span>
                                    <span class="result-stat-label">Attempted</span>
                                </div>
                                <div class="result-stat">
                                    <span class="result-stat-value correct"><?php echo $result['correct_answers']; ?></span>
                                    <span class="result-stat-label">Correct</span>
                                </div>
                                <div class="result-stat">
                                    <span class="result-stat-value wrong"><?php echo $result['wrong_answers']; ?></span>
                                    <span class="result-stat-label">Wrong</span>
                                </div>
                            </div>
                            <div class="result-score">
                                <span class="score-text">Score: <?php echo $result['obtained_marks']; ?> / <?php echo $result['total_marks']; ?></span>
                                <span class="percentage-badge <?php echo $percentage_class; ?>"><?php echo round($percentage); ?>%</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <p> No quiz results yet.</p>
                    <p>Take your first quiz to see results here!</p>
                    <a href="index.php#categories" class="category-btn" style="margin-top: 15px; display: inline-block;">Start a Quiz</a>
                </div>
            <?php endif; ?>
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

    <!-- Modal for Results/History -->
    <div id="infoModal" class="modal">
        <div class="modal-content">
            <span class="modal-close">&times;</span>
            <div class="modal-body">
                <h2 id="modalTitle"></h2>
                <div id="modalMessage">
                    <p>This feature will be available soon!</p>
                </div>
            </div>
        </div>
    </div>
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