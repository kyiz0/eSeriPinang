<?php
session_start();
if (!isset($_SESSION['UserID']) || !in_array($_SESSION['Role'], ['Admin', 'Admin Staff'])) {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

$success = ""; $error = "";

if (isset($_POST['delete_user'])) {
    $targetID = trim($_POST['userID']);
    if ($targetID === $_SESSION['UserID']) {
        $error = "You cannot delete your own account.";
    } else {
        $roleStmt = mysqli_prepare($conn, "SELECT Role FROM user WHERE UserID = ?");
        mysqli_stmt_bind_param($roleStmt, "s", $targetID);
        mysqli_stmt_execute($roleStmt);
        $roleResult = mysqli_stmt_get_result($roleStmt);
        $targetUser = mysqli_fetch_assoc($roleResult);
        mysqli_stmt_close($roleStmt);

        if (!$targetUser) {
            $error = "User not found.";
        } elseif ($_SESSION['Role'] !== 'Admin Staff' || !in_array($targetUser['Role'], ['Student', 'Admin Rafulin'])) {
            $error = "You are only allowed to delete students and Admin Rafulin accounts.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM user WHERE UserID = ?");
            mysqli_stmt_bind_param($stmt, "s", $targetID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success = "User deleted successfully.";
        }
    }
}

$result = mysqli_query($conn, "SELECT UserID, UserName, Email, Role FROM user ORDER BY Role, UserName");
$users  = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Admin</title>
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
        <a href="manage_users.php" class="active"><i class="fa-solid fa-users fa-fw"></i> Manage Users</a>
        <a href="reports.php"><i class="fa-solid fa-chart-bar fa-fw"></i> Reports</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-users"></i> Manage Users</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-shield-halved"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Manage Users</h1>
            <p>View and remove registered users.</p>
        </div>

        <?php if ($error): ?>   <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div> <?php endif; ?>
        <?php if ($success): ?> <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?></div> <?php endif; ?>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['UserID']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['UserName']); ?></td>
                        <td><?php echo htmlspecialchars($u['Email']); ?></td>
                        <td>
                            <span class="badge <?php echo in_array($u['Role'], ['Admin', 'Admin Staff', 'Admin Rafulin']) ? 'badge-admin' : 'badge-student'; ?>">
                                <?php echo htmlspecialchars($u['Role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['UserID'] === $_SESSION['UserID']): ?>
                                <span style="color:var(--text-light);font-size:0.82rem;"><i class="fa-solid fa-user"></i> You</span>
                            <?php elseif ($_SESSION['Role'] === 'Admin Staff' && in_array($u['Role'], ['Student', 'Admin Rafulin'])): ?>
                            <form method="POST" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                <input type="hidden" name="userID" value="<?php echo $u['UserID']; ?>">
                                <button type="submit" name="delete_user" class="btn-danger"><i class="fa-solid fa-trash"></i> Delete</button>
                            </form>
                            <?php else: ?>
                                <span style="color:var(--text-light);font-size:0.82rem;">Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
