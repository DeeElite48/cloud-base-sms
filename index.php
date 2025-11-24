<?php
// Include the database connection and start session
require_once 'db/db.php';

$username_err = $password_err = $login_err = "";
$username = $password = "";

// Check if the user is already logged in, if so redirect them immediately
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    $user_type = $_SESSION["user_type"];
    
    // Redirect based on user type
    if ($user_type === 'Admin') {
        header("location: server/php/admin_dashboard.php");
    } elseif ($user_type === 'Teacher') {
        header("location: server/php/teacher_dashboard.php");
    } elseif ($user_type === 'Student') {
        header("location: server/php/student_dashboard.php");
    }
    exit;
}

// Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Check if username is empty
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }

    // 2. Check if password is empty
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    // 3. Validate credentials
    if (empty($username_err) && empty($password_err)) {
        // Prepare a select statement
        $sql = "SELECT user_id, username, password, user_type FROM users WHERE username = ?";

        if ($stmt = mysqli_prepare($con, $sql)) {
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_username);
            $param_username = $username;

            // Execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                // Store result
                mysqli_stmt_store_result($stmt);

                // Check if username exists, if yes then verify password
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    // Bind result variables
                    mysqli_stmt_bind_result($stmt, $user_id, $username, $hashed_password, $user_type);

                    if (mysqli_stmt_fetch($stmt)) {
                        // Use password_verify() to check the hash stored in the DB
                        if (password_verify($password, $hashed_password)) {
                            
                            // Password is correct, start a new session
                            $_SESSION["loggedin"] = true;
                            $_SESSION["user_id"] = $user_id;
                            $_SESSION["username"] = $username;
                            $_SESSION["user_type"] = $user_type;
                            
                            // Redirect user to the appropriate dashboard
                            if ($user_type === 'Admin') {
                                header("location: server/php/admin_dashboard.php");
                            } elseif ($user_type === 'Teacher') {
                                header("location: server/php/teacher_dashboard.php");
                            } elseif ($user_type === 'Student') {
                                header("location: server/php/student_dashboard.php");
                            }
                            exit; // Important to stop script execution after redirect
                        } else {
                            // Password is not valid
                            $login_err = "Invalid username or password.";
                        }
                    }
                } else {
                    // Username doesn't exist
                    $login_err = "Invalid username or password.";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }

    // Close connection
    mysqli_close($con);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - School Management System</title>
    <link rel="stylesheet" href="css/styles.css"> 
    <style>
        /* Basic inline styles for the login form - move to styles.css later */
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-wrapper { background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); width: 350px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-primary { background-color: #5cb85c; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; }
        .text-danger { color: red; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <h2 style="text-align: center;">SMS Login</h2>
        <p style="text-align: center;">Please enter your credentials to log in.</p>

        <?php 
        // Display generic login error if any
        if (!empty($login_err)) {
            echo '<div class="text-danger" style="margin-bottom: 10px; text-align: center; border: 1px solid red; padding: 5px;">' . $login_err . '</div>';
        }        
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>">
                <span class="text-danger"><?php echo $username_err; ?></span>
            </div>    
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control">
                <span class="text-danger"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-primary" value="Login">
            </div>
        </form>
    </div>
</body>
</html>