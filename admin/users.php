<?php
/**
 * User Management Page
 * Admin Only
 */

require_once __DIR__ . '/../includes/init.php';
requireRole('admin');

$pageTitle = 'User Management';

$errors = [];
$success = false;

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    
    try {
        $db = getDBConnection();
        
        if ($action === 'update_role' && $userId > 0) {
            $newRole = $_POST['role'] ?? '';
            if (in_array($newRole, ['admin', 'user', 'guest'])) {
                $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$newRole, $userId]);
                logAudit($_SESSION['user_id'], "User Role Updated: ID $userId to $newRole");
                setFlashMessage('User role updated successfully!', 'success');
            }
        } elseif ($action === 'toggle_status' && $userId > 0) {
            // Prevent self-deactivation
            if ($userId == $_SESSION['user_id']) {
                setFlashMessage('You cannot deactivate your own account.', 'danger');
            } else {
                $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$userId]);
                logAudit($_SESSION['user_id'], "User Status Toggled: ID $userId");
                setFlashMessage('User status updated successfully!', 'success');
            }
        } elseif ($action === 'delete' && $userId > 0) {
            // Prevent self-deletion
            if ($userId == $_SESSION['user_id']) {
                setFlashMessage('You cannot delete your own account.', 'danger');
            } else {
                // Soft delete by deactivating
                $stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
                $stmt->execute([$userId]);
                logAudit($_SESSION['user_id'], "User Deleted (Soft): ID $userId");
                setFlashMessage('User deleted successfully!', 'success');
            }
        }
        
        header('Location: /Crud/admin/users.php');
        exit;
        
    } catch (PDOException $e) {
        error_log("User Management Error: " . $e->getMessage());
        setFlashMessage('An error occurred.', 'danger');
    }
}

// Get all users
try {
    $db = getDBConnection();
    $stmt = $db->query("SELECT id, name, email, role, is_active, created_at, updated_at 
                       FROM users 
                       ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Get Users Error: " . $e->getMessage());
    $users = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="fw-bold">
            <i class="bi bi-people text-primary me-2"></i>User Management
        </h1>
        <p class="text-muted">Manage system users and their roles</p>
    </div>
</div>

<!-- Users Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-list-ul me-2"></i>All Users
        </h5>
        <span class="badge bg-primary"><?php echo count($users); ?> users</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr class="<?php echo $user['is_active'] ? '' : 'table-secondary'; ?>">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'user' ? 'success' : 'secondary'); ?> 
                                                bg-opacity-10 rounded-circle p-2 me-3">
                                    <i class="bi bi-person text-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'user' ? 'success' : 'secondary'); ?>"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-semibold"><?php echo sanitizeOutput($user['name']); ?></h6>
                                    <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo sanitizeOutput($user['email']); ?></td>
                        <td>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="role" class="form-select form-select-sm" style="width: auto; display: inline-block;"
                                        onchange="this.form.submit()" 
                                        <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="guest" <?php echo $user['role'] === 'guest' ? 'selected' : ''; ?>>Guest</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-sm <?php echo $user['is_active'] ? 'btn-success' : 'btn-secondary'; ?>"
                                        <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </button>
                            </form>
                        </td>
                        <td class="text-muted">
                            <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                        </td>
                        <td class="text-end">
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" action="" class="d-inline" 
                                  onsubmit="return confirm('Are you sure you want to delete this user?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="badge bg-info">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                <h5>No users found</h5>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Role Legend -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="mb-0 fw-bold">
            <i class="bi bi-info-circle me-2"></i>Role Permissions
        </h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-danger me-2">Admin</span>
                    <small>Full access - Create, Read, Update, Delete, Manage Users</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-success me-2">User</span>
                    <small>Standard access - Create, Read, Update</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-secondary me-2">Guest</span>
                    <small>Read-only access - View only</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
