<?php
$pageTitle = 'Register';
require_once 'includes/db.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Server side validation
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'student';

    // Name validation
    if (empty($name)) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($name) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }

    //Email validation
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Password validation
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }

    // Confirm password validation
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Role validation
    if (!in_array($role, ['student', 'admin'])) {
        $role = 'student';
    }

    if (empty($errors)) {
        try {
            $pdo = getDB();
            // Check if email already exists
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                // Hash password and insert user
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, $hashed, $role]);
                $success = 'Registration successful! <a href="login.php" class="alert-link">Login here</a>.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card">
                <div class="card-header text-center py-3">
                    <h4 class="mb-0"><i class="bi bi-person-plus"></i> Create Account</h4>
                </div>
                <div class="card-body p-4">

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?php echo htmlspecialchars($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form id="registerForm" method="POST" action="register.php" novalidate>
                        <div class="mb-3">
                            <label class="form-label" for="name"><i class="bi bi-person"></i> Full Name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                   placeholder="Enter your full name" required minlength="3">
                            <div class="invalid-feedback">Please enter your full name (min 3 characters).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email"><i class="bi bi-envelope"></i> Email Address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="Enter your email" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password"><i class="bi bi-lock"></i> Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Min 8 chars, 1 uppercase, 1 number" required minlength="8">
                            <div class="invalid-feedback">Password must be at least 8 characters with 1 uppercase and 1 number.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="confirm_password"><i class="bi bi-lock-fill"></i> Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   placeholder="Re-enter your password" required>
                            <div class="invalid-feedback">Passwords do not match.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="role"><i class="bi bi-person-badge"></i> Register As</label>
                            <select class="form-select" id="role" name="role">
                                <option value="student" <?php echo (($_POST['role'] ?? '') === 'student' || !isset($_POST['role'])) ? 'selected' : ''; ?>>Student</option>
                                <option value="admin" <?php echo (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-person-check"></i> Register
                        </button>
                    </form>

                    <hr>
                    <p class="text-center mb-0 small">
                        Already have an account? <a href="login.php" style="color:var(--color-primary);">Login here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Client side validation
(function () {
    'use strict';
    const form = document.getElementById('registerForm');
    form.addEventListener('submit', function (e) {
        let valid = true;

        const name = document.getElementById('name');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');

        // Name validation
        if (name.value.trim().length < 3) {
            name.classList.add('is-invalid');
            valid = false;
        } else {
            name.classList.remove('is-invalid');
            name.classList.add('is-valid');
        }

        // Email validation
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            email.classList.add('is-invalid');
            valid = false;
        } else {
            email.classList.remove('is-invalid');
            email.classList.add('is-valid');
        }

        // Password validation
        const passRegex = /^(?=.*[A-Z])(?=.*\d).{8,}$/;
        if (!passRegex.test(password.value)) {
            password.classList.add('is-invalid');
            valid = false;
        } else {
            password.classList.remove('is-invalid');
            password.classList.add('is-valid');
        }

        // Confirm password
        if (confirm.value !== password.value || confirm.value === '') {
            confirm.classList.add('is-invalid');
            valid = false;
        } else {
            confirm.classList.remove('is-invalid');
            confirm.classList.add('is-valid');
        }

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
        }
    });

    // Live confirm password check
    document.getElementById('confirm_password').addEventListener('input', function () {
        const password = document.getElementById('password').value;
        if (this.value !== password) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        }
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
