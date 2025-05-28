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
                <li>
                    <a href="/managevideo.php" class="nav-link p-0" title="Manage Videos">
                            <span class="text-white ms-2">Manage Videos</span>
                        </a>
                </li>
                <li>
                    <a href="/group.php" class="nav-link p-0" title="Group">
                            <span class="text-white ms-2">Group</span>
                        </a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="survey_user.php">Survey</a>
                    </li>
                    <?php if ($userRole === 'Webowner'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/admin.php">Dashboard</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout.php">Logout</a>
                    </li>
                    <li class="nav-item navbar-profile d-flex align-items-center">
                        <a href="/profile.php" class="nav-link p-0" title="Profile">
                            <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                                alt="Profile"
                                class="rounded-circle"
                                style="width:32px; height:32px; object-fit:cover;">
                            <span class="text-white ms-2"><?= htmlspecialchars($user['name'] ?? '') ?></span>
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
    <div id="videoContainer">Loading videos...</div>
    <script>
    fetch('get_videos.php')
        .then(response => response.json())
        .then(videos => {
            const container = document.getElementById('videoContainer');
            container.innerHTML = ''; // Clear loading text

            videos.forEach(video => {
                const div = document.createElement('div');
                div.className = 'video-card';

                div.innerHTML = `
                    <h2><a href="video.php?videoId=${encodeURIComponent(video.videoId)}" class="video-link">${escapeHTML(video.title)}</a></h2>
                    <video width="600" controls>
                        <source src="${escapeHTML(video.video_link)}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    <p>${escapeHTML(video.description)}</p>
                    <small>Uploaded at: ${escapeHTML(video.created_at)}</small>
                `;

                container.appendChild(div);
            });
        });

    function escapeHTML(str) {
        const div = document.createElement('div');
        div.innerText = str;
        return div.innerHTML;
    }
    </script>
</body>
</html>