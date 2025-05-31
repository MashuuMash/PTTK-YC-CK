<?php
session_start();
require_once 'admin/db.php';

// Login check
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;
$user = null;
if ($isLoggedIn) {
    $stmt = $conn->prepare("SELECT profile_picture, name FROM User WHERE userId = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}

// Role check
$user = null;
$userRole = null;
if ($isLoggedIn) {
    $stmt = $conn->prepare("SELECT profile_picture, name, role FROM User WHERE userId = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $userRole = $user['role'] ?? null;
    $stmt->close();
}


$message = '';

$message_type = '';

// Fetch user data
$stmt = $conn->prepare("SELECT name, email, profile_picture FROM User WHERE userId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $newName = trim($_POST['name']);
    $newEmail = trim($_POST['email']);

    if (empty($newName) || empty($newEmail)) {
        $message = 'All fields are required.';
        $message_type = 'danger';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Invalid email format.';
        $message_type = 'danger';
    } else {
        // Check for duplicate email
        $checkStmt = $conn->prepare("SELECT userId FROM User WHERE email = ? AND userId != ?");
        $checkStmt->bind_param("si", $newEmail, $userId);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            $message = 'This email is already in use.';
            $message_type = 'danger';
        } else {
            $updateStmt = $conn->prepare("UPDATE User SET name = ?, email = ? WHERE userId = ?");
            $updateStmt->bind_param("ssi", $newName, $newEmail, $userId);
            if ($updateStmt->execute()) {
                $message = 'Profile updated successfully.';
                $message_type = 'success';
                $user['name'] = $newName;
                $user['email'] = $newEmail;
            } else {
                $message = 'Failed to update profile.';
                $message_type = 'danger';
            }
            $updateStmt->close();
        }
        $checkStmt->close();
    }

    // Only process password change if all password fields are filled
    $changePassword = !empty($_POST['current_password']) || !empty($_POST['new_password']) || !empty($_POST['confirm_new_password']);
    if ($changePassword) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmNewPassword = $_POST['confirm_new_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmNewPassword)) {
            $message = 'Please fill in all password fields to change your password.';
            $message_type = 'danger';
        } else {
            // Fetch current password hash
            $stmt = $conn->prepare("SELECT password_hash FROM User WHERE userId = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stmt->bind_result($password_hash);
            $stmt->fetch();
            $stmt->close();

            if (!password_verify($currentPassword, $password_hash)) {
                $message = 'Current password is incorrect.';
                $message_type = 'danger';
            } elseif ($newPassword !== $confirmNewPassword) {
                $message = 'New passwords do not match.';
                $message_type = 'danger';
            } elseif (strlen($newPassword) < 6) {
                $message = 'New password must be at least 6 characters.';
                $message_type = 'danger';
            } else {
                // Update password
                $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $updateStmt = $conn->prepare("UPDATE User SET name = ?, email = ?, password_hash = ? WHERE userId = ?");
                $updateStmt->bind_param("sssi", $newName, $newEmail, $newPasswordHash, $userId);
                if ($updateStmt->execute()) {
                    // Redirect to avoid resubmission
                    header("Location: profile.php?success=password");
                    exit();
                } else {
                    $message = 'Failed to update profile.';
                    $message_type = 'danger';
                }
                $updateStmt->close();
            }
        }
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile_pic') {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['profile_picture']['tmp_name'];
        $fileName = basename($_FILES['profile_picture']['name']);
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileExt, $allowed)) {
            $message = 'Invalid file type. Allowed: jpg, jpeg, png, gif, webp.';
            $message_type = 'danger';
        } else {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);
            $newFileName = 'profile_' . $userId . '_' . time() . '.' . $fileExt;
            $filePath = $uploadDir . $newFileName;
            $dbFilePath = 'uploads/' . $newFileName;

            if (move_uploaded_file($fileTmp, $filePath)) {
                // Save the file path in the user's profile
                $stmt = $conn->prepare("UPDATE User SET profile_picture = ? WHERE userId = ?");
                $stmt->bind_param("si", $dbFilePath, $userId);
                $stmt->execute();
                $stmt->close();

                // Update $user for immediate display
                $user['profile_picture'] = $dbFilePath;
                $message = 'Profile picture updated!';
                $message_type = 'success';
            } else {
                $message = 'Failed to upload file.';
                $message_type = 'danger';
            }
        }
    } else {
        $message = 'No file uploaded or upload error.';
        $message_type = 'danger';
    }
}

