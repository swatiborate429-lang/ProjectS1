<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';
$uid = $_SESSION['user_id'];

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $expense_date = $_POST['expense_date'] ?? '';

    if (empty($amount) || empty($category) || empty($description) || empty($expense_date)) {
        $message = "All fields are required.";
    } elseif (!is_numeric($amount) || (float)$amount <= 0) {
        $message = "Enter a valid amount greater than zero.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO expenses (user_id, amount, category, description, expense_date)
                               VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$uid, $amount, $category, $description, $expense_date])) {
            header("Location: dashboard.php");
            exit();
        } else {
            $message = "Failed to save expense. Try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Expense | Expense Tracker</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    body {
        background: linear-gradient(135deg, #00c6ff, #0072ff); /* SAME AS LOGOUT PAGE */
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Segoe UI', sans-serif;
        margin: 0;
    }

    .main-box {
        background: #ffffff;
        padding: 40px;
        width: 450px;
        border-radius: 14px;
        box-shadow: 0px 7px 25px rgba(0,0,0,0.18);
        animation: fadeIn 0.4s ease-in-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .btn-primary {
        background: #007bff;
        border: none;
        font-size: 16px;
    }
    .btn-primary:hover {
        background: #0069d9;
    }

    .back-btn {
        border: 1px solid #007bff;
        color: #007bff;
    }
    .back-btn:hover {
        background: #007bff;
        color: white;
    }
</style>
</head>
<body>

<div class="main-box">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold m-0">➕ Add Expense</h3>

        <a href="dashboard.php" class="btn back-btn btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label">Amount (₹)</label>
            <input type="number" name="amount" step="0.01" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category" class="form-select" required>
                <option value="" disabled selected>Select Category</option>
                <option>Food</option>
                <option>Transport</option>
                <option>Shopping</option>
                <option>Entertainment</option>
                <option>Utilities</option>
                <option>Health</option>
                <option>Education</option>
                <option>Other</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Expense Date</label>
            <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
        </div>

        <button class="btn btn-primary w-100 mt-2">Save Expense</button>

    </form>

</div>

</body>
</html>
