<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : ''; ?>Smart Student File System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --color-bg:       #f5ede3;
            --color-bg-card:  #fdf6ef;
            --color-primary:  #8b6f47;
            --color-secondary:#c4a882;
            --color-accent:   #d4b896;
            --color-text:     #4a3728;
            --color-border:   #e0cbb5;
            --color-muted:    #9e856a;
        }

        body {
            background-color: var(--color-bg);
            color: var(--color-text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navbar */
        .navbar {
            background-color: var(--color-primary) !important;
            box-shadow: 0 2px 8px rgba(139,111,71,0.25);
        }
        .navbar-brand, .navbar-brand:hover {
            color: #fff !important;
            font-weight: 700;
            font-size: 1.3rem;
        }
        .navbar .nav-link {
            color: rgba(255,255,255,0.88) !important;
            font-weight: 500;
        }
        .navbar .nav-link:hover, .navbar .nav-link.active {
            color: #fff !important;
        }
        .navbar .nav-link i {
            margin-right: 4px;
        }

        /* Cards */
        .card {
            background-color: var(--color-bg-card);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(139,111,71,0.08);
        }
        .card-header {
            background-color: var(--color-accent);
            border-bottom: 1px solid var(--color-border);
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
            color: var(--color-text);
        }

        /* Buttons */
        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: #fff;
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: #7a5e38;
            border-color: #7a5e38;
            color: #fff;
        }
        .btn-outline-primary {
            color: var(--color-primary);
            border-color: var(--color-primary);
        }
        .btn-outline-primary:hover {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: #fff;
        }
        .btn-secondary {
            background-color: var(--color-secondary);
            border-color: var(--color-secondary);
            color: var(--color-text);
        }
        .btn-secondary:hover {
            background-color: #b09370;
            border-color: #b09370;
            color: #fff;
        }

        /* Form controls */
        .form-control:focus, .form-select:focus {
            border-color: var(--color-secondary);
            box-shadow: 0 0 0 0.2rem rgba(196,168,130,0.35);
        }
        .form-control, .form-select {
            border: 1px solid var(--color-border);
            background-color: #fffaf5;
        }
        .form-label {
            font-weight: 500;
            color: var(--color-text);
        }

        /* Tables */
        .table {
            color: var(--color-text);
        }
        .table thead th {
            background-color: var(--color-accent);
            color: var(--color-text);
            border-color: var(--color-border);
            font-weight: 600;
        }
        .table td, .table th {
            border-color: var(--color-border);
        }
        .table-hover tbody tr:hover {
            background-color: #f7ede0;
        }
        .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: rgba(212,184,150,0.12);
        }

        /* Alerts */
        .alert-success {
            background-color: #d4ecd4;
            border-color: #a8d5a8;
            color: #2d5a2d;
        }
        .alert-danger {
            background-color: #f5d8d8;
            border-color: #e8b0b0;
            color: #7a2828;
        }
        .alert-warning {
            background-color: #fdf0d4;
            border-color: #f0d48a;
            color: #7a5a00;
        }
        .alert-info {
            background-color: #d8edf5;
            border-color: #a8cfe8;
            color: #1a4a5e;
        }

        /* Badge */
        .badge-role-admin {
            background-color: var(--color-primary);
            color: #fff;
        }
        .badge-role-student {
            background-color: var(--color-secondary);
            color: var(--color-text);
        }

        /* Page headings */
        .page-heading {
            color: var(--color-primary);
            font-weight: 700;
            border-bottom: 2px solid var(--color-accent);
            padding-bottom: 8px;
            margin-bottom: 24px;
        }

        /* Hero section */
        .hero-section {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            color: #fff;
            padding: 60px 0;
            border-radius: 0 0 20px 20px;
        }

        /* Stat card */
        .stat-card {
            background: linear-gradient(135deg, var(--color-bg-card), var(--color-accent));
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--color-primary);
        }
        .stat-card .stat-label {
            color: var(--color-muted);
            font-size: 0.9rem;
        }

        /* Live search results */
        #searchResults {
            background-color: var(--color-bg-card);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            margin-top: 8px;
        }
        #searchResults .search-item {
            padding: 10px 15px;
            border-bottom: 1px solid var(--color-border);
            transition: background 0.15s;
        }
        #searchResults .search-item:last-child {
            border-bottom: none;
        }
        #searchResults .search-item:hover {
            background-color: #f7ede0;
        }

        /* Footer */
        footer {
            background-color: var(--color-primary);
            color: rgba(255,255,255,0.85);
            padding: 20px 0;
            margin-top: auto;
        }
        footer a {
            color: rgba(255,255,255,0.75);
            text-decoration: none;
        }
        footer a:hover {
            color: #fff;
        }

        /* Spinner */
        .spinner-border-sm {
            color: var(--color-primary);
        }

        /* Responsive */
        @media (max-width: 576px) {
            .hero-section { padding: 40px 0; }
            .page-heading { font-size: 1.4rem; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <i></i> SmartSubmit
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2"></i> Admin Dashboard
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="bi bi-house"></i> My Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="upload.php">
                                <i class="bi bi-cloud-upload"></i> Upload File
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="search.php">
                                <i class="bi bi-search"></i> Search
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <span class="nav-link text-warning">
                            <i class="bi bi-person-circle"></i>
                            <?php echo htmlspecialchars($_SESSION['name']); ?>
                            <span class="badge ms-1 <?php echo $_SESSION['role'] === 'admin' ? 'badge-role-admin' : 'badge-role-student'; ?>">
                                <?php echo ucfirst($_SESSION['role']); ?>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><i class="bi bi-person-plus"></i> Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
