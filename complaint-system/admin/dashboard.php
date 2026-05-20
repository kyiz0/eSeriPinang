<?php
session_start();
if (!isset($_SESSION['UserID']) || !in_array($_SESSION['Role'], ['Admin', 'Admin Staff'])) {
    header("Location: ../login.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — CMS</title>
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
        <a href="dashboard.php" class="active"><i class="fa-solid fa-house fa-fw"></i> Dashboard</a>
        <a href="all_complaints.php"><i class="fa-solid fa-clipboard-list fa-fw"></i> All Complaints</a>
        <a href="feedback.php"><i class="fa-solid fa-comments fa-fw"></i> Feedback</a>
        <a href="manage_users.php"><i class="fa-solid fa-users fa-fw"></i> Manage Users</a>
        <a href="reports.php"><i class="fa-solid fa-chart-bar fa-fw"></i> Reports</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-house"></i> Admin Dashboard</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-shield-halved"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Admin Panel</h1>
            <p>Monitor complaints, users, and reports from here.</p>
        </div>

        <div class="card-grid">
            <a href="all_complaints.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                <div class="dash-card-body">
                    <h3>All Complaints</h3>
                    <p>View and manage all submitted complaints</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
            <a href="manage_users.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-users"></i></div>
                <div class="dash-card-body">
                    <h3>Manage Users</h3>
                    <p>View and manage registered users</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
            <a href="feedback.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-comments"></i></div>
                <div class="dash-card-body">
                    <h3>Student Feedback</h3>
                    <p>View feedback from resolved complaints</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
            <a href="reports.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-chart-bar"></i></div>
                <div class="dash-card-body">
                    <h3>Reports</h3>
                    <p>View complaint statistics and reports</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
        </div>
    </div>
</div>

</body>
</html>
