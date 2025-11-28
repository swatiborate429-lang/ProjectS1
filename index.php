<?php
require 'db.php';

// Optional DB check
try {
    $stmt = $pdo->query("SELECT 1");
} catch (PDOException $e) {
    die("Database is not available. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Daily Expense Tracker – Home</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(135deg, #4facfe, #00f2fe);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Poppins", Arial, sans-serif;
    }

    .welcome-card {
      background: #ffffff;
      padding: 40px;
      width: 400px;
      border-radius: 20px;
      text-align: center;
      box-shadow: 0px 6px 20px rgba(0,0,0,0.15);
      transition: transform 0.25s ease;
    }

    .welcome-card:hover {
      transform: scale(1.03);
    }

    h1 {
      font-size: 26px;
      font-weight: 700;
      color: #333;
      margin-bottom: 10px;
    }

    p {
      color: #555;
      margin-bottom: 25px;
      font-size: 15px;
    }

    .btn-custom {
      width: 100%;
      font-size: 16px;
      padding: 12px;
      border-radius: 12px;
      font-weight: 600;
    }

    .btn-login {
      background: #007bff;
      color: white;
    }

    .btn-login:hover {
      background: #0056d2;
    }

    .btn-register {
      border: 2px solid #007bff;
      color: #007bff;
      background: white;
    }

    .btn-register:hover {
      background: #007bff;
      color: white;
    }
  </style>
</head>
<body>

<div class="welcome-card">
  <h1>Daily Expense Tracker</h1>
 
  <a href="login.php" class="btn btn-login btn-custom">Login</a>
  <a href="register.php" class="btn btn-register btn-custom mt-3">Register</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
s