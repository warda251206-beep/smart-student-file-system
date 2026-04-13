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

$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['error'] = 'Invalid file ID.';
    header('Location: dashboard.php');
    exit;
}

try {
    $pdo = getDB();

    // Get file
    if ($_SESSION['role'] === 'admin') {
        $stmt = $pdo->prepare('SELECT * FROM files WHERE id = ?');
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM files WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $_SESSION['user_id']]);
    }

    $file = $stmt->fetch();

    if (!$file) {
        $_SESSION['error'] = 'File not found or you do not have permission to delete it.';
        header('Location: dashboard.php');
        exit;
    }

    // Remove physical file
    $filePath = __DIR__ . '/uploads/' . $file['stored_name'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    // Remove DB record
    $delStmt = $pdo->prepare('DELETE FROM files WHERE id = ?');
    $delStmt->execute([$id]);

    $_SESSION['success'] = 'File "' . $file['original_name'] . '" has been deleted successfully.';

} catch (PDOException $e) {
    $_SESSION['error'] = 'Database error. Could not delete file.';
}

header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
exit;
