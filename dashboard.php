<?php
/**
 * Dashboard Page
 */

require_once __DIR__ . '/includes/init.php';
requireAuth();

$pageTitle = 'QuickBasket Dashboard';

$currentUser = getCurrentUser();
$userRole = getUserRole();

// Get dashboard statistics
try {
    $db = getDBConnection();
    
    // Total items count
    $totalProducts = $db->query("SELECT COUNT(*) FROM products WHERE is_deleted = 0")->fetchColumn();
    
    // User's items count
    $myProducts = 0;
    if ($userRole !== 'guest') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE created_by = ? AND is_deleted = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $myProducts = $stmt->fetchColumn();
    }
    
    // Total users (admin only)
    $totalUsers = 0;
    if (isAdmin()) {
        $totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
    }
    
    // Recent textile listings
    $recentProductsStmt = $db->query("SELECT p.*, u.name as creator_name FROM products p 
        LEFT JOIN users u ON p.created_by = u.id 
        WHERE p.is_deleted = 0 
        ORDER BY p.created_at DESC LIMIT 5");
    $recentProducts = $recentProductsStmt->fetchAll();
    
    // Recent audit logs
    $recentLogsStmt = $db->query("SELECT a.*, u.name as user_name FROM audit_logs a 
        LEFT JOIN users u ON a.user_id = u.id 
        ORDER BY a.created_at DESC LIMIT 5");
    $recentLogs = $recentLogsStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    setFlashMessage('Error loading dashboard data.', 'danger');
}

include __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold">
                <i class="bi bi-basket text-primary me-2"></i>QuickBasket Dashboard
            </h1>
            <span class="text-muted">
                <?php echo date('l, F j, Y'); ?>
            </span>
        </div>
    </div>
</div>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3" style="display: flex; align-items: center; justify-content: center; width: 60px; height: 60px;">
                            <span style="font-size: 2rem;">👤</span>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h4 class="mb-1">Welcome, <?php echo sanitizeOutput($currentUser['name']); ?>!</h4>
                        <p class="text-muted mb-0">
                            QuickBasket Seller - <span class="badge bg-<?php 
                                echo $userRole === 'admin' ? 'danger' : ($userRole === 'user' ? 'success' : 'secondary'); 
                            ?>"><?php echo ucfirst($userRole); ?></span>
                        </p>
                        <small class="text-muted">Brgy. Maligaya, Gloria</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <!-- Total Items -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 stat-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stat-icon bg-primary bg-opacity-10" style="display: flex; align-items: center; justify-content: center;">
                            <span style="font-size: 1.5rem;">🧺</span>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Items</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($totalProducts); ?></h3>
                    </div>
                </div>
                <a href="/Crud/products/index.php" class="btn btn-sm btn-outline-primary mt-3 w-100">
                    View Listings
                </a>
            </div>
        </div>
    </div>
    
    <!-- My Listings (for non-guests) -->
    <?php if ($userRole !== 'guest'): ?>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 stat-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stat-icon bg-primary bg-opacity-10" style="display: flex; align-items: center; justify-content: center;">
                            <span style="font-size: 1.5rem;">🏪</span>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">My Listings</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($myProducts); ?></h3>
                    </div>
                </div>
                <?php if (canPerformAction('create')): ?>
                <a href="/Crud/products/create.php" class="btn btn-sm btn-outline-primary mt-3 w-100">
                    Add Item
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Total Users (admin only) -->
    <?php if (isAdmin()): ?>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 stat-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stat-icon bg-warning bg-opacity-10" style="display: flex; align-items: center; justify-content: center;">
                            <span style="font-size: 1.5rem;">👥</span>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total Users</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($totalUsers); ?></h3>
                    </div>
                </div>
                <a href="/Crud/admin/users.php" class="btn btn-sm btn-outline-warning mt-3 w-100">
                    Manage Users
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Recent Products -->
<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0 fw-bold">
                    <span style="font-size: 1.2rem;"></span> Recent Listings
                </h5>
                <a href="/Crud/products/index.php" class="btn btn-sm btn-primary">
                    View All
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item Name</th>
                                <th>Price</th>
                                <th>Seller</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentProducts as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 rounded p-2 me-2" style="display: flex; align-items: center; justify-content: center;">
                                            <span style="font-size: 1rem;">🧺</span>
                                        </div>
                                        <a href="/Crud/products/view.php?id=<?php echo $product['id']; ?>" class="text-decoration-none fw-semibold">
                                            <?php echo sanitizeOutput($product['name']); ?>
                                        </a>
                                    </div>
                                </td>
                                <td class="fw-semibold text-primary">
                                    $<?php echo number_format($product['price'], 2); ?>
                                </td>
                                <td><?php echo sanitizeOutput($product['creator_name'] ?? 'Unknown'); ?></td>
                                <td class="text-muted">
                                    <?php echo date('M d, Y', strtotime($product['created_at'])); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentProducts)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    <span style="font-size: 2rem;">🧺</span>
                                    No items yet. Add kurtina, tela, or unan!
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 fw-bold">
                    <span style="font-size: 1.2rem;"></span> Quick Actions
                </h5>
            </div>
            <div class="card-body p-3">
                <div class="list-group list-group-flush">
                    <a href="/Crud/products/index.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-primary bg-opacity-10 rounded p-2 me-3" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;">
                            <span style="font-size: 1.2rem;">🏪</span>
                        </div>
                        <div>
                            <h6 class="mb-0">View Listings</h6>
                            <small class="text-muted">Browse textile & home items</small>
                        </div>
                    </a>
                    
                    <?php if (canPerformAction('create')): ?>
                    <a href="/Crud/products/create.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-primary bg-opacity-10 rounded p-2 me-3" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;">
                            <span style="font-size: 1.2rem;">➕</span>
                        </div>
                        <div>
                            <h6 class="mb-0">Add New Item</h6>
                            <small class="text-muted">Sell kurtina, tela, unan</small>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                    <a href="/Crud/admin/users.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-warning bg-opacity-10 rounded p-2 me-3" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;">
                            <span style="font-size: 1.2rem;">👥</span>
                        </div>
                        <div>
                            <h6 class="mb-0">Manage Users</h6>
                            <small class="text-muted">View and edit users</small>
                        </div>
                    </a>
                    
                    <a href="/Crud/admin/audit_logs.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-danger bg-opacity-10 rounded p-2 me-3" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;">
                            <span style="font-size: 1.2rem;">📋</span>
                        </div>
                        <div>
                            <h6 class="mb-0">Audit Logs</h6>
                            <small class="text-muted">View system activity</small>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
