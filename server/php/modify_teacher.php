<?php
require_once 'auth_check.php';
check_access('Admin');

// Access the database connection from db.php
global $con;

$action = $_GET['action'] ?? 'view'; // Default to 'view' mode
$teacher_id_to_edit = $_GET['id'] ?? null;

$message = "";
$errors = [];
$teacher_details = [];

// --- Image Upload Handler Function ---
function handle_image_upload($file_array, $current_path = null) {
    if ($file_array['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => $current_path]; // No new file uploaded, keep old path
    }

    $target_dir = "../../uploads/images/teachers/";
    
    // Create directory if it doesn't exist
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file_array["name"], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $max_file_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'error' => "Only JPG, JPEG, PNG & GIF files are allowed."];
    }
    
    if ($file_array["size"] > $max_file_size) {
        return ['success' => false, 'error' => "File size must be less than 5MB."];
    }

    // Generate a unique file name
    $new_file_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_file_name;
    $image_path_to_db = "uploads/images/teachers/" . $new_file_name;

    if (move_uploaded_file($file_array["tmp_name"], $target_file)) {
        // If successful, delete the old image file if one existed and a new one was uploaded
        if ($current_path && $file_array['error'] !== UPLOAD_ERR_NO_FILE) {
            $old_file = "../../" . $current_path;
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }
        return ['success' => true, 'path' => $image_path_to_db];
    } else {
        return ['success' => false, 'error' => "Error uploading file. Check permissions."];
    }
}

// ----------------------------------------------------
// FETCH TEACHER DATA FOR EDIT MODE
// ----------------------------------------------------
if ($action == 'edit' && $teacher_id_to_edit) {
    $sql = "SELECT t.*, u.username FROM teachers t JOIN users u ON t.user_id = u.user_id WHERE t.teacher_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $teacher_id_to_edit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 1) {
            $teacher_details = mysqli_fetch_assoc($result);
        } else {
            $errors[] = "Teacher not found.";
            $action = 'view'; // Fallback to view
        }
        mysqli_stmt_close($stmt);
    }
}

