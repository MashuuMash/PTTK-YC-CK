<?php
session_start();
require_once 'admin/db.php';

// Check if user is logged in and has Webowner role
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

require_once 'illegalaccess.php';
if (!$user || $user['role'] !== 'Webowner') {
    report_illegal_access($conn, $userId, $user['name'] ?? 'Unknown', 'admin.php');
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role FROM User WHERE userId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || $user['role'] !== 'Webowner') {
    header('Location: login.php');
    exit();
}

$userName = $user['name'];

// Determine which section to display
$section = isset($_GET['section']) ? $_GET['section'] : 'manage_web_version';
$content = '';

// Handle delete survey FIRST
if (isset($_GET['deleteSurvey'])) {
    $deleteId = (int) $_GET['deleteSurvey'];
    $stmt = $conn->prepare("DELETE FROM Survey WHERE surveyId = ?");
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();
    $stmt->close();
    $content .= '<div class="alert alert-success">Survey deleted!</div>';
    // Optional: redirect to avoid resubmission
    header("Location: admin.php?section=manage_survey&deleted=1");
    exit();
}
// Handle survey creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_survey'])) {
    $title = trim($_POST['survey_title']);
    $desc = trim($_POST['survey_description']);
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    if ($end < $start) {
        $content .= '<div class="alert alert-danger">End date cannot be before start date.</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO Survey (title, description, start_date, end_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $desc, $start, $end);
        $stmt->execute();
        $newSurveyId = $stmt->insert_id;
        $stmt->close();
        // Redirect to edit page to add questions
        header("Location: admin.php?section=manage_survey&surveyId=$newSurveyId&created=1");
        exit();
    }
}
// Handle edit survey (show form)
if (isset($_GET['surveyId'])) {
    $editId = (int) $_GET['surveyId'];
    $stmt = $conn->prepare("SELECT * FROM Survey WHERE surveyId = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $survey = $result->fetch_assoc();
    $stmt->close();
}

switch ($section) {
    case 'manage_web_version':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_version'])) {
            if (isset($_FILES['version_file']) && $_FILES['version_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['version_file']['tmp_name'];
                $fileName = basename($_FILES['version_file']['name']);
                $versionLabel = trim($_POST['version_label']);
                $description = trim($_POST['description']);

                $targetDir = __DIR__ . '/web_versions/';
                if (!is_dir($targetDir))
                    mkdir($targetDir, 0777, true);
                $targetPath = $targetDir . $fileName;

                if (move_uploaded_file($fileTmp, $targetPath)) {
                    // Save to DB
                    $stmt = $conn->prepare("INSERT INTO FrontendVersion (version_label, description) VALUES (?, ?)");
                    $stmt->bind_param("ss", $versionLabel, $description);
                    $stmt->execute();
                    $stmt->close();
                    $content .= '<div class="alert alert-success">Version uploaded!</div>';
                } else {
                    $content .= '<div class="alert alert-danger">Upload failed.</div>';
                }
            }
        }

        // Handle rollback
        if (isset($_POST['rollback_version'])) {
            $versionId = (int) $_POST['version_id'];
            // Fetch version_label from DB
            $versionLabel = '';
            $stmt = $conn->prepare("SELECT version_label FROM FrontendVersion WHERE id = ?");
            $stmt->bind_param("i", $versionId);
            $stmt->execute();
            $stmt->bind_result($versionLabel);
            $stmt->fetch();
            $stmt->close();

            $src = __DIR__ . "/web_versions/{$versionLabel}.css";
            $dest = __DIR__ . "/style.css";
            if (file_exists($src)) {
                if (copy($src, $dest)) {
                    $content .= '<div class="alert alert-success">Rollback successful! style.css replaced with ' . htmlspecialchars($versionLabel) . '.css</div>';
                } else {
                    $content .= '<div class="alert alert-danger">Failed to copy CSS file.</div>';
                }
            } else {
                $content .= '<div class="alert alert-danger">CSS file not found for this version.</div>';
            }
        }

        // List versions
        $versions = [];
        $result = $conn->query("SELECT * FROM FrontendVersion ORDER BY created_at DESC");
        while ($row = $result->fetch_assoc()) {
            $versions[] = $row;
        }

        $content .= '
            <h2>Manage Web Version</h2>
            <form method="POST" enctype="multipart/form-data" class="mb-4">
                <div class="mb-2">
                    <input type="hidden" name="version_label" id="version_label" value="style">
                </div>
                <div class="mb-2">
                    <label>Description</label>
                    <textarea name="description" class="form-control"></textarea>
                </div>
                <div class="mb-2">
                    <label>Frontend ZIP File</label>
                    <input type="file" name="version_file" class="form-control" required>
                </div>
                <button type="submit" name="upload_version" class="btn btn-primary">Upload New Version</button>
            </form>
            <h4>Available Versions</h4>
            <table class="table table-bordered">
                <tr><th>ID</th><th>Label</th><th>Description</th><th>Uploaded</th><th>Action</th></tr>';
        foreach ($versions as $v) {
            $content .= '<tr>
                <td>' . $v['id'] . '</td>
                <td>' . htmlspecialchars($v['version_label']) . '</td>
                <td>' . htmlspecialchars($v['description']) . '</td>
                <td>' . $v['created_at'] . '</td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="version_id" value="' . $v['id'] . '">
                        <button type="submit" name="rollback_version" class="btn btn-warning btn-sm">Rollback</button>
                    </form>
                </td>
            </tr>';
        }
        $content .= '</table>';
        break;
    case 'manage_survey':
        $content .= '
            <h2>Create New Survey</h2>
            <form method="POST" class="mb-4">
                <div class="mb-2">
                    <label>Title</label>
                    <input type="text" name="survey_title" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label>Description</label>
                    <textarea name="survey_description" class="form-control"></textarea>
                </div>
                <div class="mb-2">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
                <button type="submit" name="create_survey" class="btn btn-primary">Create Survey</button>
            </form>
        ';

        // Handle survey creation
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_survey'])) {
            $title = trim($_POST['survey_title']);
            $desc = trim($_POST['survey_description']);
            $start = $_POST['start_date'];
            $end = $_POST['end_date'];

            if ($end < $start) {
                $content .= '<div class="alert alert-danger">End date cannot be before start date.</div>';
            } else {
                $stmt = $conn->prepare("INSERT INTO Survey (title, description, start_date, end_date) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $title, $desc, $start, $end);
                $stmt->execute();
                $newSurveyId = $stmt->insert_id;
                $stmt->close();
                // Redirect to edit page to add questions
                header("Location: admin.php?section=manage_survey&surveyId=$newSurveyId&created=1");
                exit();
            }
        }
        // Handle edit survey (show form)
        if (isset($_GET['surveyId'])) {
            $editId = (int) $_GET['surveyId'];
            $stmt = $conn->prepare("SELECT * FROM Survey WHERE surveyId = ?");
            $stmt->bind_param("i", $editId);
            $stmt->execute();
            $result = $stmt->get_result();
            $survey = $result->fetch_assoc();
            $stmt->close();

            if ($survey) {
                $content .= '
            <h2>Edit Survey</h2>
            <form method="POST" class="mb-4">
                <input type="hidden" name="edit_survey_id" value="' . $survey['surveyId'] . '">
                <div class="mb-2">
                    <label>Title</label>
                    <input type="text" name="survey_title" class="form-control" value="' . htmlspecialchars($survey['title']) . '" required>
                </div>
                <div class="mb-2">
                    <label>Description</label>
                    <textarea name="survey_description" class="form-control">' . htmlspecialchars($survey['description']) . '</textarea>
                </div>
                <div class="mb-2">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="' . $survey['start_date'] . '" required>
                </div>
                <div class="mb-2">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="' . $survey['end_date'] . '" required>
                </div>
                <button type="submit" name="update_survey" class="btn btn-primary">Update Survey</button>
            </form>
            ';

                // Add Question Form
                $content .= '
            <h4>Add Question</h4>
            <form method="POST">
                <input type="hidden" name="surveyId" value="' . $survey['surveyId'] . '">
                <div class="mb-2">
                    <input type="text" name="question_text" class="form-control" placeholder="Enter question" required>
                </div>
                <button type="submit" name="add_question" class="btn btn-success mb-3">Add Question</button>
            </form>
            ';

                // Handle add question
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
                    $surveyId = (int) $_POST['surveyId'];
                    $questionText = trim($_POST['question_text']);
                    $stmt = $conn->prepare("INSERT INTO SurveyQuestion (surveyId, question_text) VALUES (?, ?)");
                    $stmt->bind_param("is", $surveyId, $questionText);
                    $stmt->execute();
                    $stmt->close();
                    header("Location: admin.php?section=manage_survey&surveyId=$surveyId");
                    exit();
                }

                // List questions
                $qResult = $conn->query("SELECT * FROM SurveyQuestion WHERE surveyId = " . (int) $survey['surveyId']);
                $content .= '<h5>Questions</h5><ul class="list-group">';
                while ($q = $qResult->fetch_assoc()) {
                    $content .= '<li class="list-group-item d-flex justify-content-between align-items-center">'
                        . htmlspecialchars($q['question_text'])
                        . '<span>
                        <a href="#"
                            class="btn btn-sm btn-secondary view-answers-btn"
                            data-question-id="' . $q['questionId'] . '"
                        >View Answers</a>
                        <a href="#"
                            class="btn btn-sm btn-info edit-question-btn"
                            data-bs-toggle="modal"
                            data-bs-target="#editQuestionModal"
                            data-id="' . $q['questionId'] . '"
                        data-text="' . htmlspecialchars($q['question_text'], ENT_QUOTES) . '"
                        >Edit</a>
                        <a href="admin.php?section=manage_survey&surveyId=' . $survey['surveyId'] . '&deleteQuestion=' . $q['questionId'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete this question?\')">Remove</a>
                    </span></li>';
                }
                $content .= '</ul>';
            }
        }
        // Handle update survey (process form)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_survey'])) {
            $editId = (int) $_POST['edit_survey_id'];
            $title = trim($_POST['survey_title']);
            $desc = trim($_POST['survey_description']);
            $start = $_POST['start_date'];
            $end = $_POST['end_date'];

            if ($end < $start) {
                $content .= '<div class="alert alert-danger">End date cannot be before start date.</div>';
            } else {
                $stmt = $conn->prepare("UPDATE Survey SET title=?, description=?, start_date=?, end_date=? WHERE surveyId=?");
                $stmt->bind_param("ssssi", $title, $desc, $start, $end, $editId);
                $stmt->execute();
                $stmt->close();
                header("Location: admin.php?section=manage_survey&surveyId=" . $editId . "&updated=1");
                exit();
            }
        }
        // List Surveys
        $surveys = [];
        $result = $conn->query("SELECT * FROM Survey ORDER BY created_at DESC");
        while ($row = $result->fetch_assoc()) {
            $surveys[] = $row;
        }
        $content .= '<h4>Survey List</h4><ul class="list-group">';
        foreach ($surveys as $s) {
            $content .= '<li class="list-group-item d-flex justify-content-between align-items-center">'
                . htmlspecialchars($s['title']) . ' (' . $s['start_date'] . ' to ' . $s['end_date'] . ')'
                . '<span>
                    <a href="admin.php?section=manage_survey&surveyId=' . $s['surveyId'] . '" class="btn btn-sm btn-info">Edit</a>
                    <a href="admin.php?section=manage_survey&deleteSurvey=' . $s['surveyId'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete this survey?\')">Delete</a>         
                    </span></li>';
        }
        $content .= '</ul>';

        break;
    case 'moderating':
        // Handle warn/ban actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['warn_user'])) {
            $warnUserId = (int) $_POST['user_id'];
            $reason = trim($_POST['reason']);
            $reportId = isset($_POST['report_id']) ? (int) $_POST['report_id'] : 0;
            $contentType = isset($_POST['content_type']) ? $_POST['content_type'] : '';

            // Add warning
            $stmt = $conn->prepare("INSERT INTO UserWarning (userId, reason) VALUES (?, ?)");
            $stmt->bind_param("is", $warnUserId, $reason);
            $stmt->execute();
            $stmt->close();

            $_SESSION['show_warning_for_user_' . $warnUserId] = true;

            // Remove reported content
            if ($contentType === 'video' && isset($_POST['content_id'])) {
                $videoId = (int) $_POST['content_id'];
                $conn->query("DELETE FROM Video WHERE videoId = $videoId");
                $conn->query("UPDATE ReportedVideo SET status='resolved' WHERE reportId = $reportId");
            } elseif ($contentType === 'feedback' && isset($_POST['content_id'])) {
                $feedbackId = (int) $_POST['content_id'];
                $conn->query("DELETE FROM Feedback WHERE feedbackId = $feedbackId");
                $conn->query("UPDATE ReportedFeedback SET status='resolved' WHERE reportId = $reportId");
            }

            $content .= '<div class="alert alert-warning">User warned and content removed.</div>';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ban_user'])) {
            $banUserId = (int) $_POST['user_id'];
            $reportId = isset($_POST['report_id']) ? (int) $_POST['report_id'] : 0;
            $contentType = isset($_POST['content_type']) ? $_POST['content_type'] : '';

            // Ban user
            $stmt = $conn->prepare("UPDATE User SET role='banned' WHERE userId=?");
            $stmt->bind_param("i", $banUserId);
            $stmt->execute();
            $stmt->close();

            // Remove reported content
            if ($contentType === 'video' && isset($_POST['content_id'])) {
                $videoId = (int) $_POST['content_id'];
                $conn->query("DELETE FROM Video WHERE videoId = $videoId");
                $conn->query("UPDATE ReportedVideo SET status='resolved' WHERE reportId = $reportId");
            } elseif ($contentType === 'feedback' && isset($_POST['content_id'])) {
                $feedbackId = (int) $_POST['content_id'];
                $conn->query("DELETE FROM Feedback WHERE feedbackId = $feedbackId");
                $conn->query("UPDATE ReportedFeedback SET status='resolved' WHERE reportId = $reportId");
            }

            $content .= '<div class="alert alert-danger">User banned and content removed.</div>';
        }

        // List reported videos
        $content .= '<h2>Reported Videos</h2>';
        $result = $conn->query("SELECT rv.*, v.title, u.name AS reporter, v.ownerId, up.name AS uploader
            FROM ReportedVideo rv
            JOIN Video v ON rv.videoId = v.videoId
            JOIN User u ON rv.reporterId = u.userId
            JOIN User up ON v.ownerId = up.userId
            WHERE rv.status = 'pending'
            ORDER BY rv.reportTime DESC");
        if ($result->num_rows > 0) {
            $content .= '<table class="table table-bordered"><tr><th>Video</th><th>Uploader</th><th>Reporter</th><th>Reason</th><th>Action</th></tr>';
            while ($row = $result->fetch_assoc()) {
                // Count warnings
                $stmt = $conn->prepare("SELECT COUNT(*) FROM UserWarning WHERE userId=?");
                $stmt->bind_param("i", $row['ownerId']);
                $stmt->execute();
                $stmt->bind_result($warnCount);
                $stmt->fetch();
                $stmt->close();

                $content .= '<tr>
                    <td>' . htmlspecialchars($row['title']) . '</td>
                    <td>' . htmlspecialchars($row['uploader']) . '</td>
                    <td>' . htmlspecialchars($row['reporter']) . '</td>
                    <td>' . htmlspecialchars($row['reason']) . '</td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="' . $row['ownerId'] . '">
                            <input type="hidden" name="reason" value="' . htmlspecialchars($row['reason'], ENT_QUOTES) . '">
                            <input type="hidden" name="report_id" value="' . $row['reportId'] . '">
                            <input type="hidden" name="content_type" value="video">
                            <input type="hidden" name="content_id" value="' . $row['videoId'] . '">
                            <button type="submit" name="warn_user" class="btn btn-warning btn-sm">Warn</button>
                        </form>';
                if ($warnCount >= 2) {
                    $content .= '
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="' . $row['ownerId'] . '">
                            <button type="submit" name="ban_user" class="btn btn-danger btn-sm">Ban</button>
                        </form>';
                }
                $content .= '</td></tr>';
            }
            $content .= '</table>';
        } else {
            $content .= '<div class="alert alert-info">No reported videos.</div>';
        }

        // List reported feedback
        $content .= '<h2>Reported Feedback</h2>';
        $result = $conn->query("SELECT rf.*, f.content, u.name AS reporter, f.authorId, a.name AS author
            FROM ReportedFeedback rf
            JOIN Feedback f ON rf.feedbackId = f.feedbackId
            JOIN User u ON rf.reporterId = u.userId
            JOIN User a ON f.authorId = a.userId
            WHERE rf.status = 'pending'
            ORDER BY rf.reportTime DESC");
        if ($result->num_rows > 0) {
            $content .= '<table class="table table-bordered"><tr><th>Feedback</th><th>Author</th><th>Reporter</th><th>Reason</th><th>Action</th></tr>';
            while ($row = $result->fetch_assoc()) {
                // Count warnings
                $stmt = $conn->prepare("SELECT COUNT(*) FROM UserWarning WHERE userId=?");
                $stmt->bind_param("i", $row['authorId']);
                $stmt->execute();
                $stmt->bind_result($warnCount);
                $stmt->fetch();
                $stmt->close();

                $content .= '<tr>
                    <td>' . htmlspecialchars($row['content']) . '</td>
                    <td>' . htmlspecialchars($row['author']) . '</td>
                    <td>' . htmlspecialchars($row['reporter']) . '</td>
                    <td>' . htmlspecialchars($row['reason']) . '</td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="' . $row['authorId'] . '">
                            <input type="hidden" name="reason" value="' . htmlspecialchars($row['reason'], ENT_QUOTES) . '">
                            <input type="hidden" name="report_id" value="' . $row['reportId'] . '">
                            <input type="hidden" name="content_type" value="feedback">
                            <input type="hidden" name="content_id" value="' . $row['feedbackId'] . '">
                            <button type="submit" name="warn_user" class="btn btn-warning btn-sm">Warn</button>
                        </form>';
                if ($warnCount >= 2) {
                    $content .= '
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="' . $row['authorId'] . '">
                            <button type="submit" name="ban_user" class="btn btn-danger btn-sm">Ban</button>
                        </form>';
                }
                $content .= '</td></tr>';
            }
            $content .= '</table>';
        } else {
            $content .= '<div class="alert alert-info">No reported feedback.</div>';
        }
        // List reported user
        $content .= '<h2>Reported Users (Illegal Access)</h2>';
        $result = $conn->query("SELECT ru.*, u.name FROM ReportedUser ru JOIN User u ON ru.userId = u.userId ORDER BY ru.created_at DESC");
        if ($result->num_rows > 0) {
            $content .= '<table class="table table-bordered"><tr><th>User</th><th>Content</th><th>Reported At</th><th>Action</th></tr>';
            while ($row = $result->fetch_assoc()) {
                // Count warnings for this user
                $stmt = $conn->prepare("SELECT COUNT(*) FROM UserWarning WHERE userId=?");
                $stmt->bind_param("i", $row['userId']);
                $stmt->execute();
                $stmt->bind_result($warnCount);
                $stmt->fetch();
                $stmt->close();

                $content .= '<tr>
            <td>' . htmlspecialchars($row['name']) . ' (ID: ' . $row['userId'] . ')</td>
            <td>' . htmlspecialchars($row['content']) . '</td>
            <td>' . $row['created_at'] . '</td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['userId'] . '">
                    <input type="hidden" name="reason" value="Illegal access">
                    <button type="submit" name="warn_user" class="btn btn-warning btn-sm">Warn</button>
                </form>';
                if ($warnCount >= 2) {
                    $content .= '
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="' . $row['userId'] . '">
                    <button type="submit" name="ban_user" class="btn btn-danger btn-sm">Ban</button>
                </form>';
                }
                $content .= '</td></tr>';
            }
            $content .= '</table>';
        } else {
            $content .= '<div class="alert alert-info">No reported users.</div>';
        }
        // List banned users
        $content .= '<h2 class="mt-4">Banned Users</h2>';
        $result = $conn->query("SELECT userId, name FROM User WHERE role = 'banned'");
        if ($result->num_rows > 0) {
            $content .= '<table class="table table-bordered"><tr><th>Name</th><th>Action</th></tr>';
            while ($row = $result->fetch_assoc()) {
                $content .= '<tr>
                    <td>' . htmlspecialchars($row['name']) . '</td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="appeal_user_id" value="' . $row['userId'] . '">
                            <button type="submit" name="appeal_user" class="btn btn-success btn-sm ">Appeal</button>
                        </form>
                    </td>
                </tr>';
            }
            $content .= '</table>';
        } else {
            $content .= '<div class="alert alert-info">No banned users.</div>';
        }

        // Handle appeal action
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appeal_user'])) {
            $appealUserId = (int) $_POST['appeal_user_id'];
            $stmt = $conn->prepare("UPDATE User SET role='User' WHERE userId=?");
            $stmt->bind_param("i", $appealUserId);
            $stmt->execute();
            $stmt->close();
            $content .= '<div class="alert alert-success">User has been reinstated.</div>';
            // Optional: redirect to avoid resubmission
            header("Location: admin.php?section=moderating&appealed=1");
            exit();
        }
        break;
    default:
        $content = '
            <h2>Welcome, ' . htmlspecialchars($userName) . '!</h2>
            <p>Your role: Webowner</p>
            <p>Select an option from the sidebar to manage the system.</p>
        ';
}

