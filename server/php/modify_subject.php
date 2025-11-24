<?php
require_once 'auth_check.php';
check_access('Admin'); 

// Access the database connection from db.php
global $con;

$action = $_GET['action'] ?? 'view'; 
$subject_id_to_edit = $_GET['id'] ?? null;

$message = "";
$errors = [];
$subject_details = [];

// ----------------------------------------------------
// FETCH SUBJECT DATA FOR EDIT MODE
// ----------------------------------------------------
if ($action == 'edit' && $subject_id_to_edit) {
    $sql = "SELECT subject_id, subject_name FROM subjects WHERE subject_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $subject_id_to_edit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 1) {
            $subject_details = mysqli_fetch_assoc($result);
        } else {
            $errors[] = "Subject not found.";
            $action = 'view';
        }
        mysqli_stmt_close($stmt);
    }
}

// ----------------------------------------------------
// HANDLE FORM SUBMISSION (ADD or EDIT)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject_name = trim($_POST['subject_name']);
    $is_edit = isset($_POST['subject_id']) && !empty($_POST['subject_id']);
    $subject_id = $_POST['subject_id'] ?? null;

    if (empty($subject_name)) {
        $errors[] = "Subject name is required.";
    }

    if (empty($errors)) {
        if (!$is_edit) {
            // --- ADD: Insert new subject ---
            $sql = "INSERT INTO subjects (subject_name) VALUES (?)";
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $subject_name);
                if (mysqli_stmt_execute($stmt)) {
                    //$message = "Subject **{$subject_name}** added successfully!";
                     if (mysqli_commit($con)) {
                        $message = "Subject **{$subject_name}** added successfully!";
                    } else {
                        // Commit failed, attempt to roll back
                        mysqli_rollback($con);
                        $errors[] = "Failed to finalize subject addition (Commit failed).";
                    }
                } else {
                    // Error will usually be a duplicate entry due to UNIQUE constraint
                    $errors[] = "Failed to add subject. It might already exist.";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            // --- EDIT: Update existing subject ---
            $sql = "UPDATE subjects SET subject_name = ? WHERE subject_id = ?";
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "si", $subject_name, $subject_id);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Subject updated to **{$subject_name}** successfully!";
                } else {
                    $errors[] = "Failed to update subject. It might already exist.";
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Redirect to view mode to show updated list and prevent resubmission
        if (empty($errors)) {
            header("location: modify_subject.php?message=" . urlencode($message));
            exit;
        }
    }
}

// ----------------------------------------------------
// HANDLE DELETE ACTION
// ----------------------------------------------------
if ($action == 'delete' && $subject_id_to_edit) {
    // Note: Deleting a subject will fail if there are existing scores or assignments linked (due to RESTRICT constraint)
    $sql = "DELETE FROM subjects WHERE subject_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $subject_id_to_edit);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Subject deleted successfully.";
        } else {
            $errors[] = "Failed to delete subject. Please ensure it is not assigned to any class or student scores.";
        }
        mysqli_stmt_close($stmt);
    }
    
    // Redirect back to view
    if (empty($errors)) {
        header("location: modify_subject.php?message=" . urlencode($message));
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
    <title>Modify Subjects</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .subject-container { width: 80%; margin: 20px auto; padding: 20px; }
        .form-area { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px; }
        .form-group label { font-weight: bold; }
        .form-control { padding: 8px; border: 1px solid #ccc; border-radius: 3px; width: 100%; box-sizing: border-box; }
        .btn-primary { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-danger { background-color: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-edit { background-color: #ffc107; color: #333; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; }
        .subject-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .subject-table th, .subject-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .subject-table th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="subject-container">
        <h1>Admin: Modify Subjects</h1>
        <p><a href="admin_dashboard.php">← Back to Dashboard</a></p>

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

        <div class="form-area">
            <h2><?php echo ($action == 'edit' ? 'Edit Subject' : 'Add New Subject'); ?></h2>
            <form action="modify_subject.php" method="post">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_details['subject_id']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="subject_name">Subject Name:</label>
                    <input type="text" id="subject_name" name="subject_name" class="form-control" 
                           value="<?php echo htmlspecialchars($subject_details['subject_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group" style="margin-top: 15px;">
                    <input type="submit" class="btn-primary" value="<?php echo ($action == 'edit' ? 'Update Subject' : 'Add Subject'); ?>">
                    <?php if ($action == 'edit'): ?>
                        <a href="modify_subject.php" class="btn-primary" style="background-color: #6c757d;">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <h2>Existing Subjects</h2>
        <table class="subject-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Subject Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $sql_list = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name ASC";
                $result_list = mysqli_query($con, $sql_list);
                if (mysqli_num_rows($result_list) > 0):
                    while($row = mysqli_fetch_assoc($result_list)):
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['subject_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                        <td>
                            <a href="?action=edit&id=<?php echo $row['subject_id']; ?>" class="btn-edit">Edit</a>
                            <button type="button" class="btn-danger" 
                                onclick="if(confirm('Are you sure you want to delete this subject? This action cannot be undone.')){ window.location.href='?action=delete&id=<?php echo $row['subject_id']; ?>' }">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr>
                        <td colspan="3">No subjects have been added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>