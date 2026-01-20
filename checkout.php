<?php
session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'db_connect.php';
$pdo = connect_db();

// ------------------------------------
// Ensure user is logged in
// ------------------------------------
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// ------------------------------------
// Figure out conference_id
// ------------------------------------

// from URL: checkout.php?conference_id=#
$conferenceId = isset($_GET['conference_id']) ? (int) $_GET['conference_id'] : 0;


if ($conferenceId <= 0) {
    //prepare statement to get the first item from the cart table
    $cartStmt = $pdo->prepare("SELECT product_id FROM cart WHERE user_id = :uid LIMIT 1");
    $cartStmt->execute([':uid' => $userId]);
    $cartItem = $cartStmt->fetch(PDO::FETCH_ASSOC);

 
    if ($cartItem) {
        $conferenceId = (int) $cartItem['product_id'];
    }
}



if ($conferenceId <= 0) {
    header('Location: cart.php');
    exit;
}

// ------------------------------------
// Load conference

$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$conferenceId]);
$conference = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$conference) {
    header('Location: cart.php');
    exit;
}

// ------------------------------------
// Handle form submit

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Optional: you collect this, but your DB doesn't store it right now
    $ticketName = trim($_POST['ticket_name'] ?? '');

    // Check if already registered using orders + order_items
    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.user_id = ? AND oi.product_id = ?
    ");
    $check->execute([$userId, $conferenceId]);
    $already = $check->fetchColumn() > 0;

    if (!$already) {
        try {
            $pdo->beginTransaction();

            // 1) Create order
            $insertOrder = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount)
                VALUES (?, ?)
            ");
            $insertOrder->execute([$userId, $conference['price']]);
            $orderId = $pdo->lastInsertId();

            // 2) Create order item
            $insertItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ");
            $insertItem->execute([$orderId, $conferenceId, 1, $conference['price']]);

            // 3) Remove from cart
            $clearCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $clearCart->execute([$userId, $conferenceId]);

            $pdo->commit();

        } catch (Exception $e) {
            $pdo->rollBack();
            die("Checkout failed: " . $e->getMessage());
        }
    }

    // Redirect to success page
    $url = "order_success.php?conference_id=" . $conferenceId;
    if ($already) {
        $url .= "&already=1";
    }

    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Redirecting...</title></head><body>";
    echo "<script>window.location.href = " . json_encode($url) . ";</script>";
    echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES) . "'></noscript>";
    echo "</body></html>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - <?php echo htmlspecialchars($conference['title']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="products.php">ConferenceHub</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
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

<!-- PAGE CONTENT -->
<div class="container">
    <h1 class="mb-4">Checkout</h1>

    <div class="row">

        <!-- Conference details -->
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header">Conference Details</div>
                <div class="card-body">
                    <h4><?php echo htmlspecialchars($conference['title']); ?></h4>

                    <?php if (!empty($conference['location'])): ?>
    <p class="text-muted mb-1">
        <i class="bi bi-geo-alt"></i> 
        <?php echo htmlspecialchars($conference['location']); ?>
    </p>
<?php endif; ?>

<?php if (!empty($conference['start_date'])): ?>
    <p class="text-muted">
        <i class="bi bi-calendar"></i>
        <?php echo htmlspecialchars($conference['start_date']); ?>
        <?php if (!empty($conference['end_date'])): ?>
            – <?php echo htmlspecialchars($conference['end_date']); ?>
        <?php endif; ?>
    </p>
<?php endif; ?>

<?php if (!empty($conference['category'])): ?>
    <p class="text-muted mb-1">
        <span class="badge bg-secondary"><?php echo htmlspecialchars($conference['category']); ?></span>
    </p>
<?php endif; ?>

                    <p><?php echo nl2br(htmlspecialchars($conference['description'])); ?></p>
                </div>
            </div>
        </div>

        <!-- Checkout card -->
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Confirm Registration</div>

                <div class="card-body">
                    <p class="fs-5">
                        <strong>Total:</strong>
                        $<?php echo number_format((float)$conference['price'], 2); ?>
                    </p>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Name on Ticket</label>
                            <input type="text" name="ticket_name" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Complete Registration
                        </button>
                    </form>

                    <a href="cart.php" class="btn btn-link mt-3 w-100">
                        <i class="bi bi-arrow-left"></i> Back to My Registrations
                    </a>

                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
