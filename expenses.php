<?php
session_start();
header("Content-Type: application/json");

require '../db.php'; // adjust path if needed

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

$uid = $_SESSION['user_id'];

function getTotal($pdo, $sql, $uid) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$uid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (float) ($row['total'] ?? 0);
}

echo json_encode([
    "today"       => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=? AND DATE(expense_date) = CURDATE()", $uid),
    "yesterday"   => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=? AND DATE(expense_date) = CURDATE() - INTERVAL 1 DAY", $uid),
    "last7"       => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=? AND expense_date >= CURDATE() - INTERVAL 6 DAY", $uid),
    "last30"      => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=? AND expense_date >= CURDATE() - INTERVAL 29 DAY", $uid),
    "currentYear" => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=? AND YEAR(expense_date) = YEAR(CURDATE())", $uid),
    "total"       => getTotal($pdo, "SELECT SUM(amount) as total FROM expenses WHERE user_id=?", $uid),
]);
