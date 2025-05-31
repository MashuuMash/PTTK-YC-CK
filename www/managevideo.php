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

// Fetch videos owned by current user
$stmt = $conn->prepare("SELECT * FROM Video WHERE ownerId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$videos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch miscellaneous files owned by current user
$stmt = $conn->prepare("SELECT * FROM Miscellaneous WHERE ownerId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$misc = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();


$totalBytes = 0;
$publicBytes = 0;
$groupBytes = []; // groupId => bytes

// Videos
foreach ($videos as $video) {
  $size = (int) $video['video_size'];
  $totalBytes += $size;
  if (empty($video['groupId'])) {
    $publicBytes += $size;
  } else {
    $gid = $video['groupId'];
    if (!isset($groupBytes[$gid]))
      $groupBytes[$gid] = 0;
    $groupBytes[$gid] += $size;
  }
}

// Miscellaneous
foreach ($misc as $item) {
  $size = (int) $item['miscellaneous_size'];
  $totalBytes += $size;
  if (empty($item['groupId'])) {
    $publicBytes += $size;
  } else {
    $gid = $item['groupId'];
    if (!isset($groupBytes[$gid]))
      $groupBytes[$gid] = 0;
    $groupBytes[$gid] += $size;
  }
}

// Convert to MB
$totalMB = $totalBytes / 1048576;
$publicMB = $publicBytes / 1048576;
foreach ($groupBytes as $gid => $bytes) {
  $groupBytes[$gid] = $bytes / 1048576;
}
$dataLimitMB = 10;


// Fetch group names for groups the user has videos in
$groupNames = [];
if (!empty($groupBytes)) {
  $groupIds = array_keys($groupBytes);
  $in = implode(',', array_fill(0, count($groupIds), '?'));
  $typesStr = str_repeat('i', count($groupIds));
  $stmt = $conn->prepare("SELECT groupId, name FROM `Group` WHERE groupId IN ($in)");
  $stmt->bind_param($typesStr, ...$groupIds);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $groupNames[$row['groupId']] = $row['name'];
  }
  $stmt->close();
}

$segments = [];
if ($totalMB > 0) {
  // Public
  $segments[] = [
    'label' => 'Public',
    'mb' => $publicMB,
    'percent' => min(100, ($publicMB / $dataLimitMB) * 100),
    'class' => 'bg-success'
  ];
  // Groups (use different colors for each group)
  $groupColors = ['bg-info', 'bg-warning', 'bg-primary', 'bg-danger', 'bg-secondary'];
  $colorIdx = 0;
  foreach ($groupBytes as $gid => $mb) {
    $groupLabel = isset($groupNames[$gid]) ? htmlspecialchars('Group ' . $groupNames[$gid]) : ('Group ' . htmlspecialchars($gid));
    $segments[] = [
      'label' => $groupLabel,
      'mb' => $mb,
      'percent' => min(100, ($mb / $dataLimitMB) * 100),
      'class' => $groupColors[$colorIdx % count($groupColors)]
    ];
    $colorIdx++;
  }
  // tag color
  $groupBadgeColors = [];
  $colorIdx = 0;
  $groupColors = ['bg-info', 'bg-warning', 'bg-primary', 'bg-danger', 'bg-secondary'];
  foreach ($groupBytes as $gid => $mb) {
    $groupBadgeColors[$gid] = $groupColors[$colorIdx % count($groupColors)];
    $colorIdx++;
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Manage Videos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="web_versions/style.css">
</head>
<body>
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
  <div class="container mt-4">
    <h2 class="manage-video-title">Your Videos</h2>
    <?php if (!empty($_SESSION['upload_error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show"
           role="alert"
           style="position: fixed; top: 30px; left: 50%; transform: translateX(-50%); z-index: 1050; min-width: 320px; max-width: 90vw;">
        <?= $_SESSION['upload_error']; unset($_SESSION['upload_error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
    <div class="mb-3">
      <strong>Total data usage:</strong>
      <?= number_format($totalMB, 2) ?> MB / <?= $dataLimitMB ?> MB
      <div class="progress usage-bar" style="height: 32px; max-width: 700px;">
        <?php foreach ($segments as $seg): ?>
          <div class="progress-bar <?= $seg['class'] ?>" role="progressbar" style="width: <?= $seg['percent'] ?>%;"
            aria-valuenow="<?= $seg['mb'] ?>" aria-valuemin="0" aria-valuemax="<?= $dataLimitMB ?>"
            title="<?= $seg['label'] ?>: <?= number_format($seg['mb'], 2) ?> MB">
            <!-- Optionally show label inside bar if wide enough -->
            <?php if ($seg['percent'] > 15): ?>
              <?= $seg['label'] ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <ul class="mt-2 mb-0">
        <?php foreach ($segments as $seg): ?>
          <li>
            <span class="badge <?= $seg['class'] ?>">&nbsp;</span>
            <?= $seg['label'] ?>: <?= number_format($seg['mb'], 2) ?> MB
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="mb-3">
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadVideoModal">Upload New
        Video</button>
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
                <?php if (!empty($video['groupId']) && isset($groupNames[$video['groupId']])): ?>
                  <span class="badge <?= $groupBadgeColors[$video['groupId']] ?> text-dark mb-2">
                    <?= htmlspecialchars($groupNames[$video['groupId']]) ?>
                  </span>
                <?php endif; ?>
                <p class="card-text"><?= htmlspecialchars($video['description']) ?></p>
                <a href="video.php?videoId=<?= $video['videoId'] ?>" class="btn btn-sm btn-outline-primary mb-2">Watch</a>
                <div>
                  <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                    data-bs-target="#editVideoModal<?= $video['videoId'] ?>">Edit</button>
                  <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                    data-bs-target="#deleteVideoModal<?= $video['videoId'] ?>">Delete</button>
                </div>
              </div>
              <div class="card-footer text-muted">
                Uploaded: <?= htmlspecialchars($video['created_at']) ?><br>
                Size: <?= number_format($video['video_size'] / 1048576, 2) ?> MB
              </div>
            </div>
          </div>

          <!-- Edit Video Modal -->
          <div class="modal fade" id="editVideoModal<?= $video['videoId'] ?>" tabindex="-1"
            aria-labelledby="editVideoModalLabel<?= $video['videoId'] ?>" aria-hidden="true">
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
                    <input type="text" class="form-control" id="editTitle<?= $video['videoId'] ?>" name="title"
                      value="<?= htmlspecialchars($video['title']) ?>" required>
                  </div>
                  <div class="mb-3">
                    <label for="editDescription<?= $video['videoId'] ?>" class="form-label">Description</label>
                    <textarea class="form-control" id="editDescription<?= $video['videoId'] ?>" name="description"
                      rows="3"><?= htmlspecialchars($video['description']) ?></textarea>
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
          <div class="modal fade" id="deleteVideoModal<?= $video['videoId'] ?>" tabindex="-1"
            aria-labelledby="deleteVideoModalLabel<?= $video['videoId'] ?>" aria-hidden="true">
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
  <div class="modal fade" id="uploadVideoModal" tabindex="-1" aria-labelledby="uploadVideoModalLabel"
    aria-hidden="true">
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