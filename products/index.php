<?php
/**
 * Products List Page
 * CRUD - READ with Search, Pagination, and Filtering
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();

$pageTitle = 'My Listings';

// Get search and filter parameters
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;

// Get current user info
$currentUser = getCurrentUser();
$userRole = getUserRole();

try {
    $db = getDBConnection();
    
    // Get unique categories for filter
    $categoriesStmt = $db->query("SELECT DISTINCT category FROM products WHERE is_deleted = 0 AND category IS NOT NULL ORDER BY category");
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Build query
    $whereConditions = ["p.is_deleted = 0"];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($category)) {
        $whereConditions[] = "p.category = ?";
        $params[] = $category;
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    // Count total records for pagination
    $countSql = "SELECT COUNT(*) FROM products p $whereClause";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);
    
    // Adjust page if out of bounds
    if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
    }
    
    $offset = ($page - 1) * $perPage;
    
    // Get products with pagination
    $sql = "SELECT p.*, u.name as creator_name 
            FROM products p 
            LEFT JOIN users u ON p.created_by = u.id 
            $whereClause 
            ORDER BY p.created_at DESC 
            LIMIT $perPage OFFSET $offset";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Products Index Error: " . $e->getMessage());
    setFlashMessage('Error loading items.', 'danger');
    $products = [];
    $totalPages = 0;
    $categories = [];
}

$canCreate = canPerformAction('create');
$canUpdate = canPerformAction('update');
$canDelete = canPerformAction('delete');

include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="fw-bold">My Listings</h1>
        <p class="text-muted">Manage your Textile & Home Furnishing items</p>
    </div>
    <div class="col-md-6 text-md-end">
        <?php if ($canCreate): ?>
        <a href="/Crud/products/create.php" class="btn btn-success">
            Add New Listing
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Search and Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text">Search</span>
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo sanitizeOutput($search); ?>"
                           placeholder="Search products...">
                </div>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo sanitizeOutput($cat); ?>" 
                        <?php echo $category === $cat ? 'selected' : ''; ?>>
                        <?php echo sanitizeOutput($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary me-2">
                    Filter
                </button>
                <a href="/Crud/products/index.php" class="btn btn-outline-secondary">
                    Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Seller</th>
                        <th>Posted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 rounded p-2 me-3" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px;">
                                    <span style="font-size: 1.2rem;">🧺</span>
                                </div>
                                <div>
                                    <a href="/Crud/products/view.php?id=<?php echo $product['id']; ?>" 
                                       class="text-decoration-none fw-semibold">
                                        <?php echo sanitizeOutput($product['name']); ?>
                                    </a>
                                    <?php if (!empty($product['description'])): ?>
                                    <small class="text-muted d-block">
                                        <?php echo substr(sanitizeOutput($product['description']), 0, 50) . '...'; ?>
                                    </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-primary">
                                <?php echo sanitizeOutput($product['category'] ?? 'Uncategorized'); ?>
                            </span>
                        </td>
                        <td class="fw-semibold text-primary">
                            $<?php echo number_format($product['price'], 2); ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $product['quantity'] > 10 ? 'primary' : 'secondary'; ?>">
                                <?php echo $product['quantity']; ?> pcs
                            </span>
                        </td>
                        <td><?php echo sanitizeOutput($product['creator_name'] ?? 'Unknown'); ?></td>
                        <td class="text-muted">
                            <?php echo date('M d, Y', strtotime($product['created_at'])); ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group">
                                <a href="/Crud/products/view.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="View">
                                    View
                                </a>
                                
                                <?php if ($canUpdate): ?>
                                <a href="/Crud/products/edit.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-outline-warning" title="Edit">
                                    Edit
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($canDelete): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo addslashes(sanitizeOutput($product['name'])); ?>')"
                                        title="Delete">
                                    Delete
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-muted">
                                <div style="font-size: 2rem; color: #8B4513; font-weight: bold;">QB</div>
                                <h5>No items found</h5>
                                <p><?php echo !empty($search) ? 'Try adjusting your search terms.' : 'Start selling! Add kurtina, tela, or unan ng sofa.'; ?></p>
                                <?php if ($canCreate): ?>
                                <a href="/Crud/products/create.php" class="btn btn-primary">
                                    Add First Item
                                </a>
                                <?php endif; ?>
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
                <!-- Previous -->
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        ←
                    </a>
                </li>
                
                <!-- Page Numbers -->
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
                
                <!-- Next -->
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        →
                    </a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted mt-2 mb-0">
            <small>Showing <?php echo (($page - 1) * $perPage) + 1; ?> - 
            <?php echo min($page * $perPage, $totalRecords); ?> of <?php echo $totalRecords; ?> items</small>
        </p>
    </div>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove <strong id="deleteProductName"></strong>?</p>
                <p class="text-muted small">This item will be hidden but can be restored by an administrator.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST" action="/Crud/products/delete.php" style="display: inline;">
                    <input type="hidden" name="id" id="deleteProductId">
                    <button type="submit" class="btn btn-danger">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteProductId').value = id;
    document.getElementById('deleteProductName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
