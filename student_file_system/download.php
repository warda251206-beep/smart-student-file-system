<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die('Invalid file ID.');
}

try {
    $pdo = getDB();

    // Admin can download any file and students can only download their own
    if ($_SESSION['role'] === 'admin') {
        $stmt = $pdo->prepare('SELECT * FROM files WHERE id = ?');
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM files WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $_SESSION['user_id']]);
    }

    $file = $stmt->fetch();

    if (!$file) {
        die('File not found or access denied.');
    }

    $filePath = __DIR__ . '/uploads/' . $file['stored_name'];

    if (!file_exists($filePath)) {
        die('File not found on server.');
    }

    // Serve the file
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . addslashes($file['original_name']) . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: no-cache, must-revalidate');
    readfile($filePath);
    exit;

} catch (PDOException $e) {
    die('Database error.');
}
