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

// Get feedback for this video ordered by timestamp
$sql = "SELECT f.*, u.name FROM Feedback f JOIN User u ON f.authorId = u.userId WHERE f.videoId = $videoId ORDER BY timestampInVideo";
$feedbacksResult = mysqli_query($conn, $sql);
$feedbacks = [];
while ($row = mysqli_fetch_assoc($feedbacksResult)) {
    $feedbacks[] = $row;
}

// Step 1: Group feedback by parent
$feedbackTree = [];
foreach ($feedbacks as $fb) {
    $parent = $fb['parentFeedbackId'] ?? 0;
    $feedbackTree[$parent][] = $fb;
}

// Step 2: Recursive render function
function renderFeedback($feedbacks, $feedbackTree, $parent = 0)
{
    if (!isset($feedbackTree[$parent]))
        return;

    foreach ($feedbackTree[$parent] as $fb) {
        echo '<div class="comment" data-timestamp="' . (int) $fb['timestampInVideo'] . '">';
        echo '<strong>' . htmlspecialchars($fb['name']) . ' (' . (int) $fb['timestampInVideo'] . 's):</strong>';
        echo '<p>' . htmlspecialchars($fb['content']) . '</p>';
        echo '<button class="reply-btn" data-parent="' . $fb['feedbackId'] . '">Reply</button>';
        echo '<div class="replies" style="margin-left: 20px;">';
        renderFeedback($feedbacks, $feedbackTree, $fb['feedbackId']); // recursive call
        echo '</div>';
        echo '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title><?= htmlspecialchars($video['title']) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        #comments {
            max-width: 600px;
            margin-top: 20px;
        }

        .comment {
            border-bottom: 1px solid #ccc;
            padding: 8px 0;
            display: none;
        }

        .comment.visible {
            display: block;
        }

        #feedbackTimeline {
            position: relative;
            width: 600px;
            height: 20px;
            background: #eee;
            margin-top: 10px;
            border-radius: 4px;
        }

        .feedback-marker {
            position: absolute;
            top: 0;
            width: 6px;
            height: 100%;
            background: red;
            cursor: pointer;
            border-radius: 2px;
        }

        #feedbackPopup {
            position: absolute;
            background: #fff;
            border: 1px solid #ccc;
            padding: 5px 10px;
            border-radius: 4px;
            display: none;
            white-space: nowrap;
            z-index: 10;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>

<body>

    <h2><?= htmlspecialchars($video['title']) ?></h2>
    <video id="videoPlayer" width="600" controls>
        <source src="<?= htmlspecialchars($video['video_link']) ?>" type="video/mp4" />
        Your browser does not support the video tag.
    </video>

    <!-- Custom Timeline Markers -->
    <div id="feedbackTimeline">
        <?php foreach ($feedbacks as $fb): ?>
            <div class="feedback-marker" data-timestamp="<?= (int) $fb['timestampInVideo'] ?>"
                data-content="<?= htmlspecialchars($fb['name']) ?>: <?= htmlspecialchars($fb['content']) ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <div id="feedbackPopup"></div>

    <p><?= nl2br(htmlspecialchars($video['description'])) ?></p>

    <h3>Feedback (comments will appear as video plays)</h3>
    <div id="comments">
        <?php renderFeedback($feedbacks, $feedbackTree); ?>
    </div>


    <?php if (isset($_SESSION['user_id'])): ?>
        <h3>Post Feedback</h3>
        <form method="POST" action="post_feedback.php" id="feedbackForm">
            <input type="hidden" name="videoId" value="<?= $videoId ?>">
            <input type="number" id="timestampInput" name="timestamp" placeholder="Time (seconds)" required min="0" />
            <br>
            <textarea name="content" placeholder="Write your feedback..." required rows="3" cols="50"></textarea><br>
            <input type="hidden" name="parentFeedbackId" id="parentFeedbackId" value="">

            <button type="submit">Post Feedback</button>
        </form>
    <?php else: ?>
        <p><a href="login.php">Log in to post feedback</a></p>
    <?php endif; ?>

    <script>
        const video = document.getElementById('videoPlayer');
        const comments = document.querySelectorAll('#comments .comment');
        const markers = document.querySelectorAll('.feedback-marker');
        const popup = document.getElementById('feedbackPopup');

        // Update timestamp input with current time when clicked
        const timestampInput = document.getElementById('timestampInput');
        if (timestampInput) {
            timestampInput.addEventListener('focus', () => {
                timestampInput.value = Math.floor(video.currentTime);
            });
        }

        // Show/hide comments in sync with video time
        video.addEventListener('timeupdate', () => {
            const currentTime = Math.floor(video.currentTime);
            const visibilityDuration = 2; // seconds
            comments.forEach(comment => {
                const ts = parseInt(comment.getAttribute('data-timestamp'), 10);
                const isVisible = currentTime >= ts && currentTime < ts + visibilityDuration;
                comment.classList.toggle('visible', isVisible);
            });

        });

        // Place markers on the timeline proportionally after metadata is loaded
        video.addEventListener('loadedmetadata', () => {
            const duration = video.duration;
            markers.forEach(marker => {
                const ts = parseInt(marker.dataset.timestamp, 10);
                const percent = (ts / duration) * 100;
                marker.style.left = percent + '%';
            });
        });

        // Click marker to jump to time
        markers.forEach(marker => {
            marker.addEventListener('click', () => {
                video.currentTime = parseInt(marker.dataset.timestamp, 10);
                video.play();
            });

            // Show popup on hover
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



    </script>
    <script>
        document.querySelectorAll('.reply-btn').forEach(button => {
            button.addEventListener('click', () => {
                const parentId = button.getAttribute('data-parent');
                const form = document.getElementById('feedbackForm');
                document.getElementById('parentFeedbackId').value = parentId;

                // Scroll to form and focus
                form.scrollIntoView({ behavior: 'smooth' });
                form.querySelector('textarea').focus();
            });
        });
    </script>

</body>

</html>