// ----------------------------------------------------
// HANDLE FORM SUBMISSION (ADD or EDIT)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $is_edit = isset($_POST['teacher_id']) && !empty($_POST['teacher_id']);
    $current_image_path = $is_edit ? ($teacher_details['image_path'] ?? null) : null;
    
    // Validation
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($username)) $errors[] = "Username is required.";
    
    // Check if passwords match only if in ADD mode or if password fields were filled in EDIT mode
    if (!$is_edit || (!empty($_POST['password']) || !empty($_POST['confirm_password']))) {
        if (empty($_POST['password']) && !$is_edit) $errors[] = "Password is required for enrollment.";
        if ($_POST['password'] !== $_POST['confirm_password']) $errors[] = "Passwords do not match.";
    }

    // Image Upload
    $image_result = handle_image_upload($_FILES['teacher_image'], $current_image_path);
    if (!$image_result['success']) {
        $errors[] = "Image Upload Error: " . $image_result['error'];
    } else {
        $image_path = $image_result['path'];
    }
    
    // ----------------------------------------------------
    // Database Operations
    // ----------------------------------------------------
    if (empty($errors)) {
        
        $user_id = $teacher_details['user_id'] ?? null;
        $success = false;

        if (!$is_edit) {
            // ===============================================
            // --- ADD: Insert into users and teachers ---
            // ===============================================
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO users (username, password, user_type) VALUES (?, ?, 'Teacher')";
            
            if ($stmt_user = mysqli_prepare($con, $sql_user)) {
                mysqli_stmt_bind_param($stmt_user, "ss", $username, $hashed_password);
                if (mysqli_stmt_execute($stmt_user)) {
                    $user_id = mysqli_insert_id($con);
                    mysqli_stmt_close($stmt_user);

                    // 2. Insert into Teacher Table
                    if ($user_id) {
                        $sql_teacher = "INSERT INTO teachers (user_id, first_name, last_name, email, phone, image_path) VALUES (?, ?, ?, ?, ?, ?)";
                        if ($stmt_teacher = mysqli_prepare($con, $sql_teacher)) {
                            mysqli_stmt_bind_param($stmt_teacher, "isssss", $user_id, $first_name, $last_name, $email, $phone, $image_path);
                            if (mysqli_stmt_execute($stmt_teacher)) {
                                $success = true;
                                $message = "Teacher **{$first_name} {$last_name}** enrolled successfully!";
                            } else {
                                $errors[] = "Teacher record creation failed: " . mysqli_error($con);
                            }
                            mysqli_stmt_close($stmt_teacher);
                        } else {
                            $errors[] = "Teacher record preparation failed.";
                        }
                    }
                } else {
                    $errors[] = "User creation failed (Check for duplicate username): " . mysqli_error($con);
                }
            } else {
                $errors[] = "User creation preparation failed.";
            }

        } else {
            // ===============================================
            // --- EDIT: Update users and teachers ---
            // ===============================================
            
            $update_ok = true;
            
            // A. Update Teacher Profile
            $sql_teacher = "UPDATE teachers SET first_name=?, last_name=?, email=?, phone=?, image_path=? WHERE teacher_id=?";
            if ($stmt_teacher = mysqli_prepare($con, $sql_teacher)) {
                mysqli_stmt_bind_param($stmt_teacher, "sssssi", $first_name, $last_name, $email, $phone, $image_path, $teacher_id_to_edit);
                if (!mysqli_stmt_execute($stmt_teacher)) {
                    $errors[] = "Teacher profile update failed: " . mysqli_error($con);
                    $update_ok = false;
                }
                mysqli_stmt_close($stmt_teacher);
            } else {
                $errors[] = "Teacher profile update preparation failed.";
                $update_ok = false;
            }

            // B. Update User Credentials (Username and/or Password) - USING SIMPLER TWO-STEP UPDATE
            if ($update_ok) {
                // 1. Update Username
                $sql_user_update = "UPDATE users SET username=? WHERE user_id=?";
                if ($stmt_user = mysqli_prepare($con, $sql_user_update)) {
                    mysqli_stmt_bind_param($stmt_user, "si", $username, $teacher_details['user_id']);
                    if (!mysqli_stmt_execute($stmt_user)) {
                        $errors[] = "Username update failed (Check for duplicate username).";
                        $update_ok = false;
                    }
                    mysqli_stmt_close($stmt_user);
                } else {
                    $errors[] = "Username update preparation failed.";
                    $update_ok = false;
                }
            }

            // 2. Update Password (Only if provided)
            if ($update_ok && !empty($_POST['password'])) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql_pass_update = "UPDATE users SET password=? WHERE user_id=?";
                if ($stmt_pass = mysqli_prepare($con, $sql_pass_update)) {
                    mysqli_stmt_bind_param($stmt_pass, "si", $hashed_password, $teacher_details['user_id']);
                    if (!mysqli_stmt_execute($stmt_pass)) {
                         $errors[] = "Password update failed.";
                         $update_ok = false;
                    }
                    mysqli_stmt_close($stmt_pass);
                } else {
                     $errors[] = "Password update preparation failed.";
                     $update_ok = false;
                }
            }
            
            if ($update_ok) {
                $success = true;
                $message = "Teacher **{$first_name} {$last_name}** updated successfully!";
            }
        } // end ADD/EDIT logic

        // ===============================================
        // --- TRANSACTION COMMIT/ROLLBACK (THE FIX) ---
        // ===============================================
        if (!empty($errors) || !$success) {
            // Rollback if any errors occurred during the multi-query process
            mysqli_rollback($con);
            
            // Delete the uploaded image file if the database transaction failed
            if (isset($image_path) && $image_path !== $current_image_path) {
                $uploaded_file = "../../" . $image_path;
                if (file_exists($uploaded_file)) {
                    unlink($uploaded_file);
                }
            }
        } else {
            // Commit if all operations were successful
            if (!mysqli_commit($con)) {
                $errors[] = "Database commit failed. Changes were rolled back.";
                mysqli_rollback($con);
            } else {
                 // Only redirect on successful commit
                 header("location: modify_teacher.php?message=" . urlencode($message));
                 exit;
            }
        }
    }
}

