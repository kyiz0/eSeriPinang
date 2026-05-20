<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Student') {
    header("Location: ../login.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="dashboard-body">

<aside class="sidebar">
    <div class="sidebar-logo">
        <span class="sidebar-logo-badge">e-Seri Pinang</span>
        <div class="sidebar-logo-text">Complaint Management<span>System</span></div>
    </div>
    <div class="sidebar-user">
        <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['Name']); ?></div>
        <div class="sidebar-user-id"><i class="fa-solid fa-fingerprint" style="font-size:0.7rem;"></i> <?php echo htmlspecialchars($_SESSION['UserID']); ?></div>
        <span class="sidebar-user-role"><i class="fa-solid fa-graduation-cap"></i> Student</span>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-nav-label">Navigation</div>
        <a href="dashboard.php" class="active"><i class="fa-solid fa-house fa-fw"></i> Dashboard</a>
        <a href="submit_complaint.php"><i class="fa-solid fa-plus fa-fw"></i> Submit Complaint</a>
        <a href="my_complaints.php"><i class="fa-solid fa-list-ul fa-fw"></i> My Complaints</a>
        <a href="profile.php"><i class="fa-solid fa-circle-user fa-fw"></i> My Profile</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-house"></i> Dashboard</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-circle-user"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['Name']); ?></h1>
            <p>Select an option below to get started.</p>
        </div>

        <div class="card-grid">
            <a href="submit_complaint.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-file-pen"></i></div>
                <div class="dash-card-body">
                    <h3>Submit Complaint</h3>
                    <p>File a new complaint for review</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
            <a href="my_complaints.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-folder-open"></i></div>
                <div class="dash-card-body">
                    <h3>My Complaints</h3>
                    <p>Track the status of your complaints</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
            <a href="profile.php" class="dash-card">
                <div class="dash-card-icon"><i class="fa-solid fa-circle-user"></i></div>
                <div class="dash-card-body">
                    <h3>My Profile</h3>
                    <p>View and update your information</p>
                </div>
                <span class="dash-card-arrow"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
        </div>
    </div>
</div>

</body>
</html>
