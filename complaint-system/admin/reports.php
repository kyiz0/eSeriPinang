<?php
session_start();
if (!isset($_SESSION['UserID']) || !in_array($_SESSION['Role'], ['Admin', 'Admin Staff'])) {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

$total      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaint"))[0];
$pending    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaint WHERE Status='Pending'"))[0];
$inprog     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaint WHERE Status='In Progress'"))[0];
$resolved   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM complaint WHERE Status='Resolved'"))[0];
$totalUsers = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user WHERE Role='Student'"))[0];
$totalFeedback = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM feedback"))[0];

$catResult  = mysqli_query($conn, "SELECT cat.CategoryName, COUNT(c.ComplaintID) as Total FROM category cat LEFT JOIN complaint c ON cat.CategoryID = c.CategoryID GROUP BY cat.CategoryID ORDER BY Total DESC");
$categories = mysqli_fetch_all($catResult, MYSQLI_ASSOC);

$collegeResult = mysqli_query($conn, "SELECT College, COUNT(*) as Total FROM complaint WHERE College != '' GROUP BY College ORDER BY Total DESC");
$colleges = mysqli_fetch_all($collegeResult, MYSQLI_ASSOC);

$recentResult = mysqli_query($conn, "SELECT c.Title, c.Status, c.Date_Submitted, c.College, c.RoomNumber, u.UserName FROM complaint c JOIN user u ON c.UserID = u.UserID ORDER BY c.Date_Submitted DESC LIMIT 5");
$recent = mysqli_fetch_all($recentResult, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Admin</title>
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
        <a href="feedback.php"><i class="fa-solid fa-comments fa-fw"></i> Feedback</a>
        <a href="manage_users.php"><i class="fa-solid fa-users fa-fw"></i> Manage Users</a>
        <a href="reports.php" class="active"><i class="fa-solid fa-chart-bar fa-fw"></i> Reports</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-chart-bar"></i> Reports</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-shield-halved"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Reports</h1>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                <div class="stat-value"><?php echo $total; ?></div>
                <div class="stat-label">Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                <div class="stat-value" style="color:#92400e;"><?php echo $pending; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-spinner"></i></div>
                <div class="stat-value" style="color:#1e40af;"><?php echo $inprog; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div class="stat-value" style="color:#065f46;"><?php echo $resolved; ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                <div class="stat-value"><?php echo $totalUsers; ?></div>
                <div class="stat-label">Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-comments"></i></div>
                <div class="stat-value"><?php echo $totalFeedback; ?></div>
                <div class="stat-label">Total Feedback</div>
            </div>
        </div>

        <div class="two-col">
            <div>
                <p class="section-title"><i class="fa-solid fa-tag"></i> Complaints by Category</p>
                <div class="table-card">
                    <table class="data-table">
                        <thead><tr><th>Category</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cat['CategoryName']); ?></td>
                                <td><strong><?php echo $cat['Total']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div>
                <p class="section-title"><i class="fa-solid fa-building"></i> Complaints by College</p>
                <div class="table-card">
                    <table class="data-table">
                        <thead><tr><th>College</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($colleges as $col): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($col['College'] ?: 'Not set'); ?></td>
                                <td><strong><?php echo $col['Total']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="margin-top:24px;">
            <p class="section-title"><i class="fa-solid fa-clock-rotate-left"></i> Recent Complaints</p>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr><th>Title</th><th>Student</th><th>College</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['Title']); ?></td>
                            <td><?php echo htmlspecialchars($r['UserName']); ?></td>
                            <td><?php echo htmlspecialchars($r['College']); ?></td>
                            <td><span class="badge badge-<?php echo strtolower(str_replace(' ','-',$r['Status'])); ?>"><?php echo $r['Status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>
