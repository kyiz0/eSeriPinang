<?php
session_start();
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

$success = "";
$error   = "";

function is_valid_room_number($college, $roomNumber) {
    if (!preg_match('/^[12][1-5](0[1-9]|[12][0-9]|3[0-8])$/', $roomNumber)) {
        return false;
    }

    return ($college === 'SP1' && $roomNumber[0] === '1') || ($college === 'SP2' && $roomNumber[0] === '2');
}

function uppercase_first_letter($value) {
    return preg_replace_callback('/^(\s*)(\S)/u', function ($matches) {
        return $matches[1] . strtoupper($matches[2]);
    }, $value);
}

// Load categories
$categories = [];
$catResult  = mysqli_query($conn, "SELECT CategoryID, CategoryName FROM category ORDER BY CategoryName");
while ($row = mysqli_fetch_assoc($catResult)) {
    $categories[] = $row;
}

if (isset($_POST['submit'])) {
    $title             = uppercase_first_letter(trim($_POST['title']));
    $desc              = uppercase_first_letter(trim($_POST['description']));
    $categoryID        = (int) $_POST['categoryID'];
    $complaint_college = $_POST['complaint_college'];
    $roomNumber        = trim($_POST['room_number']);
    $userID            = $_SESSION['UserID'];
    $status            = 'Pending';
    $photoPath         = null;

    if (empty($title) || empty($desc) || $categoryID === 0 || empty($complaint_college) || empty($roomNumber)) {
        $error = "Please fill in all fields.";
    } elseif (!in_array($complaint_college, ['SP1', 'SP2']) || !is_valid_room_number($complaint_college, $roomNumber)) {
        $error = "Room number must match the selected college. SP1 rooms start with 1, SP2 rooms start with 2, the second digit must be 1-5, and the last two digits must be 01-38.";
    } else {
        if (!empty($_FILES['problem_photo']['name'])) {
            $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $fileType = mime_content_type($_FILES['problem_photo']['tmp_name']);

            if (!isset($allowedTypes[$fileType])) {
                $error = "Photo must be a JPG, PNG, or WebP image.";
            } elseif ($_FILES['problem_photo']['size'] > 3 * 1024 * 1024) {
                $error = "Photo must be smaller than 3MB.";
            } else {
                $uploadDir = __DIR__ . '/../assets/uploads/complaints/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }

                $fileName = 'complaint_' . $userID . '_' . time() . '.' . $allowedTypes[$fileType];
                $destination = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['problem_photo']['tmp_name'], $destination)) {
                    $photoPath = 'assets/uploads/complaints/' . $fileName;
                } else {
                    $error = "Could not upload the photo. Please try again.";
                }
            }
        }
    }

    if (!$error) {
        $stmt = mysqli_prepare($conn, "INSERT INTO complaint (Title, Description, Status, Date_Submitted, UserID, CategoryID, College, RoomNumber, PhotoPath) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssisss", $title, $desc, $status, $userID, $categoryID, $complaint_college, $roomNumber, $photoPath);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Complaint submitted successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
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
    <title>Submit Complaint — CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="topnav-page">

<nav class="topnav">
    <div class="topnav-brand"><span class="topnav-brand-logo">e-Seri Pinang</span></div>
    <div class="topnav-user">
        <span><?php echo htmlspecialchars($_SESSION['Name']); ?> (<?php echo htmlspecialchars($_SESSION['UserID']); ?>)</span>
        <a href="dashboard.php" class="btn btn-outline btn-sm">← Dashboard</a>
        <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="dashboard-wrapper" style="max-width:620px;">
    <div class="dashboard-header">
        <h1>Submit Complaint</h1>
        <p>Describe your issue and we'll look into it.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" class="auth-form" enctype="multipart/form-data">
            <!-- Read-only info -->
            <div class="form-group">
                <label>User ID</label>
                <input type="text" value="<?php echo htmlspecialchars($_SESSION['UserID']); ?>" disabled style="background:#f3f4f6;color:#6b7280;cursor:not-allowed;">
            </div>
            <div class="form-group">
                <label>Name</label>
                <input type="text" value="<?php echo htmlspecialchars($_SESSION['Name']); ?>" disabled>
            </div>
            <hr class="section-divider">
            <div class="form-group">
                <label for="complaint_college">College</label>
                <select id="complaint_college" name="complaint_college" required>
                    <option value="">-- Select College --</option>
                    <option value="SP1">SP1 — Seri Pinang 1</option>
                    <option value="SP2">SP2 — Seri Pinang 2</option>
                </select>
            </div>
            <div class="form-group">
                <label for="room_number">Room Number</label>
                <input type="text" id="room_number" name="room_number" placeholder="e.g. 2101" maxlength="4" inputmode="numeric" required>
            </div>
            <div class="form-group">
                <label for="title">Complaint Title</label>
                <input type="text" id="title" name="title" class="js-capitalize-first" placeholder="Brief title of your complaint" required>
            </div>
            <div class="form-group">
                <label for="categoryID">Category</label>
                <select id="categoryID" name="categoryID" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['CategoryID']; ?>">
                            <?php echo htmlspecialchars($cat['CategoryName']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="js-capitalize-first" rows="5" placeholder="Describe your complaint in detail..." required></textarea>
            </div>
            <div class="form-group">
                <label for="problem_photo">Photo of Problem (Optional)</label>
                <input type="file" id="problem_photo" name="problem_photo" accept="image/jpeg,image/png,image/webp">
            </div>
            <button type="submit" name="submit" class="btn btn-primary btn-full">Submit Complaint</button>
        </form>
    </div>
</div>

<script>
const collegeInput = document.getElementById('complaint_college');
const roomInput = document.getElementById('room_number');

function updateRoomHint() {
    const college = collegeInput.value;
    roomInput.placeholder = college === 'SP1' ? 'e.g. 1101' : college === 'SP2' ? 'e.g. 2101' : 'e.g. 2101';
    roomInput.pattern = college === 'SP1' ? '1[1-5](0[1-9]|[12][0-9]|3[0-8])' : college === 'SP2' ? '2[1-5](0[1-9]|[12][0-9]|3[0-8])' : '[12][1-5](0[1-9]|[12][0-9]|3[0-8])';
}

collegeInput.addEventListener('change', updateRoomHint);
updateRoomHint();

roomInput.addEventListener('input', () => {
    roomInput.value = roomInput.value.replace(/\D/g, '');
});

document.querySelectorAll('.js-capitalize-first').forEach((field) => {
    field.addEventListener('input', () => {
        field.value = field.value.replace(/^(\s*)(\S)/, (match, spaces, firstLetter) => spaces + firstLetter.toUpperCase());
    });
});
</script>
</body>
</html>
