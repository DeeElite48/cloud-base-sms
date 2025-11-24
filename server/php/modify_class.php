<?php
require_once 'auth_check.php';
check_access('Admin'); 

// Access the database connection from db.php
global $con;

$action = $_GET['action'] ?? 'view'; 
$class_id_to_edit = $_GET['id'] ?? null;

$message = "";
$errors = [];
$class_details = [];

// ----------------------------------------------------
// FETCH CLASS DATA FOR EDIT MODE
// ----------------------------------------------------
if ($action == 'edit' && $class_id_to_edit) {
    $sql = "SELECT class_id, class_name FROM classes WHERE class_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $class_id_to_edit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 1) {
            $class_details = mysqli_fetch_assoc($result);
        } else {
            $errors[] = "Class not found.";
            $action = 'view';
        }
        mysqli_stmt_close($stmt);
    }
}

// ----------------------------------------------------
// HANDLE FORM SUBMISSION (ADD or EDIT)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $class_name = trim($_POST['class_name']);
    $is_edit = isset($_POST['class_id']) && !empty($_POST['class_id']);
    $class_id = $_POST['class_id'] ?? null;

    if (empty($class_name)) {
        $errors[] = "Class name is required.";
    }

    if (empty($errors)) {
        if (!$is_edit) {
            // --- ADD: Insert new class ---
            $sql = "INSERT INTO classes (class_name) VALUES (?)";
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $class_name);
                if (mysqli_stmt_execute($stmt)) {
                    //$message = "Class **{$class_name}** added successfully!";
                    if (mysqli_commit($con)) {
                        $message = "Class **{$class_name}** added successfully!";
                    } else {
                        // Commit failed, attempt to roll back
                        mysqli_rollback($con);
                        $errors[] = "Failed to finalize class addition (Commit failed).";
                    }
                } else {
                    // Error will usually be a duplicate entry due to UNIQUE constraint or general DB error
                    $errors[] = "Failed to add class. It might already exist.";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            // --- EDIT: Update existing class ---
            $sql = "UPDATE classes SET class_name = ? WHERE class_id = ?";
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "si", $class_name, $class_id);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Class updated to **{$class_name}** successfully!";
                } else {
                    $errors[] = "Failed to update class. It might already exist.";
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Redirect to view mode to show updated list and prevent resubmission
        if (empty($errors)) {
            header("location: modify_class.php?message=" . urlencode($message));
            exit;
        }
    }
}

// ----------------------------------------------------
// HANDLE DELETE ACTION
// ----------------------------------------------------
if ($action == 'delete' && $class_id_to_edit) {
    // Note: Deleting a class will fail if there are students or teacher assignments linked
    $sql = "DELETE FROM classes WHERE class_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $class_id_to_edit);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Class deleted successfully.";
        } else {
            $errors[] = "Failed to delete class. Please ensure no students are enrolled and no teachers are assigned to it.";
        }
        mysqli_stmt_close($stmt);
    }
    
    // Redirect back to view
    if (empty($errors)) {
        header("location: modify_class.php?message=" . urlencode($message));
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
    <title>Modify Classes</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .class-container { width: 80%; margin: 20px auto; padding: 20px; }
        .form-area { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px; }
        .form-group label { font-weight: bold; }
        .form-control { padding: 8px; border: 1px solid #ccc; border-radius: 3px; width: 100%; box-sizing: border-box; }
        .btn-primary { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-danger { background-color: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-edit { background-color: #ffc107; color: #333; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; }
        .class-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .class-table th, .class-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .class-table th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="class-container">
        <h1>Admin: Modify Classes</h1>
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
            <h2><?php echo ($action == 'edit' ? 'Edit Class' : 'Add New Class'); ?></h2>
            <form action="modify_class.php" method="post">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_details['class_id']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="class_name">Class Name (e.g., Grade Primary 1, JSS 1, SS 1):</label>
                    <input type="text" id="class_name" name="class_name" class="form-control" 
                           value="<?php echo htmlspecialchars($class_details['class_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group" style="margin-top: 15px;">
                    <input type="submit" class="btn-primary" value="<?php echo ($action == 'edit' ? 'Update Class' : 'Add Class'); ?>">
                    <?php if ($action == 'edit'): ?>
                        <a href="modify_class.php" class="btn-primary" style="background-color: #6c757d;">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <h2>Existing Classes</h2>
        <table class="class-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Class Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $sql_list = "SELECT class_id, class_name FROM classes ORDER BY class_name ASC";
                $result_list = mysqli_query($con, $sql_list);
                if (mysqli_num_rows($result_list) > 0):
                    while($row = mysqli_fetch_assoc($result_list)):
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['class_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                        <td>
                            <a href="?action=edit&id=<?php echo $row['class_id']; ?>" class="btn-edit">Edit</a>
                            <button type="button" class="btn-danger" 
                                onclick="if(confirm('Are you sure you want to delete this class? Deletion will fail if students or teachers are linked.')){ window.location.href='?action=delete&id=<?php echo $row['class_id']; ?>' }">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr>
                        <td colspan="3">No classes have been added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>