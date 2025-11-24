<?php
// 1. Check Authentication and User Type
require_once 'auth_check.php';
check_access('Admin'); // Only 'Admin' type users can view this page
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Cloud SMS</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        /* Placeholder styling for Admin Dashboard - move to styles.css later */
        .dashboard-container { padding: 20px; }
        .dashboard-header { margin-bottom: 20px; border-bottom: 2px solid #ccc; padding-bottom: 10px; }
        .dashboard-menu a { display: inline-block; margin-right: 15px; padding: 10px 15px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .dashboard-menu a:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h2>Welcome, Admin (<?php echo htmlspecialchars($_SESSION["username"]); ?>)!</h2>
            <p>This is your main administrative control panel.</p>
            <a href="?action=logout" style="background-color: #dc3545;">Logout</a>
        </div>

        <div class="dashboard-menu">
            <h3>User & Data Management</h3>
            <a href="modify_subject.php">Modify Subject</a>
            <a href="modify_class.php">Modify Class</a>
            <a href="modify_student.php">Modify Student (Enroll/View/Edit)</a>
            <a href="modify_teacher.php">Modify Teacher (Enroll/View/Edit)</a>
            <a href="assign_class_subject.php">Assign Subject & Class</a>
            
            <h3>Score Management</h3>
            <a href="modify_score.php">Modify Student Score</a>
        </div>

        <div class="dashboard-content">
            <p>Use the menu above to manage system data.</p>
        </div>
    </div>
</body>
</html>