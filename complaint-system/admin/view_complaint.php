<?php
session_start();
if (!isset($_SESSION['UserID']) || !in_array($_SESSION['Role'], ['Admin', 'Admin Staff'])) {
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

$complaintID = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$success = "";
$error   = "";

// Fetch complaint with college
$stmt = mysqli_prepare($conn, "
    SELECT c.*, u.UserName, c.College, cat.CategoryName
    FROM complaint c
    JOIN user u ON c.UserID = u.UserID
    JOIN category cat ON c.CategoryID = cat.CategoryID
    WHERE c.ComplaintID = ?
");
mysqli_stmt_bind_param($stmt, "i", $complaintID);
mysqli_stmt_execute($stmt);
$result    = mysqli_stmt_get_result($stmt);
$complaint = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$complaint) { echo "<p style='padding:40px;'>Complaint not found.</p>"; exit(); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint — Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="topnav-page admin-theme">

<nav class="topnav">
    <div class="topnav-brand"><span class="topnav-brand-logo">e-Seri Pinang</span> <span class="admin-badge"> Admin Staff</span></div>
    <div class="topnav-user">
        <span><?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
        <a href="all_complaints.php" class="btn btn-outline btn-sm">← All Complaints</a>
        <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="dashboard-wrapper" style="max-width:700px;">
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
            <span class="detail-label">Student Name</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['UserName']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Complaint College</span>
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
                    <?php echo htmlspecialchars($complaint['TechnicianName']); ?>
                    <?php if (!empty($complaint['TechnicianPhone'])): ?>
                        <br><span style="color:var(--text-muted);"><?php echo htmlspecialchars($complaint['TechnicianPhone']); ?></span>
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
        <div class="detail-row">
            <span class="detail-label">Status</span>
            <span class="detail-value">
                <span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $complaint['Status'])); ?>">
                    <?php echo htmlspecialchars($complaint['Status']); ?>
                </span>
            </span>
        </div>
    </div>

    </div>
</div>

</body>
</html>
