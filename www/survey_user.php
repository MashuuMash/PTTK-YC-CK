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
?>
<!DOCTYPE html>
<html>
<head>
    <title>Available Surveys</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Available Surveys</h2>
    <ul class="list-group">
        <?php foreach ($surveys as $s): ?>
            <li class="list-group-item">
                <a href="survey_user.php?surveyId=<?= $s['surveyId'] ?>">
                    <?= htmlspecialchars($s['title']) ?> (<?= $s['start_date'] ?> to <?= $s['end_date'] ?>)
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <!-- TODO: Show survey questions and allow user to submit answers -->
</div>
</body>
</html>