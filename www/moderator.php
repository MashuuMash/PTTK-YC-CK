<?php
session_start();
require_once 'admin/db.php';

// Check if user is logged in and has Mod role
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role FROM User WHERE userId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || $user['role'] !== 'Mod') {
    header('Location: login.php');
    exit();
}

require_once 'illegalaccess.php';
if (!$user || $user['role'] !== 'Mod') {
    report_illegal_access($conn, $userId, $user['name'] ?? 'Unknown', 'admin.php');
    header('Location: login.php');
    exit();
}
$userName = $user['name'];
$content = '';

// Moderating section only
// Handle warn/ban actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['warn_user'])) {
    $warnUserId = (int)$_POST['user_id'];
    $reason = trim($_POST['reason']);
    $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $contentType = isset($_POST['content_type']) ? $_POST['content_type'] : '';

    // Add warning
    $stmt = $conn->prepare("INSERT INTO UserWarning (userId, reason) VALUES (?, ?)");
    $stmt->bind_param("is", $warnUserId, $reason);
    $stmt->execute();
    $stmt->close();

    $_SESSION['show_warning_for_user_' . $warnUserId] = true;

    // Remove reported content
    if ($contentType === 'video' && isset($_POST['content_id'])) {
        $videoId = (int)$_POST['content_id'];
        $conn->query("DELETE FROM Video WHERE videoId = $videoId");
        $conn->query("UPDATE ReportedVideo SET status='resolved' WHERE reportId = $reportId");
    } elseif ($contentType === 'feedback' && isset($_POST['content_id'])) {
        $feedbackId = (int)$_POST['content_id'];
        $conn->query("DELETE FROM Feedback WHERE feedbackId = $feedbackId");
        $conn->query("UPDATE ReportedFeedback SET status='resolved' WHERE reportId = $reportId");
    }

    $content .= '<div class="alert alert-warning">User warned and content removed.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ban_user'])) {
    $banUserId = (int)$_POST['user_id'];
    $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $contentType = isset($_POST['content_type']) ? $_POST['content_type'] : '';

    // Ban user
    $stmt = $conn->prepare("UPDATE User SET role='banned' WHERE userId=?");
    $stmt->bind_param("i", $banUserId);
    $stmt->execute();
    $stmt->close();

    // Remove reported content
    if ($contentType === 'video' && isset($_POST['content_id'])) {
        $videoId = (int)$_POST['content_id'];
        $conn->query("DELETE FROM Video WHERE videoId = $videoId");
        $conn->query("UPDATE ReportedVideo SET status='resolved' WHERE reportId = $reportId");
    } elseif ($contentType === 'feedback' && isset($_POST['content_id'])) {
        $feedbackId = (int)$_POST['content_id'];
        $conn->query("DELETE FROM Feedback WHERE feedbackId = $feedbackId");
        $conn->query("UPDATE ReportedFeedback SET status='resolved' WHERE reportId = $reportId");
    }

    $content .= '<div class="alert alert-danger">User banned and content removed.</div>';
}

