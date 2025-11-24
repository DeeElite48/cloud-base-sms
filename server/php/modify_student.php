<?php
// TEMPORARY DEBUGGING LINES
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'auth_check.php';
check_access('Admin');

// Access the database connection from db.php
global $con;

$action = $_GET['action'] ?? 'view'; // Default to 'view' mode
$student_id_to_edit = $_GET['id'] ?? null;

$message = "";
$errors = [];
$student_details = [];
$classes = []; // Array to hold classes for the dropdown

// --- Image Upload Handler Function (Adapted for students) ---
function handle_image_upload($file_array, $current_path = null) {
    // If autocommit is off, ensure no other database operations happen here
    if ($file_array['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => $current_path]; // No new file uploaded, keep old path
    }

    $target_dir = "../../uploads/images/students/"; // **CHANGED DIRECTORY**
    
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
    $image_path_to_db = "uploads/images/students/" . $new_file_name;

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
// FETCH CLASSES FOR DROPDOWN
// ----------------------------------------------------
$sql_classes = "SELECT class_id, class_name FROM classes ORDER BY class_name ASC";
$result_classes = mysqli_query($con, $sql_classes);
while ($row = mysqli_fetch_assoc($result_classes)) {
    $classes[$row['class_id']] = $row['class_name'];
}

// ----------------------------------------------------
// FETCH STUDENT DATA FOR EDIT MODE
// ----------------------------------------------------
if ($action == 'edit' && $student_id_to_edit) {
    $sql = "SELECT s.*, u.username FROM students s JOIN users u ON s.user_id = u.user_id WHERE s.student_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $student_id_to_edit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 1) {
            $student_details = mysqli_fetch_assoc($result);
        } else {
            $errors[] = "Student not found.";
            $action = 'view';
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
    $class_id = trim($_POST['class_id']);
    $gender = trim($_POST['gender']);
    $dob = trim($_POST['date_of_birth']);
    $username = trim($_POST['username']);
    
    $is_edit = isset($_POST['student_id']) && !empty($_POST['student_id']);
    $current_image_path = $is_edit ? ($student_details['image_path'] ?? null) : null;
    
    // Validation
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($class_id)) $errors[] = "Class is required.";
    if (empty($username)) $errors[] = "Username is required.";
    
    // Password validation (same as teacher logic)
    if (!$is_edit || (!empty($_POST['password']) || !empty($_POST['confirm_password']))) {
        if (empty($_POST['password']) && !$is_edit) $errors[] = "Password is required for enrollment.";
        if ($_POST['password'] !== $_POST['confirm_password']) $errors[] = "Passwords do not match.";
    }

    // Image Upload
    $image_result = handle_image_upload($_FILES['student_image'], $current_image_path);
    if (!$image_result['success']) {
        $errors[] = "Image Upload Error: " . $image_result['error'];
    } else {
        $image_path = $image_result['path'];
    }
    
    // ----------------------------------------------------
    // Database Operations
    // ----------------------------------------------------
    if (empty($errors)) {
        
        $user_id = $student_details['user_id'] ?? null;
        $success = false;

        if (!$is_edit) {
            // ===============================================
            // --- ADD: Insert into users and students ---
            // ===============================================
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql_user = "INSERT INTO users (username, password, user_type) VALUES (?, ?, 'Student')";
            
            if ($stmt_user = mysqli_prepare($con, $sql_user)) {
                mysqli_stmt_bind_param($stmt_user, "ss", $username, $hashed_password);
                if (mysqli_stmt_execute($stmt_user)) {
                    $user_id = mysqli_insert_id($con);
                    mysqli_stmt_close($stmt_user);

                    // 2. Insert into Student Table
                    if ($user_id) {
                        $sql_student = "INSERT INTO students (user_id, class_id, first_name, last_name, gender, date_of_birth, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)";
                        if ($stmt_student = mysqli_prepare($con, $sql_student)) {
                            mysqli_stmt_bind_param($stmt_student, "iisssss", $user_id, $class_id, $first_name, $last_name, $gender, $dob, $image_path);
                            if (mysqli_stmt_execute($stmt_student)) {
                                $success = true;
                                $message = "Student **{$first_name} {$last_name}** enrolled successfully!";
                            } else {
                                $errors[] = "Student record creation failed: " . mysqli_error($con);
                                // No explicit user cleanup needed here, we'll ROLLBACK everything below
                            }
                            mysqli_stmt_close($stmt_student);
                        } else {
                            $errors[] = "Student record preparation failed.";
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
            // --- EDIT: Update users and students ---
            // ===============================================
            
            $update_ok = true;
            
            // A. Update Student Profile
            $sql_student = "UPDATE students SET class_id=?, first_name=?, last_name=?, gender=?, date_of_birth=?, image_path=? WHERE student_id=?";
            if ($stmt_student = mysqli_prepare($con, $sql_student)) {
                if (!mysqli_stmt_bind_param($stmt_student, "isssssi", $class_id, $first_name, $last_name, $gender, $dob, $image_path, $student_id_to_edit) || !mysqli_stmt_execute($stmt_student)) {
                    $errors[] = "Student profile update failed: " . mysqli_error($con);
                    $update_ok = false;
                }
                mysqli_stmt_close($stmt_student);
            } else {
                $errors[] = "Student profile update preparation failed.";
                $update_ok = false;
            }

            // B. Update User Credentials (Username and/or Password)
            if ($update_ok) {
                $sql_user_update = "UPDATE users SET username=?";
                $params_user = [$username];
                $types_user = "s";
                
                if (!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $sql_user_update .= ", password=?";
                    $params_user[] = $hashed_password;
                    $types_user .= "s";
                }

                $sql_user_update .= " WHERE user_id=?";
                $params_user[] = $student_details['user_id'];
                $types_user .= "i";
                
                if ($stmt_user = mysqli_prepare($con, $sql_user_update)) {
                    // Need to use call_user_func_array for binding variable number of parameters
                    $bind_names = array($stmt_user, $types_user);
                    for ($i = 0; $i < count($params_user); $i++) {
                        $bind_name = 'bind' . $i;
                        $$bind_name = $params_user[$i];
                        $bind_names[] = &$$bind_name;
                    }
                    call_user_func_array('mysqli_stmt_bind_param', $bind_names);

                    if (mysqli_stmt_execute($stmt_user)) {
                        $success = true;
                        $message = "Student **{$first_name} {$last_name}** updated successfully!";
                    } else {
                         $errors[] = "User credentials update failed (Check for duplicate username): " . mysqli_error($con);
                    }
                    mysqli_stmt_close($stmt_user);
                } else {
                    $errors[] = "User update preparation failed.";
                }
            }
        } // end ADD/EDIT logic

        // ===============================================
        // --- TRANSACTION COMMIT/ROLLBACK (THE FIX) ---
        // ===============================================
        if (!empty($errors) || !$success) {
            // Rollback if any errors occurred during the multi-query process
            mysqli_rollback($con);
            // Delete the image file if it was uploaded successfully before the DB transaction failed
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
                 // Only redirect on success
                 header("location: modify_student.php?message=" . urlencode($message));
                 exit;
            }
        }
    }
}

// ----------------------------------------------------
// HANDLE DELETE ACTION
// ----------------------------------------------------
// NOTE: Deleting a student requires deleting the user entry first due to foreign key constraints.
if ($action == 'delete' && $student_id_to_edit) {
    
    // Fetch the user_id associated with the student_id
    $user_id_to_delete = null;
    $sql_fetch_user = "SELECT user_id, image_path FROM students WHERE student_id = ?";
    if ($stmt_fetch = mysqli_prepare($con, $sql_fetch_user)) {
        mysqli_stmt_bind_param($stmt_fetch, "i", $student_id_to_edit);
        mysqli_stmt_execute($stmt_fetch);
        $result_fetch = mysqli_stmt_get_result($stmt_fetch);
        if ($row = mysqli_fetch_assoc($result_fetch)) {
            $user_id_to_delete = $row['user_id'];
            $image_path_to_delete = $row['image_path'];
        }
        mysqli_stmt_close($stmt_fetch);
    }
    
    if ($user_id_to_delete) {
        $delete_ok = true;
        
        // Start transaction for delete
        
        // 1. Delete from students table
        $sql_student_delete = "DELETE FROM students WHERE student_id = ?";
        if ($stmt_student = mysqli_prepare($con, $sql_student_delete)) {
            mysqli_stmt_bind_param($stmt_student, "i", $student_id_to_edit);
            if (!mysqli_stmt_execute($stmt_student)) {
                $errors[] = "Failed to delete student record: " . mysqli_error($con);
                $delete_ok = false;
            }
            mysqli_stmt_close($stmt_student);
        } else {
            $errors[] = "Student delete preparation failed.";
            $delete_ok = false;
        }

        // 2. Delete from users table
        if ($delete_ok) {
            $sql_user_delete = "DELETE FROM users WHERE user_id = ?";
            if ($stmt_user = mysqli_prepare($con, $sql_user_delete)) {
                mysqli_stmt_bind_param($stmt_user, "i", $user_id_to_delete);
                if (!mysqli_stmt_execute($stmt_user)) {
                    $errors[] = "Failed to delete user account: " . mysqli_error($con);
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
                $message = "Student and associated user account deleted successfully.";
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
        header("location: modify_student.php?message=" . urlencode($message));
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
    <title>Modify Students</title>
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
        .student-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .student-table th, .student-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .student-table th { background-color: #f2f2f2; }
        .current-img { max-width: 50px; max-height: 50px; object-fit: cover; border-radius: 50%; }
        .flex-group { display: flex; gap: 20px; }
        .flex-group > div { flex: 1; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <h1>Admin: Modify Student</h1>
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

        <?php if ($action == 'view' || $action == 'delete'): // Display student list after delete attempt ?>
            <p><a href="?action=add" class="btn-primary">Enroll New Student</a></p>
            
            <h2>List of Students</h2>
            <table class="student-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Class</th>
                        <th>Gender</th>
                        <th>Username</th>
                        <th>Photo</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $sql_list = "SELECT s.student_id, s.first_name, s.last_name, s.gender, s.image_path, u.username, c.class_name
                                     FROM students s 
                                     JOIN users u ON s.user_id = u.user_id
                                     JOIN classes c ON s.class_id = c.class_id
                                     ORDER BY s.last_name ASC";
                    $result_list = mysqli_query($con, $sql_list);
                    if (mysqli_num_rows($result_list) > 0):
                        while($row = mysqli_fetch_assoc($result_list)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['gender']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td>
                                <?php if ($row['image_path']): ?>
                                    <img src="../../<?php echo htmlspecialchars($row['image_path']); ?>" alt="Student Photo" class="current-img">
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?php echo $row['student_id']; ?>" class="btn-primary" style="padding: 5px 10px;">Edit</a>
                                <button type="button" class="btn-danger" 
                                    onclick="if(confirm('Are you sure you want to delete <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>? This will permanently delete the student and their login account.')){ window.location.href='?action=delete&id=<?php echo $row['student_id']; ?>' }">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="7">No students enrolled yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($action == 'add' || $action == 'edit'): ?>
            <div class="form-container">
                <h2><?php echo ($action == 'add' ? 'Enroll New Student' : 'Edit Student: ' . htmlspecialchars($student_details['first_name'] ?? '')); ?></h2>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . ($action == 'edit' ? '?action=edit&id=' . $student_id_to_edit : '?action=add'); ?>" method="post" enctype="multipart/form-data">
                    
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="student_id" value="<?php echo $student_id_to_edit; ?>">
                    <?php endif; ?>

                    <fieldset>
                        <legend>Personal Details</legend>
                        <div class="flex-group">
                            <div class="form-group">
                                <label>First Name</label>
                                <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($student_details['first_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Last Name</label>
                                <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($student_details['last_name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="flex-group">
                            <div class="form-group">
                                <label>Class</label>
                                <select name="class_id" class="form-control" required>
                                    <option value="">-- Select Class --</option>
                                    <?php 
                                        $selected_class_id = $student_details['class_id'] ?? '';
                                        foreach ($classes as $id => $name): ?>
                                        <option value="<?php echo $id; ?>" <?php echo ($selected_class_id == $id ? 'selected' : ''); ?>>
                                            <?php echo htmlspecialchars($name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender" class="form-control" required>
                                    <option value="">-- Select Gender --</option>
                                    <option value="Male" <?php echo (($student_details['gender'] ?? '') == 'Male' ? 'selected' : ''); ?>>Male</option>
                                    <option value="Female" <?php echo (($student_details['gender'] ?? '') == 'Female' ? 'selected' : ''); ?>>Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($student_details['date_of_birth'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Photo (Max 5MB, JPG/PNG)</label>
                            <input type="file" name="student_image" accept="image/*" class="form-control" <?php echo ($action == 'add' ? 'required' : ''); ?>>
                            <?php if ($action == 'edit' && !empty($student_details['image_path'])): ?>
                                <p style="margin-top: 5px;">**Current Photo:** <img src="../../<?php echo htmlspecialchars($student_details['image_path']); ?>" alt="Current Photo" class="current-img"></p>
                            <?php endif; ?>
                        </div>
                    </fieldset>
                    
                    <fieldset style="margin-top: 20px;">
                        <legend>Login Details</legend>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($student_details['username'] ?? ''); ?>" required>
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
                        <input type="submit" class="btn-primary" value="<?php echo ($action == 'add' ? 'Enroll Student' : 'Update Student'); ?>">
                        <a href="modify_student.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>