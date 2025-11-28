<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';

$uid = $_SESSION['user_id'];
$errors = [];
$success = "";

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword  = $_POST['current_password'] ?? '';
    $newPassword      = $_POST['new_password'] ?? '';
    $confirmPassword  = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT PASSWORD FROM tbluser WHERE ID = ?");
    $stmt->execute([$uid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($currentPassword, $user['PASSWORD'])) {
        $errors[] = "Current password is incorrect.";
    } elseif (strlen($newPassword) < 6) {
        $errors[] = "New password must be at least 6 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = "New password and confirmation do not match.";
    } else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE tbluser SET PASSWORD = ? WHERE ID = ?");
        $update->execute([$hashed, $uid]);

        $success = "Password updated successfully.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password – Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ⭐ CONTAINER COLOR FIXED */
        .password-card {
            width: 420px;
            background: white;  /* YOUR COLOR */
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0px 6px 20px rgba(0,0,0,0.15);
            color: #00c6ff; /* text visible */
        }

        h2 {
            font-weight: bold;
            text-align: center;
            margin-bottom: 25px;
            color: black;
        }

        label {
            color: black;
            font-weight: 500;
        }

        .form-control {
            background: rgba(255,255,255,0.25);
            border: solid;
            color: #00c6ff;
			
        }

        .form-control::placeholder {
            color: #e7e7e7;
        }

        .btn-primary {
            background: #00c6ff;
            border: solid;
            border-radius: 10px;
			
        }

        .btn-secondary {
            background: #555;
            border: solid;
            border-radius: 10px;
			
        }
    </style>
</head>
<body>

<div class="password-card">

    <h2>Change Password</h2>

    <?php if ($success): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?>
                <div><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <label class="form-label mt-2">Current Password</label>
        <input type="password" class="form-control" name="current_password" required>

        <label class="form-label mt-3">New Password</label>
        <input type="password" class="form-control" name="new_password" required>

        <label class="form-label mt-3">Confirm New Password</label>
        <input type="password" class="form-control" name="confirm_password" required>

        <div class="d-flex justify-content-between mt-4">
            <button type="submit" class="btn btn-primary">Update Password</button>
            <a href="dashboard.php" class="btn btn-secondary">Back</a>
        </div>
    </form>

</div>

</body>
</html>
