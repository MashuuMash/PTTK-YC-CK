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

// Banned check 
if ($isLoggedIn && isset($user['role']) && $user['role'] === 'banned') {
    header('Location: banned.php');
    exit();
}

// Fetch warning count for this user
$stmt = $conn->prepare("SELECT COUNT(*) as warn_count FROM UserWarning WHERE userId=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($warnCount);
$stmt->fetch();
$stmt->close();

// Show warning message if session is set
$showWarning = $warnCount > 0;

// Handle search and filter
$search = $_GET['q'] ?? '';
$date = $_GET['date'] ?? '';

$sql = "SELECT * FROM Video WHERE 1";
$params = [];
$types = "";

if ($search) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}
if ($date) {
    $sql .= " AND DATE(created_at) = ?";
    $params[] = $date;
    $types .= "s";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$videos = [];
while ($row = $result->fetch_assoc()) {
    $videos[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Video List</title>
    <style>
        .video-card {
            border: 1px solid #ccc;
            padding: 12px;
            margin-bottom: 20px;
            max-width: 640px;
        }

        .video-link {
            color: blue;
            text-decoration: underline;
            cursor: pointer;
        }

        .navbar-profile {
            display: flex;
            align-items: center;
        }

        .navbar-profile img {
            width: 32px;
            height: 32px;
            object-fit: cover;
            border-radius: 50%;
            margin-left: 8px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Video Feedback</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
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
        </div>
    </nav>
    <form class="mb-3 mt-3" method="GET" id="searchForm" autocomplete="off">
        <div class="input-group" style="max-width: 500px; margin: 0 auto;">
            <input class="form-control" type="search" name="q" id="searchInput"
                style="max-width: 200px; min-width: 120px;" placeholder="Enter title or keyword" aria-label="Search">
            <input class="form-control" type="date" name="date" id="dateInput"
                style="max-width: 160px; min-width: 120px;">
            <button class="btn btn-outline-success" type="submit">Search</button>
        </div>
    </form>
    <div id="videoContainer">
        <?php if (empty($videos)): ?>
            <div class="alert alert-info">No videos found.</div>
        <?php else: ?>
            <?php foreach ($videos as $video): ?>
                <div class="video-card mb-3">
                    <h2>
                        <a href="video.php?videoId=<?= urlencode($video['videoId']) ?>" class="video-link">
                            <?= htmlspecialchars($video['title']) ?>
                        </a>
                    </h2>
                    <video width="600" controls>
                        <source src="<?= htmlspecialchars($video['video_link']) ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    <p><?= htmlspecialchars($video['description']) ?></p>
                    <small>Uploaded at: <?= htmlspecialchars($video['created_at']) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($showWarning): ?>
        <div id="user-warning" class="alert alert-warning alert-dismissible fade show" role="alert"
            style="position:fixed;top:80px;right:20px;z-index:2000;">
            <?php
            if ($warnCount == 1) {
                echo '<strong>Warning:</strong> You have received a warning from the admin. Please follow the guidelines.';
            } elseif ($warnCount == 2) {
                echo '<strong>Final Warning:</strong> You have received a second warning. If you violate the guidelines again, your account will be banned.';
            } elseif ($warnCount > 2) {
                echo '<strong>Multiple Warnings:</strong> You have received multiple warnings. Your account may be banned soon.';
            } else {
                echo '<strong>Notice:</strong> You have a warning on your account.';
            }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"
                onclick="hideUserWarning()"></button>
        </div>
        <script>
            function hideUserWarning() {
                document.getElementById('user-warning').style.display = 'none';
                // Optionally, send AJAX to server to clear the session variable
                fetch('clear_warning.php');
            }
        </script>
        <?php
    // Optionally, unset the session variable so it only shows once per login
    // unset($_SESSION['show_warning_for_user_' . $userId]);
endif;
?>
    <script>
function renderVideos(videos) {
    const container = document.getElementById('videoContainer');
    if (!videos.length) {
        container.innerHTML = '<div class="alert alert-info">No videos found.</div>';
        return;
    }
    container.innerHTML = videos.map(video => `
        <div class="video-card mb-3">
            <h2>
                <a href="video.php?videoId=${encodeURIComponent(video.videoId)}" class="video-link">
                    ${video.title}
                </a>
            </h2>
            <video width="600" controls>
                <source src="${video.video_link}" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <p>${video.description}</p>
            <small>Uploaded at: ${video.created_at}</small>
        </div>
    `).join('');
}

function fetchVideos(q = '', date = '') {
    const params = new URLSearchParams();
    if (q) params.append('q', q);
    if (date) params.append('date', date);

    fetch('get_videos.php?' + params.toString())
        .then(res => res.json())
        .then(renderVideos)
        .catch(() => {
            document.getElementById('videoContainer').innerHTML = '<div class="alert alert-danger">Failed to load videos.</div>';
        });
}

// Initial load
fetchVideos();

// Handle search form submit
document.getElementById('searchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const q = document.getElementById('searchInput').value;
    const date = document.getElementById('dateInput').value;
    fetchVideos(q, date);
});
</script>
</body>

</html>