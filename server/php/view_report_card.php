<?php
// Include authentication and database connection
require_once 'auth_check.php';
// Check if the user is a Student
check_access('Student'); 

// Access the database connection from db.php
global $con;

// --- Helper function for grading ---
function get_grade($total_score) {
    if ($total_score >= 75) return 'A';
    if ($total_score >= 60) return 'B';
    if ($total_score >= 50) return 'C';
    if ($total_score >= 40) return 'D';
    return 'F'; // Fail
}

// --- Define the current reporting period ---
// In a real system, the Term and Session would be selected by the Admin/Teacher, 
// but we'll use a fixed value for demonstration.
$current_term = 'First Term'; 
$current_session = '2025/2026'; // Example Session Year

$student_user_id = $_SESSION['user_id'];
$student_data = [];
$score_results = [];
$class_total_students = 0;
$student_rank = "N/A"; // Placeholder for ranking logic

// ----------------------------------------------------
// 1. FETCH STUDENT AND CLASS DATA
// ----------------------------------------------------
$sql = "SELECT 
            s.student_id, 
            s.first_name, 
            s.last_name, 
            c.class_name, 
            s.class_id
        FROM students s
        JOIN users u ON s.user_id = u.user_id
        JOIN classes c ON s.class_id = c.class_id
        WHERE u.user_id = ?";

if ($stmt = mysqli_prepare($con, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $student_user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $student_data = mysqli_fetch_assoc($result);
        $student_id = $student_data['student_id'];
        $class_id = $student_data['class_id'];
    } else {
        die("Error: Student record not found.");
    }
    mysqli_stmt_close($stmt);
}

