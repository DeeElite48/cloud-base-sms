<?php
require_once 'auth_check.php';
// auth_check.php handles session start and ensures user is logged in.

global $con;

$message = "";
$errors = [];
$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Basic Validation
    if (empty($current_password)) {
        $errors[] = "Please enter your current password.";
    }
    if (empty($new_password)) {
        $errors[] = "Please enter a new password.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must have at least 6 characters.";
    }
    if ($new_password !== $confirm_password) {
        $errors[] = "New password and confirmation password do not match.";
    }

    // 2. Database Verification of Current Password
    if (empty($errors)) {
        $sql = "SELECT password FROM users WHERE user_id = ?";
        if ($stmt = mysqli_prepare($con, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $hashed_password);
            
            if (mysqli_stmt_fetch($stmt)) {
                // Verify the current password hash
                if (password_verify($current_password, $hashed_password)) {
                    // Password is correct, proceed to update
                    
                    // 3. Hash and Update Password
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";
                    
                    if ($update_stmt = mysqli_prepare($con, $update_sql)) {
                        mysqli_stmt_bind_param($update_stmt, "si", $new_hashed_password, $user_id);
                        if (mysqli_stmt_execute($update_stmt)) {
                            $message = "Your password has been changed successfully. You will be logged out now.";
                            
                            // Log the user out after a successful password change
                            // Wait a moment for the user to read the success message
                            echo '<meta http-equiv="refresh" content="3;url=auth_check.php?action=logout">'; 
                            
                        } else {
                            $errors[] = "Error changing password. Please try again.";
                        }
                        mysqli_stmt_close($update_stmt);
                    }
                } else {
                    $errors[] = "The current password you entered is incorrect.";
                }
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Database error during password verification.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .password-container { width: 400px; margin: 50px auto; padding: 25px; border: 1px solid #ccc; border-radius: 8px; background-color: #f9f9f9; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-control { padding: 10px; border: 1px solid #ccc; border-radius: 4px; width: 100%; box-sizing: border-box; }
        .btn-primary { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; margin-top: 10px; }
        .back-link { display: inline-block; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="password-container">
        
        <?php 
        // Determine back link based on user type
        $dashboard = '';
        if ($_SESSION['user_type'] === 'Admin') $dashboard = 'admin_dashboard.php';
        if ($_SESSION['user_type'] === 'Teacher') $dashboard = 'teacher_dashboard.php';
        if ($_SESSION['user_type'] === 'Student') $dashboard = 'student_dashboard.php';
        ?>
        <a href="<?php echo htmlspecialchars($dashboard); ?>" class="back-link">← Back to Dashboard</a>
        
        <h2>Change Password</h2>
        <p>User: **<?php echo htmlspecialchars($_SESSION['username']); ?>** (<?php echo htmlspecialchars($_SESSION['user_type']); ?>)</p>

        <?php if (!empty($message)): ?>
            <div style="color: green; border: 1px solid green; padding: 10px; margin-bottom: 15px;"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div style="color: red; border: 1px solid red; padding: 10px; margin-bottom: 15px;">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" name="current_password" id="current_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" name="new_password" id="new_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <input type="submit" class="btn-primary" value="Change Password">
            </div>
        </form>
    </div>
</body>
</html>