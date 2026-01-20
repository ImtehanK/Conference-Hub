<?php
//dashboard.php - User dashboard showing registrations
session_start();

//enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

//use the standard DB connection
require_once 'db_connect.php';

//check login
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$pdo = connect_db(); // Connect using PDO

$myConfs = [];
$recommended = [];
$dbError = '';

//Fetch Conferences 
try {
    $sqlMy = "
    SELECT DISTINCT p.*, o.order_date
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    WHERE o.user_id = ?
    ORDER BY o.order_date DESC
";
    $stmt = $pdo->prepare($sqlMy);
    $stmt->execute([$userId]);
    $myConfs = $stmt->fetchAll();

} catch (Exception $e) {
    $dbError = 'Could not load your registrations. Error: ' . $e->getMessage();
}

//fetch Recommended
try {
    $sqlRec = "
    SELECT * FROM products
    WHERE product_id NOT IN (
        SELECT oi.product_id
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.user_id = ?
    )
    LIMIT 6
";
    $stmt = $pdo->prepare($sqlRec);
    $stmt->execute([$userId]);
    $recommended = $stmt->fetchAll();

} catch (Exception $e) {
    if (empty($dbError)) {
        $dbError = 'Could not load recommendations.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ConferenceHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">ConferenceHub</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="products.php">All Conferences</a></li>
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="cart.php">My Registrations</a></li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Admin</a>
                    </li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['username'])): ?>
                    <li class="nav-item">
                        <span class="nav-link">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <h1 class="mb-3">Dashboard</h1>
    <p class="text-muted mb-4">Welcome back! Here are your conferences and some suggestions.</p>

    <?php if ($dbError): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($dbError); ?></div>
    <?php endif; ?>

    <div class="mb-5">
        <h2 class="h5 mb-3">My Upcoming Conferences</h2>
        <?php if (empty($myConfs)): ?>
            <div class="alert alert-info">
                You haven’t registered for any conferences yet. 
                <a href="products.php" class="alert-link">Browse all conferences</a>.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($myConfs as $conf): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($conf['title']); ?></h5>
                                
                                <?php if (!empty($conf['category'])): ?>
                                    <p class="mb-2">
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($conf['category']); ?></span>
                                    </p>
                                <?php endif; ?>

                                <p class="card-text text-muted flex-grow-1">
                                    <?php echo nl2br(htmlspecialchars(substr($conf['description'], 0, 100))); ?>...
                                </p>
                                
                                <a href="product_details.php?conference_id=<?php echo $conf['product_id']; ?>" class="btn btn-outline-primary mt-auto">
    View Details
</a>

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <h2 class="h5 mb-3">Recommended for You</h2>
        <?php if (empty($recommended)): ?>
            <p class="text-muted">No specific recommendations right now.</p>
        <?php else: ?>
            <div class="row">
                <?php foreach ($recommended as $conf): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($conf['title']); ?></h5>
                                
                                <?php if (!empty($conf['category'])): ?>
                                    <p class="mb-2">
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($conf['category']); ?></span>
                                    </p>
                                <?php endif; ?>

                                <p class="card-text text-muted flex-grow-1">
                                    <?php echo nl2br(htmlspecialchars(substr($conf['description'], 0, 100))); ?>...
                                </p>
                                
                                <div class="d-flex gap-2 mt-auto">
                                    <a href="product_details.php?conference_id=<?php echo $conf['product_id']; ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
    Details
</a>

                                    <a href="checkout.php?conference_id=<?php echo $conf['product_id']; ?>" class="btn btn-sm btn-primary">
                                        Register
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>