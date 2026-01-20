<?php
session_start();
require_once 'db_connect.php'; //Use the shared DB connection

//check 'user_role' (set by login.php) instead of 'is_admin'
if (empty($_SESSION['user_id']) || empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    //if not admin, send to login
    header('Location: login.php');
    exit;
}

$pdo = connect_db();
$activePage = 'admin';
$message = '';

//Handle Create Conference (saving to 'products' table)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_conference'])) {
    $title       = trim($_POST['title'] ?? '');
    $category    = trim($_POST['category'] ?? ''); // Was 'location', now 'category'
    $price       = (float) ($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($title !== '') {
        try {
            //insert into the correctly named table
            $stmt = $pdo->prepare("
                INSERT INTO products (title, category, price, description)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$title, $category, $price, $description]);
            $message = "Conference created successfully!";
        } catch (Exception $e) {
            $message = "Error creating conference: " . $e->getMessage();
        }
    }
}


$stmt = $pdo->query("SELECT * FROM products ORDER BY product_id DESC");
$conferences = $stmt->fetchAll(PDO::FETCH_ASSOC);

//view attendees logic
$attendees = [];
$selectedConference = null;
if (isset($_GET['view_attendees'])) {
    $cid = (int) $_GET['view_attendees'];

    $cstmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $cstmt->execute([$cid]);
    $selectedConference = $cstmt->fetch(PDO::FETCH_ASSOC);

    if ($selectedConference) {
        $astmt = $pdo->prepare("
            SELECT u.username, u.email, r.created_at
            FROM registrations r
            JOIN users u ON r.user_id = u.user_id
            WHERE r.conference_id = ?
            ORDER BY r.created_at DESC
        ");
        $astmt->execute([$cid]);
        $attendees = $astmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Conference Hub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="products.php">ConferenceHub</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="products.php">All Conferences</a></li>
                <li class="nav-item"><a class="nav-link fw-bold" href="admin.php">Admin Panel</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <h1 class="mb-3">Admin Panel</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-5 mb-4">
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-plus-circle"></i> Create New Conference
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="create_conference" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Conference Title *</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. AI Summit 2025">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g. Technology, Health">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Price (USD)</label>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" rows="3" class="form-control"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save"></i> Save Conference
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7 mb-4">
            
            <?php if ($selectedConference): ?>
                <div class="card mb-4 border-primary">
                    <div class="card-header bg-primary text-white">
                        Attendees for: <strong><?php echo htmlspecialchars($selectedConference['title']); ?></strong>
                        <a href="admin.php" class="btn btn-sm btn-light float-end" style="line-height: 1;">Close</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($attendees)): ?>
                            <p class="p-3 mb-0 text-muted">No registrations yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendees as $a): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($a['username']); ?></td>
                                                <td><?php echo htmlspecialchars($a['email']); ?></td>
                                                <td><?php echo htmlspecialchars($a['created_at']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header">
                    <i class="bi bi-list-ul"></i> Existing Conferences
                </div>
                <div class="card-body p-0">
                    <?php if (empty($conferences)): ?>
                        <p class="p-3 text-muted mb-0">No conferences found in 'products' table.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($conferences as $conf): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($conf['title']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars($conf['category']); ?>
                                            </span>
                                        </td>
                                        <td>$<?php echo number_format((float)$conf['price'], 2); ?></td>
                                        <td>
                                            <a href="admin.php?view_attendees=<?php echo $conf['product_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                Attendees
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>