<?php
// order_success.php - Shows success message after registration
session_start();

// Show errors while we debug (you can remove these two lines later)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Use the same DB connection style as login.php / products.php
require_once 'db_connect.php';
$pdo = connect_db();

// Require login
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$conferenceId = isset($_GET['conference_id']) ? (int) $_GET['conference_id'] : 0;
$already = !empty($_GET['already']);

$conferenceTitle = 'Your Conference';

// Try to look up the conference title if you have a `conferences` table.
// If your data is in `products` instead, change the query below to:
//   SELECT title FROM products WHERE product_id = ?
if ($conferenceId > 0) {
    try {
        // Change `conferences` to `products` + `product_id` if needed.
        $stmt = $pdo->prepare("SELECT title FROM conferences WHERE id = ?");
        $stmt->execute([$conferenceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['title'])) {
            $conferenceTitle = $row['title'];
        }
    } catch (Exception $e) {
        // If the table doesn't exist or query fails, just skip and use default title
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration Successful - ConferenceHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- NAVBAR (same style as other pages) -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="products.php">ConferenceHub</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="products.php">All Conferences</a>
                </li>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">My Registrations</a>
                    </li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Admin</a>
                    </li>
                <?php endif; ?>

                <?php if (!empty($_SESSION['username'])): ?>
                    <li class="nav-item">
                        <span class="nav-link">
                            Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </span>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<div class="container text-center">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm mt-5">
                <div class="card-body py-5">

                    <div class="display-4 text-success mb-3">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>

                    <h2 class="mb-3">
                        <?php if ($already): ?>
                            You're already registered!
                        <?php else: ?>
                            Registration successful!
                        <?php endif; ?>
                    </h2>

                    <p class="lead mb-4">
                        <?php if ($already): ?>
                            You are already registered for
                            <strong><?php echo htmlspecialchars($conferenceTitle); ?></strong>.
                        <?php else: ?>
                            You are now registered for
                            <strong><?php echo htmlspecialchars($conferenceTitle); ?></strong>.
                        <?php endif; ?>
                    </p>

                    <div class="d-flex justify-content-center gap-2">
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="bi bi-speedometer2"></i> Go to Dashboard
                        </a>
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Conferences
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
