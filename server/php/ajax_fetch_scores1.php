<?php
// Note: This script does not need full auth_check, but needs db connection and input validation
require_once '../../db/db.php'; 

global $con;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $class_id = $_POST['class_id'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;
    $term = $_POST['term'] ?? null;
    $session_year = $_POST['session_year'] ?? null; // Should match the session defined in modify_score.php

    if (!$class_id || !$subject_id || !$term || !$session_year) {
        echo "<p style='color:red;'>Invalid selection parameters.</p>";
        exit;
    }

    // 1. Fetch all students in the selected class
    $students_sql = "SELECT student_id, first_name, last_name FROM students WHERE class_id = ? ORDER BY last_name ASC";
    $student_stmt = mysqli_prepare($con, $students_sql);
    mysqli_stmt_bind_param($student_stmt, "i", $class_id);
    mysqli_stmt_execute($student_stmt);
    $students_result = mysqli_stmt_get_result($student_stmt);
    $students = mysqli_fetch_all($students_result, MYSQLI_ASSOC);
    mysqli_stmt_close($student_stmt);

    if (empty($students)) {
        echo "<p>No students found in this class.</p>";
        exit;
    }

    // 2. Fetch existing scores for all students in this subject/term
    $scores_sql = "SELECT student_id, first_ca, second_ca, third_ca, exam FROM scores 
                   WHERE subject_id = ? AND term = ? AND session_year = ?";
    $scores_stmt = mysqli_prepare($con, $scores_sql);
    mysqli_stmt_bind_param($scores_stmt, "iss", $subject_id, $term, $session_year);
    mysqli_stmt_execute($scores_stmt);
    $scores_result = mysqli_stmt_get_result($scores_stmt);
    
    // Map scores by student_id for quick lookup
    $existing_scores = [];
    while ($row = mysqli_fetch_assoc($scores_result)) {
        $existing_scores[$row['student_id']] = $row;
    }
    mysqli_stmt_close($scores_stmt);

    // 3. Generate the HTML table
    // Note: Action should point back to the calling page (modify_score.php or teacher_modify_score.php)
    // We set a placeholder here, the calling page should use the correct one in its JS load function if necessary.
    echo '<form method="post" action="modify_score.php">'; 
    echo '<input type="hidden" name="selected_class_id" value="' . htmlspecialchars($class_id) . '">';
    echo '<input type="hidden" name="selected_subject_id" value="' . htmlspecialchars($subject_id) . '">';
    echo '<input type="hidden" name="selected_term" value="' . htmlspecialchars($term) . '">';
    
    echo '<table class="score-table">';
    echo '<thead><tr>';
    echo '<th>S/N</th><th>Student Name</th>';
    echo '<th>1st CA <span class="max-score">(Max 10)</span></th>';
    echo '<th>2nd CA <span class="max-score">(Max 10)</span></th>';
    echo '<th>3rd CA <span class="max-score">(Max 10)</span></th>';
    echo '<th>Exam <span class="max-score">(Max 70)</span></th>';
    echo '<th>Total <span class="max-score">(Max 100)</span></th>';
    echo '</tr></thead><tbody>';
    
    $sn = 1;
    foreach ($students as $student) {
        $id = $student['student_id'];
        // Ensure scores are treated as numbers, defaulting to 0
        $scores = $existing_scores[$id] ?? ['first_ca' => 0.00, 'second_ca' => 0.00, 'third_ca' => 0.00, 'exam' => 0.00];
        $total = $scores['first_ca'] + $scores['second_ca'] + $scores['third_ca'] + $scores['exam'];
        
        echo '<tr>';
        echo '<td>' . $sn++ . '</td>';
        echo '<td style="text-align: left;">' . htmlspecialchars($student['last_name'] . ', ' . $student['first_name']) . '</td>';
        
        // Input fields for scores
        echo '<td><input type="number" step="0.01" min="0" max="10" name="scores[' . $id . '][first_ca]" value="' . number_format($scores['first_ca'], 2, '.', '') . '" class="score-input" required></td>';
        echo '<td><input type="number" step="0.01" min="0" max="10" name="scores[' . $id . '][second_ca]" value="' . number_format($scores['second_ca'], 2, '.', '') . '" class="score-input" required></td>';
        echo '<td><input type="number" step="0.01" min="0" max="10" name="scores[' . $id . '][third_ca]" value="' . number_format($scores['third_ca'], 2, '.', '') . '" class="score-input" required></td>';
        echo '<td><input type="number" step="0.01" min="0" max="70" name="scores[' . $id . '][exam]" value="' . number_format($scores['exam'], 2, '.', '') . '" class="score-input" required></td>';
        
        // Total (CRITICAL FIX: Added 'total-input' class)
        echo '<td><input type="number" value="' . number_format($total, 2, '.', '') . '" class="score-input total-input" readonly style="background-color: #e9ecef;"></td>';
        
        echo '</tr>';
    }
    
    echo '</tbody></table>';
    echo '<button type="submit" name="save_scores" class="btn-save">Save All Scores</button>';
    echo '</form>';
    
} else {
    // Handle direct access to the AJAX file
    http_response_code(403);
    echo "Access denied.";
}
?>