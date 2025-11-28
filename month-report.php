<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';
$uid = $_SESSION['user_id'];

$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

// Fetch expenses
$stmt = $pdo->prepare("
    SELECT * FROM expenses 
    WHERE user_id = ? AND YEAR(expense_date) = ? AND MONTH(expense_date) = ?
");
$stmt->execute([$uid, $year, $month]);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total
$sumStmt = $pdo->prepare("
    SELECT SUM(amount) AS total FROM expenses 
    WHERE user_id = ? AND YEAR(expense_date) = ? AND MONTH(expense_date) = ?
");
$sumStmt->execute([$uid, $year, $month]);
$total = $sumStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Month Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        canvas { height: 180px !important; }
        .compact-box { padding: 12px !important; }
        table th, table td { padding: 6px !important; }
    </style>
</head>

<body class="bg-gray-100 p-4">

<a href="dashboard.php" class="bg-gray-700 text-white px-3 py-1 rounded hover:bg-gray-900 text-sm">
⬅ Back
</a>

<h1 class="text-xl font-bold mt-4 mb-3">📆 Month Report</h1>

<!-- Filters -->
<form method="GET" class="flex gap-2 mb-4">
    <select name="month" class="border px-2 py-1 rounded text-sm">
        <?php
        for ($m = 1; $m <= 12; $m++) {
            $selected = ($m == $month) ? "selected" : "";
            echo "<option value='$m' $selected>".date('F', mktime(0,0,0,$m,1))."</option>";
        }
        ?>
    </select>

    <select name="year" class="border px-2 py-1 rounded text-sm">
        <?php
        for ($y = date('Y'); $y >= 2000; $y--) {
            $selected = ($y == $year) ? "selected" : "";
            echo "<option value='$y' $selected>$y</option>";
        }
        ?>
    </select>

    <button class="bg-blue-600 text-white px-3 py-1 text-sm rounded hover:bg-blue-800">
        Go
    </button>
</form>

<!-- Search -->
<input type="text" id="searchBox" placeholder="Search..."
       class="border px-3 py-1 rounded mb-3 text-sm w-full">

<!-- Charts -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
    <canvas id="barChart" class="compact-box bg-white shadow rounded"></canvas>
    <canvas id="pieChart" class="compact-box bg-white shadow rounded"></canvas>
    <canvas id="lineChart" class="compact-box bg-white shadow rounded"></canvas>
</div>

<!-- Export Buttons -->
<div class="flex gap-2 mb-3">
    <a href="export-month-pdf.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>"
       class="bg-red-600 text-white px-3 py-1 text-sm rounded hover:bg-red-800">PDF</a>

    <a href="export-month-excel.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>"
       class="bg-green-600 text-white px-3 py-1 text-sm rounded hover:bg-green-800">Excel</a>
</div>

<!-- Table -->
<div class="bg-white shadow rounded p-3 overflow-x-auto compact-box">
    <table id="expenseTable" class="w-full text-sm">
        <thead>
            <tr class="bg-gray-200 text-left">
                <th>#</th>
                <th>Category</th>
                <th>Description</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if (empty($expenses)) {
                echo "<tr><td colspan='4' class='text-gray-500 p-2'>No data</td></tr>";
            }

            $i = 1;
            foreach ($expenses as $exp): ?>
                <tr class="border-b">
                    <td><?php echo $i++; ?></td>
                    <td><?php echo $exp['category']; ?></td>
                    <td><?php echo $exp['description']; ?></td>
                    <td class="font-bold text-blue-700">₹<?php echo $exp['amount']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// Search
document.getElementById('searchBox').addEventListener('keyup', function () {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#expenseTable tbody tr");
    rows.forEach(row => row.style.display = row.innerText.toLowerCase().includes(filter) ? '' : 'none');
});

// Chart Data
const categories = <?php echo json_encode(array_column($expenses, 'category')); ?>;
const amounts = <?php echo json_encode(array_column($expenses, 'amount')); ?>;

// Bar Chart
new Chart(document.getElementById("barChart"), {
    type: "bar",
    data: { labels: categories, datasets: [{ data: amounts }] }
});

// Pie Chart
new Chart(document.getElementById("pieChart"), {
    type: "pie",
    data: { labels: categories, datasets: [{ data: amounts }] }
});

// Line Chart
new Chart(document.getElementById("lineChart"), {
    type: "line",
    data: { labels: categories, datasets: [{ data: amounts }] }
});
</script>

</body>
</html>
