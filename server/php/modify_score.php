<?php
require_once 'auth_check.php';
check_access('Admin'); 

global $con;

$message = "";
$errors = [];

// Fetch dropdown data (Teachers are optional for Admin, but helpful for context)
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

$terms = ['First Term', 'Second Term', 'Third Term'];
$current_session = '2025/2026'; // Define the current academic session

// ----------------------------------------------------
// HANDLE SCORE SUBMISSION (The main save action)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_scores'])) {
    
    $selected_class_id = $_POST['selected_class_id'];
    $selected_subject_id = $_POST['selected_subject_id'];
    $selected_term = $_POST['selected_term'];
    
    if (isset($_POST['scores']) && is_array($_POST['scores'])) {
        
        // *** FIX 1: Use procedural function for transaction start ***
        mysqli_begin_transaction($con);
        $all_success = true;

        foreach ($_POST['scores'] as $student_id => $score_data) {
            
            $first_ca = min(10, max(0, floatval($score_data['first_ca'])));
            $second_ca = min(10, max(0, floatval($score_data['second_ca'])));
            $third_ca = min(10, max(0, floatval($score_data['third_ca'])));
            $exam = min(70, max(0, floatval($score_data['exam'])));
            
            // Use INSERT ... ON DUPLICATE KEY UPDATE
            $sql = "INSERT INTO scores 
                    (student_id, subject_id, term, session_year, first_ca, second_ca, third_ca, exam)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    first_ca=?, second_ca=?, third_ca=?, exam=?";
            
            if ($stmt = mysqli_prepare($con, $sql)) {
                mysqli_stmt_bind_param($stmt, "iissdddddddd", 
                    $student_id, $selected_subject_id, $selected_term, $current_session,
                    $first_ca, $second_ca, $third_ca, $exam, // Values for INSERT
                    $first_ca, $second_ca, $third_ca, $exam // Values for UPDATE
                );

                if (!mysqli_stmt_execute($stmt)) {
                    // Capture detailed error (Debug helpful)
                    $errors[] = "Failed to save score for Student ID: $student_id. MySQL Error: " . mysqli_error($con) . " | Statement Error: " . mysqli_stmt_error($stmt);
                    $all_success = false;
                    break;
                }
                mysqli_stmt_close($stmt);
            } else {
                $errors[] = "Statement preparation failed: " . mysqli_error($con);
                $all_success = false;
                break;
            }
        }

        if ($all_success && empty($errors)) {
            // *** FIX 1: Use procedural function for commit ***
            mysqli_commit($con);
            $message = "All scores updated successfully for " . $subjects[$selected_subject_id] . " in " . $classes[$selected_class_id] . " (" . $selected_term . ").";
        } else {
            // *** FIX 1: Use procedural function for rollback ***
            mysqli_rollback($con);
            if (empty($errors)) {
                 $errors[] = "Transaction failed. No scores were saved.";
            }
        }
    } else {
        $errors[] = "No scores submitted.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin: Modify Student Scores</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
        .score-container { width: 90%; max-width: 1000px; margin: 20px auto; padding: 20px; }
        .filter-area { background: #f0f0f0; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; gap: 15px; }
        .filter-area > div { flex: 1; }
        .form-control { padding: 8px; border: 1px solid #ccc; border-radius: 3px; width: 100%; box-sizing: border-box; }
        .score-table-wrapper { margin-top: 20px; }
        .score-table { width: 100%; border-collapse: collapse; }
        .score-table th, .score-table td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        .score-table th { background-color: #007bff; color: white; }
        .score-input { width: 50px; text-align: center; padding: 5px; }
        .btn-save { background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-top: 15px; }
        #loading { text-align: center; padding: 20px; font-weight: bold; display: none; }
        .max-score { font-size: 0.8em; color: #ccc; display: block; }
    </style>
</head>
<body>
    <div class="score-container">
        <h1>Admin: Modify Student Scores</h1>
        <p><a href="admin_dashboard.php">← Back to Dashboard</a></p>

        <?php if (!empty($message)): ?>
            <div style="color: green; border: 1px solid green; padding: 10px; margin-bottom: 15px;"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div style="color: red; border: 1px solid red; padding: 10px; margin-bottom: 15px;">
                <ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="filter-area">
            <div>
                <label for="class_id">Class:</label>
                <select id="class_id" class="form-control">
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $id => $name): ?>
                        <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="subject_id">Subject:</label>
                <select id="subject_id" class="form-control">
                    <option value="">-- Select Subject --</option>
                    <?php foreach ($subjects as $id => $name): ?>
                        <option value="<?php echo $id; ?>"><?php echo htmlspecialchars($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="term">Term:</label>
                <select id="term" class="form-control">
                    <option value="">-- Select Term --</option>
                    <?php foreach ($terms as $t): ?>
                        <option value="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="loading">Loading student scores...</div>
        
        <div id="score_table_area" class="score-table-wrapper">
            <p style="text-align: center; color: #666;">Select a Class, Subject, and Term above to load student scores for editing.</p>
        </div>
    </div>
    
    <script>
    $(document).ready(function(){
        // *** FIX 2A: Function to perform the calculation for a single row ***
        function calculateTotal(row) {
            var firstCa = parseFloat($(row).find('input[name*="first_ca"]').val()) || 0;
            var secondCa = parseFloat($(row).find('input[name*="second_ca"]').val()) || 0;
            var thirdCa = parseFloat($(row).find('input[name*="third_ca"]').val()) || 0;
            var exam = parseFloat($(row).find('input[name*="exam"]').val()) || 0;
            
            var total = firstCa + secondCa + thirdCa + exam;
            
            // Update the read-only total input using the 'total-input' class
            $(row).find('input.total-input').val(total.toFixed(2));
        }

        // *** FIX 2B: Bind the calculation function to input changes ***
        $('#score_table_area').on('input', '.score-input', function() {
            var row = $(this).closest('tr');
            calculateTotal(row);
        });

        // Function to load the scores table
        function loadScores() {
            var class_id = $('#class_id').val();
            var subject_id = $('#subject_id').val();
            var term = $('#term').val();
            
            if (class_id && subject_id && term) {
                $('#loading').show();
                $('#score_table_area').html(''); // Clear previous results
                
                $.ajax({
                    url: 'ajax_fetch_scores.php',
                    type: 'POST',
                    data: {
                        class_id: class_id,
                        subject_id: subject_id,
                        term: term,
                        session_year: '<?php echo $current_session; ?>',
                        // *** FIX 2C: Pass the correct page name for form action ***
                        action_page: 'modify_score.php' 
                    },
                    success: function(response) {
                        $('#loading').hide();
                        $('#score_table_area').html(response);
                        
                        // Recalculate all totals immediately after loading the table
                        $('#score_table_area .score-table tbody tr').each(function() {
                            calculateTotal(this);
                        });
                    },
                    error: function(xhr, status, error) {
                        $('#loading').hide();
                        $('#score_table_area').html('<p style="color: red;">Error fetching scores: ' + error + '</p>');
                    }
                });
            } else {
                $('#score_table_area').html('<p style="text-align: center; color: #666;">Select Class, Subject, and Term to load scores.</p>');
            }
        }

        // Bind the loadScores function to changes in all filter fields
        $('#class_id, #subject_id, #term').change(loadScores);
    });
    </script>
</body>
</html>