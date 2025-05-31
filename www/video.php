<?php
session_start();
require_once 'admin/db.php';

$videoId = isset($_GET['videoId']) ? (int) $_GET['videoId'] : 0;
if (!$videoId)
    die("Video not found.");

// Get video info
$sql = "SELECT * FROM Video WHERE videoId = $videoId";
$result = mysqli_query($conn, $sql);
$video = mysqli_fetch_assoc($result);
if (!$video)
    die("Video not found.");

// Get feedback
$sql = "SELECT f.*, u.name FROM Feedback f JOIN User u ON f.authorId = u.userId WHERE f.videoId = $videoId ORDER BY timestampInVideo";
$feedbacksResult = mysqli_query($conn, $sql);
$feedbacks = [];
while ($row = mysqli_fetch_assoc($feedbacksResult)) {
    $feedbacks[] = $row;
}

// Group feedback by parent
$feedbackTree = [];
foreach ($feedbacks as $fb) {
    $parent = $fb['parentFeedbackId'] ?? 0;
    $feedbackTree[$parent][] = $fb;
}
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

function renderFeedback($feedbacks, $feedbackTree, $parent = 0)
{
    if (!isset($feedbackTree[$parent]))
        return;
    foreach ($feedbackTree[$parent] as $fb) {
        echo '<div class="card mb-2 comment" data-timestamp="' . (int) $fb['timestampInVideo'] . '">';
        echo '<div class="card-body p-2">';
        echo '<strong>' . htmlspecialchars($fb['name']) . ' (' . (int) $fb['timestampInVideo'] . 's):</strong>';
        echo '<p class="mb-1">' . htmlspecialchars($fb['content']) . '</p>';
        // Show Edit/Delete if owner
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $fb['authorId']) {
            echo '<div class="mb-2">';
            echo '<button type="button" class="btn btn-sm btn-outline-secondary me-1 edit-btn"
                    data-id="' . $fb['feedbackId'] . '"
                    data-content="' . htmlspecialchars($fb['content'], ENT_QUOTES) . '"
                    data-timestamp="' . (int) $fb['timestampInVideo'] . '">
                    Edit
                  </button>';
            echo '<form method="POST" action="delete_feedback.php" style="display:inline;" onsubmit="return confirm(\'Delete this comment?\');">';
            echo '<input type="hidden" name="id" value="' . $fb['feedbackId'] . '">';
            echo '<button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>';
            echo '</form>';
            echo '</div>';
        }
        echo '<button class="btn btn-sm btn-outline-primary reply-btn" data-parent="' . $fb['feedbackId'] . '">Reply</button>';
        echo '<button class="btn btn-sm btn-outline-warning report-btn" data-type="feedback" data-id="' . $fb['feedbackId'] . '">Report Feedback</button>';
        echo '<div class="replies ms-3 mt-2">';
        renderFeedback($feedbacks, $feedbackTree, $fb['feedbackId']);
        echo '</div>';
        echo '</div></div>';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title><?= htmlspecialchars($video['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="web_versions/style.css">
</head>
<body class="video-page">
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

    <div class="container-fluid mt-3">
        <div class="row flex-nowrap">

            <!-- Main content (video + timeline + description) -->
            <div class="col-md-6">
                <h3><?= htmlspecialchars($video['title']) ?></h3>
                <video id="videoPlayer" width="100%" controls>
                    <source src="<?= htmlspecialchars($video['video_link']) ?>" type="video/mp4" />
                    Your browser does not support the video tag.
                </video>

                <div class="mt-2" id="feedbackTimeline">
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="feedback-marker" data-timestamp="<?= (int) $fb['timestampInVideo'] ?>"
                            data-content="<?= htmlspecialchars($fb['name']) ?>: <?= htmlspecialchars($fb['content']) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="feedbackPopup"></div>

                <p class="mt-3"><?= nl2br(htmlspecialchars($video['description'])) ?></p>
                <button class="btn btn-warning report-btn" data-type="video" data-id="<?= $videoId ?>">Report
                    Video</button>
            </div>

            <!-- Feedback Section -->
            <!-- Feedback Section -->
            <div class="col-md-6 d-flex flex-column" id="feedbackSection">
                <h5>Feedback</h5>

                <!-- Scrollable Feedback List -->
                <div id="comments" class="flex-grow-1 overflow-auto mb-2 border rounded p-2 bg-light">
                    <?php renderFeedback($feedbacks, $feedbackTree); ?>
                </div>

                <!-- Fixed Feedback Form -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" action="post_feedback.php" id="feedbackForm" class="border-top pt-2 bg-white">
                        <input type="hidden" name="videoId" value="<?= $videoId ?>">
                        <div class="mb-2">
                            <input type="number" id="timestampInput" name="timestamp" class="form-control"
                                placeholder="Time (seconds)" min="0" />
                        </div>
                        <div class="mb-2">
                            <textarea name="content" placeholder="Write your feedback..." required rows="3"
                                class="form-control"></textarea>
                        </div>
                        <input type="hidden" name="parentFeedbackId" id="parentFeedbackId" value="">
                        <input type="hidden" name="editFeedbackId" id="editFeedbackId" value="">
                        <button type="submit" class="btn btn-primary w-100">Post</button>
                    </form>
                <?php else: ?>
                    <p><a href="login.php" class="btn btn-outline-secondary w-100">Log in to post feedback</a></p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Report Modal -->
    <div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="reportForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="reportModalLabel">Report</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="report_type" id="report_type">
                        <input type="hidden" name="target_id" id="target_id">
                        <div class="mb-2">
                            <label for="report_reason">Reason</label>
                            <textarea name="report_reason" id="report_reason" class="form-control" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-danger">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const video = document.getElementById('videoPlayer');
        const comments = document.querySelectorAll('#comments .comment');
        const markers = document.querySelectorAll('.feedback-marker');
        const popup = document.getElementById('feedbackPopup');
        const timestampInput = document.getElementById('timestampInput');

        if (timestampInput) {
            timestampInput.addEventListener('focus', () => {
                if (!document.getElementById('parentFeedbackId').value) {
                    timestampInput.value = Math.floor(video.currentTime);
                }
                timestampInput.style.display = 'inline';
            });
        }

        function positionMarkers() {
            const video = document.getElementById('videoPlayer');
            const timeline = document.getElementById('feedbackTimeline');
            const markers = document.querySelectorAll('.feedback-marker');
            if (!video || !timeline || !markers.length) return;

            const duration = video.duration || 1; // Prevent division by zero
            const timelineWidth = timeline.offsetWidth;

            markers.forEach(marker => {
                const ts = parseInt(marker.dataset.timestamp, 10);
                // Clamp ts to [0, duration]
                const safeTs = Math.max(0, Math.min(ts, duration));
                // Calculate left position, minus half marker width for center alignment
                const left = (safeTs / duration) * timelineWidth - marker.offsetWidth / 2;
                marker.style.left = `${left}px`;
            });
        }

        // Position markers after video metadata is loaded
        document.getElementById('videoPlayer').addEventListener('loadedmetadata', positionMarkers);
        // Also reposition on window resize
        window.addEventListener('resize', positionMarkers);
        // And after DOM is loaded (in case timeline is visible before video loads)
        document.addEventListener('DOMContentLoaded', positionMarkers);

        video.addEventListener('loadedmetadata', () => {
            const duration = video.duration;
            const timeline = document.getElementById('feedbackTimeline');
            const timelineWidth = timeline.offsetWidth;

            markers.forEach(marker => {
                const ts = parseInt(marker.dataset.timestamp, 10);
                const left = (ts / duration) * timelineWidth;
                marker.style.left = left + 'px';
            });
        });


        markers.forEach(marker => {
            marker.addEventListener('click', () => {
                video.currentTime = parseInt(marker.dataset.timestamp, 10);
                video.play();
            });
            marker.addEventListener('mouseenter', e => {
                popup.innerText = marker.dataset.content;
                popup.style.left = e.pageX + 'px';
                popup.style.top = (e.pageY - 40) + 'px';
                popup.style.display = 'block';
            });
            marker.addEventListener('mouseleave', () => {
                popup.style.display = 'none';
            });
        });

        document.querySelectorAll('.reply-btn').forEach(button => {
            button.addEventListener('click', () => {
                const parentId = button.getAttribute('data-parent');
                const commentDiv = button.closest('.comment');
                const timestamp = commentDiv.getAttribute('data-timestamp');

                document.getElementById('parentFeedbackId').value = parentId;
                document.getElementById('timestampInput').value = timestamp;
                document.getElementById('timestampInput').style.display = 'none';

                const form = document.getElementById('feedbackForm');
                form.scrollIntoView({ behavior: 'smooth' });
                form.querySelector('textarea').focus();
            });
        });

        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('editFeedbackId').value = button.dataset.id;
                document.getElementById('timestampInput').value = button.dataset.timestamp;
                document.getElementById('timestampInput').style.display = 'inline';
                document.querySelector('#feedbackForm textarea').value = button.dataset.content;
                document.querySelector('#feedbackForm button[type="submit"]').textContent = 'Update';
                document.getElementById('parentFeedbackId').value = '';
                document.getElementById('feedbackForm').action = 'edit_feedback.php';
                document.getElementById('feedbackForm').scrollIntoView({ behavior: 'smooth' });
            });
        });

        // Report functionality
        document.addEventListener('click', function (e) {
            if (e.target.matches('.report-btn')) {
                const feedbackId = e.target.getAttribute('data-id');
                document.getElementById('target_id').value = feedbackId;
                const reportType = e.target.getAttribute('data-type');
                document.getElementById('report_type').value = reportType;

                // Show modal
                const modalEl = document.getElementById('reportModal');
                let reportModal = bootstrap.Modal.getInstance(modalEl);
                if (!reportModal) {
                    reportModal = new bootstrap.Modal(modalEl);
                }
                reportModal.show();
            }
        });

        document.getElementById('reportForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('report_feedback.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Report submitted successfully.');
                        const modalEl = document.getElementById('reportModal');
                        const reportModal = bootstrap.Modal.getInstance(modalEl);
                        if (reportModal) reportModal.hide();
                    } else {
                        alert('Error submitting report: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error submitting report. Please try again later.');
                });
        });

        document.getElementById('feedbackForm').addEventListener('submit', function (e) {
            const video = document.getElementById('videoPlayer');
            const timestampInput = document.getElementById('timestampInput');
            if (timestampInput && timestampInput.value) {
                const ts = parseFloat(timestampInput.value);
                if (video && ts > video.duration) {
                    alert('Timestamp cannot be longer than video length (' + Math.floor(video.duration) + ' seconds).');
                    e.preventDefault();
                    return false;
                }
            }
        });

        document.querySelectorAll('.report-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('report_type').value = this.dataset.type; // 'video' or 'feedback'
                document.getElementById('target_id').value = this.dataset.id;
                document.getElementById('report_reason').value = '';
                var modal = new bootstrap.Modal(document.getElementById('reportModal'));
                modal.show();
            });
        });
        function clearHighlights() {
    document.querySelectorAll('.comment.highlight').forEach(el => el.classList.remove('highlight'));
}

