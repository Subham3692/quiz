<?php
// quiz/register.php
session_start();
require_once 'admin/database.php';

if (isset($_SESSION['user_logged']) && $_SESSION['user_logged'] === true) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $phonenumber = trim($_POST['phonenumber'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($username) || empty($phonenumber) || empty($password)) {
        $error = 'Please fill all required fields!';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match!';
    } elseif (strlen($phonenumber) < 10) {
        $error = 'Please enter a valid phone number!';
    } else {
        // Check if phone number already exists
        $stmt = $pdo->prepare("SELECT id FROM quiz_users WHERE phonenumber = ?");
        $stmt->execute([$phonenumber]);
        
        if ($stmt->fetch()) {
            $error = 'Phone number already registered!';
        } else {
            // Insert new user (without hashing)
            // profileimg is set to NULL (will show default avatar)
            // bio is set to empty string
            $stmt = $pdo->prepare("INSERT INTO quiz_users (username, phonenumber, password, profileimg, bio) VALUES (?, ?, ?, NULL, '')");
            if ($stmt->execute([$username, $phonenumber, $password])) {
                $success = 'Registration successful! Redirecting to login page...';
                
                // Clear form data
                $_POST = array();
                
                // JavaScript redirect after 2 seconds
                echo '<script>
                    setTimeout(function() {
                        window.location.href = "login.php";
                    }, 2000);
                </script>';
            } else {
                $error = 'Registration failed. Please try again!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Register - Quiz App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .user-auth-body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .auth-container {
            width: 100%;
            max-width: 450px;
            margin: 0 auto;
        }
        .auth-card {
            background: white;
            border-radius: 24px;
            padding: 40px 35px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
        }
        .auth-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .auth-logo h1 {
            font-size: 2rem;
            color: #6366f1;
            margin-bottom: 8px;
        }
        .auth-logo h1 i {
            margin-right: 10px;
        }
        .auth-logo p {
            color: #64748b;
            font-size: 0.9rem;
        }
        .input-group {
            margin-bottom: 20px;
        }
        .input-group label {
            display: block;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        .input-group label i {
            margin-right: 8px;
            color: #6366f1;
        }
        .input-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .input-group input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }
        .btn-auth {
            width: 100%;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 10px;
        }
        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99,102,241,0.3);
        }
        .auth-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        .auth-footer a {
            color: #6366f1;
            text-decoration: none;
            font-weight: 600;
        }
        .auth-footer a:hover {
            text-decoration: underline;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        .alert i {
            font-size: 1.1rem;
        }
        @media (max-width: 768px) {
            .auth-card {
                padding: 30px 20px;
            }
            .auth-logo h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body class="user-auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <h1><i class="fas fa-clipboard-list"></i> Quiz App</h1>
                <p>Create your account to start quizzing</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="input-group">
                    <label><i class="fas fa-user"></i> Username *</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" placeholder="Enter your username" required autocomplete="off">
                </div>
                
                <div class="input-group">
                    <label><i class="fas fa-phone"></i> Phone Number *</label>
                    <input type="tel" name="phonenumber" value="<?php echo htmlspecialchars($_POST['phonenumber'] ?? ''); ?>" placeholder="Enter your 10-digit phone number" required autocomplete="off">
                </div>
                
                <div class="input-group">
                    <label><i class="fas fa-lock"></i> Password *</label>
                    <input type="password" name="password" placeholder="Enter your password (min 4 characters)" required autocomplete="off">
                </div>
                
                <div class="input-group">
                    <label><i class="fas fa-lock"></i> Confirm Password *</label>
                    <input type="password" name="confirm_password" placeholder="Confirm your password" required autocomplete="off">
                </div>
                
                <button type="submit" class="btn-auth">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<script>
// Password match validation before submit
const registerForm = document.querySelector('.auth-form');
if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
        const password = document.querySelector('input[name="password"]').value;
        const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }
        
        if (password.length < 4) {
            e.preventDefault();
            alert('Password must be at least 4 characters long!');
            return false;
        }
        
        const phone = document.querySelector('input[name="phonenumber"]').value;
        const phoneRegex = /^[0-9]{10}$/;
        if (!phoneRegex.test(phone)) {
            e.preventDefault();
            alert('Please enter a valid 10-digit phone number!');
            return false;
        }
        
        const username = document.querySelector('input[name="username"]').value;
        if (username.length < 3) {
            e.preventDefault();
            alert('Username must be at least 3 characters long!');
            return false;
        }
        
        return true;
    });
}

// Clear success message after redirect
<?php if ($success): ?>
    // Auto redirect is handled by PHP echo script
<?php endif; ?>
</script>
</body>
</html>