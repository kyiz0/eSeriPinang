<?php
session_start();
if (!isset($_SESSION['UserID']) || !in_array($_SESSION['Role'], ['Admin', 'Admin Staff'])) {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

$result = mysqli_query($conn, "
    SELECT f.Rating, f.Comment, c.ComplaintID, c.Title, c.Status, c.Date_Submitted,
           u.UserName, cat.CategoryName
    FROM feedback f
    JOIN complaint c ON f.ComplaintID = c.ComplaintID
    JOIN user u ON c.UserID = u.UserID
    JOIN category cat ON c.CategoryID = cat.CategoryID
    WHERE c.Status = 'Resolved'
    ORDER BY c.Date_Submitted DESC
");
$feedbacks = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Feedback - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard-body admin-theme">

<aside class="sidebar">
    <div class="sidebar-logo">
        <span class="sidebar-logo-badge">e-Seri Pinang</span>
        <div class="sidebar-logo-text">Complaint Management<span>System</span></div>
    </div>
    <div class="sidebar-user">
        <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['Name']); ?></div>
        <div class="sidebar-user-id"><i class="fa-solid fa-fingerprint" style="font-size:0.7rem;"></i> <?php echo htmlspecialchars($_SESSION['UserID']); ?></div>
        <span class="sidebar-user-role"><i class="fa-solid fa-shield-halved"></i> Admin Staff</span>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-nav-label">Navigation</div>
        <a href="dashboard.php"><i class="fa-solid fa-house fa-fw"></i> Dashboard</a>
        <a href="all_complaints.php"><i class="fa-solid fa-clipboard-list fa-fw"></i> All Complaints</a>
        <a href="feedback.php" class="active"><i class="fa-solid fa-comments fa-fw"></i> Feedback</a>
        <a href="manage_users.php"><i class="fa-solid fa-users fa-fw"></i> Manage Users</a>
        <a href="reports.php"><i class="fa-solid fa-chart-bar fa-fw"></i> Reports</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-comments"></i> Student Feedback</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-shield-halved"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Student Feedback</h1>
            <p>Feedback is shown only for complaints marked as resolved.</p>
        </div>

        <?php if (empty($feedbacks)): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fa-solid fa-comments" style="font-size:1.4rem;color:var(--peach-400);"></i></div>
                <h3>No feedback yet</h3>
                <p>Resolved complaints with student feedback will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Complaint</th>
                            <th>Student</th>
                            <th>Category</th>
                            <th>Rating</th>
                            <th>Feedback</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feedbacks as $i => $fb): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($fb['Title']); ?></td>
                            <td><?php echo htmlspecialchars($fb['UserName']); ?></td>
                            <td><?php echo htmlspecialchars($fb['CategoryName']); ?></td>
                            <td><?php echo str_repeat('&#9733;', (int)$fb['Rating']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($fb['Comment'])); ?></td>
                            <td><a href="view_complaint.php?id=<?php echo $fb['ComplaintID']; ?>" class="btn-link"><i class="fa-solid fa-eye"></i> View</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