// Show success message after redirect
if (isset($_GET['success']) && $_GET['success'] === 'password') {
    $message = 'Password updated successfully.';
    $message_type = 'success';
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Profile</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="pro-body">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
        <a class="navbar-brand" href="index.php">Video Feedback</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="managevideo.php">Manage Videos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="group.php">Group</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="survey_user.php">Survey</a>
                    </li>
                    <?php if ($userRole === 'Webowner'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/admin.php">Dashboard</a>
                        </li>
                    <?php endif; ?>
                    <?php if ($userRole === 'Mod'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/moderator.php">Dashboard</a>
                            </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout.php">Logout</a>
                    </li>
                    <li class="nav-item navbar-profile d-flex align-items-center">
                        <a href="/profile.php" class="nav-link p-0" title="Profile">
                            <span class="text-white ms-2">Welcome, <?= htmlspecialchars($user['name'] ?? '') ?></span>
                            <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                                alt="Profile" class="rounded-circle" style="width:32px; height:32px; object-fit:cover;">
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <div class="container mt-5" id="uniq_profile2">
    <div class="row justify-content-center">
        <!-- Profile Card -->
        <div class="col-md-5 mb-4">
            <div class="card profile-card shadow-sm">
                <div class="card-body text-center">
                    <div style="position: relative; display: inline-block;">
                        <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                            alt="Profile Picture" id="profilePic" class="rounded-circle border mb-3"
                            style="width: 120px; height: 120px; object-fit: cover; cursor: pointer;"
                            title="Click to change profile picture">                      
                        <form id="profilePicForm" method="POST" enctype="multipart/form-data" style="display: none;">
                            <input type="file" name="profile_picture" id="profilePicInput" accept="image/*">
                            <input type="hidden" name="action" value="update_profile_pic">
                        </form>
                    </div>
                    <h4 class="mt-2"><?= htmlspecialchars($user['name']) ?></h4>
                    <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                </div>
            </div>
        </div>
        <!-- Edit Profile Card -->
        <div class="col-md-7">
            <div class="card edit-profile shadow-sm">
                <div class="card-body">
                    <h4 id="edit_profile" class="mb-3">Edit Profile</h4>
                    <?php if ($message): ?>
                        <div class="alert alert-<?= htmlspecialchars($message_type) ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label for="name" class="form-label">Display Name</label>
                            <input type="text" name="name" id="name" class="form-control"
                                value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control"
                                value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="changePasswordCheck">
                            <label class="form-check-label" for="changePasswordCheck">Change Password</label>
                        </div>
                        <div id="passwordFields" style="display:none;">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" name="current_password" id="current_password" class="form-control"
                                    autocomplete="current-password">
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" name="new_password" id="new_password" class="form-control"
                                    autocomplete="new-password">
                            </div>
                            <div class="mb-3">
                                <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_new_password" id="confirm_new_password"
                                    class="form-control" autocomplete="new-password">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
    <!-- Bootstrap 5 JS (no jQuery needed) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide password fields
        document.getElementById('changePasswordCheck').addEventListener('change', function () {
            document.getElementById('passwordFields').style.display = this.checked ? '' : 'none';
        });
        // Profile picture click
        document.getElementById('profilePic').addEventListener('click', function () {
            document.getElementById('profilePicInput').click();
        });
        document.getElementById('profilePicInput').addEventListener('change', function () {
            document.getElementById('profilePicForm').submit();
        });
    </script>
</body>
</html>