// Highlight feedback at current time
        function highlightCurrentFeedback() {
            const currentTime = Math.floor(video.currentTime);
            let highlighted = false;
            document.querySelectorAll('.comment').forEach(el => {
                const ts = parseInt(el.getAttribute('data-timestamp'), 10);
                if (ts === currentTime && !highlighted) {
                    el.classList.add('highlight');
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    highlighted = true;
                } else {
                    el.classList.remove('highlight');
                }
            });
        }

        // Listen for timeupdate to highlight feedback
        video.addEventListener('timeupdate', highlightCurrentFeedback);

        // Highlight and scroll when clicking a marker
        markers.forEach(marker => {
            marker.addEventListener('click', () => {
                clearHighlights();
                const ts = parseInt(marker.dataset.timestamp, 10);
                document.querySelectorAll('.comment').forEach(el => {
                    if (parseInt(el.getAttribute('data-timestamp'), 10) === ts) {
                        el.classList.add('highlight');
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            });
        });
    </script>
</body>

</html>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_type'])) {
    header('Content-Type: application/json');
    $type = $_POST['report_type'];
    $targetId = (int) $_POST['target_id'];
    $reason = trim($_POST['report_reason']);
    $userId = $_SESSION['user_id'];

    if ($type === 'video') {
        $stmt = $conn->prepare("INSERT INTO ReportedVideo (videoId, reporterId, reason) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $targetId, $userId, $reason);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    } elseif ($type === 'feedback') {
        $stmt = $conn->prepare("INSERT INTO ReportedFeedback (feedbackId, reporterId, reason) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $targetId, $userId, $reason);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid report type']);
        exit;
    }
}