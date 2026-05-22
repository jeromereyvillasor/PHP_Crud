<?php
/**
 * Header Template
 * Include this at the beginning of all protected pages
 */

if (!isset($pageTitle)) {
    $pageTitle = 'CRUD System';
}

$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitizeOutput($pageTitle); ?> - QuickBasket</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS - Brown Theme -->
    <link rel="stylesheet" href="/Crud/assets/css/style.css?v=3">
</head>
<body style="background-color: #FAFAFA;">
    <!-- Flash Messages -->
    <?php if ($flashMessage): ?>
    <div class="alert alert-<?php echo $flashMessage['type']; ?> alert-dismissible fade show fixed-top m-3 shadow" role="alert" style="z-index: 9999;">
        ℹ️ <?php echo sanitizeOutput($flashMessage['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm" style="background-color: #8B4513 !important;">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/Crud/dashboard.php">
                <span style="font-size: 1.2rem;">🧺</span> QuickBasket
            </a>
            
            <?php if (isLoggedIn()): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/Crud/dashboard.php">
                             Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Crud/products/index.php">
                             My Listings
                        </a>
                    </li>
                    
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/Crud/admin/users.php">
                             Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Crud/admin/audit_logs.php">
                             Audit Logs
                        </a>
                    </li>
                                        <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                             
                            <?php echo sanitizeOutput($currentUser['name'] ?? 'User'); ?>
                            <span class="badge bg-<?php 
                                echo ($currentUser['role'] ?? '') === 'admin' ? 'danger' : 
                                     (($currentUser['role'] ?? '') === 'user' ? 'success' : 'secondary'); 
                            ?> ms-1">
                                <?php echo ucfirst(sanitizeOutput($currentUser['role'] ?? 'Guest')); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="/Crud/auth/logout.php">
                                     Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="container py-4">
