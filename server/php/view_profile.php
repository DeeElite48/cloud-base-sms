<?php
require_once 'auth_check.php';
// auth_check.php ensures the user is logged in.

global $con;

$user_type = $_SESSION['user_type'];
$user_id = $_SESSION['user_id'];
$profile_data = [];
$errors = [];

// Determine which profile to load
if ($user_type === 'Teacher') {
    $sql = "SELECT t.*, u.username 
            FROM teachers t 
            JOIN users u ON t.user_id = u.user_id 
            WHERE t.user_id = ?";
} elseif ($user_type === 'Student') {
    $sql = "SELECT s.*, u.username, c.class_name 
            FROM students s 
            JOIN users u ON s.user_id = u.user_id 
            JOIN classes c ON s.class_id = c.class_id
            WHERE s.user_id = ?";
} else {
    // Admin profile (Only displays data from 'users' table, fetched below)
    $sql = "SELECT user_id, username, user_type FROM users WHERE user_id = ?";
}

// Fetch Profile Data
if (isset($sql)) {
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $profile_data = mysqli_fetch_assoc($result);
        } else {
            $errors[] = "Profile data not found for your account type.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $errors[] = "Database error preparing statement.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($user_type); ?> Profile</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .profile-container { width: 600px; margin: 30px auto; padding: 30px; border: 1px solid #ccc; border-radius: 8px; background-color: #fff; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
        .profile-header { display: flex; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #eee; }
        .profile-image { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid #007bff; margin-right: 20px; }
        .profile-details div { margin-bottom: 10px; padding: 5px 0; border-bottom: 1px dotted #ddd; }
        .profile-details span { font-weight: bold; display: inline-block; width: 150px; color: #555; }
        .back-link { display: block; margin-bottom: 20px; }
        .profile-details p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class="profile-container">
        <?php 
        // Determine back link based on user type
        $dashboard = '';
        if ($user_type === 'Admin') $dashboard = 'admin_dashboard.php';
        if ($user_type === 'Teacher') $dashboard = 'teacher_dashboard.php';
        if ($user_type === 'Student') $dashboard = 'student_dashboard.php';
        ?>
        <a href="<?php echo htmlspecialchars($dashboard); ?>" class="back-link">← Back to Dashboard</a>
        
        <h1><?php echo htmlspecialchars($user_type); ?> Profile</h1>

        <?php if (!empty($errors)): ?>
            <div style="color: red; border: 1px solid red; padding: 10px; margin-bottom: 15px;">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <?php 
            $image_path = $profile_data['image_path'] ?? null;
            $default_img = ($user_type === 'Teacher' ? '../../uploads/images/default_teacher.png' : '../../uploads/images/default_student.png');
            $img_src = $image_path ? '../../' . $image_path : $default_img;
            
            // Create a default image placeholder file in your uploads/images folder for a better look
            ?>
            
            <?php if ($user_type !== 'Admin'): ?>
                <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Profile Picture" class="profile-image">
            <?php endif; ?>
            
            <div>
                <h2><?php echo htmlspecialchars($profile_data['first_name'] ?? 'Admin') . ' ' . htmlspecialchars($profile_data['last_name'] ?? ''); ?></h2>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($profile_data['username'] ?? $_SESSION['username']); ?></p>
                <p><strong>User Type:</strong> <?php echo htmlspecialchars($user_type); ?></p>
            </div>
        </div>

        <div class="profile-details">
            <?php if ($user_type === 'Teacher'): ?>
                <h3>Teacher Information</h3>
                <div><span>Email:</span> <?php echo htmlspecialchars($profile_data['email'] ?? 'N/A'); ?></div>
                <div><span>Phone:</span> <?php echo htmlspecialchars($profile_data['phone'] ?? 'N/A'); ?></div>
                <?php elseif ($user_type === 'Student'): ?>
                <h3>Student Information</h3>
                <div><span>Class:</span> **<?php echo htmlspecialchars($profile_data['class_name'] ?? 'N/A'); ?>**</div>
                <div><span>Gender:</span> <?php echo htmlspecialchars($profile_data['gender'] ?? 'N/A'); ?></div>
                <div><span>Date of Birth:</span> <?php echo htmlspecialchars($profile_data['date_of_birth'] ?? 'N/A'); ?></div>
                <?php elseif ($user_type === 'Admin'): ?>
                 <h3>Administrative Account</h3>
                 <p>As an **Admin**, your profile details are managed through the system's user records. You have full access to all CRUD operations.</p>
            <?php endif; ?>
        </div>
        
        <?php 
        // Provide link to change password
        if ($user_type !== 'Admin'): // Admin can only change via user_id, typically
        ?>
            <a href="change_password.php" class="btn-primary" style="margin-top: 20px;">Change Password</a>
        <?php endif; ?>
    </div>
</body>
</html>