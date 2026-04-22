<?php
// quiz/quizing.php
session_start();
require_once 'admin/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header('Location: login.php');
    exit;
}

// Get category ID
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Get category details
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND status = 'Public'");
$stmt->execute([$category_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('Location: index.php');
    exit;
}

// Get all questions for this category
$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE category_id = ? ORDER BY id");
$stmt->execute([$category_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_questions = count($questions);

if ($total_questions == 0) {
    header('Location: index.php?error=no_questions');
    exit;
}

// Initialize quiz session if not started
if (!isset($_SESSION['quiz_started']) || $_SESSION['quiz_category_id'] != $category_id) {
    $_SESSION['quiz_started'] = true;
    $_SESSION['quiz_category_id'] = $category_id;
    $_SESSION['quiz_category_name'] = $category['title'];
    $_SESSION['quiz_questions'] = $questions;
    $_SESSION['quiz_current_index'] = 0;
    $_SESSION['quiz_answers'] = [];
    $_SESSION['quiz_start_time'] = time();
    $_SESSION['quiz_positive_mark'] = $category['positive_mark'];
    $_SESSION['quiz_negative_mark'] = $category['negative_mark'];
}

// Get current question
$current_index = $_SESSION['quiz_current_index'];
$current_question = $_SESSION['quiz_questions'][$current_index];
$total_questions = count($_SESSION['quiz_questions']);

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answer'])) {
    $selected_option = $_POST['answer'];
    $_SESSION['quiz_answers'][$current_index] = $selected_option;
    
    // Move to next question
    if ($current_index + 1 < $total_questions) {
        $_SESSION['quiz_current_index']++;
        header("Location: quizing.php?category_id=$category_id");
        exit;
    } else {
        calculateAndSaveResults($pdo, $_SESSION['user_id'], $category_id);
        header("Location: congrats.php");
        exit;
    }
}

// Handle cancel
if (isset($_GET['cancel'])) {
    clearQuizSession();
    header("Location: index.php");
    exit;
}

// Calculate elapsed time
$elapsed_time = time() - $_SESSION['quiz_start_time'];
$time_limit = $category['time_limit'] ?? 0;
$time_remaining = max(0, $time_limit - $elapsed_time);

if ($time_limit > 0 && $elapsed_time >= $time_limit) {
    calculateAndSaveResults($pdo, $_SESSION['user_id'], $category_id);
    header("Location: congrats.php");
    exit;
}

function calculateAndSaveResults($pdo, $user_id, $category_id) {
    $questions = $_SESSION['quiz_questions'];
    $answers = $_SESSION['quiz_answers'];
    $positive_mark = $_SESSION['quiz_positive_mark'];
    $negative_mark = $_SESSION['quiz_negative_mark'];
    $category_name = $_SESSION['quiz_category_name'];
    
    $total_questions = count($questions);
    $attempted = 0;
    $correct = 0;
    $wrong = 0;
    $obtained_marks = 0;
    
    foreach ($questions as $index => $question) {
        if (isset($answers[$index])) {
            $attempted++;
            if ($answers[$index] == $question['correct_option']) {
                $correct++;
                $obtained_marks += $positive_mark;
            } else {
                $wrong++;
                $obtained_marks -= $negative_mark;
            }
        }
    }
    
    $unattempted = $total_questions - $attempted;
    $total_marks = $total_questions * $positive_mark;
    $end_time = time();
    $total_time = $end_time - $_SESSION['quiz_start_time'];
    $start_time = date('Y-m-d H:i:s', $_SESSION['quiz_start_time']);
    $end_time_formatted = date('Y-m-d H:i:s', $end_time);
    
    $stmt = $pdo->prepare("INSERT INTO quiz_results (user_id, category_id, category_name, total_questions, attempted_questions, unattempted_questions, correct_answers, wrong_answers, total_marks, obtained_marks, total_time, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $category_id, $category_name, $total_questions, $attempted, $unattempted, $correct, $wrong, $total_marks, max(0, $obtained_marks), $total_time, $start_time, $end_time_formatted]);
    
    $_SESSION['last_result_id'] = $pdo->lastInsertId();
    clearQuizSession();
}

function clearQuizSession() {
    unset($_SESSION['quiz_started']);
    unset($_SESSION['quiz_category_id']);
    unset($_SESSION['quiz_category_name']);
    unset($_SESSION['quiz_questions']);
    unset($_SESSION['quiz_current_index']);
    unset($_SESSION['quiz_answers']);
    unset($_SESSION['quiz_start_time']);
    unset($_SESSION['quiz_positive_mark']);
    unset($_SESSION['quiz_negative_mark']);
}

// Get user info for header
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Quiz - <?php echo htmlspecialchars($category['title']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .quiz-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .quiz-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .user-main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        .quiz-header {
            background: white;
            border-radius: 20px;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .quiz-header .logo h1 {
            font-size: 1.3rem;
            color: #6366f1;
            margin: 0;
        }
        .quiz-controls {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .timer {
            background: #f1f5f9;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            font-family: monospace;
        }
        .btn-cancel-quiz {
            background: #fee2e2;
            color: #dc2626;
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
        }
        .progress-section {
            background: white;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .progress-text {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: #64748b;
        }
        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            border-radius: 10px;
            transition: width 0.3s;
        }
        .question-section {
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .question-image {
            text-align: center;
            margin-bottom: 20px;
        }
        .question-image img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 15px;
        }
        .question-text h3 {
            font-size: 1.3rem;
            color: #1e293b;
            margin-bottom: 25px;
        }
        .options-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 30px;
        }
        .option-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            background: #f8fafc;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .option-item:hover {
            background: #eef2ff;
            transform: translateX(5px);
        }
        .option-item input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #6366f1;
        }
        .option-letter {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-weight: bold;
        }
        .option-text {
            flex: 1;
            font-size: 1rem;
            color: #1e293b;
        }
        .btn-next {
            width: 100%;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 15px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        .dropdown-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        @media (max-width: 768px) {
            .question-section {
                padding: 20px;
            }
            .quiz-header {
                flex-direction: column;
                gap: 10px;
            }
            .quiz-controls {
                width: 100%;
                justify-content: space-between;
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
<body class="quiz-body">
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
        <div class="quiz-container">
            <!-- Quiz Header -->
            <div class="quiz-header">
                <div class="logo">
                    <h1> <i class="fas fa-book" style="color: #6366f1;"></i> <?php echo htmlspecialchars($category['title']); ?></h1>
                </div>
                <div class="quiz-controls">
                    <div class="timer">
                        <span class="timer-icon"><i class="fas fa-clock"></i></span>
                        <span id="timerDisplay"><?php echo gmdate("i:s", $time_remaining); ?></span>
                    </div>
                    <a href="?cancel=1" class="btn-cancel-quiz" onclick="return confirm('Cancel quiz? Progress will be lost.')">Cancel</a>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="progress-section">
                <div class="progress-text">
                    <span>Question <?php echo $current_index + 1; ?> of <?php echo $total_questions; ?></span>
                    <span><?php echo round((($current_index + 1) / $total_questions) * 100); ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo (($current_index + 1) / $total_questions) * 100; ?>%"></div>
                </div>
            </div>

            <!-- Question Section -->
            <div class="question-section">
                <?php if ($current_question['question_image'] && file_exists('admin/uploads/' . $current_question['question_image'])): ?>
                    <div class="question-image">
                        <img src="admin/uploads/<?php echo htmlspecialchars($current_question['question_image']); ?>" alt="Question Image">
                    </div>
                <?php endif; ?>
                
                <div class="question-text">
                    <h3><?php echo nl2br(htmlspecialchars($current_question['question_text'])); ?></h3>
                </div>

                <form method="POST" action="" class="options-form" id="quizForm">
                    <div class="options-list">
                        <label class="option-item">
                            <input type="radio" name="answer" value="A" required>
                            <span class="option-letter">A</span>
                            <span class="option-text"><?php echo htmlspecialchars($current_question['option_a']); ?></span>
                        </label>
                        <label class="option-item">
                            <input type="radio" name="answer" value="B" required>
                            <span class="option-letter">B</span>
                            <span class="option-text"><?php echo htmlspecialchars($current_question['option_b']); ?></span>
                        </label>
                        <label class="option-item">
                            <input type="radio" name="answer" value="C" required>
                            <span class="option-letter">C</span>
                            <span class="option-text"><?php echo htmlspecialchars($current_question['option_c']); ?></span>
                        </label>
                        <label class="option-item">
                            <input type="radio" name="answer" value="D" required>
                            <span class="option-letter">D</span>
                            <span class="option-text"><?php echo htmlspecialchars($current_question['option_d']); ?></span>
                        </label>
                    </div>

                    <div class="quiz-navigation">
                        <button type="submit" class="btn-next">
                            <?php echo ($current_index + 1 == $total_questions) ? 'Final Submit' : 'Next →'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Navigation -->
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
        let timeRemaining = <?php echo $time_remaining; ?>;
        const timerDisplay = document.getElementById('timerDisplay');
        
        if (timeRemaining > 0) {
            const timerInterval = setInterval(function() {
                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    document.getElementById('quizForm').submit();
                } else {
                    timeRemaining--;
                    const minutes = Math.floor(timeRemaining / 60);
                    const seconds = timeRemaining % 60;
                    timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    if (timeRemaining <= 10) {
                        timerDisplay.style.color = '#ef4444';
                        timerDisplay.style.fontWeight = 'bold';
                    }
                }
            }, 1000);
        }
    </script>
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