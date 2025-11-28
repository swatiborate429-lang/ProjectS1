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

// Fetch user data
$stmt = $pdo->prepare("SELECT NAME, EMAIL, PROFILE_PIC FROM tbluser WHERE ID = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$profilePic = $user['PROFILE_PIC'] ?? 'default.png';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($name) || empty($email)) {
        $errors[] = "Name and Email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {

        // Keep old image if user did NOT upload new one
        $fileName = $profilePic;

        // Check for new file upload
        if (!empty($_FILES['profile_pic']['name'])) {

            // Auto-create uploads folder if missing
            if (!is_dir("uploads")) {
                mkdir("uploads", 0777, true);
            }

            $fileTmp  = $_FILES['profile_pic']['tmp_name'];
            $fileName = basename($_FILES['profile_pic']['name']);
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = "Only JPG, JPEG, PNG, or GIF files are allowed.";
            } elseif ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
                $errors[] = "File size must be less than 2MB.";
            } else {
                // Generate unique new filename
                $fileName = uniqid() . "." . $fileType;

                // Final upload
                if (!move_uploaded_file($fileTmp, "uploads/" . $fileName)) {
                    $errors[] = "Failed to upload file.";
                }
            }
        }

        // Update DB only if no errors
        if (empty($errors)) {
            $query = $pdo->prepare("UPDATE tbluser SET NAME = ?, EMAIL = ?, PROFILE_PIC = ? WHERE ID = ?");
            if ($query->execute([$name, $email, $fileName, $uid])) {
                $success = "Profile updated successfully.";

                // Update local variables
                $user['NAME']        = $name;
                $user['EMAIL']       = $email;
                $user['PROFILE_PIC'] = $fileName;

            } else {
                $errors[] = "Failed to update profile.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile – Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

    <style>
        body { background: #f0f2f5; }

        .profile-card {
            max-width: 480px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0px 6px 20px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        .profile-card:hover { transform: scale(1.02); }

        .profile-pic {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0d6efd;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

<div class="profile-card">
    <h2 class="mb-3">My Profile</h2>

    <img src="uploads/<?= htmlspecialchars($user['PROFILE_PIC']) ?>" class="profile-pic">

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger text-start">
            <?php foreach ($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="text-start">

        <label class="form-label mt-3">Full Name</label>
        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($user['NAME']) ?>" required>

        <label class="form-label mt-3">Email Address</label>
        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['EMAIL']) ?>" required>

        <label class="form-label mt-3">Change Profile Picture</label>
        <input type="file" class="form-control" name="profile_pic" accept="image/*">
        <div class="form-text">Max size: 2MB | JPG, PNG, GIF</div>

        <div class="d-flex justify-content-between mt-4">
            <button class="btn btn-primary px-4">Update</button>
            <a href="dashboard.php" class="btn btn-secondary px-4">Back</a>
        </div>
    </form>
</div>

</body>
</html>
