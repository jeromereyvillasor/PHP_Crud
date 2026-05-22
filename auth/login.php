<?php
/**
 * Login Page
 */

require_once __DIR__ . '/../includes/init.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Server-side validation
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $db = getDBConnection();
            
            // Get user by email
            $stmt = $db->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Log login action
                logAudit($user['id'], 'User Login');
                
                // Set success message
                setFlashMessage('Welcome back, ' . $user['name'] . '!', 'success');
                
                // Redirect based on role
                header('Location: /Crud/dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
                // Log failed login attempt
                error_log("Failed login attempt for email: " . $email);
            }
        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitizeOutput($pageTitle); ?> - QuickBasket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/Crud/assets/css/auth.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="text-center mb-4">
                <div class="auth-icon">
                    <span style="font-size: 2.5rem;">🧺</span>
                </div>
                <h2 class="fw-bold">QuickBasket</h2>
                <p class="text-muted">Online Selling Platform for<br><strong>Textile & Home Furnishing</strong><br><small>Brgy. Maligaya, Gloria</small></p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                ⚠️ <?php echo sanitizeOutput($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text">📧</span>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? sanitizeOutput($_POST['email']) : ''; ?>"
                               placeholder="Enter your email" required autofocus>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text">🔒</span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Enter your password" required minlength="6">
                        <button class="btn btn-outline-secondary" type="button" id="toggleBtn" onclick="togglePassword('password', 'toggleBtn')" title="Show Password" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                            Show
                        </button>
                        <div class="invalid-feedback">Please enter your password (minimum 6 characters).</div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    Sign In
                </button>
            </form>
            
            <hr class="my-4">
            
            <div class="text-center">
                <p class="mb-2">Don't have an account?</p>
                <a href="/Crud/auth/register.php" class="btn btn-outline-primary w-100">
                    Create Account
                </a>
            </div>
            
           
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/Crud/assets/js/auth.js"></script>
</body>
</html>
