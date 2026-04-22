<?php
// quiz/report.php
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

function getUserProfileImage($image_name, $username) {
    if (!empty($image_name) && file_exists('uploads/' . $image_name)) {
        return 'uploads/' . $image_name;
    } elseif (!empty($image_name) && filter_var($image_name, FILTER_VALIDATE_URL)) {
        return $image_name;
    } else {
        return 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=128&name=' . urlencode($username);
    }
}
$user_profile = getUserProfileImage($profile_image_db, $user_name);

// Get user statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_quizzes,
    SUM(total_questions) as total_questions,
    SUM(attempted_questions) as total_attempted,
    SUM(unattempted_questions) as total_unattempted,
    SUM(correct_answers) as total_correct,
    SUM(wrong_answers) as total_wrong,
    SUM(obtained_marks) as total_obtained,
    SUM(total_marks) as total_possible_marks,
    SUM(total_time) as total_time_spent
    FROM quiz_results WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get category-wise performance
$stmt = $pdo->prepare("SELECT 
    category_name,
    COUNT(*) as attempts,
    SUM(correct_answers) as total_correct,
    SUM(wrong_answers) as total_wrong,
    SUM(obtained_marks) as total_obtained,
    SUM(total_marks) as total_marks,
    AVG(obtained_marks/total_marks)*100 as avg_percentage
    FROM quiz_results WHERE user_id = ? 
    GROUP BY category_name ORDER BY avg_percentage DESC");
$stmt->execute([$user_id]);
$category_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent performance trend (last 10 quizzes)
$stmt = $pdo->prepare("SELECT 
    id,
    category_name,
    obtained_marks,
    total_marks,
    ROUND((obtained_marks/total_marks)*100, 1) as percentage,
    DATE_FORMAT(created_at, '%d %b') as date
    FROM quiz_results WHERE user_id = ? 
    ORDER BY id DESC LIMIT 10");
$stmt->execute([$user_id]);
$recent_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);
$recent_trend = array_reverse($recent_trend);

// Get best and worst performances
$stmt = $pdo->prepare("SELECT 
    category_name,
    obtained_marks,
    total_marks,
    ROUND((obtained_marks/total_marks)*100, 1) as percentage,
    created_at
    FROM quiz_results WHERE user_id = ? 
    ORDER BY (obtained_marks/total_marks) DESC LIMIT 1");
$stmt->execute([$user_id]);
$best_performance = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT 
    category_name,
    obtained_marks,
    total_marks,
    ROUND((obtained_marks/total_marks)*100, 1) as percentage,
    created_at
    FROM quiz_results WHERE user_id = ? 
    ORDER BY (obtained_marks/total_marks) ASC LIMIT 1");
$stmt->execute([$user_id]);
$worst_performance = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate overall percentage
$overall_percentage = 0;
if ($stats['total_possible_marks'] > 0) {
    $overall_percentage = ($stats['total_obtained'] / $stats['total_possible_marks']) * 100;
}

// Calculate accuracy
$accuracy = 0;
if ($stats['total_attempted'] > 0) {
    $accuracy = ($stats['total_correct'] / $stats['total_attempted']) * 100;
}

// Format total time
$total_minutes = floor($stats['total_time_spent'] / 60);
$total_seconds = $stats['total_time_spent'] % 60;
$total_time_formatted = $total_minutes . ' min ' . $total_seconds . ' sec';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Quiz Report - <?php echo htmlspecialchars($user_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        .report-header {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .report-header h1 {
            font-size: 1.8rem;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .report-header p {
            color: #64748b;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #6366f1;
        }
        .stat-label {
            color: #64748b;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        .chart-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .chart-card h3 {
            color: #1e293b;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        .chart-container {
            position: relative;
            height: 250px;
        }
        
        /* Category Performance Table */
        .category-table {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .category-table h3 {
            color: #1e293b;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        .category-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .category-item {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .category-name {
            width: 120px;
            font-weight: 600;
            color: #1e293b;
        }
        .progress-bar-container {
            flex: 1;
            height: 10px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s;
        }
        .progress-fill.high { background: linear-gradient(135deg, #10b981, #059669); }
        .progress-fill.medium { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .progress-fill.low { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .category-percent {
            width: 60px;
            text-align: right;
            font-weight: 600;
        }
        
        /* Best/Worst Cards */
        .best-worst-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .best-card, .worst-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .best-card {
            border-left: 5px solid #10b981;
        }
        .worst-card {
            border-left: 5px solid #ef4444;
        }
        .best-card h4, .worst-card h4 {
            color: #64748b;
            margin-bottom: 10px;
        }
        .best-score, .worst-score {
            font-size: 2rem;
            font-weight: bold;
        }
        .best-score { color: #10b981; }
        .worst-score { color: #ef4444; }
        
        /* Trend Chart */
        .trend-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .dropdown-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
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
        }
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .category-name {
                width: 100px;
                font-size: 0.85rem;
            }
            .report-header h1 {
                font-size: 1.3rem;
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
<body class="report-body">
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
                        <a href="feedback.php" class="profile-link"><i class="fas fa-comment"></i> My Feedback</a>
                        <a href="scoreuserlist.php" class="profile-link"><i class="fas fa-trophy"></i> King</a>
                        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="report-container">
        <!-- Report Header -->
        <div class="report-header">
            <h1><i class="fas fa-chart-bar"></i> Your Quiz Report</h1>
            <p>Complete performance analysis and statistics</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-book"></i></div>
                <div class="stat-value"><?php echo $stats['total_quizzes'] ?? 0; ?></div>
                <div class="stat-label">Total Quizzes</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
                <div class="stat-value"><?php echo $stats['total_questions'] ?? 0; ?></div>
                <div class="stat-label">Total Questions</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo $stats['total_correct'] ?? 0; ?></div>
                <div class="stat-label">Correct Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                <div class="stat-value"><?php echo $stats['total_wrong'] ?? 0; ?></div>
                <div class="stat-label">Wrong Answers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-bullseye"></i></div>
                <div class="stat-value"><?php echo round($accuracy, 1); ?>%</div>
                <div class="stat-label">Accuracy</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-star" style="color: gold;"></i></div>
                <div class="stat-value"><?php echo round($overall_percentage, 1); ?>%</div>
                <div class="stat-label">Overall Score</div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3><i class="fas fa-chart-bar"></i> Score Distribution</h3>
                <div class="chart-container">
                    <canvas id="scoreChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie"></i> Correct vs Wrong</h3>
                <div class="chart-container">
                    <canvas id="correctWrongChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Performance Trend Chart -->
        <?php if (count($recent_trend) > 0): ?>
        <div class="trend-card">
            <h3><i class="fas fa-chart-line"></i> Performance Trend (Last 10 Quizzes)</h3>
            <div class="chart-container" style="height: 300px;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Best and Worst Performances -->
        <div class="best-worst-grid">
            <div class="best-card">
                <h4><i class="fas fa-trophy" style="color: gold;"></i> Best Performance</h4>
                <?php if ($best_performance): ?>
                    <div class="best-score"><?php echo $best_performance['percentage']; ?>%</div>
                    <p><?php echo htmlspecialchars($best_performance['category_name']); ?></p>
                    <small><?php echo date('d M Y', strtotime($best_performance['created_at'])); ?></small>
                <?php else: ?>
                    <p>No data available</p>
                <?php endif; ?>
            </div>
            <div class="worst-card">
                <h4><i class="fas fa-chart-line"></i> Needs Improvement</h4>
                <?php if ($worst_performance): ?>
                    <div class="worst-score"><?php echo $worst_performance['percentage']; ?>%</div>
                    <p><?php echo htmlspecialchars($worst_performance['category_name']); ?></p>
                    <small><?php echo date('d M Y', strtotime($worst_performance['created_at'])); ?></small>
                <?php else: ?>
                    <p>No data available</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Category Performance -->
        <?php if (count($category_performance) > 0): ?>
        <div class="category-table">
            <h3><i class="fas fa-book"></i> Category-wise Performance</h3>
            <div class="category-list">
                <?php foreach ($category_performance as $cat): 
                    $percent = $cat['avg_percentage'];
                    $class = $percent >= 70 ? 'high' : ($percent >= 40 ? 'medium' : 'low');
                ?>
                    <div class="category-item">
                        <span class="category-name"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                        <div class="progress-bar-container">
                            <div class="progress-fill <?php echo $class; ?>" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                        <span class="category-percent"><?php echo round($percent, 1); ?>%</span>
                        <small>(<?php echo $cat['attempts']; ?> attempts)</small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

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

    <script src="script.js"></script>
    <script>
        // Score Distribution Chart (Pie Chart)
        const scoreCtx = document.getElementById('scoreChart').getContext('2d');
        new Chart(scoreCtx, {
            type: 'doughnut',
            data: {
                labels: ['Obtained Marks', 'Remaining Marks'],
                datasets: [{
                    data: [<?php echo $stats['total_obtained'] ?? 0; ?>, <?php echo ($stats['total_possible_marks'] - $stats['total_obtained']) ?? 0; ?>],
                    backgroundColor: ['#10b981', '#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Correct vs Wrong Chart (Bar Chart)
        const correctWrongCtx = document.getElementById('correctWrongChart').getContext('2d');
        new Chart(correctWrongCtx, {
            type: 'bar',
            data: {
                labels: ['Correct', 'Wrong', 'Unattempted'],
                datasets: [{
                    label: 'Questions',
                    data: [<?php echo $stats['total_correct'] ?? 0; ?>, <?php echo $stats['total_wrong'] ?? 0; ?>, <?php echo $stats['total_unattempted'] ?? 0; ?>],
                    backgroundColor: ['#10b981', '#ef4444', '#94a3b8'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: true,
                            color: '#e2e8f0'
                        }
                    }
                }
            }
        });

        <?php if (count($recent_trend) > 0): ?>
        // Performance Trend Chart (Line Chart)
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: [<?php 
                    $labels = [];
                    foreach ($recent_trend as $trend) {
                        $labels[] = "'" . $trend['date'] . "'";
                    }
                    echo implode(',', $labels);
                ?>],
                datasets: [{
                    label: 'Score Percentage (%)',
                    data: [<?php 
                        $values = [];
                        foreach ($recent_trend as $trend) {
                            $values[] = $trend['percentage'];
                        }
                        echo implode(',', $values);
                    ?>],
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: 'white',
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: {
                            display: true,
                            color: '#e2e8f0'
                        },
                        title: {
                            display: true,
                            text: 'Score Percentage (%)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Quiz Date'
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>

<script>
    // Report button in bottom navigation
const reportBtn = document.getElementById('reportBtn');
if (reportBtn) {
    reportBtn.addEventListener('click', (e) => {
        e.preventDefault();
        // Already on report page, do nothing or refresh
        if (window.location.pathname.includes('report.php')) {
            return;
        }
        window.location.href = 'report.php';
    });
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
</html>