// Handle delete question
if (isset($_GET['deleteQuestion'])) {
    $deleteId = (int) $_GET['deleteQuestion'];
    $stmt = $conn->prepare("DELETE FROM SurveyQuestion WHERE questionId = ?");
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();
    $stmt->close();
    // Redirect to avoid resubmission
    $surveyId = isset($_GET['surveyId']) ? (int) $_GET['surveyId'] : 0;
    header("Location: admin.php?section=manage_survey&surveyId=$surveyId&deletedQuestion=1");
    exit();
}

// Handle edit question (show form)
if (isset($_GET['editQuestion'])) {
    $editQId = (int) $_GET['editQuestion'];
    $stmt = $conn->prepare("SELECT * FROM SurveyQuestion WHERE questionId = ?");
    $stmt->bind_param("i", $editQId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editQ = $result->fetch_assoc();
    $stmt->close();

    if ($editQ) {
        $content .= '
        <form method="POST" class="mb-2">
            <input type="hidden" name="edit_question_id" value="' . $editQ['questionId'] . '">
            <div class="mb-2">
                <input type="text" name="edit_question_text" class="form-control" value="' . htmlspecialchars($editQ['question_text']) . '" required>
            </div>
            <button type="submit" name="update_question" class="btn btn-primary btn-sm">Update Question</button>
        </form>
        ';
    }
}

// Handle update question (process form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_question'])) {
    $editQId = (int) $_POST['edit_question_id'];
    $editQText = trim($_POST['edit_question_text']);
    $stmt = $conn->prepare("UPDATE SurveyQuestion SET question_text=? WHERE questionId=?");
    $stmt->bind_param("si", $editQText, $editQId);
    $stmt->execute();
    $stmt->close();
    $surveyId = isset($_GET['surveyId']) ? (int) $_GET['surveyId'] : 0;
    header("Location: admin.php?section=manage_survey&surveyId=$surveyId&updatedQuestion=1");
    exit();
}