// ----------------------------------------------------
// HANDLE DELETE ACTION (Add logic for consistency)
// ----------------------------------------------------
if ($action == 'delete' && $teacher_id_to_edit) {
    
    $delete_ok = true;
    $user_id_to_delete = null;
    $image_path_to_delete = null;

    // Fetch details before deleting
    $sql_fetch_user = "SELECT user_id, image_path FROM teachers WHERE teacher_id = ?";
    if ($stmt_fetch = mysqli_prepare($con, $sql_fetch_user)) {
        mysqli_stmt_bind_param($stmt_fetch, "i", $teacher_id_to_edit);
        mysqli_stmt_execute($stmt_fetch);
        $result_fetch = mysqli_stmt_get_result($stmt_fetch);
        if ($row = mysqli_fetch_assoc($result_fetch)) {
            $user_id_to_delete = $row['user_id'];
            $image_path_to_delete = $row['image_path'];
        }
        mysqli_stmt_close($stmt_fetch);
    }
    
    if ($user_id_to_delete) {
        
        // 1. Delete from teachers table
        $sql_teacher_delete = "DELETE FROM teachers WHERE teacher_id = ?";
        if ($stmt_teacher = mysqli_prepare($con, $sql_teacher_delete)) {
            mysqli_stmt_bind_param($stmt_teacher, "i", $teacher_id_to_edit);
            if (!mysqli_stmt_execute($stmt_teacher)) {
                $errors[] = "Failed to delete teacher record. Check foreign key constraints (e.g., class assignments).";
                $delete_ok = false;
            }
            mysqli_stmt_close($stmt_teacher);
        } else {
            $errors[] = "Teacher delete preparation failed.";
            $delete_ok = false;
        }

        // 2. Delete from users table
        if ($delete_ok) {
            $sql_user_delete = "DELETE FROM users WHERE user_id = ?";
            if ($stmt_user = mysqli_prepare($con, $sql_user_delete)) {
                mysqli_stmt_bind_param($stmt_user, "i", $user_id_to_delete);
                if (!mysqli_stmt_execute($stmt_user)) {
                    $errors[] = "Failed to delete user account.";
                    $delete_ok = false;
                }
                mysqli_stmt_close($stmt_user);
            } else {
                $errors[] = "User delete preparation failed.";
                $delete_ok = false;
            }
        }
        
        // 3. Commit or Rollback
        if ($delete_ok) {
            if (mysqli_commit($con)) {
                // Delete image file from server after successful DB commit
                if ($image_path_to_delete) {
                    $file_to_delete = "../../" . $image_path_to_delete;
                    if (file_exists($file_to_delete)) {
                        unlink($file_to_delete);
                    }
                }
                $message = "Teacher and associated user account deleted successfully.";
            } else {
                 $errors[] = "Database commit failed during delete. Changes were rolled back.";
                 mysqli_rollback($con);
            }
        } else {
            // Rollback if any step failed
            mysqli_rollback($con);
        }
    } else {
        $errors[] = "Could not find associated user account for deletion.";
    }
    
    // Redirect back to view
    if (empty($errors)) {
        header("location: modify_teacher.php?message=" . urlencode($message));
    } else {
        // Stay on page and display error
        $action = 'view';
    }
}

