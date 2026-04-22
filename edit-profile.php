<?php
// quiz/edit-profile.php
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
$user_bio = $_SESSION['user_bio'] ?? '';

// Get current profile image
$profile_image_db = $_SESSION['user_profile'] ?? '';

// Function to get profile image path
function getUserProfileImage($image_name, $username) {
    if (!empty($image_name) && !filter_var($image_name, FILTER_VALIDATE_URL) && file_exists('uploads/' . $image_name)) {
        return 'uploads/' . $image_name;
    } elseif (!empty($image_name) && filter_var($image_name, FILTER_VALIDATE_URL)) {
        return $image_name;
    } else {
        return 'https://ui-avatars.com/api/?background=6366f1&color=fff&rounded=true&bold=true&size=200&name=' . urlencode($username);
    }
}

$current_profile_image = getUserProfileImage($profile_image_db, $user_name);

// Create uploads directory if not exists
$upload_dir = __DIR__ . '/uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle image upload function
function uploadProfileImage($file, $upload_dir) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded
    }
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        return false; // Invalid file type
    }
    
    $new_filename = time() . '_' . uniqid() . '.' . $ext;
    $destination = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $new_filename;
    }
    
    return false;
}

// Handle form submission
$error = '';
$success = '';
$delete_image = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Handle delete profile image
    if (isset($_POST['delete_image']) && $_POST['delete_image'] == '1') {
        // Delete old image file if it exists and is not a URL
        if (!empty($profile_image_db) && !filter_var($profile_image_db, FILTER_VALIDATE_URL) && file_exists('uploads/' . $profile_image_db)) {
            unlink('uploads/' . $profile_image_db);
        }
        $profile_image_db = null;
        $delete_image = true;
        $success = 'Profile image removed successfully!';
    }
    
    // Update basic info
    $new_username = trim($_POST['username'] ?? '');
    $new_phonenumber = trim($_POST['phonenumber'] ?? '');
    $new_bio = trim($_POST['bio'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate username and phone
    if (empty($new_username) || empty($new_phonenumber)) {
        $error = 'Username and phone number are required!';
    } elseif (strlen($new_phonenumber) < 10) {
        $error = 'Please enter a valid phone number!';
    } else {
        // Check if phone number already exists for other users
        $stmt = $pdo->prepare("SELECT id FROM quiz_users WHERE phonenumber = ? AND id != ?");
        $stmt->execute([$new_phonenumber, $user_id]);
        if ($stmt->fetch()) {
            $error = 'Phone number already registered by another user!';
        } else {
            // Handle password change if requested
            $password_update = '';
            if (!empty($new_password)) {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM quiz_users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user_data['password'] !== $current_password) {
                    $error = 'Current password is incorrect!';
                } elseif (strlen($new_password) < 4) {
                    $error = 'New password must be at least 4 characters!';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'New passwords do not match!';
                } else {
                    $password_update = ", password = ?";
                }
            }
            
            if (empty($error)) {
                // Handle profile image upload
                if (!$delete_image && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $uploaded_image = uploadProfileImage($_FILES['profile_image'], $upload_dir);
                    
                    if ($uploaded_image === false) {
                        $error = "Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP";
                    } elseif ($uploaded_image !== null) {
                        // Delete old image if exists and is not a URL
                        if (!empty($profile_image_db) && !filter_var($profile_image_db, FILTER_VALIDATE_URL) && file_exists('uploads/' . $profile_image_db)) {
                            unlink('uploads/' . $profile_image_db);
                        }
                        $profile_image_db = $uploaded_image;
                    }
                }
                
                if (empty($error)) {
                    // Update database
                    if (!empty($new_password) && !empty($password_update)) {
                        $sql = "UPDATE quiz_users SET username = ?, phonenumber = ?, bio = ?, profileimg = ?" . $password_update . " WHERE id = ?";
                        $stmt = $pdo->prepare($sql);
                        $params = [$new_username, $new_phonenumber, $new_bio, $profile_image_db, $new_password, $user_id];
                        $stmt->execute($params);
                    } else {
                        $stmt = $pdo->prepare("UPDATE quiz_users SET username = ?, phonenumber = ?, bio = ?, profileimg = ? WHERE id = ?");
                        $stmt->execute([$new_username, $new_phonenumber, $new_bio, $profile_image_db, $user_id]);
                    }
                    
                    // Update session variables
                    $_SESSION['user_name'] = $new_username;
                    $_SESSION['user_phone'] = $new_phonenumber;
                    $_SESSION['user_bio'] = $new_bio;
                    $_SESSION['user_profile'] = $profile_image_db;
                    
                    $success = 'Profile updated successfully!';
                    
                    // Refresh user data
                    $user_name = $new_username;
                    $user_phone = $new_phonenumber;
                    $user_bio = $new_bio;
                    $current_profile_image = getUserProfileImage($profile_image_db, $user_name);
                    
                    // Clear password fields
                    $_POST['current_password'] = '';
                    $_POST['new_password'] = '';
                    $_POST['confirm_password'] = '';
                }
            }
        }
    }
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
    <title>Edit Profile - Quiz App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .edit-profile-body {
            background: #cfe6fd;
            min-height: 100vh;
        }
        .edit-profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 80px;
        }
        .edit-profile-card {
            background: white;
            border-radius: 30px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 25px 20px rgba(0, 0, 0, 0.1), 0px 5px 11px 0px rgb(0 0 0 / 49%);
        }
        .edit-profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .edit-profile-header h1 {
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 1.8rem;
        }
        .edit-profile-header p {
            color: #64748b;
        }
        .image-preview-container {
            text-align: center;
            margin-bottom: 25px;
        }
        .current-avatar-preview {
            position: relative;
            display: inline-block;
        }
        .profile-avatar-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #6366f1;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .delete-image-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #ef4444;
            color: white;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .delete-image-btn:hover {
            background: #dc2626;
            transform: scale(1.05);
        }
        .image-preview {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 16px;
        }
        .image-preview p {
            margin-bottom: 10px;
            color: #64748b;
        }
        .password-section {
            background: #f8fafc;
            border-radius: 20px;
            padding: 20px;
            margin-top: 20px;
        }
        .password-section h3 {
            color: #1e293b;
            margin-bottom: 10px;
        }
        .password-strength {
            margin-top: 10px;
        }
        .strength-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 5px;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        .btn-update {
            flex: 1;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn-update:hover {
            transform: translateY(-2px);
        }
        .btn-cancel-edit {
            flex: 1;
            background: #f1f5f9;
            color: #64748b;
            text-decoration: none;
            text-align: center;
            padding: 14px;
            border-radius: 50px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-cancel-edit:hover {
            background: #e2e8f0;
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
            transition: background 0.2s;
        }
        .profile-link:hover {
            background: #e2e8f0;
        }
        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        .dropdown-header img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            flex: 1;
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: inherit;
        }
        .form-group textarea {
            resize: vertical;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #6366f1;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert.success {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid #10b981;
        }
        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        @media (max-width: 768px) {
            .edit-profile-card {
                padding: 20px;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            .btn-group {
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

/* Text color fix for glass */
.logo h1,
.profile-name {
    color: #ffffff;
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
<body class="edit-profile-body">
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
                    <img src="<?php echo htmlspecialchars($current_profile_image); ?>" alt="Profile" class="profile-avatar">
                    <span class="profile-name"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
                <div class="dropdown-menu" id="profileDropdown">
                    <div class="dropdown-header">
                        <img src="<?php echo htmlspecialchars($current_profile_image); ?>" alt="Profile">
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
                            <span class="stat-label"><i class="fas fa-question-circle" style="color: #3b82f6;"></i> Quizzes</span>
                            <span class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-check-circle" style="color: #10b981;"></i> Correct</span>
                            <span class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label"><i class="fas fa-star" style="color: #fbbf24;"></i> Score</span>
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

    <main class="edit-profile-container">
        <div class="edit-profile-card">
            <div class="edit-profile-header">
                <h1><i class="fas fa-edit"></i> Edit Profile</h1>
                <p>Update your personal information and profile picture</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <!-- Current Avatar Preview -->
            <div class="image-preview-container">
                <div class="current-avatar-preview">
                    <img src="<?php echo htmlspecialchars($current_profile_image); ?>" alt="Profile" class="profile-avatar-large">
                    <?php if ($profile_image_db && !filter_var($profile_image_db, FILTER_VALIDATE_URL)): ?>
                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to remove your profile image?')">
                            <input type="hidden" name="delete_image" value="1">
                            <button type="submit" class="delete-image-btn" title="Remove Profile Image">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <p style="margin-top: 0.5rem; color: #64748b; font-size: 0.8rem;">
                    <i class="fas fa-info-circle"></i> Click the trash icon to remove your profile image
                </p>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data" id="editProfileForm">
                <!-- Basic Information -->
                <div class="form-row">
                    <div class="form-group">
                        <label>👤 Username *</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user_name); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number *</label>
                        <input type="tel" name="phonenumber" value="<?php echo htmlspecialchars($user_phone); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Profile Image (optional)</label>
                    <input type="file" name="profile_image" accept="image/*" id="profileImageInput">
                    <small>Upload a new profile picture (JPG, PNG, GIF, WEBP). Leave empty to keep current.</small>
                </div>
                
                <!-- Preview new image before upload -->
                <div class="image-preview" id="imagePreview" style="display: none;">
                    <p>New Image Preview:</p>
                    <img id="previewImg" src="#" alt="Preview" width="80" height="80" style="border-radius: 50%; object-fit: cover; border: 3px solid #6366f1;">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Bio</label>
                    <textarea name="bio" rows="4" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user_bio); ?></textarea>
                </div>
                
                <!-- Password Change Section -->
                <div class="password-section">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                    <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i> Leave password fields empty if you don't want to change your password
                    </p>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter your current password" autocomplete="off">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> New Password</label>
                            <input type="password" name="new_password" id="new_password" placeholder="Enter new password (min 4 characters)" autocomplete="off">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm new password" autocomplete="off">
                        </div>
                    </div>
                    
                    <div class="password-strength" id="passwordStrength" style="display: none;">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <span id="strengthText" style="font-size: 0.7rem;"></span>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn-update"><i class="fas fa-save"></i> Update Profile</button>
                    <a href="profile.php" class="btn-cancel-edit"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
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

    <script src="script.js"></script>
    <script>
        // Image preview functionality
        const profileImageInput = document.getElementById('profileImageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        
        if (profileImageInput) {
            profileImageInput.addEventListener('change', function(event) {
                const file = event.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                } else {
                    imagePreview.style.display = 'none';
                }
            });
        }
        
        // Password strength checker
        const newPasswordInput = document.getElementById('new_password');
        const passwordStrengthDiv = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                
                if (password.length === 0) {
                    passwordStrengthDiv.style.display = 'none';
                    return;
                }
                
                passwordStrengthDiv.style.display = 'block';
                
                let strength = 0;
                let message = '';
                let color = '';
                
                // Check length
                if (password.length >= 4) strength++;
                if (password.length >= 8) strength++;
                
                // Check for numbers
                if (/\d/.test(password)) strength++;
                
                // Check for uppercase
                if (/[A-Z]/.test(password)) strength++;
                
                // Check for special characters
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                // Determine strength level (0-5)
                if (strength <= 2) {
                    message = 'Weak';
                    color = '#ef4444';
                    strengthFill.style.width = '20%';
                } else if (strength <= 3) {
                    message = 'Fair';
                    color = '#f59e0b';
                    strengthFill.style.width = '40%';
                } else if (strength <= 4) {
                    message = 'Good';
                    color = '#10b981';
                    strengthFill.style.width = '70%';
                } else {
                    message = 'Strong';
                    color = '#059669';
                    strengthFill.style.width = '100%';
                }
                
                strengthFill.style.backgroundColor = color;
                strengthText.textContent = message;
                strengthText.style.color = color;
            });
        }
        
        // Form validation before submit
        const editForm = document.getElementById('editProfileForm');
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                const newPassword = document.querySelector('input[name="new_password"]').value;
                const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
                const currentPassword = document.querySelector('input[name="current_password"]').value;
                
                if (newPassword || confirmPassword || currentPassword) {
                    if (!currentPassword && (newPassword || confirmPassword)) {
                        e.preventDefault();
                        alert('Please enter your current password to change password');
                        return false;
                    }
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('New password and confirm password do not match!');
                        return false;
                    }
                    
                    if (newPassword.length > 0 && newPassword.length < 4) {
                        e.preventDefault();
                        alert('New password must be at least 4 characters long!');
                        return false;
                    }
                }
                
                return true;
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
</body>
</html>