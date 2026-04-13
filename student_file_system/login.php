<?php
$pageTitle = 'Login';
require_once 'includes/db.php';

$error = '';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Server side validation
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];

                if ($user['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = 'Invalid email or password. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card">
                <div class="card-header text-center py-3">
                    <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Login</h4>
                </div>
                <div class="card-body p-4">

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form id="loginForm" method="POST" action="login.php" novalidate>
                        <div class="mb-3">
                            <label class="form-label" for="email"><i class="bi bi-envelope"></i> Email Address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="Enter your email" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="password"><i class="bi bi-lock"></i> Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Enter your password" required>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>

                    <hr>
                    <p class="text-center mb-0 small">
                        Don't have an account? <a href="register.php" style="color:var(--color-primary);">Register here</a>
                    </p>
                    <p class="text-center mb-0 small mt-2">
                        <a href="index.html" style="color:var(--color-muted);">
                            <i class="bi bi-house"></i> Back to Home
                        </a>
                    </p>
                </div>
            </div>

            <div class="card mt-3 p-3" style="font-size:0.85rem; border-left: 4px solid var(--color-secondary);">
                <strong><i class="bi bi-info-circle"></i> Demo Admin Account</strong><br>
                Email: admin@student.com<br>
                Password: Admin@1234
            </div>
        </div>
    </div>
</div>

<script>
// Client side login validation
(function () {
    'use strict';
    const form = document.getElementById('loginForm');
    form.addEventListener('submit', function (e) {
        let valid = true;
        const email = document.getElementById('email');
        const password = document.getElementById('password');

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            email.classList.add('is-invalid');
            valid = false;
        } else {
            email.classList.remove('is-invalid');
            email.classList.add('is-valid');
        }

        if (password.value.trim() === '') {
            password.classList.add('is-invalid');
            valid = false;
        } else {
            password.classList.remove('is-invalid');
            password.classList.add('is-valid');
        }

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
        }
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
