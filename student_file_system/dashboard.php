<?php
$pageTitle = 'My Dashboard';
require_once 'includes/db.php';
require_once 'includes/header.php';

// Session check for only students
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$pdo = getDB();

// Get users files
$stmt = $pdo->prepare('SELECT * FROM files WHERE user_id = ? ORDER BY uploaded_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$files = $stmt->fetchAll();

// Total count
$totalStmt = $pdo->prepare('SELECT COUNT(*) FROM files WHERE user_id = ?');
$totalStmt->execute([$_SESSION['user_id']]);
$totalFiles = $totalStmt->fetchColumn();

// Total size
$sizeStmt = $pdo->prepare('SELECT COALESCE(SUM(file_size),0) FROM files WHERE user_id = ?');
$sizeStmt->execute([$_SESSION['user_id']]);
$totalSize = $sizeStmt->fetchColumn();

function formatBytes($bytes) {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

$successMsg = $_SESSION['success'] ?? '';
$errorMsg   = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<div class="container py-4">
    <h2 class="page-heading"><i class="bi bi-house"></i> My Dashboard</h2>
    <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>!</p>

    <?php if ($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($errorMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Stats row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalFiles; ?></div>
                <div class="stat-label"><i class="bi bi-file-earmark-pdf"></i> Total Files Submitted</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo formatBytes($totalSize); ?></div>
                <div class="stat-label"><i class="bi bi-hdd"></i> Total Storage Used</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $files ? date('d/m/Y', strtotime($files[0]['uploaded_at'])) : 'N/A'; ?></div>
                <div class="stat-label"><i class="bi bi-calendar3"></i> Last Upload Date</div>
            </div>
        </div>
    </div>

    <!-- Quick actions -->
    <div class="mb-4 d-flex flex-wrap gap-2">
        <a href="upload.php" class="btn btn-primary">
            <i class="bi bi-cloud-upload"></i> Upload New File
        </a>
        <a href="search.php" class="btn btn-outline-primary">
            <i class="bi bi-search"></i> Search Files
        </a>
    </div>

    <!-- Files table -->
    <div class="card">
        <div class="card-header">
            <i class="bi bi-file-earmark-pdf"></i> My Submitted Files
        </div>
        <div class="card-body p-0">
            <?php if (empty($files)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-cloud-upload" style="font-size:3rem; color:var(--color-secondary);"></i>
                    <p class="mt-3 text-muted">You haven't uploaded any files yet.</p>
                    <a href="upload.php" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Upload Your First File
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><i class="bi bi-file-earmark"></i> File Name</th>
                                <th><i class="bi bi-hdd"></i> Size</th>
                                <th><i class="bi bi-calendar3"></i> Uploaded At</th>
                                <th><i class="bi bi-gear"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $i => $file): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td>
                                        <i class="bi bi-file-earmark-pdf text-danger"></i>
                                        <?php echo htmlspecialchars($file['original_name']); ?>
                                    </td>
                                    <td><?php echo formatBytes($file['file_size']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($file['uploaded_at'])); ?></td>
                                    <td>
                                        <a href="download.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-secondary me-1" title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal"
                                                data-file-id="<?php echo $file['id']; ?>"
                                                data-file-name="<?php echo htmlspecialchars($file['original_name']); ?>"
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Confirmation -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid var(--color-border);">
            <div class="modal-header" style="background-color:var(--color-accent); border-bottom:1px solid var(--color-border);">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteFileName"></strong>?</p>
                <p class="text-muted small">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Delete
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Populate delete modal
const deleteModal = document.getElementById('deleteModal');
deleteModal.addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    const fileId   = btn.getAttribute('data-file-id');
    const fileName = btn.getAttribute('data-file-name');
    document.getElementById('deleteFileName').textContent = fileName;
    document.getElementById('confirmDeleteBtn').href = 'delete.php?id=' + fileId;
});
</script>

<?php require_once 'includes/footer.php'; ?>
