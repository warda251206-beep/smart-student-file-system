<?php
require_once 'includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged in users can search
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$isAdmin  = ($_SESSION['role'] === 'admin');
$isAjax   = isset($_GET['q']);

// AJAX
if ($isAjax) {
    header('Content-Type: application/json');
    $keyword = trim($_GET['q'] ?? '');

    if (strlen($keyword) === 0) {
        echo json_encode([]);
        exit;
    }

    $search = '%' . $keyword . '%';
    $pdo    = getDB();

    try {
        if ($isAdmin) {
            // Admi can search all files
            $stmt = $pdo->prepare(
                'SELECT f.id, f.original_name, f.file_size, f.uploaded_at,
                        u.name AS student_name
                 FROM files f
                 JOIN users u ON f.user_id = u.id
                 WHERE f.original_name LIKE ? OR u.name LIKE ?
                 ORDER BY f.uploaded_at DESC
                 LIMIT 20'
            );
            $stmt->execute([$search, $search]);
        } else {
            // Student can search own files only
            $stmt = $pdo->prepare(
                'SELECT id, original_name, file_size, uploaded_at
                 FROM files
                 WHERE user_id = ? AND original_name LIKE ?
                 ORDER BY uploaded_at DESC
                 LIMIT 20'
            );
            $stmt->execute([$_SESSION['user_id'], $search]);
        }

        $results = $stmt->fetchAll();

        // Format file sizes
        foreach ($results as &$row) {
            $bytes = $row['file_size'];
            if ($bytes < 1024)        $row['file_size_fmt'] = $bytes . ' B';
            elseif ($bytes < 1048576) $row['file_size_fmt'] = round($bytes / 1024, 1) . ' KB';
            else                      $row['file_size_fmt'] = round($bytes / 1048576, 2) . ' MB';
        }
        unset($row);

        echo json_encode($results);
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error']);
    }
    exit;
}

// Regular page view (student search page)
if ($isAdmin) {
    header('Location: admin_dashboard.php');
    exit;
}

$pageTitle = 'Search Files';
require_once 'includes/header.php';
?>

<div class="container py-4">
    <h2 class="page-heading"><i class="bi bi-search"></i> Search My Files</h2>
    <p>Search through your submitted assignment files in real time.</p>

    <div class="card mb-3">
        <div class="card-header">
            <i class="bi bi-search"></i> Live Search
        </div>
        <div class="card-body">
            <input type="text" id="searchInput" class="form-control form-control-lg"
                   placeholder="Type a file name to search..."
                   autocomplete="off">
            <div class="mt-2 d-flex align-items-center" id="searchStatus" style="display:none !important;">
                <div class="spinner-border spinner-border-sm me-2" id="searchSpinner" style="display:none;"></div>
                <small class="text-muted" id="searchStatusText"></small>
            </div>
        </div>
    </div>

    <!-- Results container -->
    <div id="searchResults"></div>

    <!-- Show all files -->
    <div id="allFiles">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-file-earmark-pdf"></i> All My Files
            </div>
            <div class="card-body p-0">
                <?php
                $pdo  = getDB();
                $stmt = $pdo->prepare('SELECT * FROM files WHERE user_id = ? ORDER BY uploaded_at DESC');
                $stmt->execute([$_SESSION['user_id']]);
                $files = $stmt->fetchAll();

                function formatBytes($bytes) {
                    if ($bytes < 1024) return $bytes . ' B';
                    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
                    return round($bytes / 1048576, 2) . ' MB';
                }

                if (empty($files)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-folder-x" style="font-size:3rem; color:var(--color-secondary);"></i>
                        <p class="mt-3 text-muted">No files found. <a href="upload.php">Upload one!</a></p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>File Name</th>
                                    <th>Size</th>
                                    <th>Uploaded At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($files as $i => $file): ?>
                                    <tr>
                                        <td><?php echo $i + 1; ?></td>
                                        <td><i class="bi bi-file-earmark-pdf text-danger"></i> <?php echo htmlspecialchars($file['original_name']); ?></td>
                                        <td><?php echo formatBytes($file['file_size']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($file['uploaded_at'])); ?></td>
                                        <td>
                                            <a href="download.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-secondary">
                                                <i class="bi bi-download"></i>
                                            </a>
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
</div>

<script>
let searchTimer = null;

const searchInput   = document.getElementById('searchInput');
const searchResults = document.getElementById('searchResults');
const allFiles      = document.getElementById('allFiles');
const searchSpinner = document.getElementById('searchSpinner');
const searchStatus  = document.getElementById('searchStatus');
const statusText    = document.getElementById('searchStatusText');

searchInput.addEventListener('input', function () {
    const keyword = this.value.trim();
    clearTimeout(searchTimer);

    if (keyword.length === 0) {
        searchResults.innerHTML = '';
        allFiles.style.display = 'block';
        searchStatus.style.display = 'none';
        return;
    }

    allFiles.style.display = 'none';
    searchStatus.style.removeProperty('display');
    searchSpinner.style.display = 'inline-block';
    statusText.textContent = 'Searching...';

    searchTimer = setTimeout(function () {
        fetch('search.php?q=' + encodeURIComponent(keyword))
            .then(function (res) {
                if (!res.ok) throw new Error('Network error');
                return res.json();
            })
            .then(function (data) {
                searchSpinner.style.display = 'none';
                statusText.textContent = data.length + ' result(s) found for "' + escapeHtml(keyword) + '"';

                if (data.length === 0) {
                    searchResults.innerHTML =
                        '<div class="card"><div class="card-body text-center py-4 text-muted">' +
                        '<i class="bi bi-search" style="font-size:2rem;"></i>' +
                        '<p class="mt-2">No files found matching "<strong>' + escapeHtml(keyword) + '</strong>".</p>' +
                        '</div></div>';
                } else {
                    let rows = '';
                    data.forEach(function (item, i) {
                        rows += '<tr>' +
                            '<td>' + (i + 1) + '</td>' +
                            '<td><i class="bi bi-file-earmark-pdf text-danger"></i> ' + escapeHtml(item.original_name) + '</td>' +
                            '<td>' + escapeHtml(item.file_size_fmt) + '</td>' +
                            '<td>' + escapeHtml(item.uploaded_at) + '</td>' +
                            '<td><a href="download.php?id=' + item.id + '" class="btn btn-sm btn-secondary"><i class="bi bi-download"></i></a></td>' +
                            '</tr>';
                    });
                    searchResults.innerHTML =
                        '<div class="card"><div class="card-header"><i class="bi bi-search"></i> Search Results</div>' +
                        '<div class="card-body p-0"><div class="table-responsive">' +
                        '<table class="table table-hover table-striped mb-0"><thead><tr>' +
                        '<th>#</th><th>File Name</th><th>Size</th><th>Uploaded At</th><th>Actions</th>' +
                        '</tr></thead><tbody>' + rows + '</tbody></table></div></div></div>';
                }
            })
            .catch(function () {
                searchSpinner.style.display = 'none';
                statusText.textContent = 'Search failed.';
                searchResults.innerHTML = '<div class="alert alert-danger">Search failed. Please try again.</div>';
            });
    }, 300);
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(String(str)));
    return div.innerHTML;
}
</script>

<?php require_once 'includes/footer.php'; ?>
