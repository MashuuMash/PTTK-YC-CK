<?php
session_start();
require_once 'admin/db.php';

$videoId = isset($_GET['videoId']) ? (int)$_GET['videoId'] : 0;
if (!$videoId) die("Video not found.");

// Get video info
$sql = "SELECT * FROM Video WHERE videoId = $videoId";
$result = mysqli_query($conn, $sql);
$video = mysqli_fetch_assoc($result);
if (!$video) die("Video not found.");

// Get feedback for this video ordered by timestamp
$sql = "SELECT f.*, u.name FROM Feedback f JOIN User u ON f.authorId = u.userId WHERE f.videoId = $videoId ORDER BY timestampInVideo";
$feedbacksResult = mysqli_query($conn, $sql);
$feedbacks = [];
while ($row = mysqli_fetch_assoc($feedbacksResult)) {
    $feedbacks[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title><?= htmlspecialchars($video['title']) ?></title>
<style>
  #comments { max-width: 600px; margin-top: 20px; }
  .comment { border-bottom: 1px solid #ccc; padding: 8px 0; display: none; }
  .comment.visible { display: block; }
</style>
</head>
<body>

<h2><?= htmlspecialchars($video['title']) ?></h2>
<video id="videoPlayer" width="600" controls>
    <source src="<?= htmlspecialchars($video['video_link']) ?>" type="video/mp4" />
    Your browser does not support the video tag.
</video>
<p><?= nl2br(htmlspecialchars($video['description'])) ?></p>

<h3>Feedback (comments will appear as video plays)</h3>
<div id="comments">
  <?php foreach ($feedbacks as $fb): ?>
    <div class="comment" data-timestamp="<?= (int)$fb['timestampInVideo'] ?>">
      <strong><?= htmlspecialchars($fb['name']) ?> (<?= (int)$fb['timestampInVideo'] ?>s):</strong>
      <p><?= htmlspecialchars($fb['content']) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
  <h3>Post Feedback</h3>
  <form method="POST" action="post_feedback.php" id="feedbackForm">
    <input type="hidden" name="videoId" value="<?= $videoId ?>">
    <input type="number" id="timestampInput" name="timestamp" placeholder="Time (seconds)" required min="0" />
    <br>
    <textarea name="content" placeholder="Write your feedback..." required rows="3" cols="50"></textarea><br>
    <button type="submit">Post Feedback</button>
  </form>
  <script>
    // Auto-fill timestamp input with current video time on focus
    const video = document.getElementById('videoPlayer');
    const timestampInput = document.getElementById('timestampInput');

    timestampInput.addEventListener('focus', () => {
      timestampInput.value = Math.floor(video.currentTime);
    });
  </script>
<?php else: ?>
  <p><a href="login.php">Log in to post feedback</a></p>
<?php endif; ?>

<script>
  const videoPlayer = document.getElementById('videoPlayer');
  const comments = document.querySelectorAll('#comments .comment');
  
  // Keep track of last shown comment timestamp to avoid toggling repeatedly
  let lastShownTimestamp = -1;

  videoPlayer.addEventListener('timeupdate', () => {
    const currentTime = Math.floor(videoPlayer.currentTime);

    comments.forEach(comment => {
      const ts = parseInt(comment.getAttribute('data-timestamp'), 10);
      if (ts === currentTime) {
        comment.classList.add('visible');
      } else {
        comment.classList.remove('visible');
      }
    });
  });
</script>

</body>
</html>
