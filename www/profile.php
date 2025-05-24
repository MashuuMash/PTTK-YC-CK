<?php
session_start();
require_once 'db.php';
$isLoggedIn = isset($_SESSION['account_id']);
$accountId = $isLoggedIn ? $_SESSION['account_id'] : null;
// Check if user is logged in
if (!isset($_SESSION['account_id'])) {
    header('Location: login.php');
    exit();
}

global $conn;
$accountId = $_SESSION['account_id'];
$message = '';
$message_type = '';

// Fetch user data
$stmt = $conn->prepare("SELECT a.display_name, a.email, a.profile_picture, p.font_size, p.theme, p.note_color FROM account a LEFT JOIN preference p ON a.id = p.account_id WHERE a.id = ?");
$stmt->bind_param("i", $accountId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $newdisplay_name = trim($_POST['display_name']);
    $newEmail = trim($_POST['email']);

    if (empty($newdisplay_name) || empty($newEmail)) {
        $message = 'All fields are required.';
        $message_type = 'danger';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Invalid email format.';
        $message_type = 'danger';
    } else {
        // Check for duplicate email (excluding this user)
        $checkStmt = $conn->prepare("SELECT id FROM account WHERE email = ? AND id != ?");
        $checkStmt->bind_param("si", $newEmail, $accountId);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            $message = 'This email is already in use.';
            $message_type = 'danger';
        } else {
            $updateStmt = $conn->prepare("UPDATE account SET display_name = ?, email = ? WHERE id = ?");
            $updateStmt->bind_param("ssi", $newdisplay_name, $newEmail, $accountId);
            if ($updateStmt->execute()) {
                $message = 'Profile updated successfully.';
                $message_type = 'success';
                $user['display_name'] = $newdisplay_name;
                $user['email'] = $newEmail;
            } else {
                $message = 'Failed to update profile.';
                $message_type = 'danger';
            }
            $updateStmt->close();
        }
        $checkStmt->close();
    }
    // Handle password change if requested
    $changePassword = isset($_POST['current_password']) && !empty($_POST['current_password']);
    if ($changePassword) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmNewPassword = $_POST['confirm_new_password'];

        // Fetch current password hash
        $stmt = $conn->prepare("SELECT password_hash FROM account WHERE id = ?");
        $stmt->bind_param("i", $accountId);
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
            $updateStmt = $conn->prepare("UPDATE account SET display_name = ?, email = ?, password_hash = ? WHERE id = ?");
            $updateStmt->bind_param("sssi", $newdisplay_name, $newEmail, $newPasswordHash, $accountId);
            if ($updateStmt->execute()) {
                $message = 'Password updated successfully.';
                $message_type = 'success';
                $user['display_name'] = $newdisplay_name;
                $user['email'] = $newEmail;
            } else {
                $message = 'Failed to update profile.';
                $message_type = 'danger';
            }
            $updateStmt->close();
        }
    } else {
        // Update profile without changing password
        $updateStmt = $conn->prepare("UPDATE account SET display_name = ?, email = ? WHERE id = ?");
        $updateStmt->bind_param("ssi", $newdisplay_name, $newEmail, $accountId);
        if ($updateStmt->execute()) {
            $message = 'Profile updated successfully.';
            $message_type = 'success';
            $user['display_name'] = $newdisplay_name;
            $user['email'] = $newEmail;
        } else {
            $message = 'Failed to update profile.';
            $message_type = 'danger';
        }
        $updateStmt->close();
    }
}
// Handle preference update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_preferences') {
    $font_size = $_POST['font_size'] ?? 'medium';
    $theme = $_POST['theme'] ?? 'light';
    $note_color = $_POST['note_color'] ?? 'default';

    // Save to preference table (assuming 1:1 account_id)
    $stmt = $conn->prepare("UPDATE preference SET font_size = ?, theme = ?, note_color = ? WHERE account_id = ?");
    $stmt->bind_param("sssi", $font_size, $theme, $note_color, $accountId);
    if ($stmt->execute()) {
        $message = 'Preferences updated!';
        $message_type = 'success';
        // Update $user for immediate display if you fetch preferences into $user
        $user['font_size'] = $font_size;
        $user['theme'] = $theme;
        $user['note_color'] = $note_color;
    } else {
        $message = 'Failed to update preferences.';
        $message_type = 'danger';
    }
    $stmt->close();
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
            $newFileName = 'profile_' . $accountId . '_' . time() . '.' . $fileExt;
            $filePath = $uploadDir . $newFileName;
            $dbFilePath = 'uploads/' . $newFileName;

            if (move_uploaded_file($fileTmp, $filePath)) {
                // Save the file path in the user's profile
                $stmt = $conn->prepare("UPDATE account SET profile_picture = ? WHERE id = ?");
                $stmt->bind_param("si", $dbFilePath, $accountId);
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

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>User Profile</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="/style.css">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="/index.php">Note Program</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ml-auto">
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout.php">Logout</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/sharenote.php">Shared Note</a>
                    </li>
                    <li class="nav-item d-flex align-items-center">
                        <a href="/profile.php" class="nav-link p-0" title="Profile">
                            <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                                alt="Profile" class="rounded-circle ml-2"
                                style="width:32px; height:32px; object-fit:cover;">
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
        <h2>User Profile</h2>

        <?php if ($message): ?>
            <div class="alert alert-<?= htmlspecialchars($message_type) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- View Profile -->
        <div class="section-box">
            <h4>Profile</h4>
            <div style="position: relative; display: inline-block;">
                <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                    alt="Profile Picture" id="profilePic" class="rounded-circle border"
                    style="width: 120px; height: 120px; object-fit: cover; cursor: pointer;"
                    title="Click to change profile picture">
                <form id="profilePicForm" method="POST" enctype="multipart/form-data" style="display: none;">
                    <input type="file" name="profile_picture" id="profilePicInput" accept="image/*">
                    <input type="hidden" name="action" value="update_profile_pic">
                </form>
            </div>
        </div>
        <p><strong>Name:</strong> <?= htmlspecialchars($user['display_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        
        <div class="container mt-5" id="uniq_profile3">
        <!-- Preference Section -->
        <div class="section-box mt-4">
            <h4>Preferences</h4>
            <form method="POST">
                <input type="hidden" name="action" value="update_preferences">
                <div class="form-group">
                    <label for="font_size">Font Size</label>
                    <select name="font_size" id="font_size" class="form-control">
                        <option value="small" <?= (isset($user['font_size']) && $user['font_size'] == 'small') ? 'selected' : '' ?>>Small</option>
                        <option value="medium" <?= (!isset($user['font_size']) || $user['font_size'] == 'medium') ? 'selected' : '' ?>>Medium</option>
                        <option value="large" <?= (isset($user['font_size']) && $user['font_size'] == 'large') ? 'selected' : '' ?>>Large</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="theme">Theme</label>
                    <select name="theme" id="theme" class="form-control">
                        <option value="light" <?= (!isset($user['theme']) || $user['theme'] == 'light') ? 'selected' : '' ?>>Light</option>
                        <option value="dark" <?= (isset($user['theme']) && $user['theme'] == 'dark') ? 'selected' : '' ?>>
                            Dark</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="note_color">Note Color</label>
                    <select name="note_color" id="note_color" class="form-control">
                        <option value="default" <?= (!isset($user['note_color']) || $user['note_color'] == 'default') ? 'selected' : '' ?>>Default</option>
                        <option value="yellow" <?= (isset($user['note_color']) && $user['note_color'] == 'yellow') ? 'selected' : '' ?>>Yellow</option>
                        <option value="blue" <?= (isset($user['note_color']) && $user['note_color'] == 'blue') ? 'selected' : '' ?>>Blue</option>
                        <option value="green" <?= (isset($user['note_color']) && $user['note_color'] == 'green') ? 'selected' : '' ?>>Green</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary" onclick="applyPreferences()">Save Preferences</button>
            </form>
        </div>
        </div>
        <div class="container mt-5" id="uniq_profile1">
            <!-- Edit Profile -->
            <div class="section-box">
                <h4 id="edit_profile">Edit Profile</h4>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label for="display_name">Display Name</label>
                        <input type="text" name="display_name" id="display_name" class="form-control"
                            value="<?= htmlspecialchars($user['display_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control"
                            value="<?= htmlspecialchars($user['email']) ?>" readonly>
                    </div>
                    <div class="form-group form-check">
                        <input type="checkbox" class="form-check-input" id="changePasswordCheck">
                        <label class="form-check-label" for="changePasswordCheck">Change Password</label>
                    </div>
                    <div id="passwordFields" style="display:none;">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" name="current_password" id="current_password" class="form-control"
                                autocomplete="current-password">
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" name="new_password" id="new_password" class="form-control"
                                autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label for="confirm_new_password">Confirm New Password</label>
                            <input type="password" name="confirm_new_password" id="confirm_new_password"
                                class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="/main.js"></script>
</body>

</html>