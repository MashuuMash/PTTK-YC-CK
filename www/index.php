<?php

session_start(); // Start the session
require_once 'db.php'; // Check if user is logged in 
$isLoggedIn = isset($_SESSION['account_id']);
$accountId = $isLoggedIn ? $_SESSION['account_id'] : null; ?>
<?php
$user = null;
if ($isLoggedIn) {
    $stmt = $conn->prepare("SELECT profile_picture FROM account WHERE id = ?");
    $stmt->bind_param("i", $accountId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="/style.css"> <!-- Sử dụng link tuyệt đối tính từ root, vì vậy có dấu / đầu tiên -->
    <!-- Add to your head section -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">


    <title>Home Page</title>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="#">Note Program</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ml-auto">
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout.php">Logout</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/sharenote.php">Shared Note</a>
                    </li>
                    <li class="nav-item d-flex align-items-center">
                        <a href="/profile.php" class="nav-link p-0" title="Profile">
                            <img src="<?= isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : '/images/default_pic.jpg' ?>"
                                alt="Profile" class="rounded-circle ml-2"
                                style="width:32px; height:32px; object-fit:cover; ">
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

    <div class="container-fluid p-3">
        <!-- Add to your body -->
        <div id="alertsContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1100"></div>


        <!-- Body -->
        <div class="p-3" id="userNotes">
            <div class="p-4">
                <h1><b>Welcome to the Note Program</b></h1>
                

                <!-- Sorting & View Switcher -->
                <div class="toolbar-row mb-3 d-flex justify-content-center align-items-center">
                    <div class="col-auto">
                        <button class="btn btn-primary" id="newNoteBtn" data-toggle="modal" data-target="#noteModal">New
                            Note</button>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-secondary" id="toggleViewBtn"><i class="bi bi-list-ul"></i> List
                            View</button>
                    </div>
                    <div class="col-auto">
                        <select class="form-control" id="sortSelect" style="width: auto;">
                            <option value="date">Sort by Date</option>
                            <option value="title">Sort by Title</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search Notes"
                            style="width: auto;">

                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-secondary" id="editLabelBtn" onclick="openLabelModal()">
                            Edit Labels
                        </button>
                    </div>

                    <div class="col-auto">
                        <select class="form-control" id="filterLabelSelect" style="width: auto;">
                            <option value="">All Labels</option>
                            <!-- Label options will be populated by JS -->
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="button" id="shareNoteBtn" class="btn btn-outline-primary"
                            onclick="openShareNoteModal()">Share Note</button>
                    </div>
                </div>
            </div>

            <!-- Note List in Grid or List View -->
            <div class="row" id="noteGrid">
                <!-- Notes will be dynamically inserted here -->
            </div>
            <div>
                <ul class="note-list" id="noteList" style="display: none;">
                    <!-- Notes will be dynamically inserted here in list format -->
                </ul>
            </div>
        </div>

    </div>
    <!-- Modal for Creating/Editing Notes -->

    <div class="modal fade" id="noteModal" tabindex="-1" aria-labelledby="noteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="noteModalLabel">New Note</h5>
                </div>
                <div class="modal-body">
                    <input type="text" id="noteTitle" class="form-control mb-3" placeholder="Enter title">
                    <textarea id="noteContent" class="form-control mb-3" rows="5"
                        placeholder="Enter content"></textarea>

                    <div id="editOnlyFields">
                        <div class="form-check mb-3">

                            <input class="form-check-input" type="checkbox" id="notePinned">
                            <label class="form-check-label" for="notePinned">Pin this note</label>
                            <div>Label</div>
                            <div id="noteLabelsChecklist" class="mb-3">

                                <!-- Label checkboxes will be rendered here by JS -->
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="saveNoteBtn">Save Note</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal for Label Management -->
    <div class="modal fade" id="labelModal" tabindex="-1" role="dialog" aria-labelledby="labelModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Labels</h5>
                </div>
                <div class="modal-body">
                    <div class="container-fluid" id="noteLabelsSelect">
                        <!-- Labels will be populated here as rows instead of li -->
                    </div>

                    <div class="input-group mt-3">
                        <input type="text" class="form-control" id="newLabelInput" placeholder="New label name">
                        <div class="input-group-append">
                            <button class="btn btn-primary" id="addLabelBtn">Add Label</button>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Lock/Unlock/Change Password Modal -->
    <!-- Lock Options Modal -->
    <div class="modal fade" id="lockOptionsModal" tabindex="-1" aria-labelledby="lockOptionsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="lockOptionsModalLabel">Password Protection</h5>
                </div>
                <div class="modal-body text-center">
                    <button class="btn btn-warning mb-2" id="lockOptionChangeBtn">Change Password</button><br>
                    <button class="btn btn-danger" id="lockOptionDisableBtn">Disable Password</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Enable Lock Modal -->
    <div class="modal fade" id="lockEnableModal" tabindex="-1" aria-labelledby="lockEnableModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="lockEnableModalLabel">Enable Password Protection</h5>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="lockEnablePasswordInput">Set a password for this note</label>
                        <input type="password" class="form-control mb-2" id="lockEnablePasswordInput"
                            placeholder="Enter password">
                        <input type="password" class="form-control" id="lockEnablePasswordConfirmInput"
                            placeholder="Confirm password">
                    </div>
                    <div id="lockEnableModalError" class="text-danger mt-2" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="lockEnableModalActionBtn">Enable</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Unlock Modal -->
    <div class="modal fade" id="lockUnlockModal" tabindex="-1" aria-labelledby="lockUnlockModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="lockUnlockModalLabel">Unlock Note</h5>

                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="lockUnlockPasswordInput">Enter password to unlock</label>
                        <input type="password" class="form-control" id="lockUnlockPasswordInput"
                            placeholder="Enter password">
                    </div>
                    <div id="lockUnlockModalError" class="text-danger mt-2" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="lockUnlockModalActionBtn">Unlock</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Change Password Modal -->
    <div class="modal fade" id="lockChangeModal" tabindex="-1" aria-labelledby="lockChangeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="lockChangeModalLabel">Change Password</h5>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="lockChangeOldPasswordInput">Current password</label>
                        <input type="password" class="form-control mb-2" id="lockChangeOldPasswordInput"
                            placeholder="Current password">
                        <label for="lockChangeNewPasswordInput">New password</label>
                        <input type="password" class="form-control mb-2" id="lockChangeNewPasswordInput"
                            placeholder="New password">
                        <input type="password" class="form-control" id="lockChangeNewPasswordConfirmInput"
                            placeholder="Confirm new password">
                    </div>
                    <div id="lockChangeModalError" class="text-danger mt-2" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="lockChangeModalActionBtn">Change</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Disable Password Modal -->
    <div class="modal fade" id="lockDisableModal" tabindex="-1" aria-labelledby="lockDisableModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="lockDisableModalLabel">Disable Password Protection</h5>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="lockDisablePasswordInput">Enter password to disable protection</label>
                        <input type="password" class="form-control" id="lockDisablePasswordInput"
                            placeholder="Current password">
                    </div>
                    <div id="lockDisableModalError" class="text-danger mt-2" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="lockDisableModalActionBtn">Disable</button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Note Modal -->
    <div class="modal fade" id="viewNoteModal" tabindex="-1" aria-labelledby="viewNoteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewNoteModalLabel">View Note</h5>
                </div>
                <div class="modal-body">
                    <h4 id="viewNoteTitle"></h4>
                    <div id="viewNoteImages" class="mb-3"></div>
                    <div id="viewNoteContent" style="white-space: pre-wrap;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="shareNoteModal" tabindex="-1" role="dialog" aria-labelledby="shareNoteModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="shareNoteForm" class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title">Share Note</h5>
                </div>
                <div class="modal-body">
                    <!-- Select Note -->
                    <div class="form-group">
                        <label for="shareNoteSelect">Select Note</label>
                        <select class="form-control" id="shareNoteSelect" required>
        <option value="" disabled selected>Please select a note...</option>
    </select>
                    </div>

                    <!-- Add Recipient -->
                    <div class="input-group my-3">
                        <input type="email" class="form-control" id="recipientEmailInput" placeholder="Recipient email">
                        <select class="form-select w-auto" id="permissionSelect">
                            <option value="0">Read Only</option>
                            <option value="1">Can Edit</option>
                        </select>
                        <button type="button" class="btn btn-primary" id="addRecipientBtn">Add</button>
                    </div>

                    <!-- Recipient List -->
                    <ul class="list-group" id="recipientList"></ul>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <script src="http://localhost:3000/socket.io/socket.io.js"></script>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="/main.js"></script> <!-- Sử dụng link tuyệt đối tính từ root, vì vậy có dấu / đầu tiên -->
</body>

</html>