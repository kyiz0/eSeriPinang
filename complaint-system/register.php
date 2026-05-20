<?php
include 'config/db.php';

$success = "";
$error   = "";

function uppercase_first_letter($value) {
    return preg_replace_callback('/^(\s*)(\S)/u', function ($matches) {
        return $matches[1] . strtoupper($matches[2]);
    }, $value);
}

if (isset($_POST['register'])) {
    $userID   = trim($_POST['userID']);
    $userName = uppercase_first_letter(trim($_POST['userName']));
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];

    // Validate role
    if (!in_array($role, ['Student', 'Admin'])) {
        $error = "Invalid role selected.";

    // Validate ID format based on role
    } elseif ($role === 'Student' && (!ctype_digit($userID) || strlen($userID) !== 10)) {
        $error = "Student ID must be exactly 10 digits (e.g. 2024695208).";

    } elseif ($role === 'Admin' && (!ctype_digit($userID) || strlen($userID) !== 6 || !in_array($userID[0], ['1', '2']))) {
        $error = "Admin ID must be exactly 6 digits and start with 1 for Admin Rafulin or 2 for Admin Staff.";

    // Validate year prefix (first 4 digits must be a plausible year)
    } elseif ($role === 'Student' && ((int)substr($userID, 0, 4) < 1990 || (int)substr($userID, 0, 4) > (int)date('Y'))) {
        $error = "The first 4 digits must be a valid year (e.g. " . date('Y') . ").";

    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";

    } elseif (empty($userName) || empty($email)) {
        $error = "All fields are required.";

    } else {
        // Check if UserID already exists
        $idCheck = mysqli_prepare($conn, "SELECT UserID FROM user WHERE UserID = ?");
        mysqli_stmt_bind_param($idCheck, "s", $userID);
        mysqli_stmt_execute($idCheck);
        mysqli_stmt_store_result($idCheck);

        if (mysqli_stmt_num_rows($idCheck) > 0) {
            $error = "This ID is already registered.";
            mysqli_stmt_close($idCheck);

        } else {
            mysqli_stmt_close($idCheck);

            // Check if email already exists
            $emailCheck = mysqli_prepare($conn, "SELECT UserID FROM user WHERE Email = ?");
            mysqli_stmt_bind_param($emailCheck, "s", $email);
            mysqli_stmt_execute($emailCheck);
            mysqli_stmt_store_result($emailCheck);

            if (mysqli_stmt_num_rows($emailCheck) > 0) {
                $error = "An account with that email already exists.";
                mysqli_stmt_close($emailCheck);

            } else {
                mysqli_stmt_close($emailCheck);

                $dbRole = $role;
                if ($role === 'Admin') {
                    $dbRole = $userID[0] === '1' ? 'Admin Rafulin' : 'Admin Staff';
                }

                $stmt = mysqli_prepare($conn, "INSERT INTO user (UserID, UserName, Email, Password, Role) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssss", $userID, $userName, $email, $password, $dbRole);

                if (mysqli_stmt_execute($stmt)) {
                    $success = "Registration successful! Your ID is <strong>$userID</strong>. <a href='login.php'>Login here</a>.";
                } else {
                    $error = "Something went wrong: " . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — CMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <span class="auth-logo">e-Seri Pinang</span>
            <h2>Create Account</h2>
            <p>Fill in the details below to register</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form" id="registerForm">
            <div class="form-group">
                <label>Register As</label>
                <div class="role-selector">
                    <label class="role-option">
                        <input type="radio" name="role" value="Student" id="roleStudent" required onchange="updateIdField()">
                        <div class="role-card">
                            <span class="role-label">Student</span>
                        </div>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role" value="Admin" id="roleAdmin" onchange="updateIdField()">
                        <div class="role-card">
                            <span class="role-label">Admin</span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="userID" id="idLabel">Student ID</label>
                <input type="text" id="userID" name="userID"
                       placeholder="Enter your Student ID"
                       maxlength="10"
                       inputmode="numeric"
                       pattern="\d{10}"
                       required
                       value="<?php echo htmlspecialchars($_POST['userID'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="userName">Full Name</label>
                <input type="text" id="userName" name="userName"
                       placeholder="Full name"
                       class="js-capitalize-first"
                       required
                       value="<?php echo htmlspecialchars($_POST['userName'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       placeholder="your@email.com"
                       required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required>
            </div>

            <button type="submit" name="register" class="btn btn-primary btn-full">Create Account</button>
        </form>

        <p class="auth-footer">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<script>
function updateIdField() {
    const isAdmin = document.getElementById('roleAdmin').checked;
    const label   = document.getElementById('idLabel');
    const input   = document.getElementById('userID');

    if (isAdmin) {
        label.textContent = 'Admin ID';
        input.placeholder = 'Enter your Admin ID';
        input.maxLength   = 6;
        input.pattern     = '[12]\\d{5}';
    } else {
        label.textContent = 'Student ID';
        input.placeholder = 'Enter your Student ID';
        input.maxLength   = 10;
        input.pattern     = '\\d{10}';
    }
    input.value = '';
}

document.querySelectorAll('.js-capitalize-first').forEach((field) => {
    field.addEventListener('input', () => {
        field.value = field.value.replace(/^(\s*)(\S)/, (match, spaces, firstLetter) => spaces + firstLetter.toUpperCase());
    });
});
</script>
</body>
</html>
