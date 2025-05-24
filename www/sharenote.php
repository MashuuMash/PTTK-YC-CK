<?php
session_start(); // Start the session
require_once 'db.php'; // Check if user is logged in 
$isLoggedIn = isset($_SESSION['account_id']);
$accountId = $isLoggedIn ? $_SESSION['account_id'] : null;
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
        <a class="navbar-brand" href="/index.php">Note Program</a>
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
                                style="width:32px; height:32px; object-fit:cover;">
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
        <div class="p-3" id="shareNotes">
            <div class="p-4">
                <h1>Welcome to the Note Program</h1>
                <p>This is the main body where content will be displayed.</p>

                <!-- Sorting & View Switcher -->
                <div class="mb-3 row">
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
                        <button type="button" class="btn btn-outline-secondary" onclick="openLabelModal()">
                            Edit Labels
                        </button>
                    </div>

                    <div class="col-auto">
                        <select class="form-control" id="filterLabelSelect" style="width: auto;">
                            <option value="">All Labels</option>
                            <!-- Label options will be populated by JS -->
                        </select>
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
        </las>

    </div>
    <!-- Modal for Creating/Editing Notes -->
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


    <!-- View Note Modal -->
    <div class="modal fade" id="viewNoteModal" tabindex="-1" aria-labelledby="viewNoteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content custom-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewNoteModalLabel">View Note</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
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
    <script src="http://localhost:3000/socket.io/socket.io.js"></script>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="/main.js"></script> <!-- Sử dụng link tuyệt đối tính từ root, vì vậy có dấu / đầu tiên -->
</body>

</html>