<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$uid = $_SESSION['user_id'];

// Fetch expenses
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE user_id = ? ORDER BY expense_date DESC");
$stmt->execute([$uid]);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle update request
$editData = null;

if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $editStmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
    $editStmt->execute([$eid, $uid]);
    $editData = $editStmt->fetch(PDO::FETCH_ASSOC);
}

// Update Form Submit
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_expense'])) {
    $id = $_POST['id'];
    $amount = $_POST['amount'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $expense_date = $_POST['expense_date'];

    if ($amount <= 0) {
        $error = "Amount must be greater than zero.";
    } else {
        $update = $pdo->prepare("
            UPDATE expenses SET amount=?, category=?, description=?, expense_date=? 
            WHERE id=? AND user_id=?
        ");
        $update->execute([$amount, $category, $description, $expense_date, $id, $uid]);
        $success = "Expense updated successfully!";

        // Reload page without edit parameter
        header("Location: manage-expenses.php?updated=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Expenses – Expense Tracker</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    body {
        background: linear-gradient(135deg, #00c6ff, #0072ff);
        min-height: 100vh;
        padding: 40px;
    }

    .table-container {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    }

    .btn-edit { background: #0d6efd; color: white; }
    .btn-delete { background: #dc3545; color: white; }

    /* Edit Panel */
    .edit-panel {
        background: rgb(55, 75, 143); /* ✔ Same as Add Expense */
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        color: white;
        margin-bottom: 30px;
        display: <?php echo $editData ? 'block' : 'none'; ?>;
    }

    .form-control {
        background: rgba(255,255,255,0.25);
        border: none;
        color: white;
    }

    .form-control::placeholder { color: #e2e2e2; }
</style>

</head>
<body>


<div class="container">

    <!-- Success message after update -->
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success text-center">Expense updated successfully!</div>
    <?php endif; ?>

    <!-- EDIT PANEL -->
    <?php if ($editData): ?>
    <div class="edit-panel">
        <h3 class="text-center mb-3">Edit Expense</h3>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $editData['id']; ?>">

            <label>Amount (₹)</label>
            <input type="number" name="amount" class="form-control" value="<?= $editData['amount']; ?>" required>

            <label class="mt-2">Category</label>
            <input type="text" name="category" class="form-control" value="<?= $editData['category']; ?>" required>

            <label class="mt-2">Description</label>
            <textarea name="description" class="form-control" required><?= $editData['description']; ?></textarea>

            <label class="mt-2">Date</label>
            <input type="date" name="expense_date" class="form-control" value="<?= $editData['expense_date']; ?>" required>

            <div class="d-flex justify-content-between mt-3">
                <button type="submit" name="update_expense" class="btn btn-light">Update</button>
                <a href="manage-expenses.php" class="btn btn-dark">Cancel</a>
            </div>
        </form>
    </div>
    <?php endif; ?>


    <!-- MAIN TABLE -->
    <div class="table-container">
        <h2 class="mb-4">Manage Expenses</h2>

        <table class="table table-hover table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Amount</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th width="180">Actions</th>
                </tr>
            </thead>
            <tbody>

            <?php if (empty($expenses)): ?>
                <tr><td colspan="6" class="text-center text-muted">No expenses found.</td></tr>
            <?php else: ?>
                <?php $i = 1; foreach ($expenses as $row): ?>
                <tr>
                    <td><?= $i++; ?></td>
                    <td>₹<?= number_format($row['amount'], 2); ?></td>
                    <td><?= htmlspecialchars($row['category']); ?></td>
                    <td><?= htmlspecialchars($row['description']); ?></td>
                    <td><?= htmlspecialchars($row['expense_date']); ?></td>
                    <td>
                        <a href="manage-expenses.php?edit=<?= $row['id']; ?>" class="btn btn-sm btn-edit">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </a>

                        <a href="delete-expense.php?id=<?= $row['id']; ?>" 
                           class="btn btn-sm btn-delete"
                           onclick="return confirm('Are you sure you want to delete this expense?');">
                            <i class="fa-solid fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

</body>
</html>
