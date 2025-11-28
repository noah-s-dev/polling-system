<?php
require_once '../includes/bootstrap.php';

$admin = new Admin();

// Redirect if already logged in
if ($admin->isLoggedIn()) {
    redirect(url('admin/'));
}

$error = '';

// Handle login form submission
if (isPost()) {
    $username = sanitizeInput(getPost('username'));
    $password = getPost('password');
    $csrfToken = getPost('csrf_token');
    
    // Verify CSRF token
    if (!$admin->verifyCSRFToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $result = $admin->login($username, $password);
        
        if ($result['success']) {
            // Set session variables
            $_SESSION['admin_id'] = $result['admin_id'] ?? 1;
            $_SESSION['admin_username'] = $username;
            
            // Redirect to intended page or dashboard immediately
            $redirectUrl = getGet('redirect', url('admin/'));
            redirect($redirectUrl);
        } else {
            $error = $result['message'];
        }
    }
}

// Generate CSRF token
$csrfToken = $admin->generateCSRFToken();

includeAdminHeader('Login');
?>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <h2><i class="bi bi-shield-lock"></i> Admin Login</h2>
            <p class="subtitle">Access the polling system administration panel</p>
        </div>
        
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            

            
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="bi bi-person"></i> Username
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="username" 
                           name="username" 
                           value="<?php echo htmlspecialchars(getPost('username', '')); ?>"
                           placeholder="Enter your username"
                           required 
                           autofocus>
                    <div class="invalid-feedback">
                        Please enter your username.
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="bi bi-lock"></i> Password
                    </label>
                    <input type="password" 
                           class="form-control" 
                           id="password" 
                           name="password" 
                           placeholder="Enter your password"
                           required>
                    <div class="invalid-feedback">
                        Please enter your password.
                    </div>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                </div>
            </form>
            
            <hr class="my-4">            
            
            <div class="text-center mt-3">
                <a href="<?php echo url('public/'); ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Public Site
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Additional login page styles */
.login-container {
    background-image: 
        radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
}

.login-card {
    animation: slideInUp 0.6s ease-out;
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.btn-primary {
    background: linear-gradient(135deg, #007bff, #0056b3);
    border: none;
    font-weight: 600;
    padding: 0.75rem;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.3);
}

.alert {
    border: none;
    border-radius: 0.5rem;
    font-weight: 500;
}

.text-muted {
    opacity: 0.7;
}
</style>

<?php includeAdminFooter(); ?>

