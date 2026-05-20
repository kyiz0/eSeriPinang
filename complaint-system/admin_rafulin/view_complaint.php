<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Admin Rafulin') {
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

$complaintID = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$success = "";
$error   = "";

function uppercase_first_letter($value) {
    return preg_replace_callback('/^(\s*)(\S)/u', function ($matches) {
        return $matches[1] . strtoupper($matches[2]);
    }, $value);
}

if (isset($_POST['assign_technician'])) {
    $technicianName  = uppercase_first_letter(trim($_POST['technician_name']));
    $technicianPhone = trim($_POST['technician_phone']);
    $status          = $_POST['status'] ?? '';
    $allowed         = ['Pending', 'In Progress', 'Resolved'];

    $statusStmt = mysqli_prepare($conn, "SELECT Status FROM complaint WHERE ComplaintID=?");
    mysqli_stmt_bind_param($statusStmt, "i", $complaintID);
    mysqli_stmt_execute($statusStmt);
    $statusResult = mysqli_stmt_get_result($statusStmt);
    $currentComplaint = mysqli_fetch_assoc($statusResult);
    mysqli_stmt_close($statusStmt);

    $lockStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS Total FROM feedback WHERE ComplaintID=?");
    mysqli_stmt_bind_param($lockStmt, "i", $complaintID);
    mysqli_stmt_execute($lockStmt);
    $lockResult = mysqli_stmt_get_result($lockStmt);
    $hasFeedback = ((int) mysqli_fetch_assoc($lockResult)['Total']) > 0;
    mysqli_stmt_close($lockStmt);

    if (!$currentComplaint) {
        $error = "Complaint not found.";
    } elseif ($currentComplaint['Status'] === 'Resolved') {
        $error = "This complaint is already resolved. Technician assignment and status can no longer be changed.";
    } elseif (empty($technicianName) || empty($technicianPhone)) {
        $error = "Please enter the technician name and phone number.";
    } elseif (!ctype_digit($technicianPhone)) {
        $error = "Technician phone number must contain numbers only.";
    } elseif (!$hasFeedback && !in_array($status, $allowed)) {
        $error = "Invalid status selected.";
    } else {
        if ($hasFeedback) {
            $stmt = mysqli_prepare($conn, "UPDATE complaint SET TechnicianName=?, TechnicianPhone=? WHERE ComplaintID=?");
            mysqli_stmt_bind_param($stmt, "ssi", $technicianName, $technicianPhone, $complaintID);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE complaint SET TechnicianName=?, TechnicianPhone=?, Status=? WHERE ComplaintID=?");
            mysqli_stmt_bind_param($stmt, "sssi", $technicianName, $technicianPhone, $status, $complaintID);
        }
        if (mysqli_stmt_execute($stmt)) {
            $success = "Technician assignment updated successfully.";
        } else {
            $error = "Could not update technician assignment.";
        }
        mysqli_stmt_close($stmt);
    }
}

$stmt = mysqli_prepare($conn, "
    SELECT c.*, u.UserName, cat.CategoryName
    FROM complaint c
    JOIN user u ON c.UserID = u.UserID
    JOIN category cat ON c.CategoryID = cat.CategoryID
    WHERE c.ComplaintID = ?
");
mysqli_stmt_bind_param($stmt, "i", $complaintID);
mysqli_stmt_execute($stmt);
$result    = mysqli_stmt_get_result($stmt);
$complaint = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$complaint) { echo "<p style='padding:40px;'>Complaint not found.</p>"; exit(); }

$fbStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS Total FROM feedback WHERE ComplaintID=?");
mysqli_stmt_bind_param($fbStmt, "i", $complaintID);
mysqli_stmt_execute($fbStmt);
$fbResult = mysqli_stmt_get_result($fbStmt);
$hasStudentFeedback = ((int) mysqli_fetch_assoc($fbResult)['Total']) > 0;
mysqli_stmt_close($fbStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Assignment - Admin Rafulin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="topnav-page admin-theme">

<nav class="topnav">
    <div class="topnav-brand"><span class="topnav-brand-logo">e-Seri Pinang</span> <span class="admin-badge"> Admin Rafulin</span></div>
    <div class="topnav-user">
        <span><?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
        <a href="all_complaints.php" class="btn btn-outline btn-sm">Back to Complaints</a>
        <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="dashboard-wrapper" style="max-width:760px;">
    <div class="dashboard-header">
        <h1>Assign Technician</h1>
        <p>Add the responsible technician and keep the complaint status updated.</p>
    </div>

    <?php if ($error): ?>   <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div> <?php endif; ?>
    <?php if ($success): ?> <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div> <?php endif; ?>

    <div class="detail-card">
        <div class="detail-row">
            <span class="detail-label">Student</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['UserName']); ?> (<?php echo htmlspecialchars($complaint['UserID']); ?>)</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">College / Room</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['College']); ?> <?php echo htmlspecialchars($complaint['RoomNumber']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Title</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['Title']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo htmlspecialchars($complaint['CategoryName']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Date Submitted</span>
            <span class="detail-value"><?php echo date('d M Y, h:i A', strtotime($complaint['Date_Submitted'])); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Description</span>
            <span class="detail-value"><?php echo nl2br(htmlspecialchars($complaint['Description'])); ?></span>
        </div>
        <?php if (!empty($complaint['PhotoPath'])): ?>
        <div class="detail-row">
            <span class="detail-label">Photo</span>
            <span class="detail-value"><a href="../<?php echo htmlspecialchars($complaint['PhotoPath']); ?>" target="_blank" class="btn-link">View uploaded photo</a></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="form-card" style="margin-top:24px;">
        <h2 style="font-size:1.1rem;font-weight:800;margin-bottom:16px;">Technician Details</h2>
        <?php if ($complaint['Status'] === 'Resolved'): ?>
            <div class="alert alert-error">This complaint is resolved. The person in charge and status are now locked.</div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="technician_name">Technician Name</label>
                <input type="text" id="technician_name" name="technician_name" class="js-capitalize-first" required <?php echo $complaint['Status'] === 'Resolved' ? 'disabled' : ''; ?> value="<?php echo htmlspecialchars($complaint['TechnicianName'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="technician_phone">Technician Phone Number</label>
                <input type="text" id="technician_phone" name="technician_phone" inputmode="numeric" pattern="\d+" class="js-numbers-only" required <?php echo $complaint['Status'] === 'Resolved' ? 'disabled' : ''; ?> value="<?php echo htmlspecialchars($complaint['TechnicianPhone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="status">Complaint Status</label>
                <?php if ($hasStudentFeedback): ?>
                    <input type="text" value="<?php echo htmlspecialchars($complaint['Status']); ?> - locked after student feedback" disabled>
                <?php else: ?>
                    <select id="status" name="status" required <?php echo $complaint['Status'] === 'Resolved' ? 'disabled' : ''; ?>>
                        <?php foreach (['Pending','In Progress','Resolved'] as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo $complaint['Status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <?php if ($complaint['Status'] !== 'Resolved'): ?>
                <button type="submit" name="assign_technician" class="btn btn-primary btn-full">Save Assignment</button>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.js-capitalize-first').forEach((field) => {
    field.addEventListener('input', () => {
        field.value = field.value.replace(/^(\s*)(\S)/, (match, spaces, firstLetter) => spaces + firstLetter.toUpperCase());
    });
});

document.querySelectorAll('.js-numbers-only').forEach((field) => {
    field.addEventListener('input', () => {
        field.value = field.value.replace(/\D/g, '');
    });
});
</script>
</body>
</html>
