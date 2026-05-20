<?php
session_start();
include 'config/db.php';

$error = "";

if (isset($_POST['login'])) {
    $userID   = trim($_POST['userID']);
    $password = $_POST['password'];

    if (!ctype_digit($userID) || !in_array(strlen($userID), [6, 8, 10])) {
        $error = "Please enter a valid User ID.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT UserID, UserName, Password, Role FROM user WHERE UserID = ?");
        mysqli_stmt_bind_param($stmt, "s", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row    = mysqli_fetch_assoc($result);

        if ($row && $password === $row['Password']) {
            $_SESSION['UserID'] = $row['UserID'];
            $_SESSION['Name']   = $row['UserName'];
            $_SESSION['Role']   = $row['Role'];
            if ($row['Role'] === 'Admin Rafulin') {
                header("Location: admin_rafulin/dashboard.php");
            } elseif ($row['Role'] === 'Admin Staff' || $row['Role'] === 'Admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: user/dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid ID or password.";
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
    <title>Login — CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <span class="auth-logo">e-Seri Pinang</span>
            <h2>Sign In</h2>
            <p>Enter your User ID and password to continue</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="userID"><i class="fa-solid fa-id-card"></i> User ID</label>
                <input type="text" id="userID" name="userID" placeholder="Enter your User ID" maxlength="10" inputmode="numeric" required value="<?php echo htmlspecialchars($_POST['userID'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-full"><i class="fa-solid fa-right-to-bracket"></i> Sign In</button>
        </form>

        <p class="auth-footer">Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</div>
</body>
</html>
