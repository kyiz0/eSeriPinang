<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Student') {
    header("Location: ../login.php"); exit();
}
include '../config/db.php';

$userID = $_SESSION['UserID'];
$success = ""; $error = "";

$stmt = mysqli_prepare($conn, "SELECT UserName, Email FROM user WHERE UserID = ?");
mysqli_stmt_bind_param($stmt, "s", $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (isset($_POST['update'])) {
    $email    = trim($_POST['email']);
    $newPass  = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($email)) {
        $error = "Email cannot be empty.";
    } elseif (!empty($newPass) && $newPass !== $confirm) {
        $error = "New passwords do not match.";
    } else {
        if (!empty($newPass)) {
            $upd = mysqli_prepare($conn, "UPDATE user SET Email=?, Password=? WHERE UserID=?");
            mysqli_stmt_bind_param($upd, "sss", $email, $newPass, $userID);
        } else {
            $upd = mysqli_prepare($conn, "UPDATE user SET Email=? WHERE UserID=?");
            mysqli_stmt_bind_param($upd, "ss", $email, $userID);
        }
        if (mysqli_stmt_execute($upd)) {
            $user['Email']    = $email;
            $success = "Profile updated successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }
        mysqli_stmt_close($upd);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — CMS</title>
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
        <a href="my_complaints.php"><i class="fa-solid fa-list-ul fa-fw"></i> My Complaints</a>
        <a href="profile.php" class="active"><i class="fa-solid fa-circle-user fa-fw"></i> My Profile</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-title"><i class="fa-solid fa-circle-user"></i> My Profile</div>
        <div class="topbar-right">
            <span><i class="fa-solid fa-circle-user"></i> <?php echo htmlspecialchars($_SESSION['Name']); ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <div class="dashboard-wrapper" style="max-width:640px;">
        <div class="dashboard-header">
            <h1>My Profile</h1>
        </div>

        <?php if ($error): ?>   <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div> <?php endif; ?>
        <?php if ($success): ?> <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?></div> <?php endif; ?>

        <div class="form-card">
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label><i class="fa-solid fa-id-card"></i> User ID</label>
                    <input type="text" value="<?php echo htmlspecialchars($_SESSION['UserID']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="userName"><i class="fa-solid fa-user"></i> Full Name</label>
                    <input type="text" id="userName" value="<?php echo htmlspecialchars($user['UserName']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['Email']); ?>" required>
                </div>
                <hr class="section-divider">
                <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:14px;"><i class="fa-solid fa-circle-info"></i> Leave password fields blank to keep your current password.</p>
                <div class="form-group">
                    <label for="new_password"><i class="fa-solid fa-lock"></i> New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                </div>
                <div class="form-group">
                    <label for="confirm_password"><i class="fa-solid fa-lock"></i> Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password">
                </div>
                <button type="submit" name="update" class="btn btn-primary btn-full"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