// ----------------------------------------------------
// 2. FETCH ALL STUDENTS IN CLASS FOR RANKING (Dynamic Data: Number in Class)
// ----------------------------------------------------
if (isset($class_id)) {
    $sql_class_count = "SELECT COUNT(*) FROM students WHERE class_id = ?";
    if ($stmt = mysqli_prepare($con, $sql_class_count)) {
        mysqli_stmt_bind_param($stmt, "i", $class_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $class_total_students);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
}


// ----------------------------------------------------
// 3. FETCH STUDENT SCORES FOR THE CURRENT TERM/SESSION
// ----------------------------------------------------
$sql = "SELECT 
            s.subject_name, 
            sc.first_ca, 
            sc.second_ca, 
            sc.third_ca, 
            sc.exam
        FROM scores sc
        JOIN subjects s ON sc.subject_id = s.subject_id
        WHERE sc.student_id = ? AND sc.term = ? AND sc.session_year = ?";

if ($stmt = mysqli_prepare($con, $sql)) {
    mysqli_stmt_bind_param($stmt, "iss", $student_id, $current_term, $current_session);
    mysqli_stmt_execute($stmt);
    $score_results = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
}

// ----------------------------------------------------
// 4. CALCULATE SUMMARY
// ----------------------------------------------------
$total_score_sum = 0;
$subjects_counted = 0;

// Since we need to calculate total score for the analysis AFTER fetching all rows, 
// we will fetch all rows into an array first to loop over them twice (once to calculate, once to render).
$scores_array = [];
if ($score_results) {
    while ($row = mysqli_fetch_assoc($score_results)) {
        $total = $row['first_ca'] + $row['second_ca'] + $row['third_ca'] + $row['exam'];
        $row['total'] = $total;
        $row['grade'] = get_grade($total);
        $total_score_sum += $total;
        $subjects_counted++;
        $scores_array[] = $row;
    }
}

$overall_average = $subjects_counted > 0 ? round($total_score_sum / $subjects_counted, 2) : 0;
$overall_grade = get_grade($overall_average);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Report Card - <?php echo htmlspecialchars($student_data['first_name'] ?? 'Student'); ?></title>
<link rel="stylesheet" href="../../css/styles.css">   <style>
        /* ... CSS from your template ... */
        body { font-family: "Times New Roman", serif; margin: 40px; color: #000; }
        .report-card { border: 1px solid #000; padding: 20px; width: 700px; margin: 0 auto; background: #fff; }
        .school-header { text-align: center; margin-bottom: 15px; }
        .school-header h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .school-header p { margin: 2px 0; font-size: 14px; }
        .student-info { border: 1px solid #000; padding: 10px; font-size: 14px; margin-bottom: 20px; }
        .student-info div { margin-bottom: 5px; }
        .student-info span { display: inline-block; width: 150px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; text-align: center; padding: 6px; font-size: 14px; }
        th { background-color: #f5f5f5; }
        .analysis { border: 1px solid #000; padding: 10px; font-size: 14px; }
        .analysis-title { font-weight: bold; margin-bottom: 8px; text-decoration: underline; }
        .analysis div { margin-bottom: 5px; }
        .analysis span { display: inline-block; width: 120px; font-weight: bold; }
        @media print {
            body { margin: 0; }
            .report-card { border: none; box-shadow: none; width: 100%; margin: 0; }
        }
</style>
</head>
<body>

<div class="report-card">
 <div class="school-header">
 <h2>Golden Brown Academy</h2>
 <p>Along G.P. Mung Private Rd</p>
 <p>Report Card for **<?php echo htmlspecialchars($current_term . ' ' . $current_session); ?>**</p>
 </div>

 <div class="student-info">
 <div><span>Name:</span> **<?php echo htmlspecialchars($student_data['first_name'] . ' ' . $student_data['last_name'] ?? 'N/A'); ?>**</div>
 <div><span>Class:</span> **<?php echo htmlspecialchars($student_data['class_name'] ?? 'N/A'); ?>**</div>
<div><span>Term:</span> **<?php echo htmlspecialchars($current_term); ?>**</div>
 <div><span>Number in Class:</span> **<?php echo htmlspecialchars($class_total_students ?? 'N/A'); ?>**</div>
</div>

<h3 style="text-align:center; margin-bottom:10px; text-decoration:underline;">Student Performance</h3>

 <table>
<thead>
<tr>
<th>S/N</th>
<th>Subject</th>
 <th>1st CA (10)</th>
 <th>2nd CA (10)</th>
 <th>3rd CA (10)</th>
 <th>Exam (70)</th>
<th>Total (100)</th>
<th>Grade</th>
</tr>
</thead>
<tbody>
        <?php if (count($scores_array) > 0): ?>
            <?php $sn = 1; foreach ($scores_array as $score): ?>
            <tr>
                <td><?php echo $sn++; ?>.</td>
                <td style="text-align: left;"><?php echo htmlspecialchars($score['subject_name']); ?></td>
                <td><?php echo htmlspecialchars($score['first_ca']); ?></td>
                <td><?php echo htmlspecialchars($score['second_ca']); ?></td>
                <td><?php echo htmlspecialchars($score['third_ca']); ?></td>
                <td><?php echo htmlspecialchars($score['exam']); ?></td>
                <td>**<?php echo htmlspecialchars($score['total']); ?>**</td>
                <td>**<?php echo htmlspecialchars($score['grade']); ?>**</td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8">No scores recorded for **<?php echo htmlspecialchars($current_term . ' ' . $current_session); ?>**.</td></tr>
        <?php endif; ?>
 </tbody>
</table>

<div class="analysis">
<div class="analysis-title">Analysis of Result</div>
 <div><span>Total Score:</span> **<?php echo htmlspecialchars($total_score_sum); ?>**</div>
<div><span>Average:</span> **<?php echo htmlspecialchars($overall_average); ?>**</div>
<div><span>Grade:</span> **<?php echo htmlspecialchars($overall_grade); ?>**</div>
 <div><span>Student Rank:</span> **<?php echo htmlspecialchars($student_rank); ?>**</div>
</div>
</div>

</body>
</html>