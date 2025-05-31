<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\groupdetail.php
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

$groupId = isset($_GET['groupId']) ? (int) $_GET['groupId'] : 0;

if (!$groupId)
    die("No group selected.");

// Get group info
$stmt = $conn->prepare("SELECT * FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group)
    die("Group not found");

// Get members
$stmt = $conn->prepare("SELECT u.userId, u.name, u.email, gm.permission FROM GroupMember gm JOIN User u ON gm.userId = u.userId WHERE gm.groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get videos for this group
$stmt = $conn->prepare("SELECT * FROM Video WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$groupVideos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get current user's editable resources for this group
$stmt = $conn->prepare("
    SELECT gr.*
    FROM GroupResource gr
    JOIN GroupMember gm ON gr.groupId = gm.groupId AND gr.uploadedById = gm.userId
    WHERE gm.userId = ? AND gr.groupId = ? AND (gm.permission = 'edit' OR gm.permission = 'owner')
");
$stmt->bind_param("ii", $_SESSION['user_id'], $groupId);
$stmt->execute();
$editableResources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get miscellaneous resources for this group
$stmt = $conn->prepare("
    SELECT gr.*, m.miscellaneous_link, m.description
    FROM GroupResource gr
    LEFT JOIN miscellaneous m ON gr.resourceId = m.groupResourceId
    WHERE gr.groupId = ? AND gr.type = 'miscellaneous'
");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$miscResources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get all group resources for this group
$stmt = $conn->prepare("SELECT * FROM GroupResource WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$allGroupResources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$isOwner = ($_SESSION['user_id'] == $group['createdById']);

// Check if user can add resource (edit or owner)
$userCanAddResource = false;
foreach ($members as $m) {
    if ($m['userId'] == $_SESSION['user_id'] && ($m['permission'] == 'edit' || $m['permission'] == 'owner')) {
        $userCanAddResource = true;
        break;
    }
}

$stmt = $conn->prepare("SELECT u.userId, u.name, u.email, gm.permission FROM GroupMember gm JOIN User u ON gm.userId = u.userId WHERE gm.groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Define $isGroupMember
$isGroupMember = false;
foreach ($members as $m) {
    if ($m['userId'] == $_SESSION['user_id']) {
        $isGroupMember = true;
        break;
    }
}
require_once 'illegalaccess.php';
if (!$isGroupMember) {
    report_illegal_access($conn, $userId, $user['name'] ?? 'Unknown', 'group.php', 'Group ID: ' . $groupId);
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Group Detail</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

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
        <?php if (!empty($_SESSION['upload_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert"
                style="position: fixed; top: 30px; left: 50%; transform: translateX(-50%); z-index: 1050; min-width: 320px; max-width: 90vw;">
                <?= $_SESSION['upload_error'];
                unset($_SESSION['upload_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <h2><?= htmlspecialchars($group['name']) ?></h2>
        <p>Created by:
            <?= htmlspecialchars($members[array_search($group['createdById'], array_column($members, 'userId'))]['name'] ?? 'Unknown') ?>
        </p>
        <h4>Members</h4>

        <?php if ($isOwner): ?>
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#manageMemberModal">
                Manage Members
            </button>
            <!-- Edit Group Button -->
            <button type="button" class="btn btn-warning ms-2" data-bs-toggle="modal" data-bs-target="#editGroupModal">
                Edit Group
            </button>
            <!-- Delete Group Button -->
            <button type="button" class="btn btn-danger ms-2" data-bs-toggle="modal" data-bs-target="#deleteGroupModal">
                Delete Group
            </button>
            <button type="button" class="btn btn-secondary ms-2" onclick="window.location.href='group.php'">
                Back to Groups
            </button></br>
        <?php endif; ?>
        <ul class="list-group mb-3 mt-2">
            <?php foreach ($members as $member): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($member['name']) ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($member['permission']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($userCanAddResource): ?>
            <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addResourceModal">Add
                Resource</button>
        <?php endif; ?>
    </div>

    <!-- Edit Group Modal -->
    <?php if ($isOwner): ?>
        <div class="modal fade" id="editGroupModal" tabindex="-1" aria-labelledby="editGroupModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="editgroup.php" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editGroupModalLabel">Edit Group Name</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editGroupName" class="form-label">Group Name</label>
                            <input type="text" class="form-control" id="editGroupName" name="name"
                                value="<?= htmlspecialchars($group['name']) ?>" required>
                            <input type="hidden" name="groupId" value="<?= $groupId ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Delete Group Modal -->
    <?php if ($isOwner): ?>
        <div class="modal fade" id="deleteGroupModal" tabindex="-1" aria-labelledby="deleteGroupModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="deletegroup.php" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteGroupModalLabel">Delete Group</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-danger">Are you sure you want to delete this group? This action cannot be undone.</p>
                        <input type="hidden" name="groupId" value="<?= $groupId ?>">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Group</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Manage Members Modal -->
    <div class="modal fade" id="manageMemberModal" data-group-id="<?= $groupId ?>" tabindex="-1"
        aria-labelledby="manageMemberModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form id="manageMemberForm" class="modal-content custom-modal" onsubmit="return false;">
                <div class="modal-header">
                    <h5 class="modal-title" id="manageMemberModalLabel">Manage Group Members</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Add Member -->
                    <div class="input-group my-3">
                        <input type="email" class="form-control" id="memberEmailInput" placeholder="Member email">
                        <select class="form-select w-auto" id="memberPermissionSelect">
                            <option value="read">Read Only</option>
                            <option value="edit">Can Edit</option>
                        </select>
                        <button type="button" class="btn btn-primary" id="addMemberBtn">Add</button>
                    </div>
                    <!-- Member List -->
                    <ul class="list-group" id="memberList"></ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Helper to always get the current groupId from the modal
        function getGroupId() {
            return document.getElementById('manageMemberModal').getAttribute('data-group-id');
        }

        let currentMembers = [];

        async function fetchGroupMembers() {
            const groupId = getGroupId();
            try {
                const res = await fetch(`getmembers.php?groupId=${groupId}`);
                const data = await res.json();
                currentMembers = Array.isArray(data.members) ? data.members : [];
                renderMemberList();
            } catch (err) {
                const li = document.createElement('li');
                li.className = 'list-group-item text-danger';
                li.textContent = 'There is no member in this group yet.';
                document.getElementById('memberList').appendChild(li);
            }
        }

        function renderMemberList() {
            const list = document.getElementById('memberList');
            list.innerHTML = '';
            if (!currentMembers.length) {
                list.innerHTML = `<li class="list-group-item text-muted">No members yet.</li>`;
                return;
            }
            currentMembers.forEach((member) => {
                const li = document.createElement('li');
                li.className = 'list-group-item d-flex justify-content-between align-items-center';
                li.dataset.userid = member.userId;
                let rightControls = '';
                if (parseInt(member.userId) !== ownerId) {
                    rightControls = `
                        <select class="form-select form-select-sm d-inline w-auto me-2 member-permission-select">
                            <option value="read" ${member.permission === 'read' ? 'selected' : ''}>Read Only</option>
                            <option value="edit" ${member.permission === 'edit' ? 'selected' : ''}>Can Edit</option>
                        </select>
                        <button class="btn btn-sm btn-danger member-remove-btn">Remove</button>
                    `;
                }
                li.innerHTML = `
                    <span>
                        ${member.email} 
                        <span class="badge bg-secondary ms-2">${member.permission === 'owner' ? 'Owner' : member.permission}</span>
                    </span>
                    <div>
                        ${rightControls}
                    </div>
                `;
                list.appendChild(li);
            });
        }

        // Add member
        document.getElementById('addMemberBtn').addEventListener('click', async () => {
            const groupId = getGroupId();
            const email = document.getElementById('memberEmailInput').value.trim();
            const permission = document.getElementById('memberPermissionSelect').value;
            if (!email) return alert('Enter an email');
            try {
                const res = await fetch('addmember.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ groupId, email, permission })
                });
                const data = await res.json();
                if (data.success) {
                    fetchGroupMembers();
                    document.getElementById('memberEmailInput').value = '';
                } else {
                    alert(data.message || 'Failed to add member');
                }
            } catch (err) {
                alert('Failed to add member');
            }
        });

        // Event delegation for remove and permission change
        document.getElementById('memberList').addEventListener('click', async (e) => {
            const li = e.target.closest('li[data-userid]');
            if (!li) return;
            const userId = parseInt(li.dataset.userid, 10);

            // Remove member
            if (e.target.classList.contains('member-remove-btn')) {
                const groupId = getGroupId();
                if (!confirm('Remove this member?')) return;
                try {
                    const res = await fetch('deletemember.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ groupId, userId })
                    });
                    const data = await res.json();
                    if (data.success) {
                        fetchGroupMembers();
                    } else {
                        alert(data.message || 'Failed to remove member');
                    }
                } catch (err) {
                    alert('Failed to remove member');
                }
            }
        });

        document.getElementById('memberList').addEventListener('change', async (e) => {
            if (!e.target.classList.contains('member-permission-select')) return;
            const li = e.target.closest('li[data-userid]');
            if (!li) return;
            const userId = parseInt(li.dataset.userid, 10);
            const permission = e.target.value;
            const groupId = getGroupId();
            try {
                const res = await fetch('editmember.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ groupId, userId, permission })
                });
                const data = await res.json();
                if (!data.success) {
                    alert(data.message || 'Failed to update permission');
                    fetchGroupMembers();
                } else {
                    fetchGroupMembers();
                }
            } catch (err) {
                alert('Failed to update permission');
                fetchGroupMembers();
            }
        });

        // When modal opens, load members
        document.getElementById('manageMemberModal').addEventListener('show.bs.modal', fetchGroupMembers);

        const ownerId = <?= (int) $group['createdById'] ?>;
    </script>

    <div class="container mt-4">
        <h4 class="mt-4">Group Videos</h4>
        <?php if (empty($groupVideos)): ?>
            <div class="alert alert-info">No videos in this group.</div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($groupVideos as $video): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($video['title']) ?></h5>
                                <video width="100%" controls>
                                    <source src="<?= htmlspecialchars($video['video_link']) ?>" type="video/mp4" />
                                    Your browser does not support the video tag.
                                </video>
                                <p class="mt-2"><?= nl2br(htmlspecialchars($video['description'])) ?></p>

                                <a href="document.php?videoId=<?= $video['videoId'] ?>"
                                    class="btn btn-outline-primary btn-sm mt-2">Workspace</a>
                                <?php
                                // Show edit/delete if owner or (user has edit in group and resource is edit)
                                $showEditDelete = false;
                                if ($isOwner) {
                                    $showEditDelete = true;
                                } else {
                                    // Find the corresponding GroupResource for this video
                                    $videoResourcePermission = null;
                                    foreach ($allGroupResources as $gr) {
                                        if (isset($video['groupResourceId']) && $video['groupResourceId'] == $gr['resourceId']) {
                                            $videoResourcePermission = $gr['permission'];
                                            break;
                                        }
                                    }
                                    foreach ($members as $m) {
                                        if (
                                            $m['userId'] == $_SESSION['user_id'] &&
                                            $m['permission'] == 'edit' &&
                                            ($videoResourcePermission ?? '') == 'edit'
                                        ) {
                                            $showEditDelete = true;
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <?php if ($showEditDelete): ?>
                                    <div class="mt-2">
                                        <!-- Edit Video Modal Trigger -->
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#editVideoModal<?= $video['videoId'] ?>">Edit</button>
                                        <!-- Delete Video Modal Trigger -->
                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#deleteVideoModal<?= $video['videoId'] ?>">Delete</button>
                                    </div>
                                <?php endif; ?>
                                <?php
                                $videoPermission = '';
                                if (isset($video['groupResourceId'])) {
                                    foreach ($allGroupResources as $gr) {
                                        if ($gr['resourceId'] == $video['groupResourceId']) {
                                            $videoPermission = $gr['permission'];
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <p class="mt-2">
                                    <span class="badge bg-secondary"><?= htmlspecialchars($videoPermission) ?></span>
                                </p>
                            </div>


                            <div class="card-footer text-muted">
                                Uploaded: <?= htmlspecialchars($video['created_at']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Video Modal -->
                    <div class="modal fade" id="editVideoModal<?= $video['videoId'] ?>" tabindex="-1"
                        aria-labelledby="editVideoModalLabel<?= $video['videoId'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <form id="editVideoForm<?= $video['videoId'] ?>" enctype="multipart/form-data" class="modal-content"
                                data-action="editgroupvideo.php">
                                <div class=" modal-header">
                                    <h5 class="modal-title" id="editVideoModalLabel<?= $video['videoId'] ?>">Edit Video</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="videoId" value="<?= $video['videoId'] ?>">
                                    <div class="mb-3">
                                        <label for="editVideoTitle<?= $video['videoId'] ?>" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="editVideoTitle<?= $video['videoId'] ?>"
                                            name="title" value="<?= htmlspecialchars($video['title']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editVideoDescription<?= $video['videoId'] ?>"
                                            class="form-label">Description</label>
                                        <textarea class="form-control" id="editVideoDescription<?= $video['videoId'] ?>"
                                            name="description"
                                            rows="3"><?= htmlspecialchars($video['description']) ?></textarea>
                                    </div>
                                    <?php
                                    $canEditPermission = $isOwner || ($_SESSION['user_id'] == ($video['ownerId'] ?? null));
                                    if ($canEditPermission):
                                        ?>
                                        <div class="mb-3">
                                            <label for="editVideoPermission<?= $video['videoId'] ?>"
                                                class="form-label">Permission</label>
                                            <select class="form-select" id="editVideoPermission<?= $video['videoId'] ?>"
                                                name="permission" required>
                                                <option value="read" <?= ($videoPermission == 'read') ? 'selected' : '' ?>>Read Only
                                                </option>
                                                <option value="edit" <?= ($videoPermission == 'edit') ? 'selected' : '' ?>>Can Edit
                                                </option>
                                            </select>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mb-3">
                                        <label for="editVideoFile<?= $video['videoId'] ?>" class="form-label">Replace File
                                            (optional)</label>
                                        <input type="file" class="form-control" id="editVideoFile<?= $video['videoId'] ?>"
                                            name="video_file">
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
                            <form id="deleteVideoForm<?= $video['videoId'] ?>" class="modal-content"
                                data-action="deletegroupvideo.php">
                                <div class=" modal-header">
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
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Resource Modal -->
    <div class="modal fade" id="addResourceModal" tabindex="-1" aria-labelledby="addResourceModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="uploadresource.php" enctype="multipart/form-data" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addResourceModalLabel">Add Resource</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="resourceName" class="form-label">Resource Name</label>
                        <input type="text" class="form-control" id="resourceName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="resourceDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="resourceDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="resourceType" class="form-label">Type</label>
                        <select class="form-select" id="resourceType" name="type" required>
                            <option value="video">Video</option>
                            <option value="miscellaneous">Miscellaneous</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="resourcePermission" class="form-label">Permission</label>
                        <select class="form-select" id="resourcePermission" name="permission" required>
                            <option value="read">Read Only</option>
                            <option value="edit">Can Edit</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="resourceFile" class="form-label">File</label>
                        <input type="file" class="form-control" id="resourceFile" name="resource_file" required>
                    </div>
                    <input type="hidden" name="groupId" value="<?= $groupId ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Upload</button>
                </div>
            </form>
        </div>
    </div>


    <div class="container mt-4">
        <h4 class="mt-4">Miscellaneous Resources</h4>
        <?php if (empty($miscResources)): ?>
            <div class="alert alert-info">No miscellaneous resources in this group.</div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($miscResources as $res): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($res['name']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($res['description'] ?? '') ?></p>
                                <?php
                                $fileUrl = isset($res['miscellaneous_link']) ? htmlspecialchars($res['miscellaneous_link']) : '';
                                $fileName = basename($fileUrl);
                                ?>
                                <?php if ($fileUrl): ?>
                                    <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-outline-primary btn-sm mb-2">View</a>
                                    <a href="<?= $fileUrl ?>" download="<?= $fileName ?>"
                                        class="btn btn-outline-success btn-sm mb-2 ms-2">Download</a>
                                <?php else: ?>
                                    <span class="text-muted">No file available</span>
                                <?php endif; ?>

                                <?php
                                // Show edit/delete if owner or (user has edit in group and resource is edit)
                                $showEditDelete = false;
                                if ($isOwner) {
                                    $showEditDelete = true;
                                } else {
                                    foreach ($members as $m) {
                                        if (
                                            $m['userId'] == $_SESSION['user_id'] &&
                                            $m['permission'] == 'edit' &&
                                            ($res['permission'] ?? '') == 'edit'
                                        ) {
                                            $showEditDelete = true;
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <?php if ($showEditDelete): ?>
                                    <div class="mt-2">
                                        <!-- Edit Misc Modal Trigger -->
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#editMiscModal<?= $res['resourceId'] ?>">Edit</button>
                                        <!-- Delete Misc Modal Trigger -->
                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#deleteMiscModal<?= $res['resourceId'] ?>">Delete</button>
                                    </div>
                                <?php endif; ?>
                                <p class="mt-2">
                                    <span class="badge bg-secondary"><?= htmlspecialchars($res['permission']) ?></span>
                                </p>
                            </div>
                            <div class="card-footer text-muted">
                                Uploaded: <?= htmlspecialchars($res['uploaded_at']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Miscellaneous Modal -->
                    <div class="modal fade" id="editMiscModal<?= $res['resourceId'] ?>" tabindex="-1"
                        aria-labelledby="editMiscModalLabel<?= $res['resourceId'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <form id="editMiscForm<?= $res['resourceId'] ?>" enctype="multipart/form-data" class="modal-content"
                                data-action="editmisc.php">
                                <div class=" modal-header">
                                    <h5 class="modal-title" id="editMiscModalLabel<?= $res['resourceId'] ?>">Edit Miscellaneous
                                        Resource</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="resourceId" value="<?= $res['resourceId'] ?>">
                                    <div class="mb-3">
                                        <label for="editMiscName<?= $res['resourceId'] ?>" class="form-label">Resource
                                            Name</label>
                                        <input type="text" class="form-control" id="editMiscName<?= $res['resourceId'] ?>"
                                            name="name" value="<?= htmlspecialchars($res['name']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editMiscDescription<?= $res['resourceId'] ?>"
                                            class="form-label">Description</label>
                                        <textarea class="form-control" id="editMiscDescription<?= $res['resourceId'] ?>"
                                            name="description"
                                            rows="3"><?= htmlspecialchars($res['description'] ?? '') ?></textarea>
                                    </div>
                                    <?php
                                    $canEditPermission = $isOwner || ($_SESSION['user_id'] == ($res['ownerId'] ?? null));
                                    if ($canEditPermission):
                                        ?>
                                        <div class="mb-3">
                                            <label for="editMiscPermission<?= $res['resourceId'] ?>"
                                                class="form-label">Permission</label>
                                            <select class="form-select" id="editMiscPermission<?= $res['resourceId'] ?>"
                                                name="permission" required>
                                                <option value="read" <?= ($res['permission'] == 'read') ? 'selected' : '' ?>>Read Only
                                                </option>
                                                <option value="edit" <?= ($res['permission'] == 'edit') ? 'selected' : '' ?>>Can Edit
                                                </option>
                                            </select>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mb-3">
                                        <label for="editMiscFile<?= $res['resourceId'] ?>" class="form-label">Replace File
                                            (optional)</label>
                                        <input type="file" class="form-control" id="editMiscFile<?= $res['resourceId'] ?>"
                                            name="resource_file">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-warning">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Delete Miscellaneous Modal -->
                    <div class="modal fade" id="deleteMiscModal<?= $res['resourceId'] ?>" tabindex="-1"
                        aria-labelledby="deleteMiscModalLabel<?= $res['resourceId'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <form id="deleteMiscForm<?= $res['resourceId'] ?>" class="modal-content"
                                data-action="deletemisc.php">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="deleteMiscModalLabel<?= $res['resourceId'] ?>">Delete
                                        Miscellaneous Resource</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="text-danger">Are you sure you want to delete this resource?</p>
                                    <input type="hidden" name="resourceId" value="<?= $res['resourceId'] ?>">
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>


</body>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function ajaxFormSubmit(formId) {
        const form = document.getElementById(formId);
        if (!form) return;
        form.onsubmit = function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            const action = form.getAttribute('data-action'); // Use data-action!
            fetch(action, {
                method: 'POST',
                body: formData
            })
                .then(res => {
                    if (res.ok) {
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(form.closest('.modal'));
                        if (modal) modal.hide();
                        // Reload the page or section
                        location.reload();
                    } else {
                        alert('Failed to process. Please try again.');
                    }
                })
                .catch(() => alert('Failed to process. Please try again.'));
        };
    }

    // Attach AJAX to all edit/delete forms for videos and misc
    document.addEventListener('DOMContentLoaded', function () {
        <?php foreach ($groupVideos as $video): ?>
            ajaxFormSubmit('editVideoForm<?= $video['videoId'] ?>');
            ajaxFormSubmit('deleteVideoForm<?= $video['videoId'] ?>');
        <?php endforeach; ?>
        <?php foreach ($miscResources as $res): ?>
            ajaxFormSubmit('editMiscForm<?= $res['resourceId'] ?>');
            ajaxFormSubmit('deleteMiscForm<?= $res['resourceId'] ?>');
        <?php endforeach; ?>
    });
</script>

</html>