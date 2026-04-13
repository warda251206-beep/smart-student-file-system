<?php
$pageTitle = 'Admin Dashboard';
require_once 'includes/db.php';
require_once 'includes/header.php';

// Session check for only admins
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$pdo = getDB();

// Pagination settings
$perPage     = 10;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

// Count total submissions
$totalFiles = $pdo->query("SELECT COUNT(*) FROM files")->fetchColumn();
$totalPages = (int)ceil($totalFiles / $perPage);
$currentPage = min($currentPage, max(1, $totalPages)); // clamp
$offset      = ($currentPage - 1) * $perPage;

// Fetch paginated submissions
$stmt = $pdo->prepare(
    'SELECT f.*, u.name AS student_name, u.email AS student_email
     FROM files f
     JOIN users u ON f.user_id = u.id
     ORDER BY f.uploaded_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->execute([$perPage, $offset]);
$files = $stmt->fetchAll();

// Stats
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalSize     = $pdo->query("SELECT COALESCE(SUM(file_size),0) FROM files")->fetchColumn();

function formatBytes($bytes) {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

$successMsg = $_SESSION['success'] ?? '';
$errorMsg   = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Build pagination URL helper
function pageUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return 'admin_dashboard.php?' . http_build_query($params);
}
?>

<div class="container py-4">
    <h2 class="page-heading"><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
    <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong> (Administrator)</p>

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
                <div class="stat-number"><?php echo $totalStudents; ?></div>
                <div class="stat-label"><i class="bi bi-people"></i> Registered Students</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalFiles; ?></div>
                <div class="stat-label"><i class="bi bi-file-earmark-pdf"></i> Total Submissions</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo formatBytes($totalSize); ?></div>
                <div class="stat-label"><i class="bi bi-hdd"></i> Total Storage Used</div>
            </div>
        </div>
    </div>

    <!-- Live Search -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-search"></i> Search
        </div>
        <div class="card-body">
            <input type="text" id="adminSearch" class="form-control"
                   placeholder="Search by file name or student name"
                   autocomplete="off">
            <div id="searchResults" class="mt-2" style="display:none;"></div>
        </div>
    </div>

    <!-- All Submissions Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table"></i> All Student Submissions</span>
            <span class="badge" style="background-color:var(--color-primary); font-size:0.85rem;">
                Page <?php echo $currentPage; ?> of <?php echo max(1, $totalPages); ?>
                &nbsp;&bull;&nbsp; <?php echo $totalFiles; ?> total
            </span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($files)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox" style="font-size:3rem; color:var(--color-secondary);"></i>
                    <p class="mt-3 text-muted">No submissions yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><i class="bi bi-person"></i> Student</th>
                                <th><i class="bi bi-file-earmark"></i> File Name</th>
                                <th><i class="bi bi-hdd"></i> Size</th>
                                <th><i class="bi bi-calendar3"></i> Uploaded At</th>
                                <th><i class="bi bi-gear"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rowStart = $offset + 1;
                            foreach ($files as $i => $file):
                            ?>
                                <tr>
                                    <td><?php echo $rowStart + $i; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($file['student_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($file['student_email']); ?></small>
                                    </td>
                                    <td>
                                        <i class="bi bi-file-earmark-pdf text-danger"></i>
                                        <?php echo htmlspecialchars($file['original_name']); ?>
                                    </td>
                                    <td><?php echo formatBytes($file['file_size']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($file['uploaded_at'])); ?></td>
                                    <td>
                                        <a href="download.php?id=<?php echo $file['id']; ?>"
                                           class="btn btn-sm btn-secondary" title="Download">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <!-- Pagination Controls -->
                <div class="d-flex justify-content-between align-items-center px-3 py-3"
                     style="border-top: 1px solid var(--color-border);">

                    <!-- Rows info -->
                    <small class="text-muted">
                        Showing <strong><?php echo $rowStart; ?></strong>
                        &ndash;
                        <strong><?php echo min($offset + $perPage, $totalFiles); ?></strong>
                        of <strong><?php echo $totalFiles; ?></strong> submissions
                    </small>

                    <!-- Page buttons -->
                    <nav>
                        <ul class="pagination pagination-sm mb-0">

                            <!-- First -->
                            <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo pageUrl(1); ?>" title="First page">
                                    <i class="bi bi-chevron-double-left"></i>
                                </a>
                            </li>
                            <!-- Previous -->
                            <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo pageUrl($currentPage - 1); ?>" title="Previous page">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>

                            <?php
                            // Show up to 5 page numbers centered around current page
                            $window = 2;
                            $start  = max(1, $currentPage - $window);
                            $end    = min($totalPages, $currentPage + $window);

                            if ($start > 1): ?>
                                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                            <?php endif;

                            for ($p = $start; $p <= $end; $p++): ?>
                                <li class="page-item <?php echo $p === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo pageUrl($p); ?>"
                                       style="<?php echo $p === $currentPage
                                           ? 'background-color:var(--color-primary);border-color:var(--color-primary);'
                                           : ''; ?>">
                                        <?php echo $p; ?>
                                    </a>
                                </li>
                            <?php endfor;

                            if ($end < $totalPages): ?>
                                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                            <?php endif; ?>

                            <!-- Next -->
                            <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo pageUrl($currentPage + 1); ?>" title="Next page">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                            <!-- Last -->
                            <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo pageUrl($totalPages); ?>" title="Last page">
                                    <i class="bi bi-chevron-double-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>

                    <!-- Per-page jump -->
                    <form method="GET" action="admin_dashboard.php" class="d-flex align-items-center gap-2">
                        <label class="text-muted small mb-0" for="jumpPage">Go to:</label>
                        <input type="number" id="jumpPage" name="page" class="form-control form-control-sm"
                               min="1" max="<?php echo $totalPages; ?>"
                               value="<?php echo $currentPage; ?>"
                               style="width:65px;">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Go</button>
                    </form>
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// AJAX live Search for admin dashboard
let searchTimer = null;

document.getElementById('adminSearch').addEventListener('input', function () {
    const keyword = this.value.trim();
    const resultsDiv = document.getElementById('searchResults');

    clearTimeout(searchTimer);

    if (keyword.length === 0) {
        resultsDiv.style.display = 'none';
        resultsDiv.innerHTML = '';
        return;
    }

    searchTimer = setTimeout(function () {
        fetch('search.php?q=' + encodeURIComponent(keyword) + '&admin=1')
            .then(function (response) {
                if (!response.ok) throw new Error('Network error');
                return response.json();
            })
            .then(function (data) {
                resultsDiv.style.display = 'block';
                if (data.length === 0) {
                    resultsDiv.innerHTML =
                        '<div class="search-item text-muted">' +
                        '<i class="bi bi-search"></i> No results found for "<strong>' +
                        escapeHtml(keyword) + '</strong>"</div>';
                } else {
                    let html = '';
                    data.forEach(function (item) {
                        html += '<div class="search-item d-flex align-items-center justify-content-between">';
                        html += '<span>';
                        html += '<i class="bi bi-file-earmark-pdf text-danger"></i> ';
                        html += '<strong>' + escapeHtml(item.original_name) + '</strong>';
                        html += ' &mdash; <span class="text-muted small">by ' + escapeHtml(item.student_name) + '</span>';
                        html += ' <span class="badge badge-role-student ms-1">' + escapeHtml(item.file_size_fmt) + '</span>';
                        html += '</span>';
                        html += '<a href="download.php?id=' + item.id +
                                '" class="btn btn-sm btn-secondary ms-2">' +
                                '<i class="bi bi-download"></i> Download</a>';
                        html += '</div>';
                    });
                    resultsDiv.innerHTML = html;
                }
            })
            .catch(function () {
                resultsDiv.style.display = 'block';
                resultsDiv.innerHTML =
                    '<div class="search-item text-danger">Search failed. Please try again.</div>';
            });
    }, 300);
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}
</script>

<?php require_once 'includes/footer.php'; ?>
