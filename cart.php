<?php
//cart.php - Manages cart (conference registrations)
session_start();
require_once 'db_connect.php';

//Add a product to the user's cart
function add_to_cart($user_id, $product_id, $qty = 1) {
    $pdo = connect_db();

    $stmt = $pdo->prepare("SELECT cart_id, quantity FROM cart
                           WHERE user_id = :u AND product_id = :p");
    $stmt->execute([':u' => $user_id, ':p' => $product_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        $newQty = $existing['quantity'] + $qty;
        $update = $pdo->prepare("UPDATE cart SET quantity = :q WHERE cart_id = :id");
        $update->execute([':q' => $newQty, ':id' => $existing['cart_id']]);
    } else {
        $insert = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity)
                                 VALUES (:u, :p, :q)");
        $insert->execute([':u' => $user_id, ':p' => $product_id, ':q' => $qty]);
    }
}

//Remove one cart row completely
function remove_from_cart($user_id, $cart_id) {
    $pdo = connect_db();
    $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = :id AND user_id = :u");
    $stmt->execute([':id' => $cart_id, ':u' => $user_id]);
}

//Update quantities for all items
function update_cart($user_id, $quantities) {
    $pdo = connect_db();
    foreach ($quantities as $cart_id => $qty) {
        $qty = (int) $qty;
        if ($qty <= 0) {
            remove_from_cart($user_id, $cart_id);
        } else {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = :q
                                   WHERE cart_id = :id AND user_id = :u");
            $stmt->execute([':q' => $qty, ':id' => $cart_id, ':u' => $user_id]);
        }
    }
}

//fetch all cart items with product info
function get_cart_items($user_id) {
    $pdo = connect_db();
    $sql = "SELECT c.cart_id, c.quantity,
                   p.product_id, p.title, p.price
            FROM cart c
            JOIN products p ON c.product_id = p.product_id
            WHERE c.user_id = :u";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u' => $user_id]);
    return $stmt->fetchAll();
}

//require login to use cart
if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

//handle add/remove actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = (int) $_GET['id'];

    if ($action === 'add') {
        add_to_cart($user_id, $id);
        header("Location: cart.php");
        exit;
    } elseif ($action === 'remove') {
        remove_from_cart($user_id, $id);
        header("Location: cart.php");
        exit;
    }
}

//handle quantity updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantity'])) {
    update_cart($user_id, $_POST['quantity']);
    header("Location: cart.php");
    exit;
}

$items = get_cart_items($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Registrations - ConferenceHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
                <li class="nav-item"><a class="nav-link" href="products.php">All Conferences</a></li>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="cart.php">My Registrations</a></li>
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
    <h1 class="mb-4">My Registrations (Cart)</h1>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">Your cart is empty. <a href="products.php">Browse Conferences</a></div>
    <?php else: ?>
        <form method="post" action="cart.php">
            <div class="card shadow-sm">
                <div class="card-body">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Conference</th>
                                <th style="width: 120px;">Quantity</th>
                                <th style="width: 120px;">Price</th>
                                <th style="width: 120px;">Subtotal</th>
                                <th style="width: 100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $total = 0;
                            foreach ($items as $item):
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                                    <td>
                                        <input type="number"
                                               class="form-control form-control-sm"
                                               name="quantity[<?php echo $item['cart_id']; ?>]"
                                               value="<?php echo (int)$item['quantity']; ?>"
                                               min="0">
                                    </td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                    <td>$<?php echo number_format($subtotal, 2); ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-danger"
                                           href="cart.php?action=remove&id=<?php echo $item['cart_id']; ?>">
                                            Remove
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <button class="btn btn-outline-secondary" type="submit">Update Cart</button>
                        <h4 class="mb-0">Total: $<?php echo number_format($total, 2); ?></h4>
                    </div>

                    <div class="mt-3 text-end">
                        <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
