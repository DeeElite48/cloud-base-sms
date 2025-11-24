<?php
// Include the database connection file (which also starts session_start())
require_once '../../db/db.php'; 

// Function to ensure user is logged in and has the correct type
function check_access($required_type) {
    
    // Check if the user is not logged in
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        // Not logged in, redirect to login page
        header("location: ../../index.php");
        exit;
    }

    // Check if the user type matches the required type
    if ($_SESSION["user_type"] !== $required_type) {
        // Logged in, but wrong user type (e.g., student trying to access admin page)
        
        // Redirect to their correct dashboard
        $user_type = $_SESSION["user_type"];
        if ($user_type === 'Admin') {
            header("location: admin_dashboard.php");
        } elseif ($user_type === 'Teacher') {
            header("location: teacher_dashboard.php");
        } elseif ($user_type === 'Student') {
            header("location: student_dashboard.php");
        }
        exit;
    }
    // Access is granted if it reaches here
}

// Function for logging out
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header("location: ../../index.php");
    exit;
}

// Handle logout action if requested
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    logout();
}

// Note: The specific check_access() call will be made inside each dashboard file.