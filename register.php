<?php
//register.php - Creates new user accounts
session_start();
require_once 'db_connect.php';

function validate_registration($data) {
    $errors = [];

    if (empty($data['username'])) { $errors[] = "Username is required."; }
    if (empty($data['email'])) { $errors[] = "Email is required."; }
    if (empty($data['password'])) { $errors[] = "Password is required."; }
    elseif (strlen($data['password']) < 6) { $errors[] = "Password must be at least 6 characters."; }
    if ($data['password'] !== $data['confirm_password']) {
        $errors[] = "Passwords do not match.";
    }

    return $errors;
}

function create_user($data) {
    $pdo = connect_db();

    $check = $pdo->prepare("SELECT user_id FROM users WHERE username = :u LIMIT 1");
    $check->execute([':u' => $data['username']]);
    if ($check->fetch()) {
        return ["Username already taken."];
    }

    $hashed = password_hash($data['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, email, user_role)
        VALUES (:u, :p, :e, 'user')
    ");

    $stmt->execute([
        ':u' => $data['username'],
        ':p' => $hashed,
        ':e' => $data['email']
    ]);

    return [];
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'username'         => trim($_POST['username'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'password'         => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
    ];

    $errors = validate_registration($formData);

    if (empty($errors)) {
        $errors = create_user($formData);
        if (empty($errors)) {
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - ConferenceHub</title>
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
                    <li class="nav-item"><a class="nav-link active" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container d-flex justify-content-center align-items-center" style="min-height:80vh;">
    <div class="col-md-6">
        <div class="card shadow-sm p-4">
            <h2 class="text-center mb-3">Create Account</h2>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    Account created successfully!
                    <a href="login.php" class="alert-link">Click here to login.</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $e): ?>
                        <div><?php echo htmlspecialchars($e); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Register
                </button>
            </form>

            <p class="mt-3 text-center">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
