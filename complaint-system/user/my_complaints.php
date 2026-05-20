<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Student') {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

$userID = $_SESSION['UserID'];

$stmt = mysqli_prepare($conn, "
    SELECT c.ComplaintID, c.Title, c.Status, c.Date_Submitted, c.College, c.RoomNumber, c.TechnicianName, c.TechnicianPhone, cat.CategoryName
    FROM complaint c
    JOIN category cat ON c.CategoryID = cat.CategoryID
    WHERE c.UserID = ?
    ORDER BY c.Date_Submitted DESC
");
mysqli_stmt_bind_param($stmt, "s", $userID);
mysqli_stmt_execute($stmt);
$result     = mysqli_stmt_get_result($stmt);
$complaints = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints — CMS</title>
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
        <a href="dashboard.php"><i class="fa-solid fa-house fa-fw"></i> Dashboard</a>
        <a href="submit_complaint.php"><i class="fa-solid fa-plus fa-fw"></i> Submit Complaint</a>
        <a href="my_complaints.php" class="active"><i class="fa-solid fa-list-ul fa-fw"></i> My Complaints</a>
        <a href="profile.php"><i class="fa-solid fa-circle-user fa-fw"></i> My Profile</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-list-ul"></i> My Complaints</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-circle-user"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>My Complaints</h1>
            <p>Track the status of all your submitted complaints.</p>
        </div>

        <div style="margin-bottom:20px;">
            <a href="submit_complaint.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New Complaint</a>
        </div>

        <?php if (empty($complaints)): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fa-solid fa-inbox" style="font-size:1.4rem;color:var(--peach-400);"></i></div>
                <h3>No complaints yet</h3>
                <p>You haven't submitted any complaints yet.</p>
                <a href="submit_complaint.php" class="btn btn-primary" style="margin-top:16px;"><i class="fa-solid fa-plus"></i> Submit Your First Complaint</a>
            </div>
        <?php else: ?>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>College</th>
                            <th>Room No.</th>
                            <th>Technician</th>
                            <th>Date Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $i => $c): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($c['Title']); ?></td>
                            <td><?php echo htmlspecialchars($c['CategoryName']); ?></td>
                            <td><span class="badge <?php echo $c['College'] === 'SP1' ? 'badge-sp1' : 'badge-sp2'; ?>"><?php echo htmlspecialchars($c['College']); ?></span></td>
                            <td><?php echo htmlspecialchars($c['RoomNumber']); ?></td>
                            <td>
                                <?php if (!empty($c['TechnicianName'])): ?>
                                    <div><strong>Name:</strong> <?php echo htmlspecialchars($c['TechnicianName']); ?></div>
                                    <div style="color:var(--text-muted);font-size:0.8rem;"><strong>Phone:</strong> <?php echo htmlspecialchars($c['TechnicianPhone']); ?></div>
                                <?php else: ?>
                                    <span style="color:var(--text-light);">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y, h:i A', strtotime($c['Date_Submitted'])); ?></td>
                            <td><span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $c['Status'])); ?>"><?php echo htmlspecialchars($c['Status']); ?></span></td>
                            <td><a href="view_complaint.php?id=<?php echo $c['ComplaintID']; ?>" class="btn-link"><i class="fa-solid fa-eye"></i> View</a></td>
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