// Check for success message from redirect
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Modify Teachers</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        /* Basic Form Styles */
        .form-container { width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; background-color: #f9f9f9; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-primary { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-danger { background-color: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-secondary { background-color: #6c757d; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .error-list { color: red; list-style-type: none; padding: 0; }
        .teacher-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .teacher-table th, .teacher-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .teacher-table th { background-color: #f2f2f2; }
        .current-img { max-width: 50px; max-height: 50px; object-fit: cover; border-radius: 50%; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <h1>Admin: Modify Teacher</h1>
        <p><a href="admin_dashboard.php">← Back to Dashboard</a></p>
        
        <?php if (!empty($message)): ?>
            <div style="color: green; border: 1px solid green; padding: 10px; margin-bottom: 15px;"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li>* <?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($action == 'view' || $action == 'delete'): ?>
            <p><a href="?action=add" class="btn-primary">Enroll New Teacher</a></p>
            
            <h2>List of Teachers</h2>
            <table class="teacher-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Photo</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $sql_list = "SELECT t.teacher_id, t.first_name, t.last_name, t.email, t.image_path, u.username 
                                     FROM teachers t JOIN users u ON t.user_id = u.user_id 
                                     ORDER BY t.last_name ASC";
                    $result_list = mysqli_query($con, $sql_list);
                    if (mysqli_num_rows($result_list) > 0):
                        while($row = mysqli_fetch_assoc($result_list)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['teacher_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td>
                                <?php if ($row['image_path']): ?>
                                    <img src="../../<?php echo htmlspecialchars($row['image_path']); ?>" alt="Teacher Photo" class="current-img">
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?php echo $row['teacher_id']; ?>" class="btn-primary" style="padding: 5px 10px;">Edit</a>
                                <button type="button" class="btn-danger" 
                                    onclick="if(confirm('Are you sure you want to delete <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>? This will delete the teacher and their login account.')){ window.location.href='?action=delete&id=<?php echo $row['teacher_id']; ?>' }">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="6">No teachers have been enrolled yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($action == 'add' || $action == 'edit'): ?>
            <div class="form-container">
                <h2><?php echo ($action == 'add' ? 'Enroll New Teacher' : 'Edit Teacher: ' . htmlspecialchars($teacher_details['first_name'] ?? '')); ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . ($action == 'edit' ? '?action=edit&id=' . $teacher_id_to_edit : '?action=add'); ?>" method="post" enctype="multipart/form-data">
                    
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="teacher_id" value="<?php echo $teacher_id_to_edit; ?>">
                    <?php endif; ?>

                    <fieldset>
                        <legend>Personal Details</legend>
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($teacher_details['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($teacher_details['last_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($teacher_details['email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($teacher_details['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Photo (Max 5MB, JPG/PNG)</label>
                            <input type="file" name="teacher_image" accept="image/*" class="form-control" <?php echo ($action == 'add' ? 'required' : ''); ?>>
                            <?php if ($action == 'edit' && !empty($teacher_details['image_path'])): ?>
                                <p style="margin-top: 5px;">**Current Photo:** <img src="../../<?php echo htmlspecialchars($teacher_details['image_path']); ?>" alt="Current Photo" class="current-img"></p>
                            <?php endif; ?>
                        </div>
                    </fieldset>
                    
                    <fieldset style="margin-top: 20px;">
                        <legend>Login Details</legend>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($teacher_details['username'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Password <?php echo ($action == 'edit' ? '(Leave blank to keep current)' : ''); ?></label>
                            <input type="password" name="password" class="form-control" <?php echo ($action == 'add' ? 'required' : ''); ?>>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" <?php echo ($action == 'add' ? 'required' : ''); ?>>
                        </div>
                    </fieldset>

                    <div class="form-group" style="margin-top: 20px;">
                        <input type="submit" class="btn-primary" value="<?php echo ($action == 'add' ? 'Enroll Teacher' : 'Update Teacher'); ?>">
                        <a href="modify_teacher.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>