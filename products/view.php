<?php
/**
 * View Product Page
 * CRUD - READ (Single Product)
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();

$pageTitle = 'View Listing';

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('Invalid item ID.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

try {
    $db = getDBConnection();
    
    $stmt = $db->prepare("SELECT p.*, u.name as creator_name, u.email as creator_email 
                         FROM products p 
                         LEFT JOIN users u ON p.created_by = u.id 
                         WHERE p.id = ? AND p.is_deleted = 0");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashMessage('Product not found.', 'danger');
        header('Location: /Crud/products/index.php');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("View Product Error: " . $e->getMessage());
    setFlashMessage('Error loading item.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

$canUpdate = canPerformAction('update') && (isAdmin() || $product['created_by'] == $_SESSION['user_id']);
$canDelete = canPerformAction('delete');

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/Crud/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="/Crud/products/index.php">My Listings</a></li>
                <li class="breadcrumb-item active">View Item</li>
            </ol>
        </nav>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h4 class="mb-0 fw-bold">
                    <span style="font-size: 1.2rem;"></span> Item Details
                </h4>
                <div class="btn-group">
                    <a href="/Crud/products/index.php" class="btn btn-light btn-sm">
                        ← Back
                    </a>
                    <?php if ($canUpdate): ?>
                    <a href="/Crud/products/edit.php?id=<?php echo $id; ?>" class="btn btn-warning btn-sm">
                        Edit
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-4 text-center mb-4 mb-md-0">
                        <div class="bg-primary bg-opacity-10 rounded-3 p-4">
                            <span style="font-size: 4rem;">🧺</span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h3 class="fw-bold mb-3"><?php echo sanitizeOutput($product['name']); ?></h3>
                        
                        <div class="mb-3">
                            <span class="badge bg-primary fs-6">
                                🏷️ <?php echo sanitizeOutput($product['category'] ?? 'Uncategorized'); ?>
                            </span>
                            <span class="badge bg-<?php echo $product['quantity'] > 10 ? 'primary' : 'secondary'; ?> fs-6 ms-2">
                                📦 <?php echo $product['quantity']; ?> pcs available
                            </span>
                        </div>
                        
                        <h4 class="text-primary fw-bold mb-4">
                            $<?php echo number_format($product['price'], 2); ?>
                        </h4>
                        
                        <h6 class="fw-semibold text-muted mb-2">Description</h6>
                        <p class="text-dark">
                            <?php echo nl2br(sanitizeOutput($product['description'])); ?>
                        </p>
                    </div>
                </div>
                
                <hr class="my-4">
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-semibold text-muted mb-3">Item Information</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted" width="40%">Item ID:</td>
                                <td class="fw-semibold">#<?php echo $product['id']; ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Created By:</td>
                                <td class="fw-semibold">
                                    👤 
                                    <?php echo sanitizeOutput($product['creator_name'] ?? 'Unknown'); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Created Date:</td>
                                <td class="fw-semibold">
                                    📅 
                                    <?php echo date('F d, Y', strtotime($product['created_at'])); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Last Updated:</td>
                                <td class="fw-semibold">
                                    🕐 
                                    <?php echo date('F d, Y H:i', strtotime($product['updated_at'])); ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="fw-semibold text-muted mb-3">Actions</h6>
                        <div class="d-grid gap-2">
                            <?php if ($canUpdate): ?>
                            <a href="/Crud/products/edit.php?id=<?php echo $id; ?>" class="btn btn-warning">
                                Edit Listing
                            </a>
                            <?php endif; ?>
                            
                            <?php if ($canDelete): ?>
                            <button type="button" class="btn btn-outline-danger" 
                                onclick="confirmDelete(<?php echo $id; ?>, '<?php echo addslashes(sanitizeOutput($product['name'])); ?>')">
                                Delete Listing
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <span style="font-size: 1.2rem;">⚠️</span> Confirm Delete
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteProductName"></strong>?</p>
                <p class="text-muted small">This action will soft delete the product.</p>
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
