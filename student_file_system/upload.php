<?php
$pageTitle = 'Upload File';
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$errors  = [];
$success = '';

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_SIZE', 2 * 1024 * 1024); 
define('ALLOWED_TYPE', 'application/pdf');
define('ALLOWED_EXT', 'pdf');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Server side validation

    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select a file to upload.';
    } else {
        $file = $_FILES['file'];

        // Check upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error (code: ' . $file['error'] . '). Please try again.';
        }

        // Check file size
        if ($file['size'] > MAX_SIZE) {
            $errors[] = 'File is too large. Maximum allowed size is 2MB.';
        }

        // Check file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== ALLOWED_EXT) {
            $errors[] = 'Only PDF files are allowed.';
        }

        // Check MIME type using finfo (server side)
        if (empty($errors)) {
            $finfo    = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            if ($mimeType !== ALLOWED_TYPE) {
                $errors[] = 'Invalid file type. Only PDF files are accepted.';
            }
        }

        if (empty($errors)) {
            // Generate unique stored filename
            $originalName = basename($file['name']);
            $storedName   = uniqid('file_', true) . '.pdf';
            $filePath     = UPLOAD_DIR . $storedName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                try {
                    $pdo  = getDB();
                    $stmt = $pdo->prepare(
                        'INSERT INTO files (user_id, original_name, stored_name, file_path, file_size)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $originalName,
                        $storedName,
                        'uploads/' . $storedName,
                        $file['size']
                    ]);
                    $_SESSION['success'] = 'File "' . $originalName . '" uploaded successfully!';
                    header('Location: dashboard.php');
                    exit;
                } catch (PDOException $e) {
                    // Clean up file if DB fails
                    if (file_exists($filePath)) unlink($filePath);
                    $errors[] = 'Database error. Please try again.';
                }
            } else {
                $errors[] = 'Failed to save file. Please check server permissions.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <h2 class="page-heading"><i class="bi bi-cloud-upload"></i> Upload Assignment</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle"></i> Upload Failed</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <i class="bi bi-file-earmark-arrow-up"></i> Submit Your Assignment File
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info mb-4">
                        <i class="bi bi-info-circle"></i>
                        <strong>Requirements:</strong> PDF format only &bull; Maximum size: 2MB
                    </div>

                    <form id="uploadForm" method="POST" action="upload.php" enctype="multipart/form-data" novalidate>
                        <div class="mb-4">
                            <label class="form-label" for="file">
                                <i class="bi bi-file-earmark-pdf text-danger"></i> Select PDF File
                            </label>
                            <input type="file" class="form-control" id="file" name="file"
                                   accept=".pdf,application/pdf" required>
                            <div class="invalid-feedback">Please select a valid PDF file.</div>
                            <div class="form-text">
                                Accepted format: <strong>PDF only</strong> &bull; Max size: <strong>2MB</strong>
                            </div>
                        </div>

                        <!-- File preview info (client side) -->
                        <div id="filePreview" class="mb-3" style="display:none;">
                            <div class="card p-3" style="background:var(--color-accent);">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-file-earmark-pdf text-danger me-2" style="font-size:1.5rem;"></i>
                                    <div>
                                        <div id="previewName" class="fw-bold"></div>
                                        <div id="previewSize" class="text-muted small"></div>
                                    </div>
                                </div>
                                <div id="sizeWarning" class="alert alert-warning mt-2 mb-0 py-2 small" style="display:none;">
                                    <i class="bi bi-exclamation-triangle"></i> File exceeds 2MB limit!
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn">
                            <i class="bi bi-cloud-upload"></i> Upload File
                        </button>
                    </form>
                </div>
            </div>

            <div class="mt-3 text-center">
                <a href="dashboard.php" class="text-muted small">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Client side file validation
const fileInput  = document.getElementById('file');
const filePreview = document.getElementById('filePreview');
const previewName = document.getElementById('previewName');
const previewSize = document.getElementById('previewSize');
const sizeWarning = document.getElementById('sizeWarning');
const submitBtn   = document.getElementById('submitBtn');
const MAX_SIZE    = 2 * 1024 * 1024;

fileInput.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) {
        filePreview.style.display = 'none';
        return;
    }

    previewName.textContent = file.name;
    previewSize.textContent = formatBytes(file.size);
    filePreview.style.display = 'block';

    let valid = true;

    // Check extension
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext !== 'pdf') {
        this.classList.add('is-invalid');
        this.nextElementSibling.textContent = 'Only PDF files are allowed.';
        valid = false;
    } else {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    }

    // Check size
    if (file.size > MAX_SIZE) {
        sizeWarning.style.display = 'block';
        valid = false;
    } else {
        sizeWarning.style.display = 'none';
    }

    submitBtn.disabled = !valid;
});

document.getElementById('uploadForm').addEventListener('submit', function (e) {
    const file = fileInput.files[0];
    if (!file) {
        fileInput.classList.add('is-invalid');
        fileInput.nextElementSibling.textContent = 'Please select a PDF file.';
        e.preventDefault();
        return;
    }
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext !== 'pdf' || file.size > MAX_SIZE) {
        e.preventDefault();
    }
});

function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1048576).toFixed(2) + ' MB';
}
</script>

<?php require_once 'includes/footer.php'; ?>
