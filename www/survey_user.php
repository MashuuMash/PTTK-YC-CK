<?php
session_start();
require_once 'admin/db.php';

// List available surveys (current date between start and end)
$today = date('Y-m-d');
$surveys = [];
$result = $conn->query("SELECT * FROM Survey WHERE start_date <= '$today' AND end_date >= '$today' ORDER BY start_date DESC");
while ($row = $result->fetch_assoc()) {
    $surveys[] = $row;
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
?>
<!DOCTYPE html>
<html>

<head>
    <title>Available Surveys</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="web_versions/style.css">
</head>

<body class="survey-body">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">Video Feedback</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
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
        </div>
    </nav>
    <div class="container mt-5">
        <h2>Available Surveys</h2>
        <?php if (empty($surveys)): ?>
            <div class="alert alert-info">There are currently no surveys available.</div>
        <?php else: ?>
            <ul class="list-group">
                <?php foreach ($surveys as $s): ?>
                    <li class="list-group-item">
                        <a href="survey_user.php?surveyId=<?= $s['surveyId'] ?>">
                            <?= htmlspecialchars($s['title']) ?> (<?= $s['start_date'] ?> to <?= $s['end_date'] ?>)
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <!-- TODO: Show survey questions and allow user to submit answers -->
    </div>
    <?php
    if (isset($_GET['surveyId'])) {
        $surveyId = (int) $_GET['surveyId'];

        // Fetch survey info
        $stmt = $conn->prepare("SELECT * FROM Survey WHERE surveyId = ?");
        $stmt->bind_param("i", $surveyId);
        $stmt->execute();
        $survey = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($survey) {
            echo '<div class="container card mt-4"><div class="card-body">';
            echo '<h3>' . htmlspecialchars($survey['title']) . '</h3>';
            echo '<p>' . htmlspecialchars($survey['description']) . '</p>';

            // Fetch questions
            $questions = [];
            $qResult = $conn->query("SELECT * FROM SurveyQuestion WHERE surveyId = $surveyId");
            while ($row = $qResult->fetch_assoc()) {
                $questions[] = $row;
            }

            // Handle answer submission
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answers'])) {
                $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
                foreach ($questions as $q) {
                    $answer = trim($_POST['answer_' . $q['questionId']]);
                    if ($userId && $answer !== '') {
                        $stmt = $conn->prepare("INSERT INTO SurveyAnswer (questionId, userId, answer_text) VALUES (?, ?, ?)");
                        $stmt->bind_param("iis", $q['questionId'], $userId, $answer);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
                echo '<div class="alert alert-success">Thank you for your answers!</div>';
            } else {
                // Show answer form
                echo '<form method="POST">';
                foreach ($questions as $q) {
                    echo '<div class="mb-3">';
                    echo '<label class="form-label">' . htmlspecialchars($q['question_text']) . '</label>';
                    echo '<input type="text" name="answer_' . $q['questionId'] . '" class="form-control" required>';
                    echo '</div>';
                }
                echo '<button type="submit" name="submit_answers" class="btn btn-success">Submit Answers</button>';
                echo '</form>';
            }
            echo '</div></div>';
        }
    }
    ?>
</body>

</html>