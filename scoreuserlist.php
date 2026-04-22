<?php
// quiz/scoreuserlist.php
session_start();
require_once 'admin/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header('Location: login.php');
    exit;
}

// Get current user info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_phone = $_SESSION['user_phone'];
$user_bio = $_SESSION['user_bio'] ?? 'Quiz enthusiast';

// Handle profile image path
$profile_image_db = $_SESSION['user_profile'] ?? '';

function getUserProfileImage($image_name, $username) {
    if (!empty($image_name) && !filter_var($image_name, FILTER_VALIDATE_URL) && file_exists('uploads/' . $image_name)) {
        return 'uploads/' . $image_name;
    } elseif (!empty($image_name) && filter_var($image_name, FILTER_VALIDATE_URL)) {
        return $image_name;
    } else {
        return 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=128&name=' . urlencode($username);
    }
}
$user_profile = getUserProfileImage($profile_image_db, $user_name);

// Get filter parameters
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'overall'; // overall or category
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Get all categories for dropdown
$categories = $pdo->query("SELECT id, title FROM categories WHERE status = 'Public' ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

// Build query for user rankings
if ($filter_type == 'category' && $category_id > 0) {
    // Category-wise ranking
    $query = "SELECT 
                u.id,
                u.username,
                u.profileimg,
                COALESCE(SUM(r.obtained_marks), 0) as total_score,
                COALESCE(SUM(r.total_marks), 0) as total_possible,
                COALESCE(COUNT(r.id), 0) as quizzes_taken,
                COALESCE(SUM(r.correct_answers), 0) as total_correct,
                COALESCE(SUM(r.wrong_answers), 0) as total_wrong,
                MAX(r.created_at) as last_played
              FROM quiz_users u
              LEFT JOIN quiz_results r ON u.id = r.user_id AND r.category_id = ?
              GROUP BY u.id
              ORDER BY total_score DESC, total_correct DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$category_id]);
} else {
    // Overall ranking (all categories)
    $query = "SELECT 
                u.id,
                u.username,
                u.profileimg,
                COALESCE(SUM(r.obtained_marks), 0) as total_score,
                COALESCE(SUM(r.total_marks), 0) as total_possible,
                COALESCE(COUNT(r.id), 0) as quizzes_taken,
                COALESCE(SUM(r.correct_answers), 0) as total_correct,
                COALESCE(SUM(r.wrong_answers), 0) as total_wrong,
                MAX(r.created_at) as last_played
              FROM quiz_users u
              LEFT JOIN quiz_results r ON u.id = r.user_id
              GROUP BY u.id
              ORDER BY total_score DESC, total_correct DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
}
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected category name for display
$selected_category_name = '';
if ($category_id > 0) {
    $stmt = $pdo->prepare("SELECT title FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    $selected_category_name = $cat['title'] ?? '';
}

// Get user statistics for dropdown
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_quizzes,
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
    <title>Leaderboard - Quiz App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .leaderboard-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .leaderboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        
        /* Header Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .stat-card h3 {
            font-size: 2rem;
            color: #6366f1;
            margin-bottom: 5px;
        }
        .stat-card p {
            color: #64748b;
            font-size: 0.85rem;
        }
        
        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        .filter-group {
            flex: 1;
            min-width: 180px;
        }
        .filter-group label {
            display: block;
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 0.9rem;
            background: white;
            cursor: pointer;
        }
        .btn-filter {
            background: #6366f1;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-filter:hover {
            background: #4f46e5;
        }
        
        /* Leaderboard Table */
        .leaderboard-card {
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .leaderboard-header {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 20px 25px;
        }
        .leaderboard-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        .leaderboard-header p {
            margin: 5px 0 0;
            opacity: 0.9;
            font-size: 0.85rem;
        }
        
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
        }
        .leaderboard-table th {
            background: #f8fafc;
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
        }
        .leaderboard-table td {
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        
        /* Rank Column */
        .rank-cell {
            width: 80px;
            text-align: center;
            font-weight: bold;
        }
        .rank-1 {
            background: linear-gradient(135deg, #ff0000, #ff0000);
            color: white;
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            font-weight: bold;
        }
        .rank-2 {
            background: linear-gradient(135deg, #006aff, #0069ff);
            color: white;
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            font-weight: bold;
        }
        .rank-3 {
            background: linear-gradient(135deg, #00ff14, #00ff14);
            color: white;
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            font-weight: bold;
        }
        .rank-other {
            background: #e2e8f0;
            color: #64748b;
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            font-weight: bold;
        }
        
        /* User Info */
        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-avatar-small {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
        }
        .user-name {
            font-weight: 600;
            color: #1e293b;
        }
        .current-user {
            background: #eef2ff;
        }
        .current-user-badge {
            background: #6366f1;
            color: white;
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 20px;
            margin-left: 8px;
        }
        
        /* Score Cell */
        .score-cell {
            font-weight: bold;
            color: #6366f1;
            font-size: 1.1rem;
        }
        
        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .badge-gold {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-silver {
            background: #f1f5f9;
            color: #475569;
        }
        .badge-bronze {
            background: #ffedd5;
            color: #9a3412;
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
            .leaderboard-table th, 
            .leaderboard-table td {
                padding: 10px 12px;
                font-size: 0.8rem;
            }
            .user-avatar-small {
                width: 35px;
                height: 35px;
            }
            .rank-cell {
                width: 50px;
            }
            .filter-bar {
                flex-direction: column;
            }
            .filter-group {
                width: 100%;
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

/* Text color fix for glass */
.logo h1,
.profile-name {
    color:  #4b00ff;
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

.logo a {
    text-decoration: none;
    color: inherit;
}
    </style>
</head>
<body class="leaderboard-body">
    <!-- Header with Profile -->
    <header class="user-header">
        <div class="header-container">
            <div class="logo">    <a href="index.php" style="text-decoration: none; color: inherit;">
        <h1><i class="fas fa-clipboard-list"></i> Quiz App</h1>
    </a></div>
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
                            <span class="stat-label"><i class="fas fa-star" style="color:gold;"></i> Score</span>
                            <span class="stat-number"><?php echo round($stats['total_obtained'] ?? 0); ?></span>
                        </div>
                    </div>
                    <div class="dropdown-actions">
                        <a href="index.php" class="profile-link"><i class="fas fa-home"></i> Home</a>
                        <a href="profile.php" class="profile-link"><i class="fas fa-user"></i> My Profile</a>
                        <a href="report.php" class="profile-link"><i class="fas fa-chart-bar"></i> My Report</a>
                        <a href="feedback.php" class="profile-link"><i class="fas fa-comment"></i> Feedback</a>
                        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="leaderboard-container">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo count($users); ?></h3>
                <p><i class="fas fa-users"></i> Total Players</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Filter By</label>
                <select id="filterType" onchange="updateFilter()">
                    <option value="overall" <?php echo $filter_type == 'overall' ? 'selected' : ''; ?>>Overall Ranking</option>
                    <option value="category" <?php echo $filter_type == 'category' ? 'selected' : ''; ?>>Category Wise</option>
                </select>
            </div>
            <div class="filter-group" id="categoryGroup" style="<?php echo $filter_type == 'category' ? 'display: block' : 'display: none'; ?>">
                <label><i class="fas fa-book"></i> Select Category</label>
                <select id="categoryId">
                    <option value="0">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn-filter" onclick="applyFilter()">
                <i class="fas fa-search"></i> Apply Filter
            </button>
        </div>

        <!-- Leaderboard Table -->
        <div class="leaderboard-card">
            <div class="leaderboard-header">
                <h2>
                    <i class="fas fa-trophy"></i> 
                    <?php if ($filter_type == 'category' && $category_id > 0): ?>
                        <?php echo htmlspecialchars($selected_category_name); ?> - Leaderboard
                    <?php else: ?>
                        Overall Leaderboard
                    <?php endif; ?>
                </h2>
                <p>Ranked by total score | Top players of the quiz community</p>
            </div>
            
            <table class="leaderboard-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Player</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php $rank = 1; foreach ($users as $user): 
                            $is_current_user = ($user['id'] == $_SESSION['user_id']);
                            $percentage = $user['total_possible'] > 0 ? round(($user['total_score'] / $user['total_possible']) * 100) : 0;
                        ?>
                            <tr class="<?php echo $is_current_user ? 'current-user' : ''; ?>">
                                <td class="rank-cell">
                                    <?php if ($rank == 1): ?>
                                        <span class="rank-1"><i class="fas fa-medal" style="color:gold;"></i></span>
                                    <?php elseif ($rank == 2): ?>
                                        <span class="rank-2"><i class="fas fa-medal" style="color:silver;"></i></span>
                                    <?php elseif ($rank == 3): ?>
                                        <span class="rank-3"><i class="fas fa-medal" style="color:#cd7f32;"></i></span>
                                    <?php else: ?>
                                        <span class="rank-other"><?php echo $rank; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <?php 
                                            $user_img = getUserProfileImage($user['profileimg'], $user['username']);
                                        ?>
                                        <img src="<?php echo htmlspecialchars($user_img); ?>" alt="<?php echo htmlspecialchars($user['username']); ?>" class="user-avatar-small">
                                        <div>
                                            <span class="user-name"><?php echo htmlspecialchars($user['username']); ?></span>
                                            <?php if ($is_current_user): ?>
                                                <span class="current-user-badge">You</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="score-cell"><?php echo round($user['total_score']); ?></td>
                            </tr>
                        <?php $rank++; endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px;">
                                <i class="fas fa-chart-line" style="font-size: 3rem; color: #cbd5e1;"></i>
                                <p style="margin-top: 10px; color: #64748b;">No data available yet. Start playing quizzes to see the leaderboard!</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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

    <script src="script.js"></script>
    <script>
        function updateFilter() {
            const filterType = document.getElementById('filterType').value;
            const categoryGroup = document.getElementById('categoryGroup');
            
            if (filterType === 'category') {
                categoryGroup.style.display = 'block';
            } else {
                categoryGroup.style.display = 'none';
            }
        }
        
        function applyFilter() {
            const filterType = document.getElementById('filterType').value;
            const categoryId = document.getElementById('categoryId').value;
            
            if (filterType === 'category' && categoryId > 0) {
                window.location.href = 'scoreuserlist.php?filter=category&category_id=' + categoryId;
            } else {
                window.location.href = 'scoreuserlist.php?filter=overall';
            }
        }
        
        // Trigger on page load to set correct state
        document.addEventListener('DOMContentLoaded', function() {
            const filterType = document.getElementById('filterType').value;
            const categoryGroup = document.getElementById('categoryGroup');
            if (filterType === 'category') {
                categoryGroup.style.display = 'block';
            } else {
                categoryGroup.style.display = 'none';
            }
        });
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
</body>
</html>