<?php
//products.php - Shows all conferences (products list)
session_start();
require_once 'db_connect.php';

//fetch all conferences
function get_all_products() {
    $pdo = connect_db();
    $stmt = $pdo->query("SELECT * FROM products");
    return $stmt->fetchAll();
}

//check if a user already registered for a conference
function user_registered_for($user_id, $product_id) {
    if (!$user_id) return false;

    $pdo = connect_db();
    $sql = "SELECT oi.item_id
            FROM orders o
            JOIN order_items oi ON o.order_id = oi.order_id
            WHERE o.user_id = :u AND oi.product_id = :p
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u' => $user_id, ':p' => $product_id]);
    return $stmt->fetch() ? true : false;
}

$products = get_all_products();
$user_id = $_SESSION['user_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ConferenceHub - All Conferences</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="products.php">ConferenceHub</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link active" href="products.php">All Conferences</a></li>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="cart.php">My Registrations</a></li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['username'])): ?>
                    <li class="nav-item">
                        <span class="nav-link">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <h1 class="mb-4">All Conferences</h1>

    <?php if (empty($products)): ?>
        <div class="alert alert-info">No conferences are available at this time.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
                <div class="col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title"><?php echo htmlspecialchars($product['title']); ?></h5>
                            <h6 class="card-subtitle text-muted mb-2">
                                <?php echo htmlspecialchars($product['category']); ?>
                            </h6>

                            <p class="card-text flex-grow-1">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 150)); ?>...
                            </p>

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <strong>$<?php echo number_format($product['price'], 2); ?></strong>

                                <div>
                                    <a href="product_details.php?id=<?php echo $product['product_id']; ?>"
                                       class="btn btn-outline-primary btn-sm">Details</a>

                                    <?php if (user_registered_for($user_id, $product['product_id'])): ?>
                                        <span class="badge bg-success ms-2">Registered</span>
                                    <?php else: ?>
                                        <a href="cart.php?action=add&id=<?php echo $product['product_id']; ?>"
                                           class="btn btn-primary btn-sm">Register</a>
                                    <?php endif; ?>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
