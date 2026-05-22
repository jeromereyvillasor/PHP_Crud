<?php
/**
 * Registration Page
 */

require_once __DIR__ . '/../includes/init.php';

// Redirect if already logged in
redirectIfLoggedIn();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'guest'; // Default role for new registrations
    
    // Server-side validation
    if (empty($name)) {
        $errors[] = 'Name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Name must be between 2 and 100 characters.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $errors[] = 'This email is already registered.';
            }
        } catch (PDOException $e) {
            error_log("Registration Check Error: " . $e->getMessage());
            $errors[] = 'An error occurred. Please try again later.';
        }
    }
    
    // Insert new user
    if (empty($errors)) {
        try {
            $db = getDBConnection();
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $hashed_password, $role]);
            
            $user_id = $db->lastInsertId();
            
            // Log registration
            logAudit($user_id, 'User Registration');
            
            $success = true;
            setFlashMessage('Registration successful! Please login with your credentials.', 'success');
            
            // Redirect to login page after short delay
            header('Refresh: 2; URL=/Crud/auth/login.php');
        } catch (PDOException $e) {
            error_log("Registration Error: " . $e->getMessage());
            $errors[] = 'An error occurred while creating your account.';
        }
    }
}

$pageTitle = 'Register';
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
            <?php if ($success): ?>
            <div class="text-center">
                <div class="auth-icon text-success" style="font-size: 3rem; font-weight: bold;">
                    ✓
                </div>
                <h2 class="fw-bold text-success">Registration Successful!</h2>
                <p class="text-muted">Your account has been created.</p>
                <p class="text-muted">Redirecting to login page...</p>
                <a href="/Crud/auth/login.php" class="btn btn-primary mt-3">
                    Go to Login
                </a>
            </div>
            <?php else: ?>
            <div class="text-center mb-4">
                <div class="auth-icon" style="font-size: 3rem; font-weight: bold; color: #8B4513;">
                    QB
                </div>
                <h2 class="fw-bold">Join QuickBasket</h2>
                <p class="text-muted">Start selling Textile & Home Furnishing<br><small>Brgy. Maligaya, Gloria</small></p>
            </div>
            
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error:</strong>
                <ul class="mb-0 ps-3 mt-2">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo sanitizeOutput($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text" style="font-weight: bold;">@</span>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? sanitizeOutput($_POST['name']) : ''; ?>"
                               placeholder="Enter your full name" required minlength="2" maxlength="100">
                        <div class="invalid-feedback">Please enter your name (2-100 characters).</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text">@</span>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? sanitizeOutput($_POST['email']) : ''; ?>"
                               placeholder="Enter your email" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text" style="font-weight: bold;">*</span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Create a password" required minlength="6">
                        <button class="btn btn-outline-secondary" type="button" id="toggleBtn1" onclick="togglePassword('password', 'toggleBtn1')" title="Show Password" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                            Show
                        </button>
                        <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text" style="font-weight: bold;">*</span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Confirm your password" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleBtn2" onclick="togglePassword('confirm_password', 'toggleBtn2')" title="Show Password" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                            Show
                        </button>
                        <div class="invalid-feedback">Please confirm your password.</div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                    Create Account
                </button>
            </form>
            
            <hr class="my-4">
            
            <div class="text-center">
                <p class="mb-2">Already have an account?</p>
                <a href="/Crud/auth/login.php" class="btn btn-outline-primary w-100">
                    Sign In
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/Crud/assets/js/auth.js"></script>
</body>
</html>
