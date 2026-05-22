<?php
/**
 * Create Product Page
 * CRUD - CREATE
 */

require_once __DIR__ . '/../includes/init.php';
requirePermission('create');

$pageTitle = 'Add New Listing';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token (optional but recommended)
    // $csrf_token = $_POST['csrf_token'] ?? '';
    // if (!verifyCSRFToken($csrf_token)) {
    //     $errors[] = 'Invalid security token. Please try again.';
    // }
    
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
    } elseif ($price > 999999.99) {
        $errors[] = 'Price is too high.';
    }
    
    if ($quantity < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }
    
    if (empty($errors)) {
        try {
            $db = getDBConnection();
            
            $stmt = $db->prepare("INSERT INTO products (name, description, price, quantity, category, created_by, is_deleted, created_at) 
                                 VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
            
            $stmt->execute([
                $name,
                $description,
                $price,
                $quantity,
                $category,
                $_SESSION['user_id']
            ]);
            
            $product_id = $db->lastInsertId();
            
            // Log the action
            logAudit($_SESSION['user_id'], "Product Created: $name (ID: $product_id)");
            
            setFlashMessage('Product created successfully!', 'success');
            header('Location: /Crud/products/index.php');
            exit;
            
        } catch (PDOException $e) {
            error_log("Create Product Error: " . $e->getMessage());
            $errors[] = 'An error occurred while creating the product.';
        }
    }
}

// Get categories for dropdown
try {
    $db = getDBConnection();
    $categoriesStmt = $db->query("SELECT DISTINCT category FROM products WHERE is_deleted = 0 AND category IS NOT NULL ORDER BY category");
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/Crud/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="/Crud/products/index.php">My Listings</a></li>
                <li class="breadcrumb-item active">Add Item</li>
            </ol>
        </nav>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white py-3">
                <h4 class="mb-0 fw-bold">
                     Add New Listing
                </h4>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    ⚠️ 
                    <strong>Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitizeOutput($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <!-- <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>"> -->
                    
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            Item Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? sanitizeOutput($_POST['name']) : ''; ?>"
                               required maxlength="200" autofocus>
                        <div class="invalid-feedback">Please enter item name (e.g., Cotton Bedsheet).</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">
                            Description <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="description" name="description" rows="4" required><?php echo isset($_POST['description']) ? sanitizeOutput($_POST['description']) : ''; ?></textarea>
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
                                       value="<?php echo isset($_POST['price']) ? sanitizeOutput($_POST['price']) : ''; ?>"
                                       step="0.01" min="0.01" required>
                                <div class="invalid-feedback">Please enter a valid price.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="quantity" class="form-label fw-semibold">
                                Quantity <span class="text-danger">*</span>
                            </label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo isset($_POST['quantity']) ? sanitizeOutput($_POST['quantity']) : '0'; ?>"
                                   min="0" required>
                            <div class="invalid-feedback">Please enter a valid quantity.</div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="category" class="form-label fw-semibold">Category</label>
                        <input type="text" class="form-control" id="category" name="category" 
                               value="<?php echo isset($_POST['category']) ? sanitizeOutput($_POST['category']) : ''; ?>"
                               list="categoryList" maxlength="100">
                        <datalist id="categoryList">
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo sanitizeOutput($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <div class="form-text">Select from existing or enter a new category.</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                             Create Listing
                        </button>
                        <a href="/Crud/products/index.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
