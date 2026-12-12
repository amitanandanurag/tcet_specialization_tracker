<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../database/db_connect.php";
$database = new DBController();

$currentUserId = intval($_SESSION['user_id'] ?? $_SESSION['user_session'] ?? 0);
$userRole = intval($_SESSION['role_id'] ?? $_SESSION['user_type'] ?? 0);
if ($currentUserId <= 0 || $userRole <= 0 || !in_array($userRole, [1, 2, 3], true)) {
    http_response_code(403);
    echo '<script type="text/javascript">alert("Access Denied: Unauthorized access.");</script>';
    echo "<script>window.open('student-info.php','_self')</script>";
    exit;
}

if (isset($_POST['save'])) {
    if ($userRole === 3) {
        $chkScope = $database->getUserScope($currentUserId, $userRole);
        $chkCallerDept = intval($chkScope['department_id'] ?? 0);
        $targetStudentId = intval($_POST['student_id'] ?? 0);
        $chkDeptRes = mysqli_query($database->conn, "SELECT department_id FROM st_student_master WHERE student_id = $targetStudentId LIMIT 1");
        $tDept = ($chkDeptRes && ($td = mysqli_fetch_assoc($chkDeptRes))) ? intval($td['department_id']) : 0;
        if ($chkCallerDept <= 0 || $tDept !== $chkCallerDept) {
            echo '<script type="text/javascript">alert("Access Denied: Cannot edit students outside your department.");</script>';
            echo "<script>window.open('student-info.php','_self')</script>";
            exit;
        }
    }

    if (!DBController::validateCsrfToken()) {
        echo '<script type="text/javascript">alert("Invalid security token. Please try again.");</script>';
        echo "<script>window.open('student-info.php','_self')</script>";
        exit;
    }
    $conn = $database->conn;
    
    // Get the student ID from the form
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    
    if ($student_id == 0) {
        echo '<script type="text/javascript">alert("Invalid student ID!");</script>';
        echo "<script>window.open('student-info.php','_self')</script>";
        exit;
    }
    
    // Get form data
    $academic_year_id = mysqli_real_escape_string($conn, $_POST['academic_year_id'] ?? '');
    $registration_no = mysqli_real_escape_string($conn, $_POST['registration_no'] ?? '');
    $class_id = mysqli_real_escape_string($conn, $_POST['class_id'] ?? '');
    $division_id = mysqli_real_escape_string($conn, $_POST['division_id'] ?? '');
    $current_semester_id = mysqli_real_escape_string($conn, $_POST['current_semester_id'] ?? '');
    $fname = mysqli_real_escape_string($conn, $_POST['fname'] ?? '');
    
    // Handle grad_year
    $grad_year = 'NULL';
    if (!empty($_POST['grad_year']) && is_numeric($_POST['grad_year'])) {
        $grad_year = "'" . mysqli_real_escape_string($conn, $_POST['grad_year']) . "'";
    }
    
    // Handle roll_no
    $roll_no = 'NULL';
    if (!empty($_POST['roll_no'])) {
        $roll_no = "'" . mysqli_real_escape_string($conn, $_POST['roll_no']) . "'";
    }
    
    // Handle department_id
    $department_id = 'NULL';
    if (!empty($_POST['department_id']) && is_numeric($_POST['department_id'])) {
        $department_id = "'" . mysqli_real_escape_string($conn, $_POST['department_id']) . "'";
    }
    
    // Handle specialization_id
    $specialization_id = 'NULL';
    if (!empty($_POST['specialization_id']) && is_numeric($_POST['specialization_id'])) {
        $specialization_id = "'" . mysqli_real_escape_string($conn, $_POST['specialization_id']) . "'";
    }
    
    // CRITICAL FIX: Handle specialization_subject_id based on specialization type
    $specialization_subject_id = 'NULL';
    
    // Get specialization name to determine the type
    $spec_check = mysqli_query($conn, "SELECT specialization_name FROM st_specialization_master WHERE specialization_id = " . $specialization_id);
    if ($spec_check && mysqli_num_rows($spec_check) > 0) {
        $spec_row = mysqli_fetch_assoc($spec_check);
        $specialization_name = strtolower($spec_row['specialization_name'] ?? '');
        $is_minor_multidisciplinary = strpos($specialization_name, 'minor multidisciplinary') !== false;
        
        if ($is_minor_multidisciplinary) {
            // For Minor Multidisciplinary: Use minor_subject_id from the form
            if (!empty($_POST['minor_subject_id']) && is_numeric($_POST['minor_subject_id'])) {
                $specialization_subject_id = "'" . mysqli_real_escape_string($conn, $_POST['minor_subject_id']) . "'";
            }
        } else {
            // For other specializations (Honours, etc.): Use specialization_subject_id
            $submittedSubjectId = trim((string) ($_POST['specialization_subject_id'] ?? ''));
            if ($submittedSubjectId === '') {
                $submittedSubjectId = trim((string) ($_POST['unaided_subject'] ?? ''));
            }
            if (!empty($submittedSubjectId) && is_numeric($submittedSubjectId)) {
                $specialization_subject_id = "'" . mysqli_real_escape_string($conn, $submittedSubjectId) . "'";
            }
        }
    }
    
    // Handle CGPA
    $cgpa = 'NULL';
    if (isset($_POST['cgpa']) && $_POST['cgpa'] !== '' && is_numeric($_POST['cgpa'])) {
        $cgpa_val = floatval($_POST['cgpa']);
        $cgpa_val = number_format($cgpa_val, 2);
        $cgpa = "'" . $cgpa_val . "'";
    }

    // Enforce Honors eligibility (CGPA >= 7.5)
    if (isset($specialization_name) && (strpos($specialization_name, 'honour') !== false || strpos($specialization_name, 'honor') !== false)) {
        $cgpa_val = floatval($_POST['cgpa'] ?? 0);
        if ($cgpa_val < 7.5) {
            echo '<script type="text/javascript">alert("Error: Student is not eligible for Honors. Minimum CGPA must be 7.5.");</script>';
            echo "<script>window.open('student-info.php','_self')</script>";
            exit;
        }
    }
    
    // Handle mobile
    $mobile = 'NULL';
    if (!empty($_POST['mobile'])) {
        $mobile = "'" . mysqli_real_escape_string($conn, $_POST['mobile']) . "'";
    }
    
    // Handle email
    $email = 'NULL';
    if (!empty($_POST['email'])) {
        $email = "'" . mysqli_real_escape_string($conn, $_POST['email']) . "'";
    }

    // Handle research components
    $research_component_i_id = 'NULL';
    if (!empty($_POST['research_component_i_id']) && is_numeric($_POST['research_component_i_id'])) {
        $research_component_i_id = intval($_POST['research_component_i_id']);
    }
    
    $research_core_vii = 'NULL';
    if (!empty($_POST['research_core_vii'])) {
        $research_core_vii = "'" . mysqli_real_escape_string($conn, $_POST['research_core_vii']) . "'";
    }
    
    $research_component_ii_id = 'NULL';
    if (!empty($_POST['research_component_ii_id']) && is_numeric($_POST['research_component_ii_id'])) {
        $research_component_ii_id = intval($_POST['research_component_ii_id']);
    }
    
    $research_core_viii = 'NULL';
    if (!empty($_POST['research_core_viii'])) {
        $research_core_viii = "'" . mysqli_real_escape_string($conn, $_POST['research_core_viii']) . "'";
    }
    
    // Handle status
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    
    // Handle semester marks (text areas)
    $m_sem1 = isset($_POST['m_sem1']) && $_POST['m_sem1'] !== '' ? "'" . mysqli_real_escape_string($conn, $_POST['m_sem1']) . "'" : "'[]'";
    $m_sem2 = isset($_POST['m_sem2']) && $_POST['m_sem2'] !== '' ? "'" . mysqli_real_escape_string($conn, $_POST['m_sem2']) . "'" : "'[]'";
    $m_sem3 = isset($_POST['m_sem3']) && $_POST['m_sem3'] !== '' ? "'" . mysqli_real_escape_string($conn, $_POST['m_sem3']) . "'" : "'[]'";
    
    // Server-side Class-to-Semester eligibility validation
    $classSemesterMap = [
        1 => [1, 2], 4 => [1, 2], // FY / FE
        2 => [3, 4], 5 => [3, 4], // SY / SE
        3 => [5, 6], 6 => [5, 6], // TY / TE
        7 => [7, 8]               // BE
    ];
    $cleanClassId = intval($class_id);
    $cleanSemId = intval($current_semester_id);
    if ($cleanClassId > 0 && isset($classSemesterMap[$cleanClassId])) {
        if (!in_array($cleanSemId, $classSemesterMap[$cleanClassId], true)) {
            echo '<script type="text/javascript">alert("Invalid Class and Current Semester combination. Please select a semester valid for the chosen class.");</script>';
            echo "<script>window.history.back();</script>";
            exit;
        }
    }

    // Check if registration number exists for OTHER students (excluding current one)
    $check_sql = "SELECT registration_no FROM st_student_master 
                  WHERE registration_no = '$registration_no' 
                  AND student_id != $student_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo '<script type="text/javascript">alert("Registration number already exists for another student!");</script>';
        echo "<script>window.history.back();</script>";
        exit;
    }
    
    // Freeze the previous semester before changing the legacy current-state
    // columns. The transaction prevents a half-completed promotion.
    $previousSemesterId = 0;
    $promotionTransaction = false;
    $oldResult = mysqli_query($conn, "SELECT current_semester_id FROM st_student_master WHERE student_id = " . intval($student_id) . " LIMIT 1");
    if ($oldResult && ($oldRow = mysqli_fetch_assoc($oldResult))) {
        $previousSemesterId = intval($oldRow['current_semester_id']);
    }
    if ($previousSemesterId > 0 && $previousSemesterId !== intval($current_semester_id)) {
        mysqli_begin_transaction($conn);
        $promotionTransaction = true;
        $historyPrepared = $database->syncStudentSemesterHistory($student_id, $previousSemesterId);
        $historyPrepared = $historyPrepared && $database->finalizeStudentSemester($student_id, $previousSemesterId);
        if (!$historyPrepared) {
            mysqli_rollback($conn);
            echo 'Unable to preserve the previous semester. Promotion cancelled; run the semester-history migration first.';
            exit;
        }
    }

    if ($specialization_subject_id !== 'NULL' && !$database->isSubjectAvailable(
        intval(trim($specialization_subject_id, "'")), intval($_POST['department_id'] ?? 0),
        intval($current_semester_id), intval($_POST['specialization_id'] ?? 0))) {
        echo 'Selected specialization subject is not active for this department and semester.';
        exit;
    }

    // Build the UPDATE query
    $sql = "UPDATE `st_student_master` SET
        `academic_year_id` = '$academic_year_id',
        `registration_no` = '$registration_no',
        `class_id` = '$class_id',
        `division_id` = '$division_id',
        `grad_year` = $grad_year,
        `roll_no` = $roll_no,
        `department_id` = $department_id,
        `specialization_id` = $specialization_id,
        `specialization_subject_id` = $specialization_subject_id,
        `cgpa` = $cgpa,
        `fname` = '$fname',
        `mobile` = $mobile,
        `email` = $email,
        `status` = $status,
        `current_semester_id` = '$current_semester_id'
    WHERE `student_id` = $student_id";
    
    // For debugging - uncomment to see the query
    // echo "<pre>" . htmlspecialchars($sql) . "</pre>";
    // exit;
    
    $result = mysqli_query($conn, $sql);
    
    if ($result === TRUE) {
        $database->removeInvalidStudentMentorAllocation($student_id);
        $database->syncStudentSemesterHistory($student_id, $current_semester_id);

        // Persist research component fields in st_student_semester_history (where the schema defines them)
        $rComp1 = ($research_component_i_id !== 'NULL') ? intval($research_component_i_id) : null;
        $rCore7 = ($research_core_vii !== 'NULL') ? trim($research_core_vii, "'") : null;
        $rComp2 = ($research_component_ii_id !== 'NULL') ? intval($research_component_ii_id) : null;
        $rCore8 = ($research_core_viii !== 'NULL') ? trim($research_core_viii, "'") : null;
        $stmtRes = mysqli_prepare(
            $conn,
            "UPDATE st_student_semester_history
             SET research_component_i_id = ?,
                 research_core_vii = ?,
                 research_component_ii_id = ?,
                 research_core_viii = ?
             WHERE student_id = ? AND semester_id = ?"
        );
        if ($stmtRes) {
            $cleanSemForRes = intval($current_semester_id);
            mysqli_stmt_bind_param($stmtRes, 'isisii', $rComp1, $rCore7, $rComp2, $rCore8, $student_id, $cleanSemForRes);
            mysqli_stmt_execute($stmtRes);
            mysqli_stmt_close($stmtRes);
        }
        if (isset($specialization_subject_id) && $specialization_subject_id !== 'NULL') {
            $clean_subject_id = intval(trim($specialization_subject_id, "'"));
            $clean_semester_id = intval($current_semester_id);
            if ($clean_subject_id > 0 && $clean_semester_id > 0) {
                $database->autoAllocateMentor($student_id, $clean_subject_id, $clean_semester_id);
            }
        }
        // Persist the new semester after mentor allocation; prior snapshots are
        // protected by the finalized status.
        $newHistorySaved = $database->syncStudentSemesterHistory($student_id, $current_semester_id);
        if ($promotionTransaction) {
            if (!$newHistorySaved) {
                mysqli_rollback($conn);
                echo 'Unable to create the new semester record. Promotion cancelled.';
                exit;
            }
            mysqli_commit($conn);
        }
        
        // Handle file uploads if needed
        if (!empty($_FILES)) {
            $upload_dir = "uploads/marklists/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $existing_mark_list = [];
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            $max_file_size = 5 * 1024 * 1024; // 5MB
            $semester_fields = ['mark-list1', 'mark-list2', 'mark-list3', 'mark-list4', 'mark-list6'];
            
            foreach ($semester_fields as $field) {
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] == UPLOAD_ERR_OK && !empty($_FILES[$field]['name'])) {
                    $file_ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                    $file_size = intval($_FILES[$field]['size'] ?? 0);
                    
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = finfo_file($finfo, $_FILES[$field]['tmp_name']);
                    finfo_close($finfo);
                    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/pjpeg', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    if (in_array($file_ext, $allowed_extensions, true) && in_array($mimeType, $allowedMimes, true) && $file_size > 0 && $file_size <= $max_file_size) {
                        $safe_reg_no = preg_replace('/[^a-zA-Z0-9]/', '_', $registration_no);
                        $file_name = time() . '_' . $safe_reg_no . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $field) . '.' . $file_ext;
                        $target_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target_path)) {
                            $existing_mark_list[] = $file_name;
                        }
                    }
                }
            }
            
            if (!empty($existing_mark_list)) {
                // Get existing files or create new list
                $get_existing = "SELECT mark_list FROM st_student_master WHERE student_id = $student_id";
                $existing_result = mysqli_query($conn, $get_existing);
                $existing_row = mysqli_fetch_assoc($existing_result);
                $existing_files = $existing_row['mark_list'];
                
                $all_files = [];
                if (!empty($existing_files)) {
                    $all_files = explode(',', $existing_files);
                }
                $all_files = array_merge($all_files, $existing_mark_list);
                $mark_list_str = implode(',', array_unique($all_files));
                
                $update_files = "UPDATE `st_student_master` SET `mark_list` = '$mark_list_str' WHERE `student_id` = $student_id";
                mysqli_query($conn, $update_files);
            }
        }
        
        echo '<script type="text/javascript">alert("Student updated successfully!");</script>';
        echo "<script>window.open('student-info.php','_self')</script>";
    } else {
        if ($promotionTransaction) {
            mysqli_rollback($conn);
        }
        echo "Error: " . mysqli_error($conn);
        echo "<br><br>SQL Query: <pre>" . htmlspecialchars($sql) . "</pre>";
    }
    exit;
}
?>