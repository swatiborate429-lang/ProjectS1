<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';
$uid = $_SESSION['user_id'];

// Session security
session_regenerate_id(true);
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}
$_SESSION['last_activity'] = time();

// Fetch user details
$stmt = $pdo->prepare("SELECT NAME, EMAIL FROM tbluser WHERE ID = ?");
$stmt->execute([$uid]);   // ✅ FIXED
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Online status
$onlineStatus = (time() - $_SESSION['last_activity'] <= 300) ? 'Online' : 'Offline';

// Dashboard value function
function getExpenseTotal($pdo, $sql, $uid) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$uid]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ?? 0;
}

// Dashboard statistics
$today       = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=? AND DATE(expense_date)=CURDATE()", $uid);
$yesterday   = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=? AND DATE(expense_date)=CURDATE()-INTERVAL 1 DAY", $uid);
$last7       = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=? AND expense_date>=CURDATE()-INTERVAL 6 DAY", $uid);
$last30      = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=? AND expense_date>=CURDATE()-INTERVAL 29 DAY", $uid);
$currentYear = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=? AND YEAR(expense_date)=YEAR(CURDATE())", $uid);
$total       = getExpenseTotal($pdo, "SELECT SUM(amount) AS total FROM expenses WHERE user_id=?", $uid);

// Detect current page
$currentPage = basename($_SERVER['PHP_SELF']);

// Dropdown auto-open logic
$expenseOpen = ($currentPage == "add-expense.php" || $currentPage == "manage-expense.php");

$reportOpen = (
    $currentPage == "day-report.php" ||
    $currentPage == "month-report.php" ||
    $currentPage == "year-report.php"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard – Expense Tracker</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<style>
    /* Online glow effect */
    .online-dot {
        width: 12px;
        height: 12px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 10px #22c55e;
        display: inline-block;
        margin-right: 6px;
    }
</style>

</head>

<body class="bg-gray-100 h-screen flex overflow-hidden">

<!-- Sidebar -->
<div class="w-72 bg-gray-800 text-white flex flex-col items-center py-6">
    
    <div class="mb-6 text-center">
        <h2 class="text-lg font-semibold"><?php echo htmlspecialchars($user['NAME']); ?></h2>
        
        <!-- ONLINE STATUS WITH GREEN DOT -->
        <span class="text-sm flex items-center justify-center mt-2">
            <?php if ($onlineStatus === 'Online'): ?>
                <span class="online-dot"></span>
                <span class="text-green-300 font-semibold">Online</span>
            <?php else: ?>
                <span class="w-3 h-3 bg-red-500 rounded-full mr-2"></span>
                <span class="text-red-300">Offline</span>
            <?php endif; ?>
        </span>
    </div>

    <nav class="w-full space-y-2">

        <!-- Dashboard -->
        <a href="dashboard.php" class="block py-3 px-6 hover:bg-gray-700">🏠 Dashboard</a>

        <!-- Expense Dropdown -->
        <div x-data="{ open: <?php echo $expenseOpen ? 'true' : 'false'; ?> }">
            
            <button @click="open = !open"
                class="flex items-center justify-between w-full py-3 px-6 hover:bg-gray-700">
                <span>💰 Expense</span>

                <svg :class="open ? 'rotate-180' : ''"
                     class="w-5 h-5 transform transition-transform duration-300"
                     fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24">
                     <path d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-show="open" x-transition class="ml-6 space-y-2">
                
                <a href="add-expense.php"
                   class="block py-2 px-4 hover:bg-gray-700 <?php echo ($currentPage=='add-expense.php')?'bg-gray-700':''; ?>">
                   ➕ Add Expense
                </a>

                <a href="manage-expense.php"
                   class="block py-2 px-4 hover:bg-gray-700 <?php echo ($currentPage=='manage-expense.php')?'bg-gray-700':''; ?>">
                   📋 Manage Expense
                </a>

            </div>
        </div>

        <!-- Expense Report Dropdown -->
        <div x-data="{ open: <?php echo $reportOpen ? 'true' : 'false'; ?> }">
            
            <button @click="open = !open"
                class="flex items-center justify-between w-full py-3 px-6 hover:bg-gray-700">
                <span>📊 Expense Report</span>

                <svg :class="open ? 'rotate-180' : ''"
                     class="w-5 h-5 transform transition-transform duration-300"
                     fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24">
                     <path d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-show="open" x-transition class="ml-6 space-y-2">
                
                <a href="day-report.php"
                   class="block py-2 px-4 hover:bg-gray-700 <?php echo ($currentPage=='day-report.php')?'bg-gray-700':''; ?>">
                   📅 Day-wise Report
                </a>

                <a href="month-report.php"
                   class="block py-2 px-4 hover:bg-gray-700 <?php echo ($currentPage=='month-report.php')?'bg-gray-700':''; ?>">
                   📆 Month-wise Report
                </a>

                <a href="year-report.php"
                   class="block py-2 px-4 hover:bg-gray-700 <?php echo ($currentPage=='year-report.php')?'bg-gray-700':''; ?>">
                   🗓 Year-wise Report
                </a>

            </div>
        </div>

        <hr class="border-gray-600 my-4">

        <a href="profile.php" class="block py-3 px-6 hover:bg-gray-700">👤 Profile</a>
        <a href="change-password.php" class="block py-3 px-6 hover:bg-gray-700">⚙ Change Password</a>
        <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700">🚪 Logout</a>

    </nav>
</div>

<!-- Main Content -->
<div class="flex-1 p-10 overflow-y-auto">

    <h1 class="text-4xl font-bold mb-10">📊 Expense Dashboard</h1>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-10">
        <?php
        $cards = [
            ['label' => 'Today', 'value' => $today],
            ['label' => 'Yesterday', 'value' => $yesterday],
            ['label' => 'Last 7 Days', 'value' => $last7],
            ['label' => 'Last 30 Days', 'value' => $last30],
            ['label' => 'Current Year', 'value' => $currentYear],
            ['label' => 'Total', 'value' => $total],
        ];

        foreach ($cards as $card): ?>
        <div class="bg-white shadow-lg rounded-3xl p-6 flex flex-col items-center hover:scale-105 transition-transform">
            <div class="bg-blue-600 text-white text-2xl font-bold rounded-full w-24 h-24 flex items-center justify-center mb-4 shadow-md">
                ₹<?php echo number_format($card['value'],0); ?>
            </div>
            <p class="text-lg font-semibold"><?php echo $card['label']; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

</div>

</body>
</html>
