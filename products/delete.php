<?php
/**
 * Delete Product Handler
 * CRUD - DELETE (Soft Delete)
 */

require_once __DIR__ . '/../includes/init.php';
requirePermission('delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('Invalid request method.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('Invalid item ID.', 'danger');
    header('Location: /Crud/products/index.php');
    exit;
}

try {
    $db = getDBConnection();
    
    // Get product info before deletion (for logging)
    $stmt = $db->prepare("SELECT name, created_by FROM products WHERE id = ? AND is_deleted = 0");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashMessage('Product not found or already deleted.', 'danger');
        header('Location: /Crud/products/index.php');
        exit;
    }
    
    // Check if user can delete (admin can delete all, users can delete their own)
    if (!isAdmin() && $product['created_by'] != $_SESSION['user_id']) {
        setFlashMessage('You can only delete products you created.', 'danger');
        header('Location: /Crud/products/index.php');
        exit;
    }
    
    // Soft delete - update is_deleted flag instead of actually deleting
    $stmt = $db->prepare("UPDATE products SET is_deleted = 1, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log the action
    logAudit($_SESSION['user_id'], "Product Deleted (Soft): {$product['name']} (ID: $id)");
    
    setFlashMessage('Product deleted successfully!', 'success');
    
} catch (PDOException $e) {
    error_log("Delete Product Error: " . $e->getMessage());
    setFlashMessage('An error occurred while deleting the product.', 'danger');
}

header('Location: /Crud/products/index.php');
exit;