// List reported videos
$content .= '<h2>Reported Videos</h2>';
$result = $conn->query("SELECT rv.*, v.title, u.name AS reporter, v.ownerId, up.name AS uploader
    FROM ReportedVideo rv
    JOIN Video v ON rv.videoId = v.videoId
    JOIN User u ON rv.reporterId = u.userId
    JOIN User up ON v.ownerId = up.userId
    WHERE rv.status = 'pending'
    ORDER BY rv.reportTime DESC");
if ($result->num_rows > 0) {
    $content .= '<table class="table table-bordered"><tr><th>Video</th><th>Uploader</th><th>Reporter</th><th>Reason</th><th>Action</th></tr>';
    while ($row = $result->fetch_assoc()) {
        // Count warnings
        $stmt = $conn->prepare("SELECT COUNT(*) FROM UserWarning WHERE userId=?");
        $stmt->bind_param("i", $row['ownerId']);
        $stmt->execute();
        $stmt->bind_result($warnCount);
        $stmt->fetch();
        $stmt->close();

        $content .= '<tr>
            <td>' . htmlspecialchars($row['title']) . '</td>
            <td>' . htmlspecialchars($row['uploader']) . '</td>
            <td>' . htmlspecialchars($row['reporter']) . '</td>
            <td>' . htmlspecialchars($row['reason']) . '</td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['ownerId'] . '">
                    <input type="hidden" name="reason" value="' . htmlspecialchars($row['reason'], ENT_QUOTES) . '">
                    <input type="hidden" name="report_id" value="' . $row['reportId'] . '">
                    <input type="hidden" name="content_type" value="video">
                    <input type="hidden" name="content_id" value="' . $row['videoId'] . '">
                    <button type="submit" name="warn_user" class="btn btn-warning btn-sm">Warn</button>
                </form>';
        if ($warnCount >= 2) {
            $content .= '
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['ownerId'] . '">
                    <button type="submit" name="ban_user" class="btn btn-danger btn-sm">Ban</button>
                </form>';
        }
        $content .= '</td></tr>';
    }
    $content .= '</table>';
} else {
    $content .= '<div class="alert alert-info">No reported videos.</div>';
}

// List reported feedback
$content .= '<h2>Reported Feedback</h2>';
$result = $conn->query("SELECT rf.*, f.content, u.name AS reporter, f.authorId, a.name AS author
    FROM ReportedFeedback rf
    JOIN Feedback f ON rf.feedbackId = f.feedbackId
    JOIN User u ON rf.reporterId = u.userId
    JOIN User a ON f.authorId = a.userId
    WHERE rf.status = 'pending'
    ORDER BY rf.reportTime DESC");
if ($result->num_rows > 0) {
    $content .= '<table class="table table-bordered"><tr><th>Feedback</th><th>Author</th><th>Reporter</th><th>Reason</th><th>Action</th></tr>';
    while ($row = $result->fetch_assoc()) {
        // Count warnings
        $stmt = $conn->prepare("SELECT COUNT(*) FROM UserWarning WHERE userId=?");
        $stmt->bind_param("i", $row['authorId']);
        $stmt->execute();
        $stmt->bind_result($warnCount);
        $stmt->fetch();
        $stmt->close();

        $content .= '<tr>
            <td>' . htmlspecialchars($row['content']) . '</td>
            <td>' . htmlspecialchars($row['author']) . '</td>
            <td>' . htmlspecialchars($row['reporter']) . '</td>
            <td>' . htmlspecialchars($row['reason']) . '</td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['authorId'] . '">
                    <input type="hidden" name="reason" value="' . htmlspecialchars($row['reason'], ENT_QUOTES) . '">
                    <input type="hidden" name="report_id" value="' . $row['reportId'] . '">
                    <input type="hidden" name="content_type" value="feedback">
                    <input type="hidden" name="content_id" value="' . $row['feedbackId'] . '">
                    <button type="submit" name="warn_user" class="btn btn-warning btn-sm">Warn</button>
                </form>';
        if ($warnCount >= 2) {
            $content .= '
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['authorId'] . '">
                    <button type="submit" name="ban_user" class="btn btn-danger btn-sm">Ban</button>
                </form>';
        }
        $content .= '</td></tr>';
    }
    $content .= '</table>';
} else {
    $content .= '<div class="alert alert-info">No reported feedback.</div>';
}

// List banned users
$content .= '<h2 class="mt-4">Banned Users</h2>';
$result = $conn->query("SELECT userId, name FROM User WHERE role = 'banned'");
if ($result->num_rows > 0) {
    $content .= '<table class="table table-bordered"><tr><th>Name</th><th>Action</th></tr>';
    while ($row = $result->fetch_assoc()) {
        $content .= '<tr>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="appeal_user_id" value="' . $row['userId'] . '">
                    <button type="submit" name="appeal_user" class="btn btn-success btn-sm ">Appeal</button>
                </form>
            </td>
        </tr>';
    }
    $content .= '</table>';
} else {
    $content .= '<div class="alert alert-info">No banned users.</div>';
}

// Handle appeal action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appeal_user'])) {
    $appealUserId = (int)$_POST['appeal_user_id'];
    $stmt = $conn->prepare("UPDATE User SET role='User' WHERE userId=?");
    $stmt->bind_param("i", $appealUserId);
    $stmt->execute();
    $stmt->close();
    $content .= '<div class="alert alert-success">User has been reinstated.</div>';
    header("Location: moderator.php?appealed=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Moderator Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            margin: 0;
            background: #f8f9fa;
        }
        .navbar {
            background-color: #A87E62;
            color: white;
            padding: 15px;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }
        .navbar .navbar-brand {
            color: white;
            font-weight: bold;
        }
        .navbar .nav-link {
            color: white;
        }
        .sidebar {
            height: 100vh;
            background-color: #6a1000;
            color: white;
            padding: 20px;
            position: fixed;
            top: 60px;
            left: 0;
            width: 250px;
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .sidebar a.active, .sidebar a:hover {
            background-color: #5a0e00;
        }
        .content {
            margin-left: 270px;
            margin-top: 80px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                Video Feedback
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <?= htmlspecialchars($userName) ?>!</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar">
        <h4>Moderator Menu</h4>
        <a href="#" class="active">Moderating</a>
    </div>

    <!-- Main Content -->
    <div class="content">
        <?= $content ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>