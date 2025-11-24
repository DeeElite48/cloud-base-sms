<?php
require_once 'auth_check.php';
check_access('Student'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - Cloud SMS</title>
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h2>Welcome, Student (<?php echo htmlspecialchars($_SESSION["username"]); ?>)!</h2>
            <p>View your profile and academic results.</p>
            <a href="?action=logout" style="background-color: #dc3545;">Logout</a>
        </div>

        <div class="dashboard-menu">
            <a href="view_profile.php?type=student">View Profile</a>
            <a href="change_password.php">Change Password</a>
            <a href="view_report_card.php">View Report Card</a>
        </div>
    </div>
</body>
</html>