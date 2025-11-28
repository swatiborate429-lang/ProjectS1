<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Fetch user
    $stmt = $pdo->prepare("SELECT ID, PASSWORD FROM tbluser WHERE EMAIL = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['PASSWORD'])) {
        $_SESSION['user_id'] = $user['ID'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login – Daily Expense Tracker</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: "Poppins", sans-serif;
        }

        .login-card {
            background: #fff;
            width: 380px;
            padding: 35px 40px;
            border-radius: 20px;
            box-shadow: 0px 6px 20px rgba(0,0,0,0.15);
            transition: transform 0.25s ease;
        }

        .login-card:hover {
            transform: scale(1.03);
        }

        h2 {
            font-weight: 700;
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }

        .btn-login {
            background: #007bff;
            color: #fff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px;
            font-size: 16px;
        }

        .btn-login:hover {
            background: #0056d2;
        }

        .input-group input {
            border-radius: 12px !important;
            padding: 12px;
        }

        .small-link {
            font-size: 14px;
        }

        .login-footer {
            margin-top: 15px;
            font-size: 14px;
            text-align: center;
        }

        .login-footer a {
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="login-card">

    <h2>Welcome Back</h2>

    <!-- Error -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Login form -->
    <form method="POST">

        <div class="mb-3">
            <input type="email" name="email" class="form-control" placeholder="Enter Email" required>
        </div>

        <div class="mb-3">
            <input type="password" name="password" class="form-control" placeholder="Enter Password" required>
        </div>

        <div class="d-flex justify-content-between mb-3">
            <a href="forgot-password.php" class="small-link">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-login w-100">Login</button>
    </form>

    <div class="login-footer">
        Don’t have an account? <a href="register.php">Register</a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
