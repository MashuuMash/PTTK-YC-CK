<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$userId = $_SESSION['user_id'];

// Get all groups where the user is a member
$stmt = $conn->prepare("
    SELECT g.groupId, g.name, g.createdById
    FROM `Group` g
    JOIN GroupMember gm ON g.groupId = gm.groupId
    WHERE gm.userId = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$groups = [];
while ($row = $result->fetch_assoc()) {
    $groups[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Groups</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Your Groups</h2>
    <div class="mb-3">
        <!-- Button trigger modal -->
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createGroupModal">
            Create Group
        </button>
    </div>
    <div class="row">
        <?php if (empty($groups)): ?>
            <div class="col-12">
                <div class="alert alert-info">You are not a member of any groups.</div>
            </div>
        <?php else: ?>
            <?php foreach ($groups as $group): ?>
                <div class="col-md-4 mb-3">
                    <a href="groupdetail.php?groupId=<?= $group['groupId'] ?>" style="text-decoration: none; color: inherit;">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <?= htmlspecialchars($group['name']) ?>
                                    <?php if ($group['createdById'] == $userId): ?>
                                        <span class="badge bg-success ms-2">Owner</span>
                                    <?php endif; ?>
                                </h5>
                                <p class="card-text">Group ID: <?= $group['groupId'] ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Create Group Modal -->
<div class="modal fade" id="createGroupModal" tabindex="-1" aria-labelledby="createGroupModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="creategroup.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createGroupModalLabel">Create Group</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="groupName" class="form-label">Group Name</label>
          <input type="text" class="form-control" id="groupName" name="name" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>