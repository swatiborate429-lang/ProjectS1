<?php
session_start();
require 'dbconnection.php';
error_reporting(0);

if (empty($_SESSION['detsuid'])) {
    header('Location: logout.php');
    exit();
}

if (isset($_POST['submit'])) {
    $userid = $_SESSION['detsuid'];
    $currentPassword = $_POST['currentpassword'];
    $newPassword = $_POST['newpassword'];

    // Fetch current hashed password from DB
    $stmt = $con->prepare("SELECT Password FROM tbluser WHERE ID = ?");
    $stmt->bind_param("i", $userid);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($hashedPassword);
    $stmt->fetch();

    if ($stmt->num_rows > 0) {
        // Verify old password
        if (password_verify($currentPassword, $hashedPassword)) {
            // Hash new password
            $newHashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            $update = $con->prepare("UPDATE tbluser SET Password = ? WHERE ID = ?");
            $update->bind_param("si", $newHashedPassword, $userid);

            if ($update->execute()) {
                $msg = "Your password was successfully changed.";
            } else {
                $msg = "Error updating password. Please try again.";
            }
            $update->close();
        } else {
            $msg = "Your current password is wrong.";
        }
    } else {
        $msg = "User not found.";
    }
    $stmt->close();
}
?>