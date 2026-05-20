<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

$userID      = $_SESSION['UserID'];
$complaintID = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$success = "";
$error   = "";

function uppercase_first_letter($value) {
    return preg_replace_callback('/^(\s*)(\S)/u', function ($matches) {
        return $matches[1] . strtoupper($matches[2]);
    }, $value);
}

$stmt = mysqli_prepare($conn, "
    SELECT c.*, cat.CategoryName, u.UserName
    FROM complaint c
    JOIN category cat ON c.CategoryID = cat.CategoryID
    JOIN user u ON c.UserID = u.UserID
    WHERE c.ComplaintID = ? AND c.UserID = ?
");
mysqli_stmt_bind_param($stmt, "is", $complaintID, $userID);
mysqli_stmt_execute($stmt);
$result    = mysqli_stmt_get_result($stmt);
$complaint = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$complaint) { echo "<p style='padding:40px;'>Complaint not found.</p>"; exit(); }

$fbStmt = mysqli_prepare($conn, "SELECT * FROM feedback WHERE ComplaintID = ? AND UserID = ?");
mysqli_stmt_bind_param($fbStmt, "is", $complaintID, $userID);
mysqli_stmt_execute($fbStmt);
$fbResult  = mysqli_stmt_get_result($fbStmt);
$feedbacks = mysqli_fetch_all($fbResult, MYSQLI_ASSOC);
mysqli_stmt_close($fbStmt);

// Handle feedback submit
if (isset($_POST['submit_feedback'])) {
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = uppercase_first_letter(trim($_POST['comment']));
    $studentID = $_SESSION['UserID'];

    if ($complaint['Status'] !== 'Resolved') {
        $error = "Feedback can only be submitted after the complaint is resolved.";
    } elseif (!empty($feedbacks)) {
        $error = "You have already submitted feedback for this complaint.";
    } elseif ($rating < 1 || $rating > 5 || empty($comment)) {
        $error = "Please provide a rating and comment.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (Rating, Comment, ComplaintID, UserID) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isis", $rating, $comment, $complaintID, $studentID);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Feedback submitted.";
            $feedbacks[] = ['Rating' => $rating, 'Comment' => $comment];
        } else {
            $error = "Could not submit feedback.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint — CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="topnav-page">

<nav class="topnav">
    <div class="topnav-brand"><span class="topnav-brand-logo">e-Seri Pinang</span></div>
    <div class="topnav-user">
        <span><?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
        <a href="my_complaints.php" class="btn btn-outline btn-sm">← My Complaints</a>
        <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="dashboard-wrapper" style="max-width:680px;">
    <div class="dashboard-header">
        <h1>Complaint Details</h1>
    </div>

    <?php if ($error): ?>   <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div> <?php endif; ?>
    <?php if ($success): ?> <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div> <?php endif; ?>

    <div class="detail-card">
        <div class="detail-row">
            <span class="detail-label">User ID</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['UserID']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">College</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['College']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Room Number</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['RoomNumber']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Title</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['Title']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['CategoryName']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Status</span>
            <span class="detail-value">
                <span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $complaint['Status'])); ?>">
                    <?php echo htmlspecialchars($complaint['Status']); ?>
                </span>
            </span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Date Submitted</span>
            <span class="detail-value"><?php echo date('d M Y, h:i A', strtotime($complaint['Date_Submitted'])); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Description</span>
            <span class="detail-value"><?php echo nl2br(htmlspecialchars($complaint['Description'])); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Technician</span>
            <span class="detail-value">
                <?php if (!empty($complaint['TechnicianName'])): ?>
                    <strong>Name:</strong> <?php echo htmlspecialchars($complaint['TechnicianName']); ?>
                    <?php if (!empty($complaint['TechnicianPhone'])): ?>
                        <br><span style="color:var(--text-muted);"><strong>Phone:</strong> <?php echo htmlspecialchars($complaint['TechnicianPhone']); ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    Not assigned yet
                <?php endif; ?>
            </span>
        </div>
        <?php if (!empty($complaint['PhotoPath'])): ?>
        <div class="detail-row">
            <span class="detail-label">Photo</span>
            <span class="detail-value"><a href="../<?php echo htmlspecialchars($complaint['PhotoPath']); ?>" target="_blank" class="btn-link">View uploaded photo</a></span>
        </div>
        <?php endif; ?>
    </div>

    <div style="margin-top:32px;">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:16px;">Feedback</h2>
        <?php if ($complaint['Status'] !== 'Resolved'): ?>
            <div class="alert alert-error">Feedback is available after the complaint is resolved.</div>
        <?php elseif (!empty($feedbacks)): ?>
            <?php foreach ($feedbacks as $fb): ?>
            <div class="feedback-card">
                <div class="feedback-rating"><?php echo str_repeat('&#9733;', (int)$fb['Rating']); ?></div>
                <p><?php echo nl2br(htmlspecialchars($fb['Comment'])); ?></p>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="form-card">
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label>Rating</label>
                    <div class="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>">
                            <label for="star<?php echo $i; ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="comment">Comment</label>
                    <textarea id="comment" name="comment" class="js-capitalize-first" rows="3" placeholder="Write your feedback..." required></textarea>
                </div>
                <button type="submit" name="submit_feedback" class="btn btn-primary">Submit Feedback</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.querySelectorAll('.js-capitalize-first').forEach((field) => {
    field.addEventListener('input', () => {
        field.value = field.value.replace(/^(\s*)(\S)/, (match, spaces, firstLetter) => spaces + firstLetter.toUpperCase());
    });
});
</script>
</body>
</html>
