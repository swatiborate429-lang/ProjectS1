<?php
require 'db.php';

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $mob = trim($_POST['mob']);
    $email = trim($_POST['email']);
    $passwordInput = $_POST['password'];

    if (empty($name) || empty($mob) || empty($email) || empty($passwordInput)) {
        $error = "All fields are required.";
    } else {
        $password = password_hash($passwordInput, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("SELECT ID FROM tbluser WHERE EMAIL = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error = "Email already registered.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO tbluser (NAME, MOB, EMAIL, PASSWORD) VALUES (?, ?, ?, ?)");
                $success = $stmt->execute([$name, $mob, $email, $password])
                    ? "Registration successful. <a href='login.php'>Login here</a>"
                    : "Registration failed. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register – Daily Expense Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

<style>
    body {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: "Poppins", sans-serif;
        padding: 20px;
    }

    .register-card {
        background: #fff;
        padding: 35px 40px;
        width: 420px;
        border-radius: 20px;
        box-shadow: 0px 8px 30px rgba(0,0,0,0.15);
        animation: fadeIn 0.4s ease-in-out;
        transition: transform .25s ease;
    }

    .register-card:hover {
        transform: scale(1.03);
    }

    @keyframes fadeIn {
        from {opacity:0; transform: translateY(20px);}
        to {opacity:1; transform: translateY(0);}
    }

    h2 {
        text-align: center;
        margin-bottom: 20px;
        font-weight: 700;
        color: #333;
    }

    input {
        border-radius: 12px !important;
        padding: 12px !important;
        font-size: 15px !important;
    }

    .btn-register {
        background: #007bff;
        color: white;
        font-weight: 600;
        padding: 12px;
        border-radius: 12px;
        margin-top: 10px;
        width: 100%;
        transition: .2s ease;
    }

    .btn-register:hover {
        background: #0056d2;
    }

    .message {
        text-align: center;
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-weight: 600;
    }

    .error {
        background: #ffe5e5;
        color: #d32f2f;
    }

    .success {
        background: #e6ffe6;
        color: #2e7d32;
    }

    .footer-text {
        text-align: center;
        margin-top: 15px;
        font-size: 14px;
    }

    .footer-text a {
        font-weight: 600;
    }
</style>
</head>
<body>

<div class="register-card">

    <h2>Create Account</h2>

    <?php if (!empty($error)): ?>
        <div class="message error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="message success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="name" class="form-control mb-3" placeholder="Full Name" required>

        <input type="text" name="mob" class="form-control mb-3"
               pattern="\d{10}" placeholder="Mobile Number (10 digits)"
               title="Enter 10 digit mobile number" required>

        <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>

        <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>

        <button class="btn btn-register">Register</button>
    </form>

    <div class="footer-text">
        Already have an account? <a href="login.php">Login</a>
    </div>

</div>

</body>
</html>
