<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$userId = $_SESSION['user_id'];

// Fetch videos owned by current user
$stmt = $conn->prepare("SELECT * FROM Video WHERE ownerId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$videos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Videos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Your Videos</h2>
    <div class="mb-3">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadVideoModal">Upload New Video</button>
    </div>
    <div class="row">
        <?php if (empty($videos)): ?>
            <div class="col-12">
                <div class="alert alert-info">You have not uploaded any videos.</div>
            </div>
        <?php else: ?>
            <?php foreach ($videos as $video): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($video['title']) ?></h5>
                            <p class="card-text"><?= htmlspecialchars($video['description']) ?></p>
                            <a href="video.php?videoId=<?= $video['videoId'] ?>" class="btn btn-sm btn-outline-primary mb-2">Watch</a>
                            <div>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editVideoModal<?= $video['videoId'] ?>">Edit</button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteVideoModal<?= $video['videoId'] ?>">Delete</button>
                            </div>
                        </div>
                        <div class="card-footer text-muted">
                            Uploaded: <?= htmlspecialchars($video['created_at']) ?><br>
                            Size: <?= number_format($video['video_size'] / 1048576, 2) ?> MB
                        </div>
                    </div>
                </div>

                <!-- Edit Video Modal -->
                <div class="modal fade" id="editVideoModal<?= $video['videoId'] ?>" tabindex="-1" aria-labelledby="editVideoModalLabel<?= $video['videoId'] ?>" aria-hidden="true">
                  <div class="modal-dialog">
                    <form method="POST" action="editvideo.php" class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="editVideoModalLabel<?= $video['videoId'] ?>">Edit Video</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <input type="hidden" name="videoId" value="<?= $video['videoId'] ?>">
                        <div class="mb-3">
                          <label for="editTitle<?= $video['videoId'] ?>" class="form-label">Title</label>
                          <input type="text" class="form-control" id="editTitle<?= $video['videoId'] ?>" name="title" value="<?= htmlspecialchars($video['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                          <label for="editDescription<?= $video['videoId'] ?>" class="form-label">Description</label>
                          <textarea class="form-control" id="editDescription<?= $video['videoId'] ?>" name="description" rows="3"><?= htmlspecialchars($video['description']) ?></textarea>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Save Changes</button>
                      </div>
                    </form>
                  </div>
                </div>

                <!-- Delete Video Modal -->
                <div class="modal fade" id="deleteVideoModal<?= $video['videoId'] ?>" tabindex="-1" aria-labelledby="deleteVideoModalLabel<?= $video['videoId'] ?>" aria-hidden="true">
                  <div class="modal-dialog">
                    <form method="POST" action="deletevideo.php" class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="deleteVideoModalLabel<?= $video['videoId'] ?>">Delete Video</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <p class="text-danger">Are you sure you want to delete this video?</p>
                        <input type="hidden" name="videoId" value="<?= $video['videoId'] ?>">
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                      </div>
                    </form>
                  </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <a href="index.php" class="btn btn-secondary mt-3">Back to Home</a>
</div>

<!-- Upload Video Modal -->
<div class="modal fade" id="uploadVideoModal" tabindex="-1" aria-labelledby="uploadVideoModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="uploadvideo.php" enctype="multipart/form-data" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="uploadVideoModalLabel">Upload New Video</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="videoTitle" class="form-label">Title</label>
          <input type="text" class="form-control" id="videoTitle" name="title" required>
        </div>
        <div class="mb-3">
          <label for="videoDescription" class="form-label">Description</label>
          <textarea class="form-control" id="videoDescription" name="description" rows="3"></textarea>
        </div>
        <div class="mb-3">
          <label for="videoFile" class="form-label">Video File</label>
          <input type="file" class="form-control" id="videoFile" name="video_file" accept="video/*" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Upload</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>