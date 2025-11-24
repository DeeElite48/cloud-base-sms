<?php
require_once 'auth_check.php';
check_access('Teacher'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard - Cloud SMS</title>
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h2>Welcome, Teacher (<?php echo htmlspecialchars($_SESSION["username"]); ?>)!</h2>
            <p>Manage your profile and student scores.</p>
            <a href="?action=logout" style="background-color: #dc3545;">Logout</a>
        </div>

        <div class="dashboard-menu">
            <a href="view_profile.php?type=teacher">View Profile</a>
            <a href="change_password.php">Change Password</a>
            <a href="teacher_modify_score.php">Modify Student Score</a>
        </div>
    </div>
</body>
</html>