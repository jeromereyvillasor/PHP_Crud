<?php
/**
 * Edit Product Page
 * CRUD - UPDATE
 */

require_once __DIR__ . '/../includes/init.php';
requirePermission('update');

$pageTitle = 'Edit Listing';

// Get product ID
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('Invalid item ID.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

$errors = [];

try {
    $db = getDBConnection();
    
    // Get product data
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND is_deleted = 0");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashMessage('Product not found.', 'danger');
        header('Location: /Crud/products/index.php');
        exit;
    }
    
    // Check if user can edit (admin can edit all, users can edit their own)
    if (!isAdmin() && $product['created_by'] != $_SESSION['user_id']) {
        setFlashMessage('You can only edit products you created.', 'danger');
        header('Location: /Crud/products/index.php');
        exit;
    }
    
    // Get categories for dropdown
    $categoriesStmt = $db->query("SELECT DISTINCT category FROM products WHERE is_deleted = 0 AND category IS NOT NULL ORDER BY category");
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log("Edit Product Error: " . $e->getMessage());
    setFlashMessage('Error loading item.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    
    // Validation
    if (empty($name)) {
        $errors[] = 'Item name is required.';
    } elseif (strlen($name) > 200) {
        $errors[] = 'Item name must not exceed 200 characters.';
    }
    
    if (empty($description)) {
        $errors[] = 'Description is required.';
    }
    
    if ($price <= 0) {
        $errors[] = 'Price must be greater than 0.';
    }
    
    if ($quantity < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, quantity = ?, category = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $description, $price, $quantity, $category, $id]);
            
            // Log the action
            logAudit($_SESSION['user_id'], "Product Updated: $name (ID: $id)");
            
            setFlashMessage('Product updated successfully!', 'success');
            header('Location: /Crud/products/index.php');
            exit;
            
        } catch (PDOException $e) {
            error_log("Update Product Error: " . $e->getMessage());
            $errors[] = 'An error occurred while updating the product.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/Crud/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="/Crud/products/index.php">My Listings</a></li>
                <li class="breadcrumb-item active">Edit Item</li>
            </ol>
        </nav>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-warning text-dark py-3">
                <h4 class="mb-0 fw-bold">
                    Edit Listing
                </h4>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    Please fix the following errors:
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitizeOutput($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            Item Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? sanitizeOutput($_POST['name']) : sanitizeOutput($product['name']); ?>"
                               required maxlength="200">
                        <div class="invalid-feedback">Please enter item name.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">
                            Description <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="description" name="description" rows="4" required><?php echo isset($_POST['description']) ? sanitizeOutput($_POST['description']) : sanitizeOutput($product['description']); ?></textarea>
                        <div class="invalid-feedback">Please enter a description.</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label fw-semibold">
                                Price ($) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="price" name="price" 
                                       value="<?php echo isset($_POST['price']) ? sanitizeOutput($_POST['price']) : $product['price']; ?>"
                                       step="0.01" min="0.01" required>
                                <div class="invalid-feedback">Please enter a valid price.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="quantity" class="form-label fw-semibold">
                                Quantity <span class="text-danger">*</span>
                            </label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo isset($_POST['quantity']) ? sanitizeOutput($_POST['quantity']) : $product['quantity']; ?>"
                                   min="0" required>
                            <div class="invalid-feedback">Please enter a valid quantity.</div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="category" class="form-label fw-semibold">Category</label>
                        <input type="text" class="form-control" id="category" name="category" 
                               value="<?php echo isset($_POST['category']) ? sanitizeOutput($_POST['category']) : sanitizeOutput($product['category']); ?>"
                               list="categoryList" maxlength="100">
                        <datalist id="categoryList">
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo sanitizeOutput($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <div class="form-text">Select from existing or enter a new category.</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">
                            Update Listing
                        </button>
                        <a href="/Crud/products/index.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <?php if (canPerformAction('delete')): ?>
                        <button type="button" class="btn btn-outline-danger ms-auto" 
                                onclick="confirmDelete(<?php echo $id; ?>, '<?php echo addslashes(sanitizeOutput($product['name'])); ?>')">
                            Delete
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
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
                    Confirm Delete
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
