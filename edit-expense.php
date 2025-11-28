<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$uid = $_SESSION['user_id'];

// Check if ID exists
if (!isset($_GET['id'])) {
    die("No expense ID provided.");
}

$expense_id = $_GET['id'];

// Fetch expense data
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$expense_id, $uid]);
$expense = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$expense) {
    die("Expense not found or unauthorized.");
}

// Update expense
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $expense_date = $_POST['expense_date'];

    $update = $pdo->prepare("UPDATE expenses SET amount = ?, category = ?, description = ?, expense_date = ? WHERE id = ? AND user_id = ?");
    $update->execute([$amount, $category, $description, $expense_date, $expense_id, $uid]);

    header("Location: manage-expense.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Expense</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card p-4">
        <h3>Edit Expense</h3>

        <form method="POST">
            <label class="form-label">Amount</label>
            <input type="number" name="amount" class="form-control" value="<?= $expense['amount'] ?>" required>

            <label class="form-label mt-3">Category</label>
            <input type="text" name="category" class="form-control" value="<?= $expense['category'] ?>" required>

            <label class="form-label mt-3">Description</label>
            <input type="text" name="description" class="form-control" value="<?= $expense['description'] ?>" required>

            <label class="form-label mt-3">Date</label>
            <input type="date" name="expense_date" class="form-control" value="<?= $expense['expense_date'] ?>" required>

            <button class="btn btn-primary mt-4">Update</button>
            <a href="manage-expense.php" class="btn btn-secondary mt-4">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>
