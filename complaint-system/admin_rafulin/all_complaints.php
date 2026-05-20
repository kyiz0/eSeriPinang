<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Admin Rafulin') {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

if (isset($_POST['update_status'])) {
    $complaintID = (int) $_POST['complaintID'];
    $status      = $_POST['status'];
    $allowed     = ['Pending', 'In Progress', 'Resolved'];
    if (in_array($status, $allowed)) {
        $lockStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS Total FROM feedback WHERE ComplaintID=?");
        mysqli_stmt_bind_param($lockStmt, "i", $complaintID);
        mysqli_stmt_execute($lockStmt);
        $lockResult = mysqli_stmt_get_result($lockStmt);
        $hasFeedback = ((int) mysqli_fetch_assoc($lockResult)['Total']) > 0;
        mysqli_stmt_close($lockStmt);

        if (!$hasFeedback) {
            $stmt = mysqli_prepare($conn, "UPDATE complaint SET Status=? WHERE ComplaintID=?");
            mysqli_stmt_bind_param($stmt, "si", $status, $complaintID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: all_complaints.php");
    exit();
}

$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$allowed       = ['Pending', 'In Progress', 'Resolved'];
$whereParts    = [];
$params        = [];
$types         = '';

if ($filterStatus && !in_array($filterStatus, $allowed)) {
    $filterStatus = '';
}

if ($filterStatus) {
    $whereParts[] = 'c.Status = ?';
    $params[] = $filterStatus;
    $types .= 's';
}

if ($search !== '') {
    $whereParts[] = "(
        c.ComplaintID LIKE ? OR
        c.Title LIKE ? OR
        c.Description LIKE ? OR
        c.Status LIKE ? OR
        c.College LIKE ? OR
        c.RoomNumber LIKE ? OR
        c.TechnicianName LIKE ? OR
        c.TechnicianPhone LIKE ? OR
        u.UserID LIKE ? OR
        u.UserName LIKE ? OR
        cat.CategoryName LIKE ?
    )";
    $searchTerm = '%' . $search . '%';
    for ($i = 0; $i < 11; $i++) {
        $params[] = $searchTerm;
        $types .= 's';
    }
}

$whereSql = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';
$stmt = mysqli_prepare($conn, "
    SELECT c.ComplaintID, c.Title, c.Status, c.Date_Submitted, c.College, c.RoomNumber, c.TechnicianName, c.TechnicianPhone,
           u.UserName, cat.CategoryName,
           (SELECT COUNT(*) FROM feedback f WHERE f.ComplaintID = c.ComplaintID) AS FeedbackCount
    FROM complaint c
    JOIN user u ON c.UserID = u.UserID
    JOIN category cat ON c.CategoryID = cat.CategoryID
    $whereSql
    ORDER BY c.Date_Submitted DESC
");

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$complaints = mysqli_fetch_all($result, MYSQLI_ASSOC);

function complaintFilterUrl($status, $search) {
    $query = [];
    if ($status !== '') {
        $query['status'] = $status;
    }
    if ($search !== '') {
        $query['search'] = $search;
    }
    return 'all_complaints.php' . ($query ? '?' . http_build_query($query) : '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Technician - Admin Rafulin</title>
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
        <span class="sidebar-user-role"><i class="fa-solid fa-screwdriver-wrench"></i> Admin Rafulin</span>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-nav-label">Navigation</div>
        <a href="dashboard.php"><i class="fa-solid fa-house fa-fw"></i> Dashboard</a>
        <a href="all_complaints.php" class="active"><i class="fa-solid fa-clipboard-list fa-fw"></i> Assign Technician</a>
        <a href="feedback.php"><i class="fa-solid fa-comments fa-fw"></i> Feedback</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-user-gear"></i> Assign Technician</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-shield-halved"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Assign Technician</h1>
        </div>

        <div class="filter-bar">
            <a href="<?php echo complaintFilterUrl('', $search); ?>" class="filter-btn <?php echo !$filterStatus ? 'active' : ''; ?>"><i class="fa-solid fa-border-all"></i> All</a>
            <a href="<?php echo complaintFilterUrl('Pending', $search); ?>" class="filter-btn <?php echo $filterStatus === 'Pending' ? 'active' : ''; ?>"><i class="fa-solid fa-clock"></i> Pending</a>
            <a href="<?php echo complaintFilterUrl('In Progress', $search); ?>" class="filter-btn <?php echo $filterStatus === 'In Progress' ? 'active' : ''; ?>"><i class="fa-solid fa-spinner"></i> In Progress</a>
            <a href="<?php echo complaintFilterUrl('Resolved', $search); ?>" class="filter-btn <?php echo $filterStatus === 'Resolved' ? 'active' : ''; ?>"><i class="fa-solid fa-circle-check"></i> Resolved</a>
        </div>

        <form method="GET" class="search-bar">
            <?php if ($filterStatus): ?>
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>">
            <?php endif; ?>
            <div class="search-input-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title, description, student, room, category, status or technician">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-search"></i> Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?php echo complaintFilterUrl($filterStatus, ''); ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-xmark"></i> Clear</a>
            <?php endif; ?>
        </form>

        <?php if (empty($complaints)): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fa-solid fa-inbox" style="font-size:1.4rem;color:var(--peach-400);"></i></div>
                <h3>No complaints found</h3>
                <p>There are no complaints matching this filter or search.</p>
            </div>
        <?php else: ?>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Student</th>
                            <th>Room</th>
                            <th>Category</th>
                            <th>Technician</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $i => $c): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($c['Title']); ?></td>
                            <td><?php echo htmlspecialchars($c['UserName']); ?></td>
                            <td><?php echo htmlspecialchars($c['College']); ?> <?php echo htmlspecialchars($c['RoomNumber']); ?></td>
                            <td><?php echo htmlspecialchars($c['CategoryName']); ?></td>
                            <td>
                                <?php if (!empty($c['TechnicianName'])): ?>
                                    <strong><?php echo htmlspecialchars($c['TechnicianName']); ?></strong><br>
                                    <span style="color:var(--text-muted);font-size:0.8rem;"><?php echo htmlspecialchars($c['TechnicianPhone']); ?></span>
                                <?php else: ?>
                                    <span style="color:var(--text-light);">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $c['Status'])); ?>"><?php echo htmlspecialchars($c['Status']); ?></span></td>
                            <td style="display:flex;gap:8px;align-items:center;">
                                <?php if ($c['Status'] === 'Resolved'): ?>
                                    <span style="color:var(--text-muted);font-size:0.8rem;">Assignment locked</span>
                                    <?php if ((int)$c['FeedbackCount'] > 0): ?>
                                        <span style="color:var(--text-muted);font-size:0.8rem;">Feedback submitted</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="view_complaint.php?id=<?php echo $c['ComplaintID']; ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-gear"></i> Assign</a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="complaintID" value="<?php echo $c['ComplaintID']; ?>">
                                        <select name="status" onchange="this.form.submit()" class="inline-select">
                                            <?php foreach (['Pending','In Progress','Resolved'] as $s): ?>
                                                <option value="<?php echo $s; ?>" <?php echo $c['Status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                <?php endif; ?>
                            </td>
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