// Handle view answers
if (isset($_GET['viewAnswers'])) {
    $questionId = (int) $_GET['viewAnswers'];
    $stmt = $conn->prepare("SELECT a.*, u.name FROM SurveyAnswer a JOIN User u ON a.userId = u.userId WHERE a.questionId = ?");
    $stmt->bind_param("i", $questionId);
    $stmt->execute();
    $result = $stmt->get_result();
    $content .= '<h5>User Answers</h5><ul class="list-group">';
    while ($ans = $result->fetch_assoc()) {
        $content .= '<li class="list-group-item"><strong>' . htmlspecialchars($ans['name']) . ':</strong> ' . htmlspecialchars($ans['answer_text']) . '</li>';
    }
    $content .= '</ul>';
    $stmt->close();
}

// Fetch answers for a question (AJAX)
if (isset($_GET['fetchAnswers']) && isset($_GET['questionId'])) {
    header('Content-Type: application/json');
    $questionId = (int) $_GET['questionId'];
    $stmt = $conn->prepare("SELECT a.answer_text, u.name FROM SurveyAnswer a JOIN User u ON a.userId = u.userId WHERE a.questionId = ?");
    $stmt->bind_param("i", $questionId);
    $stmt->execute();
    $result = $stmt->get_result();
    $answers = [];
    while ($row = $result->fetch_assoc()) {
        $answers[] = $row;
    }
    echo json_encode($answers);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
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
    <div class="container-fluid">
        <div class="row min-vh-100">
            <!-- Sidebar -->
            <div class="col-3 bg-dark sidebar">
                <div class="position-sticky pt-3">
                    <h4 class="text-white px-3">Admin Menu</h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= $section === 'manage_web_version' ? 'active text-white bg-secondary' : 'text-white' ?>"
                                href="?section=manage_web_version">
                                Manage Web Version
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $section === 'manage_survey' ? 'active text-white bg-secondary' : 'text-white' ?>"
                                href="?section=manage_survey">
                                Manage Survey
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $section === 'moderating' ? 'active text-white bg-secondary' : 'text-white' ?>"
                                href="?section=moderating">
                                Moderating
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="content-wrapper content col-9 ">
                <?= $content ?>
            </div>
        </div>
    </div>
    <!-- Edit Question Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1" aria-labelledby="editQuestionModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="editQuestionForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editQuestionModalLabel">Edit Question</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="edit_question_id" id="edit_question_id">
                        <div class="mb-2">
                            <input type="text" name="edit_question_text" id="edit_question_text" class="form-control"
                                required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_question" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Answers Modal -->
    <div class="modal fade" id="viewAnswersModal" tabindex="-1" aria-labelledby="viewAnswersModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewAnswersModalLabel">User Answers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="answers_list">
                    <!-- Answers will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.edit-question-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('edit_question_id').value = this.dataset.id;
                    document.getElementById('edit_question_text').value = this.dataset.text;
                });
            });

            document.querySelectorAll('.view-answers-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var questionId = this.dataset.questionId;
                    fetch('admin.php?fetchAnswers=1&questionId=' + questionId)
                        .then(response => response.json())
                        .then(data => {
                            let html = '<ul class="list-group">';
                            if (data.length === 0) {
                                html += '<li class="list-group-item">No answers yet.</li>';
                            } else {
                                data.forEach(function (ans) {
                                    html += '<li class="list-group-item"><strong>' + ans.name + ':</strong> ' + ans.answer_text + '</li>';
                                });
                            }
                            html += '</ul>';
                            document.getElementById('answers_list').innerHTML = html;
                            var modal = new bootstrap.Modal(document.getElementById('viewAnswersModal'));
                            modal.show();
                        });
                });
            });
        });
        document.addEventListener('DOMContentLoaded', function () {
            var fileInput = document.querySelector('input[name="version_file"]');
            var labelInput = document.getElementById('version_label');
            if (fileInput && labelInput) {
                fileInput.addEventListener('change', function () {
                    if (fileInput.files.length > 0) {
                        var fileName = fileInput.files[0].name;
                        var label = fileName.replace(/\.[^/.]+$/, ""); 
                        labelInput.value = label;
                    }
                });
            }
        });
    </script>
</body>

</html>