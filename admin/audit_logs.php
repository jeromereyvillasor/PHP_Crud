<?php
/**
 * Audit Logs Page
 * Admin Only
 */

require_once __DIR__ . '/../includes/init.php';
requireRole('admin');

$pageTitle = 'Audit Logs';

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$userFilter = intval($_GET['user'] ?? 0);
$actionFilter = trim($_GET['action'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

try {
    $db = getDBConnection();
    
    // Get users for filter dropdown
    $usersStmt = $db->query("SELECT id, name FROM users WHERE is_active = 1 ORDER BY name");
    $users = $usersStmt->fetchAll();
    
    // Get distinct actions for filter
    $actionsStmt = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action LIMIT 50");
    $actions = $actionsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Build query
    $whereConditions = ["1=1"];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(u.name LIKE ? OR a.action LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($userFilter > 0) {
        $whereConditions[] = "a.user_id = ?";
        $params[] = $userFilter;
    }
    
    if (!empty($actionFilter)) {
        $whereConditions[] = "a.action = ?";
        $params[] = $actionFilter;
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    // Count total records
    $countSql = "SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id $whereClause";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);
    
    // Adjust page
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
    }
    
    $offset = ($page - 1) * $perPage;
    
    // Get audit logs
    $sql = "SELECT a.*, u.name as user_name, u.email as user_email 
            FROM audit_logs a 
            LEFT JOIN users u ON a.user_id = u.id 
            $whereClause 
            ORDER BY a.created_at DESC 
            LIMIT $perPage OFFSET $offset";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Audit Logs Error: " . $e->getMessage());
    setFlashMessage('Error loading audit logs.', 'danger');
    $logs = [];
    $totalPages = 0;
    $users = [];
    $actions = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="fw-bold">
            <i class="bi bi-journal-text text-primary me-2"></i>Audit Logs
        </h1>
        <p class="text-muted">System activity tracking and monitoring</p>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo sanitizeOutput($search); ?>"
                           placeholder="Search logs...">
                </div>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="user">
                    <option value="">All Users</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo $userFilter == $u['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitizeOutput($u['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="action">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $action): ?>
                    <option value="<?php echo sanitizeOutput($action); ?>" <?php echo $actionFilter === $action ? 'selected' : ''; ?>>
                        <?php echo sanitizeOutput($action); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
            </div>
        </form>
        <?php if ($search || $userFilter || $actionFilter): ?>
        <div class="mt-2">
            <a href="/Crud/admin/audit_logs.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>Clear Filters
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Audit Logs Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-list-ul me-2"></i>Activity Logs
        </h5>
        <span class="badge bg-primary"><?php echo number_format($totalRecords); ?> entries</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>IP Address</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>
                            <div class="text-nowrap">
                                <i class="bi bi-clock text-muted me-1"></i>
                                <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($log['user_name']): ?>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-1 me-2" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-person text-primary small"></i>
                                </div>
                                <div>
                                    <span class="fw-semibold"><?php echo sanitizeOutput($log['user_name']); ?></span>
                                    <small class="text-muted d-block"><?php echo sanitizeOutput($log['user_email']); ?></small>
                                </div>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">Unknown User</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $actionClass = 'secondary';
                            if (strpos($log['action'], 'Login') !== false) $actionClass = 'success';
                            elseif (strpos($log['action'], 'Logout') !== false) $actionClass = 'warning';
                            elseif (strpos($log['action'], 'Created') !== false) $actionClass = 'info';
                            elseif (strpos($log['action'], 'Updated') !== false) $actionClass = 'primary';
                            elseif (strpos($log['action'], 'Deleted') !== false) $actionClass = 'danger';
                            ?>
                            <span class="badge bg-<?php echo $actionClass; ?>">
                                <?php echo sanitizeOutput($log['action']); ?>
                            </span>
                        </td>
                        <td>
                            <code class="bg-light px-2 py-1 rounded"><?php echo sanitizeOutput($log['ip_address']); ?></code>
                        </td>
                        <td>
                            <small class="text-muted">
                                <?php echo strlen($log['action']) > 50 ? substr(sanitizeOutput($log['action']), 0, 50) . '...' : sanitizeOutput($log['action']); ?>
                            </small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                <h5>No audit logs found</h5>
                                <p>Try adjusting your search filters.</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white border-top">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
                <?php endif; ?>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted mt-2 mb-0">
            <small>Showing <?php echo (($page - 1) * $perPage) + 1; ?> - 
            <?php echo min($page * $perPage, $totalRecords); ?> of <?php echo $totalRecords; ?> entries</small>
        </p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
