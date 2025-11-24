<?php
require_once 'auth_check.php';
check_access('Admin'); 

// Access the database connection from db.php
global $con;

$message = "";
$errors = [];

// ----------------------------------------------------
// FETCH ALL NECESSARY DATA FOR DROPDOWNS
// ----------------------------------------------------
$teachers = [];
$sql_teachers = "SELECT teacher_id, first_name, last_name FROM teachers ORDER BY last_name ASC";
$result_teachers = mysqli_query($con, $sql_teachers);
while ($row = mysqli_fetch_assoc($result_teachers)) {
    $teachers[$row['teacher_id']] = $row['last_name'] . ', ' . $row['first_name'];
}

$classes = [];
$sql_classes = "SELECT class_id, class_name FROM classes ORDER BY class_name ASC";
$result_classes = mysqli_query($con, $sql_classes);
while ($row = mysqli_fetch_assoc($result_classes)) {
    $classes[$row['class_id']] = $row['class_name'];
}

$subjects = [];
$sql_subjects = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name ASC";
$result_subjects = mysqli_query($con, $sql_subjects);
while ($row = mysqli_fetch_assoc($result_subjects)) {
    $subjects[$row['subject_id']] = $row['subject_name'];
}

// ----------------------------------------------------
// HANDLE ASSIGNMENT FORM SUBMISSION
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign'])) {
    $teacher_id = trim($_POST['teacher_id']);
    $subject_id = trim($_POST['subject_id']);
    $class_id = trim($_POST['class_id']);

    if (empty($teacher_id) || empty($subject_id) || empty($class_id)) {
        $errors[] = "All fields (Teacher, Subject, Class) are required for assignment.";
    }

    if (empty($errors)) {
        // Check for existing assignment to enforce UNIQUE KEY constraint in the DB
        $check_sql = "SELECT assignment_id FROM teacher_subject_class WHERE teacher_id = ? AND subject_id = ? AND class_id = ?";
        $check_stmt = mysqli_prepare($con, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "iii", $teacher_id, $subject_id, $class_id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $errors[] = "This teacher is already assigned this subject for this class.";
        } else {
            // --- INSERT new assignment ---
            $sql = "INSERT INTO teacher_subject_class (teacher_id, subject_id, class_id) VALUES (?, ?, ?)";
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "iii", $teacher_id, $subject_id, $class_id);
                if (mysqli_stmt_execute($stmt)) {
                    $teacher_name = $teachers[$teacher_id] ?? 'N/A';
                    $subject_name = $subjects[$subject_id] ?? 'N/A';
                    $class_name = $classes[$class_id] ?? 'N/A';
                    $message = "**{$teacher_name}** is successfully assigned **{$subject_name}** to **{$class_name}**.";
                } else {
                    $errors[] = "Database insertion failed: " . mysqli_error($con);
                }
                mysqli_stmt_close($stmt);
            }
        }
        mysqli_stmt_close($check_stmt);
    }
}

// ----------------------------------------------------
// HANDLE DELETE ACTION
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $assignment_id_to_delete = $_GET['id'];
    $sql = "DELETE FROM teacher_subject_class WHERE assignment_id = ?";
    if ($stmt = mysqli_prepare($con, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $assignment_id_to_delete);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Assignment successfully deleted.";
        } else {
            $errors[] = "Failed to delete assignment.";
        }
        mysqli_stmt_close($stmt);
    }
    // Redirect to clear URL parameters
    header("location: assign_class_subject.php?message=" . urlencode($message));
    exit;
}

// ----------------------------------------------------
// FETCH ALL CURRENT ASSIGNMENTS FOR VIEWING
// ----------------------------------------------------
$assignment_list_sql = "SELECT 
                            tsc.assignment_id,
                            t.first_name AS t_fname, t.last_name AS t_lname,
                            s.subject_name,
                            c.class_name
                        FROM teacher_subject_class tsc
                        JOIN teachers t ON tsc.teacher_id = t.teacher_id
                        JOIN subjects s ON tsc.subject_id = s.subject_id
                        JOIN classes c ON tsc.class_id = c.class_id
                        ORDER BY t.last_name, c.class_name, s.subject_name ASC";
$assignment_results = mysqli_query($con, $assignment_list_sql);

// Check for success message from redirect
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Subject & Class</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .assign-container { width: 90%; max-width: 900px; margin: 20px auto; padding: 20px; }
        .form-area { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-control { padding: 10px; border: 1px solid #ccc; border-radius: 4px; width: 100%; box-sizing: border-box; }
        .btn-primary { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .assignment-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .assignment-table th, .assignment-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .assignment-table th { background-color: #f2f2f2; }
        .flex-row { display: flex; gap: 20px; }
        .flex-row > div { flex: 1; }
    </style>
</head>
<body>
    <div class="assign-container">
        <h1>Admin: Assign Subject & Class</h1>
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
            <h2>Create New Assignment</h2>
            <form action="assign_class_subject.php" method="post">
                <div class="flex-row">
                    <div class="form-group">
                        <label for="teacher_id">Teacher</label>
                        <select name="teacher_id" id="teacher_id" class="form-control" required>
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachers as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject_id">Subject</label>
                        <select name="subject_id" id="subject_id" class="form-control" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($subjects as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_id">Class</label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $id => $name): ?>
                                <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <input type="submit" name="assign" class="btn-primary" value="Assign Teacher to Subject/Class">
                </div>
            </form>
        </div>

        <h2>Current Assignments</h2>
        <table class="assignment-table">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Subject Taught</th>
                    <th>Class</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($assignment_results) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($assignment_results)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['t_lname'] . ', ' . $row['t_fname']); ?></td>
                            <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td>
                                <button type="button" class="btn-danger" style="padding: 5px 10px;"
                                    onclick="if(confirm('Delete this assignment? This will prevent the teacher from managing grades for this class/subject.')){ window.location.href='?action=delete&id=<?php echo $row['assignment_id']; ?>' }">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center;">No assignments found. Please create one above.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>