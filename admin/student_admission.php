<?php include "header/header.php"; ?>
<?php
$admissionForm = $_SESSION['student_admission_form'] ?? [];
$admissionSuccess = $_SESSION['student_admission_success'] ?? '';
unset($_SESSION['student_admission_success']);

$isEditMode = isset($_GET['edit']) && $_GET['edit'] === '1';
$linkedStudentId = 0;
if ((int) ($usertype ?? 0) === 5 && !empty($userid)) {
  $linkedRes = $db_handle->query("SELECT student_id FROM st_user_master WHERE user_id = " . intval($userid) . " AND student_id > 0 LIMIT 1");
  if ($linkedRes && ($linkedRow = mysqli_fetch_assoc($linkedRes))) {
    $linkedStudentId = intval($linkedRow['student_id']);
  }
}

if ($linkedStudentId > 0 && !$isEditMode) {
  echo "<script>window.location.replace('student_admission_view.php?id=" . $linkedStudentId . "');</script>";
  exit;
}

$sid = 0;
if ((int) ($usertype ?? 0) === 5) {
  $sid = $linkedStudentId;
} elseif ($isEditMode && (!empty($_GET['student_id']) || !empty($_GET['id']))) {
  $sid = intval($_GET['student_id'] ?? $_GET['id'] ?? 0);
}

// Prefill form only for student self-view or explicit edit mode with valid student id
if (($isEditMode || (empty($admissionForm) && (int) ($usertype ?? 0) === 5)) && $sid > 0) {
  $sres = $db_handle->query("SELECT s.*, COALESCE(NULLIF(s.specialization_subject_id, 0), h.specialization_subject_id) AS current_subject_id,
                                    h.research_component_i_id, h.research_core_vii, h.research_component_ii_id, h.research_core_viii
                            FROM st_student_master s
                            LEFT JOIN st_student_semester_history h
                              ON h.student_id = s.student_id AND h.semester_id = s.current_semester_id
                            WHERE s.student_id = " . $sid . " LIMIT 1");
  if ($sres && ($srow = mysqli_fetch_assoc($sres))) {
    $admissionForm['registration_no'] = $srow['registration_no'] ?? '';
    $admissionForm['roll_no'] = $srow['roll_no'] ?? '';
    $admissionForm['class'] = $srow['class_id'] ?? '';
    $admissionForm['current_semester_id'] = $srow['current_semester_id'] ?? '';
    $admissionForm['batch'] = $srow['academic_year_id'] ?? '';
    $admissionForm['graduation_year'] = $srow['grad_year'] ?? '';
    $admissionForm['department_id'] = $srow['department_id'] ?? '';
    $admissionForm['specialization_track_id'] = $srow['specialization_track_id'] ?? (!empty($srow['specialization_id']) && $srow['specialization_id'] <= 4 ? $srow['specialization_id'] : 1);
    $admissionForm['specialization_id'] = $srow['specialization_id'] ?? '';
    $admissionForm['cgpa'] = $srow['cgpa'] ?? '';
    $admissionForm['minor_course_id'] = $srow['minor_course_id'] ?? '';
    $admissionForm['minor_subject_id'] = $srow['minor_subject_id'] ?? '';
    $admissionForm['minor_cgpa'] = '';
    $admissionForm['unaided_subject'] = $srow['current_subject_id'] ?? $srow['specialization_subject_id'] ?? '';
    $admissionForm['fname'] = $srow['fname'] ?? '';
    $admissionForm['email'] = $srow['email'] ?? '';
    $admissionForm['mobile'] = $srow['mobile'] ?? '';
    $admissionForm['research_component_i_id'] = $srow['research_component_i_id'] ?? '';
    $admissionForm['research_core_vii'] = $srow['research_core_vii'] ?? '';
    $admissionForm['research_component_ii_id'] = $srow['research_component_ii_id'] ?? '';
    $admissionForm['research_core_viii'] = $srow['research_core_viii'] ?? '';
  }
}
?>

<script>
  function validateform() {
    var academic = document.myform.academic.value;
    var class1 = document.myform.class.value;
    var registration_no = document.myform.registration_no.value;
    var batch = document.myform.batch.value;
    var fname = document.myform.fname.value;
    var departmentId = document.myform.department_id ? document.myform.department_id.value : "";
    var currentSemesterId = document.myform.current_semester_id ? document.myform.current_semester_id.value : "";
    var trackSelect = document.getElementById("specialization_track_select");
    var trackId = trackSelect ? trackSelect.value : "";
    var trackText = (trackSelect && trackSelect.selectedIndex >= 0) ? trackSelect.options[trackSelect.selectedIndex].text.toLowerCase() : "";
    var specializationSelect = document.getElementById("specialization_select");
    var specializationId = specializationSelect ? specializationSelect.value : "";
    var specializationText = (specializationSelect && specializationSelect.selectedIndex >= 0) ? specializationSelect.options[specializationSelect.selectedIndex].text.toLowerCase() : "";
    var cgpaValue = document.getElementById("cgpa") ? document.getElementById("cgpa").value : "";
    var minorCgpaValue = document.getElementById("minor_cgpa") ? document.getElementById("minor_cgpa").value : "";

    if (academic == null || academic == "") {
      alert("Academic Year can't be blank.");
      return false;
    }
    if (class1 == null || class1 == "") {
      alert("Class can't be blank.");
      return false;
    }
    if (registration_no == null || registration_no == "") {
      alert("Registration Number can't be blank.");
      return false;
    }
    if (batch == null || batch == "") {
      alert("Batch can't be blank.");
      return false;
    }
    if (fname == null || fname == "") {
      alert("First Name can't be blank.");
      return false;
    }
    if (departmentId == null || departmentId == "") {
      alert("Department can't be blank.");
      return false;
    }
    if (currentSemesterId == null || currentSemesterId == "") {
      alert("Semester can't be blank.");
      return false;
    }

    var classText = $("#class4 option:selected").text().toUpperCase();
    if (classText === 'FY' || classText === 'FE') {
      alert("Specialization is not offered for First Year (FY) students.");
      return false;
    }

    if (trackId == null || trackId == "") {
      alert("Please select Specialization Track.");
      return false;
    }

    if (trackId == "2") {
      var semVal = $('#semester_select').val();
      var deptText = $("#department_select option:selected").text().trim().toUpperCase();
      var deptVal = $('#department_select').val();
      var isNonBeDept = (deptText === 'BCA' || deptText === 'MCA' || deptText === 'MBA' || deptVal === '11' || deptVal === '1' || deptVal === '14');
      if (classText !== 'BE' || (semVal !== '7' && semVal !== '8') || isNonBeDept) {
        alert("Honours with Research is available only to BE students in Semester 7 and Semester 8.");
        return false;
      }
    }

    var isMinorMultidisciplinary = (trackId == "4") || trackText.indexOf("minor multidisciplinary") !== -1;
    var isMinorDegree = (trackId == "3") || (trackText.indexOf("minor") !== -1 && !isMinorMultidisciplinary);
    var isHonours = (trackId == "1" || trackId == "2") || trackText.indexOf("honours") !== -1 || trackText.indexOf("honors") !== -1;

    if (isHonours) {
      if (cgpaValue == null || cgpaValue === "") {
        alert("Please enter CGPA for Honours.");
        return false;
      }
      if (isNaN(cgpaValue)) {
        alert("Please enter valid numeric CGPA.");
        return false;
      }
      if (parseFloat(cgpaValue) < 7.5) {
        alert("Not eligible for Honours. Minimum CGPA Eligibility: 7.5");
        return false;
      }
      if (!specializationId || specializationId === "") {
        alert("Please select Specialization for Honours.");
        return false;
      }
      if (classText !== 'BE') {
        if ($('#specialization_subject_select').val() == "" || $('#specialization_subject_select').prop('selectedIndex') <= 0) {
          alert("Please select Specialization Subject for Honours.");
          return false;
        }
      }
    } else if (isMinorDegree) {
      if (cgpaValue == null || cgpaValue === "") {
        alert("Please enter CGPA for Minor.");
        return false;
      }
      if (isNaN(cgpaValue)) {
        alert("Please enter valid numeric CGPA.");
        return false;
      }
      var cgpaNum = parseFloat(cgpaValue);
      if (cgpaNum < 0 || cgpaNum > 10) {
        alert("CGPA must be between 0 and 10.");
        return false;
      }
      if (!specializationId || specializationId === "") {
        alert("Please select Specialization for Minor Degree.");
        return false;
      }
      if ($('#specialization_subject_select').val() == "" || $('#specialization_subject_select').prop('selectedIndex') <= 0) {
        alert("Please select Specialization Subject for Minor Degree.");
        return false;
      }
    } else if (isMinorMultidisciplinary) {
      var minorCourse = $('#minor_course_select').val();
      if (!minorCourse || minorCourse == "") {
        alert("Please select Minor Course.");
        return false;
      }
      var minorSubject = $('#minor_subject_select').val();
      if (!minorSubject || minorSubject == "") {
        alert("Please select Minor Subject.");
        return false;
      }
      if (minorCgpaValue == null || minorCgpaValue === "") {
        alert("Please enter Minor CGPA.");
        return false;
      }
      if (isNaN(minorCgpaValue)) {
        alert("Please enter valid numeric CGPA for Minor.");
        return false;
      }
      var minorCgpa = parseFloat(minorCgpaValue);
      if (minorCgpa < 0 || minorCgpa > 10) {
        alert("CGPA must be between 0 and 10.");
        return false;
      }
    }

    var isResearch = (trackId == "2") || trackText.indexOf("research") !== -1 || specializationText.indexOf("research") !== -1;
    if (isResearch) {
      if ($('#research_component_i_id').val() == "") {
        alert("Please select Research Component I.");
        return false;
      }
      if ($('#research_core_vii').val().trim() == "") {
        alert("Please enter Research Core Component VII.");
        return false;
      }
      if ($('#research_component_ii_id').val() == "") {
        alert("Please select Research Component II.");
        return false;
      }
      if ($('#research_core_viii').val().trim() == "") {
        alert("Please enter Research Core Component VIII.");
        return false;
      }
    }

    var mobile = document.myform.mobile.value;
    if (mobile && isNaN(mobile)) {
      alert("Enter only numeric value in mobile field.");
      return false;
    }

    return true;
  }
</script>

<script type="text/javascript">
  function display2() {
    var class1 = $('#class4').val();
    var section = $('#batch4').val();

    $.ajax({
      type: 'POST',
      url: 'getroll_no.php',
      data: {
        "class": class1,
        "section": section
      },
      success: function(response) {
        $("#data421").val(response);
      },
    });
  }
</script>

<script>
  function ckeck_reg() {
    var register = document.getElementById("registration_no").value;
    if (register) {
      $.ajax({
        type: 'post',
        url: 'reg_no.php',
        data: {
          "register1": register,
        },
        dataType: 'json',
        success: function(response) {
          if (response && response.exists) {
            var fullNameField = document.getElementById('full_name');
            var emailField = document.getElementById('college_email');
            var mobileField = document.getElementById('mobile');

            if (fullNameField && response.fname) {
              fullNameField.value = response.fname;
            }

            if (emailField && response.email) {
              emailField.value = response.email;
            }

            if (mobileField && response.mobile) {
              mobileField.value = response.mobile;
            }
          }
        }
      });
    }
  }
</script>

<script type="text/javascript">
  function setAdmissionDetailSectionsVisible(isVisible) {
    if (isVisible) {
      $('#below_eligibility_sections').show();
      $('#personal_details_section').show();
      $('#upload_documents_section').show();
    } else {
      $('#below_eligibility_sections').hide();
      $('#personal_details_section').hide();
      $('#upload_documents_section').hide();
    }
  }

  function resetSpecializationConditionalUI() {
    $('#cgpa').val('');
    $('#specialization_select').empty().append('<option value="">Select Specialization</option>');
    $('#specialization_subject_select').empty().append('<option value="">Select Specialization Subject</option>');
    $('#specialization_subject_wrapper').hide();
    $('#cgpa_section').hide();
    $('#honours_not_eligible').hide();
    $('#minor_multidisciplinary_section').hide();
    $('#minor_course_select').val('');
    $('#minor_subject_section').hide();
    $('#minor_subject_select').empty().append('<option value="">Select Minor Subject</option>');
    $('#research_sections_wrapper').hide();
    $('#research_component_i_id').val('');
    $('#research_core_vii').val('');
    $('#research_component_ii_id').val('');
    $('#research_core_viii').val('');
    setAdmissionDetailSectionsVisible(false);
  }

  function loadSpecializations(preserveCurrent) {
    var classId = $('#class4').val();
    var departmentId = $('#department_select').val();
    var trackId = $('#specialization_track_select').val();
    var specSelect = $('#specialization_select');
    var previousVal = preserveCurrent ? specSelect.val() : '';

    specSelect.empty().append('<option value="">Select Specialization</option>');

    if (trackId === "4") {
      $('#specialization_name_wrapper').hide();
      $('#specialization_subject_wrapper').hide();
      $('#specialization_subject_select').empty().append('<option value="">Select Specialization Subject</option>');
      $('#minor_multidisciplinary_section').show();
      $('#cgpa_section').hide();
      $('#honours_not_eligible').hide();
      setAdmissionDetailSectionsVisible(true);
      return;
    }

    $('#minor_multidisciplinary_section').hide();

    if (!departmentId || !trackId) {
      $('#specialization_name_wrapper').show();
      loadSpecializationSubjects(false);
      return;
    }

    $('#specialization_name_wrapper').show();

    $.ajax({
      type: 'POST',
      url: 'get_specializations.php',
      dataType: 'json',
      data: {
        class_id: classId,
        department_id: departmentId,
        track_id: trackId
      },
      success: function(response) {
        specSelect.empty().append('<option value="">Select Specialization</option>');
        if (response && response.warning) {
          alert(response.message || 'Specialization is not offered for this class.');
          return;
        }
        if (response && response.data && response.data.length > 0) {
          var matched = false;
          $.each(response.data, function(_, item) {
            var isSel = (previousVal && String(item.specialization_id) === String(previousVal));
            if (isSel) matched = true;
            specSelect.append($('<option>', {
              value: item.specialization_id,
              text: item.specialization_name,
              selected: isSel
            }));
          });
          if (!matched && previousVal) {
            specSelect.val('');
          }
        } else {
          specSelect.append('<option value="">No eligible specializations found</option>');
        }
        loadSpecializationSubjects(preserveCurrent);
        updateTrackConditionalUI();
      },
      error: function() {
        specSelect.empty().append('<option value="">Error loading specializations</option>');
      }
    });
  }

  function loadSpecializationSubjects(preserveCurrent) {
    var classId = $('#class4').val();
    var departmentId = $('#department_select').val();
    var semesterId = $('#semester_select').val();
    var trackId = $('#specialization_track_select').val();
    var specializationId = $('#specialization_select').val();
    var subjectSelect = $('#specialization_subject_select');
    var previousVal = preserveCurrent ? subjectSelect.val() : '';

    subjectSelect.empty().append('<option value="">Select Specialization Subject</option>');

    if (trackId === "4" || !specializationId || !semesterId) {
      $('#specialization_subject_wrapper').hide();
      return;
    }

    var classText = $("#class4 option:selected").text().toUpperCase();
    if (classText === 'BE' && trackId === "2") {
      $('#specialization_subject_wrapper').hide();
      return;
    }

    $('#specialization_subject_wrapper').show();

    $.ajax({
      type: 'POST',
      url: 'get_specialization_subject.php',
      dataType: 'json',
      data: {
        department_id: departmentId,
        semester_id: semesterId,
        specialization_id: specializationId,
        track_id: trackId
      },
      success: function(response) {
        subjectSelect.empty().append('<option value="">Select Specialization Subject</option>');
        if (response && response.success && response.data && response.data.length > 0) {
          var matched = false;
          $.each(response.data, function(_, item) {
            var isSel = (previousVal && String(item.subject_id) === String(previousVal));
            if (isSel) matched = true;
            subjectSelect.append($('<option>', {
              value: item.subject_id,
              text: item.subject_name,
              selected: isSel
            }));
          });
          if (!matched && previousVal) {
            subjectSelect.val('');
          }
        } else {
          subjectSelect.append('<option value="">No subjects available for this semester</option>');
        }
      },
      error: function() {
        subjectSelect.empty().append('<option value="">Error loading subjects</option>');
      }
    });
  }

  function loadMinorSubjectsByCourse(courseId) {
    if (courseId && courseId != "") {
      $('#minor_subject_select').empty().append('<option value="">Loading subjects...</option>');
      $('#minor_subject_section').show();

      $.ajax({
        url: 'get_minor_subject.php',
        type: 'POST',
        data: {
          course_id: courseId
        },
        dataType: 'json',
        success: function(data) {
          $('#minor_subject_select').empty().append('<option value="">Select Minor Subject</option>');

          if (data && data.success && data.data && data.data.length > 0) {
            $.each(data.data, function(key, value) {
              $('#minor_subject_select').append('<option value="' + value.subject_id + '">' + value.subject_name + '</option>');
            });
            $('#minor_subject_section').show();
          } else {
            $('#minor_subject_select').append('<option value="">No subjects available for this course</option>');
            $('#minor_subject_section').show();
          }
        },
        error: function(xhr, status, error) {
          $('#minor_subject_select').empty().append('<option value="">Error loading subjects</option>');
          $('#minor_subject_section').show();
        }
      });
    } else {
      $('#minor_subject_section').hide();
      $('#minor_subject_select').empty().append('<option value="">Select Minor Subject</option>');
    }
  }

  function updateTrackConditionalUI() {
    var trackId = $('#specialization_track_select').val();
    var trackText = $('#specialization_track_select option:selected').text().toLowerCase();
    var cgpaRaw = $('#cgpa').val();
    var cgpa = parseFloat(cgpaRaw);
    var isHonours = (trackId === "1" || trackId === "2") || trackText.indexOf('honours') !== -1 || trackText.indexOf('honors') !== -1;
    var isMinorDegree = (trackId === "3") || (trackText.indexOf('minor') !== -1 && trackText.indexOf('multidisciplinary') === -1);
    var isMinorMultidisciplinary = (trackId === "4") || trackText.indexOf('minor multidisciplinary') !== -1;
    var isResearch = (trackId === "2") || trackText.indexOf('research') !== -1;

    if (isResearch) {
      $('#research_sections_wrapper').show();
    } else {
      $('#research_sections_wrapper').hide();
    }

    if (isMinorMultidisciplinary) {
      $('#specialization_name_wrapper').hide();
      $('#specialization_subject_wrapper').hide();
      $('#cgpa_section').hide();
      $('#honours_not_eligible').hide();
      $('#minor_multidisciplinary_section').show();
      setAdmissionDetailSectionsVisible(true);
      return;
    }

    $('#minor_multidisciplinary_section').hide();
    $('#specialization_name_wrapper').show();

    if (isMinorDegree) {
      $('#cgpa_section').show();
      $('#cgpa_label').html('Enter Your CGPA (Aggregate)<span style="color: red;">*</span>');
      $('#honours_not_eligible').hide();
      setAdmissionDetailSectionsVisible(true);
      return;
    }

    if (isHonours) {
      $('#cgpa_section').show();
      $('#cgpa_label').html('Enter Your CGPA (Aggregate) <small style="color: #64748b;">(Min 7.5)</small><span style="color: red;">*</span>');
      if (cgpaRaw !== '' && !isNaN(cgpa) && cgpa >= 7.5) {
        $('#honours_not_eligible').hide();
        setAdmissionDetailSectionsVisible(true);
      } else if (cgpaRaw !== '') {
        $('#honours_not_eligible').show();
        setAdmissionDetailSectionsVisible(false);
      } else {
        $('#honours_not_eligible').hide();
        setAdmissionDetailSectionsVisible(false);
      }
      return;
    }

    $('#cgpa_section').hide();
    $('#honours_not_eligible').hide();
    setAdmissionDetailSectionsVisible(false);
  }

  function updateSemestersByClass() {
    var classVal = $("#class4").val();
    var selectedClassText = $("#class4 option:selected").text().toUpperCase();
    var semesterSelect = $('#semester_select');
    var currentVal = semesterSelect.val();

    if (!semesterSelect.data('original-options')) {
      var options = [];
      semesterSelect.find('option').each(function() {
        options.push({
          value: $(this).val(),
          text: $(this).text()
        });
      });
      semesterSelect.data('original-options', options);
    }

    var originalOptions = semesterSelect.data('original-options');
    semesterSelect.empty().append('<option value="">Select Semester</option>');

    if (!classVal || classVal === "") {
      return;
    }

    var allowedSems = [];
    if (selectedClassText === 'FY' || selectedClassText === 'FE') {
      allowedSems = ['1', '2'];
    } else if (selectedClassText === 'SY' || selectedClassText === 'SE') {
      allowedSems = ['3', '4'];
    } else if (selectedClassText === 'TY' || selectedClassText === 'TE') {
      allowedSems = ['5', '6'];
    } else if (selectedClassText === 'BE') {
      allowedSems = ['7', '8'];
    }

    $.each(originalOptions, function(index, opt) {
      if (opt.value === "") return;
      if (allowedSems.length === 0 || allowedSems.indexOf(opt.value) !== -1) {
        var selectedAttr = (opt.value === currentVal) ? 'selected' : '';
        semesterSelect.append('<option value="' + opt.value + '" ' + selectedAttr + '>' + opt.text + '</option>');
      }
    });
  }

  function updateDivisionsByClass() {
    var classVal = $("#class4").val();
    var divisionSelect = $('#batch4');
    var currentVal = divisionSelect.val();

    if (!divisionSelect.data('original-options')) {
      var options = [];
      divisionSelect.find('option').each(function() {
        options.push({
          value: $(this).val(),
          text: $(this).text()
        });
      });
      divisionSelect.data('original-options', options);
    }

    var originalOptions = divisionSelect.data('original-options');
    divisionSelect.empty().append('<option value="">Select Division</option>');

    if (!classVal || classVal === "") {
      return;
    }

    $.each(originalOptions, function(index, opt) {
      if (opt.value === "") return;
      var selectedAttr = (opt.value === currentVal) ? 'selected' : '';
      divisionSelect.append('<option value="' + opt.value + '" ' + selectedAttr + '>' + opt.text + '</option>');
    });
  }

  function updateTracksByClassAndSemester() {
    var classVal = $("#class4").val();
    var selectedClassText = $("#class4 option:selected").text().trim().toUpperCase();
    var semesterSelect = $('#semester_select');
    var semVal = semesterSelect.val();
    var deptVal = $('#department_select').val();
    var deptText = $("#department_select option:selected").text().trim().toUpperCase();
    var trackSelect = $('#specialization_track_select');
    var currentTrackVal = trackSelect.val();

    if (!trackSelect.data('master-tracks')) {
      var master = [
        { id: "1", name: "Honours Degree" },
        { id: "2", name: "Honours with Research" },
        { id: "3", name: "Minor Degree" },
        { id: "4", name: "Minor Multidisciplinary" }
      ];
      trackSelect.data('master-tracks', master);
    }

    var masterTracks = trackSelect.data('master-tracks');
    var isFY = (selectedClassText === 'FY' || selectedClassText === 'FE');
    var isBE = (selectedClassText === 'BE' || classVal === '7');
    var isSem7or8 = (semVal === '7' || semVal === '8');
    var isNonBeDept = (deptText === 'BCA' || deptText === 'MCA' || deptText === 'MBA' || deptVal === '11' || deptVal === '1' || deptVal === '14');

    // Rule: Honours with Research (Track 2) is available only to BE students in Semester 7 and Semester 8.
    var isResearchEligible = isBE && isSem7or8 && !isNonBeDept && !isFY;

    trackSelect.empty().append('<option value="">Select Specialization Track</option>');

    if (isFY) {
      if (currentTrackVal !== '') {
        trackSelect.val('');
        resetSpecializationConditionalUI();
      }
      return;
    }

    var preservedVal = '';
    $.each(masterTracks, function(_, track) {
      if (track.id === "2" && !isResearchEligible) {
        return; // Exclude Honours with Research
      }
      var isSelected = (String(track.id) === String(currentTrackVal));
      if (isSelected) {
        preservedVal = track.id;
      }
      trackSelect.append($('<option>', {
        value: track.id,
        text: track.name,
        selected: isSelected
      }));
    });

    if (currentTrackVal && currentTrackVal !== '' && preservedVal === '') {
      // Selection was invalidated (e.g. was Honours with Research and is now ineligible)
      trackSelect.val('');
      $('#specialization_select').empty().append('<option value="">Select Specialization</option>');
      $('#specialization_subject_select').empty().append('<option value="">Select Specialization Subject</option>');
      $('#specialization_subject_wrapper').hide();
      $('#research_sections_wrapper').hide();
      $('#research_component_i_id').val('');
      $('#research_core_vii').val('');
      $('#research_component_ii_id').val('');
      $('#research_core_viii').val('');
      updateTrackConditionalUI();
      loadSpecializations(false);
    }
  }

  $(document).ready(function() {
    updateSemestersByClass();
    updateDivisionsByClass();
    updateTracksByClassAndSemester();

    var initialTrack = <?php echo json_encode((string) ($admissionForm['specialization_track_id'] ?? '')); ?>;
    var initialSpec = <?php echo json_encode((string) ($admissionForm['specialization_id'] ?? '')); ?>;
    var initialSub = <?php echo json_encode((string) ($admissionForm['unaided_subject'] ?? '')); ?>;

    if (initialTrack !== '' && $('#specialization_track_select option[value="' + initialTrack + '"]').length > 0) {
      $('#specialization_track_select').val(initialTrack);
    }

    updateTrackConditionalUI();

    if ($('#department_select').val() && $('#specialization_track_select').val()) {
      loadSpecializations(true);
    }

    $('#class4').on('change', function() {
      updateSemestersByClass();
      updateDivisionsByClass();
      updateTracksByClassAndSemester();
      var selectedClassText = $("#class4 option:selected").text().toUpperCase();
      if (selectedClassText === 'FY' || selectedClassText === 'FE') {
        alert("Specialization is not offered for First Year (FY) students.");
        $('#specialization_track_select').val('');
        $('#specialization_select').empty().append('<option value="">Select Specialization</option>');
        $('#specialization_subject_select').empty().append('<option value="">Select Specialization Subject</option>');
        updateTrackConditionalUI();
        return;
      }
      loadSpecializations(false);
    });

    $('#department_select').on('change', function() {
      updateTracksByClassAndSemester();
      loadSpecializations(false);
    });

    $('#specialization_track_select').on('change', function() {
      updateTrackConditionalUI();
      loadSpecializations(false);
    });

    $('#specialization_select').on('change', function() {
      loadSpecializationSubjects(false);
      updateTrackConditionalUI();
    });

    $('#semester_select').on('change', function() {
      updateTracksByClassAndSemester();
      loadSpecializationSubjects(false);
      updateAllPreviousMarksUpload();
    });

    $('#cgpa').on('input keyup change blur', function() {
      updateTrackConditionalUI();
    });

    $('#minor_course_select').on('change', function() {
      var courseId = $(this).val();
      loadMinorSubjectsByCourse(courseId);
    });
  });
</script>
<style>
  .form-group .required-field {
    border-color: #ef4444;
  }

  .form-group .error-message {
    color: #ef4444;
    font-size: 11px;
    margin-top: 4px;
    display: block;
  }

  input:invalid {
    border-color: #ef4444;
  }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <section class="content-header">
    <h1><?php echo ($isEditMode && $sid > 0) ? 'Edit Student Admission' : 'Student Registration'; ?></h1>
    <ol class="breadcrumb">
      <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
      <li><a href="student-info.php">Students</a></li>
      <li class="active"><?php echo ($isEditMode && $sid > 0) ? 'Edit Admission' : 'Admission'; ?></li>
    </ol>
  </section>

  <section class="content">
    <?php if (!empty($admissionSuccess)) { ?>
      <div class="alert alert-success" style="margin-bottom: 15px;">
        <?php echo htmlspecialchars($admissionSuccess); ?>
      </div>
    <?php } ?>
    <form action="student_process.php" name="myform" method="POST" onsubmit="return validateform()" enctype="multipart/form-data">
      <?php echo DBController::getCsrfInputField(); ?>
      <?php if ($sid > 0 && $isEditMode) { ?>
        <input type="hidden" name="edit_student_id" value="<?php echo intval($sid); ?>">
      <?php } ?>
      <div class="box box-default" style="padding: 10px;">
        <div class="box-header with-border">
          <h3 class="box-title">OFFICIAL DETAILS:- </h3>
          <div class="box-tools pull-right">
            <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
          </div>
        </div>
        <div class="box-body">
          <div class="row">
            <div class="col-md-12">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Academic Year</label>
                  <select class="form-control select" name="academic" id="academic" style="width: 100%;" required>
                    <option value="">Select Academic Year</option>
                    <?php
                    // Fetch all batches from the database
                    $batch_result = $db_handle->query("SELECT session_id, session_name FROM `st_session_master` ORDER BY session_id DESC");
                    $allSessions = [];
                    $defaultSessionId = 0;
                    if ($batch_result) {
                      while ($row = $batch_result->fetch_assoc()) {
                        $allSessions[] = $row;
                        $cleanName = preg_replace('/\s+/', '', strtolower($row['session_name']));
                        if (strpos($cleanName, '2026-2027') !== false || (strpos($cleanName, '2026') !== false && strpos($cleanName, '2027') !== false)) {
                          $defaultSessionId = intval($row['session_id']);
                        }
                      }
                    }
                    if ($defaultSessionId === 0 && !empty($allSessions)) {
                      $defaultSessionId = 2; // Standard fallback for 2026-2027
                    }

                    foreach ($allSessions as $row) {
                      $id = intval($row['session_id']);
                      $name = htmlspecialchars($row['session_name']);
                      if (!empty($admissionForm['academic'])) {
                        $selected = ((string)$admissionForm['academic'] === (string)$id) ? 'selected' : '';
                      } else {
                        $selected = ($id === $defaultSessionId) ? 'selected' : '';
                      }
                      echo "<option value='{$id}' {$selected}>{$name}</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label>ERP ID <span style="color: red;">*</span></label>
                  <input type="text" name="registration_no" value="<?php echo htmlspecialchars($admissionForm['registration_no'] ?? ''); ?>" id="registration_no" onblur="ckeck_reg()" class="form-control" style="width: 100%;" required>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label>Roll No.</label>
                  <input type="text" name="roll_no" value="<?php echo htmlspecialchars($admissionForm['roll_no'] ?? ''); ?>" class="form-control" id="data421" style="width: 100%;" required>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Class <span style="color: red;">*</span></label>
                  <select class="form-control select" name="class" id="class4" class="class" style="width: 100%;" required>
                    <option value="">Select Class</option>
                    <?php
                    $result = $db_handle->conn->query("select * from st_class_master");
                    while ($row = $result->fetch_assoc()) {
                      $class_name = $row['class_name'];
                      $class_id = $row['class_id'];
                      $selected = (!empty($admissionForm['class']) && (string)$admissionForm['class'] === (string)$class_id) ? 'selected' : '';
                    ?>
                      <option value="<?php echo $class_id; ?>" <?php echo $selected; ?>><?php echo $class_name; ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label>Semester <span style="color: red;">*</span></label>
                  <select class="form-control" name="current_semester_id" id="semester_select" required>
                    <option value="">Select Semester</option>
                    <?php
                    // Make sure to use the correct table name: st_semester_master (not st_semester)
                    $result = $db_handle->conn->query("SELECT semester_id, semester_name FROM st_semester_master ORDER BY semester_id ASC");
                    if ($result && $result->num_rows > 0) {
                      while ($row = $result->fetch_assoc()) {
                        $selected = (!empty($admissionForm['current_semester_id']) && (string)$admissionForm['current_semester_id'] === (string)$row['semester_id']) ? 'selected' : '';
                        echo "<option value='{$row['semester_id']}' {$selected}>{$row['semester_name']}</option>";
                      }
                    } else {
                      // Fallback if table name is different
                      $result = $db_handle->conn->query("SELECT semester_id, semester_name FROM st_semester ORDER BY semester_id ASC");
                      while ($row = $result->fetch_assoc()) {
                        $selected = (!empty($admissionForm['current_semester_id']) && (string)$admissionForm['current_semester_id'] === (string)$row['semester_id']) ? 'selected' : '';
                        echo "<option value='{$row['semester_id']}' {$selected}>{$row['semester_name']}</option>";
                      }
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label>Division<span style="color: red;">*</span></label>
                  <select class="form-control select" name="batch" id="batch4" class="batch" onchange="display2()" style="width: 100%;" required>
                    <option value="">Select Division</option>
                    <?php
                    $result = $db_handle->conn->query("SELECT * from st_section_master");
                    while ($row = $result->fetch_assoc()) {
                      $section_name = $row['sections'];
                      $s_id = $row['id'];
                      $selected = (!empty($admissionForm['batch']) && (string)$admissionForm['batch'] === (string)$s_id) ? 'selected' : '';
                    ?>
                      <option value="<?php echo $s_id;  ?>" <?php echo $selected; ?>><?php echo $section_name;  ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
             <div class="col-md-4">
    <div class="form-group">
        <label>Graduating Year</label>
        <select class="form-control select" name="graduation_year" id="graduation_year" class="graduation_year" style="width: 100%;">
            <option value="">Select Year</option>
            <?php
            // Assuming batch_name contains the year (like "2024", "2025")
            $result = $db_handle->conn->query("SELECT * from st_batch_master ORDER BY batch_name");
            while ($row = $result->fetch_assoc()) {
                $batch_name = $row['batch_name'];
                $batch_id = $row['batch_id']; // or academic_year_id
                
                // Extract year from batch_name if it contains the year
                // Or use academic_year_id if it represents the year
              $selected = (!empty($admissionForm['graduation_year']) && (string)$admissionForm['graduation_year'] === (string)$batch_name) ? 'selected' : '';
              echo "<option value='{$batch_name}' {$selected}>{$batch_name}</option>";
            }
            ?>
        </select>
    </div>
</div>
            </div>

            <div class="col-md-12">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Department<span style="color: red;">*</span></label>
                  <select class="form-control select" name="department_id" id="department_select" class="batch" style="width: 100%;" required>
                    <option value="">Select Department</option>
                    <?php
                    $result = $db_handle->conn->query("SELECT * from st_department_master");
                    while ($row = $result->fetch_assoc()) {
                      $department_name = $row['department_name'];
                      $department_id = $row['department_id'];
                      $selected = (!empty($admissionForm['department_id']) && (string)$admissionForm['department_id'] === (string)$department_id) ? 'selected' : '';
                    ?>
                      <option value="<?php echo $department_id;  ?>" <?php echo $selected; ?>><?php echo $department_name;  ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Specialization Track<span style="color: red;">*</span></label>
                  <select class="form-control select" name="specialization_track_id" id="specialization_track_select" class="batch" style="width: 100%;" required>
                    <option value="">Select Specialization Track</option>
                    <?php
                    $initClass = intval($admissionForm['class'] ?? 0);
                    $initSem = intval($admissionForm['current_semester_id'] ?? 0);
                    $initDept = intval($admissionForm['department_id'] ?? 0);
                    $trackRes = $db_handle->conn->query("SELECT specialization_id, specialization_name FROM st_specialization_master WHERE is_track = 1 ORDER BY specialization_id ASC");
                    while ($tRow = $trackRes->fetch_assoc()) {
                      $tId = intval($tRow['specialization_id']);
                      $tName = $tRow['specialization_name'];
                      if ($tId === 2 && !$db_handle->isTrackEligible(2, $initClass, $initSem, $initDept)) {
                        continue;
                      }
                      $selected = (!empty($admissionForm['specialization_track_id']) && (string)$admissionForm['specialization_track_id'] === (string)$tId) ? 'selected' : '';
                      echo "<option value='{$tId}' {$selected}>" . htmlspecialchars($tName) . "</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4" id="specialization_name_wrapper">
                <div class="form-group">
                  <label>Specialization<span style="color: red;">*</span></label>
                  <select class="form-control select" name="specialization_id" id="specialization_select" class="batch" style="width: 100%;">
                    <option value="">Select Specialization</option>
                    <?php
                    if (!empty($admissionForm['department_id']) && !empty($admissionForm['specialization_track_id'])) {
                      $specOptions = $db_handle->getEligibleSpecializations(intval($admissionForm['department_id']), intval($admissionForm['specialization_track_id']), intval($admissionForm['class'] ?? 0));
                      foreach ($specOptions as $so) {
                        $soId = $so['specialization_id'];
                        $soName = $so['specialization_name'];
                        $selected = (!empty($admissionForm['specialization_id']) && (string)$admissionForm['specialization_id'] === (string)$soId) ? 'selected' : '';
                        echo '<option value="' . $soId . '" ' . $selected . '>' . htmlspecialchars($soName) . '</option>';
                      }
                    }
                    ?>
                  </select>
                </div>
              </div>
            </div>

            <!-- Specialization Subject & CGPA Row -->
            <div class="col-md-12">
              <div class="col-md-4" id="specialization_subject_wrapper" style="display: none;">
                <div class="form-group">
                  <label>Specialization Subject<span style="color: red;">*</span></label>
                  <select class="form-control select" name="unaided_subject" id="specialization_subject_select" class="batch" style="width: 100%;">
                    <option value="">Select Specialization Subject</option>
                    <?php
                    if (!empty($admissionForm['specialization_id']) && !empty($admissionForm['current_semester_id'])) {
                      $subjects = $db_handle->getEligibleSubjects(intval($admissionForm['specialization_id']), intval($admissionForm['current_semester_id']), intval($admissionForm['department_id'] ?? 0), intval($admissionForm['specialization_track_id'] ?? 0));
                      foreach ($subjects as $sub) {
                        $selected = (!empty($admissionForm['unaided_subject']) && (string)$admissionForm['unaided_subject'] === (string)$sub['subject_id']) ? 'selected' : '';
                        echo '<option value="' . $sub['subject_id'] . '" ' . $selected . '>' . htmlspecialchars($sub['subject_name']) . '</option>';
                      }
                    }
                    ?>
                  </select>
                </div>
              </div>

              <!-- CGPA Field -->
              <div class="col-md-4" id="cgpa_section" style="display: none;">
                <div class="form-group">
                  <label id="cgpa_label">Enter Your CGPA (Aggregate)<span style="color: red;">*</span></label>
                  <input type="text" name="cgpa" id="cgpa" class="form-control" value="<?php echo htmlspecialchars($admissionForm['cgpa'] ?? ''); ?>" placeholder="Enter CGPA" style="width: 100%;">
                </div>
              </div>

              <div class="col-md-4" id="honours_not_eligible" style="display: none; margin-top: 25px; color: #d9534f; font-weight: 600;">
                <i class="fa fa-exclamation-triangle"></i> Not eligible to register in Honours. Minimum CGPA Eligibility: 7.5
              </div>
            </div>

            <!-- Minor Multidisciplinary Section -->
            <div class="col-md-12" id="minor_multidisciplinary_section" style="display: none;">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Minor Course <span style="color: red;">*</span></label>
                  <select class="form-control select" name="minor_course_id" id="minor_course_select" style="width: 100%;">
                    <option value="">Select Minor Course</option>
                    <?php
                    $result = $db_handle->conn->query("SELECT * FROM st_minorcourse ORDER BY course_name");
                    if ($result && $result->num_rows > 0) {
                      while ($row = $result->fetch_assoc()) {
                        $course_id = $row['course_id'];
                        $course_name = $row['course_name'];
                        $selected = (!empty($admissionForm['minor_course_id']) && (string)$admissionForm['minor_course_id'] === (string)$course_id) ? 'selected' : '';
                        echo '<option value="' . $course_id . '" ' . $selected . '>' . $course_name . '</option>';
                      }
                    } else {
                      echo '<option value="">No courses available</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4" id="minor_subject_section" style="display: none;">
                <div class="form-group">
                  <label>Minor Subject <span style="color: red;">*</span></label>
                  <select class="form-control select" name="minor_subject_id" id="minor_subject_select" style="width: 100%;">
                    <option value="">Select Minor Subject</option>
                     <?php
                     if (!empty($admissionForm['minor_course_id'])) {
                       $course_id = intval($admissionForm['minor_course_id']);
                       $subjectResult = $db_handle->conn->query("SELECT subject_id, subject_name FROM st_minorsubject WHERE course_id = '$course_id' ORDER BY subject_name");
                       if ($subjectResult && $subjectResult->num_rows > 0) {
                         while ($subjectRow = $subjectResult->fetch_assoc()) {
                           $selected = (!empty($admissionForm['minor_subject_id']) && $admissionForm['minor_subject_id'] == $subjectRow['subject_id']) ? 'selected' : '';
                           echo '<option value="' . $subjectRow['subject_id'] . '" ' . $selected . '>' . htmlspecialchars($subjectRow['subject_name']) . '</option>';
                         }
                       }
                     }
                     ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Minor CGPA <span style="color: red;">*</span></label>
                  <input type="text" name="minor_cgpa" id="minor_cgpa" class="form-control" value="<?php echo htmlspecialchars($admissionForm['minor_cgpa'] ?? ''); ?>" placeholder="Enter Minor CGPA (0-10)" style="width: 100%;">
                </div>
              </div>
            </div>

            <!-- Conditional Research Components Section for Honors with Research -->
            <div class="col-md-12" id="research_sections_wrapper" style="display: none; margin-top: 15px; border: 1px solid #1abc9c; padding: 15px; border-radius: 5px;">
              <h4 style="color: #1abc9c; border-bottom: 1px solid #1abc9c; padding-bottom: 5px; margin-top: 0;"><i class="fa fa-flask"></i> Research Components (Honors with Research)</h4>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Research Component I (Open Elective II) <span style="color: red;">*</span></label>
                    <select class="form-control" name="research_component_i_id" id="research_component_i_id">
                      <option value="">Select Research Component I</option>
                      <?php
                      $resSub1 = $db_handle->conn->query("SELECT subject_id, subject_name FROM st_specialization_subject_master WHERE is_research_component = 1");
                      if ($resSub1) {
                        while ($srow1 = $resSub1->fetch_assoc()) {
                          $selected = (!empty($admissionForm['research_component_i_id']) && (string)$admissionForm['research_component_i_id'] === (string)$srow1['subject_id']) ? 'selected' : '';
                          echo "<option value='{$srow1['subject_id']}' {$selected}>" . htmlspecialchars($srow1['subject_name']) . "</option>";
                        }
                      }
                      ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Research Core Component - VII Sem (Text) <span style="color: red;">*</span></label>
                    <input type="text" name="research_core_vii" id="research_core_vii" class="form-control" value="<?php echo htmlspecialchars($admissionForm['research_core_vii'] ?? ''); ?>" placeholder="Enter VII Sem Research Core Component">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Research Component II (Open Elective III) <span style="color: red;">*</span></label>
                    <select class="form-control" name="research_component_ii_id" id="research_component_ii_id">
                      <option value="">Select Research Component II</option>
                      <?php
                      $resSub2 = $db_handle->conn->query("SELECT subject_id, subject_name FROM st_specialization_subject_master WHERE is_research_component = 1");
                      if ($resSub2) {
                        while ($srow2 = $resSub2->fetch_assoc()) {
                          $selected = (!empty($admissionForm['research_component_ii_id']) && (string)$admissionForm['research_component_ii_id'] === (string)$srow2['subject_id']) ? 'selected' : '';
                          echo "<option value='{$srow2['subject_id']}' {$selected}>" . htmlspecialchars($srow2['subject_name']) . "</option>";
                        }
                      }
                      ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Research Core Component - VIII Sem (Text) <span style="color: red;">*</span></label>
                    <input type="text" name="research_core_viii" id="research_core_viii" class="form-control" value="<?php echo htmlspecialchars($admissionForm['research_core_viii'] ?? ''); ?>" placeholder="Enter VIII Sem Research Core Component">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div id="below_eligibility_sections" style="display: none;">
        <div class="box box-default" id="personal_details_section" style="padding: 10px;">
          <div class="box-header with-border">
            <h3 class="box-title">PERSONAL DETAILS:- </h3>
            <div class="box-tools pull-right">
              <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-md-12">
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fname" id="full_name" value="<?php echo htmlspecialchars($admissionForm['fname'] ?? ''); ?>" class="form-control" autocomplete="name" style="width: 100%;" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>College Email <span style="color: red;">*</span></label>
                    <input type="email" name="email" id="college_email" class="form-control"
                      value="<?php echo htmlspecialchars($admissionForm['email'] ?? ''); ?>"
                      autocomplete="email"
                      placeholder="example@tcetmumbai.in" style="width: 100%;"
                      pattern="[a-zA-Z0-9._%+\-]+@tcetmumbai\.in"
                      title="Email must end with @tcetmumbai.in" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>Mobile</label>
                    <input type="text" pattern="^\d{10}$" class="form-control"
                      id="mobile" name="mobile" value="<?php echo htmlspecialchars($admissionForm['mobile'] ?? ''); ?>" autocomplete="tel" minlength="10" maxlength="10"
                      oninput="javascript: if (this.value.length > this.maxLength) this.value = this.value.slice(0, this.maxLength);"
                      placeholder="Mobile No." style="width: 100%;" />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="box box-default" id="upload_documents_section" style="padding: 10px;">
          <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-file-pdf-o"></i> Upload MarkSheets:- </h3>
            <p style="margin: 8px 0 0; color: #999; font-size: 12px;">Upload marksheets for all completed semesters</p>
            <div class="box-tools pull-right">
              <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div id="semester_uploads_container" style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
              <!-- Dynamic semester uploads will be inserted here -->
            </div>
            <div class="row" style="margin: 30px 0 0 0;">
              <div style="margin-top: 20px; text-align: center; display: flex; justify-content: center; gap: 8px;">
                <button type="submit" name="save" class="btn-erp-primary"><i class="fa fa-save"></i> <?php echo ($isEditMode && $sid > 0) ? 'Save Changes' : 'Register Student'; ?></button>
                <button type="reset" name="reset" class="btn-erp-secondary">Reset</button>
                <?php if ($isEditMode && $sid > 0) { ?>
                  <a href="student-info.php" class="btn-erp-secondary"><i class="fa fa-arrow-left"></i> Cancel / Back to Directory</a>
                <?php } ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  </section>
</div>

<style>
  .semester-upload-card {
    background: white;
    border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 6px;
    padding: 14px;
    margin-bottom: 12px;
    transition: all 0.2s ease;
  }

  .semester-upload-card:hover {
    border-color: var(--erp-primary, #423cbc);
    box-shadow: 0 2px 8px rgba(66, 60, 188, 0.1);
  }

  .semester-upload-card.completed {
    border-color: #bbf7d0;
    background: #f0fdf4;
  }

  .semester-badge {
    display: inline-block;
    background: var(--erp-primary, #423cbc);
    color: white;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    margin-right: 10px;
    min-width: 70px;
    text-align: center;
  }

  .semester-badge.completed {
    background: #16a34a;
  }

  .semester-label {
    font-weight: 600;
    color: #2f3b45;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .file-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .file-input-wrapper input[type="file"] {
    flex: 1;
    padding: 10px 12px;
    border: 2px dashed #cbd5e1;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .file-input-wrapper input[type="file"]:hover {
    border-color: #2563eb;
    background: #f0f9ff;
  }

  .file-input-label {
    color: #64748b;
    font-size: 12px;
    margin-top: 6px;
  }

  .upload-icon {
    color: #2563eb;
    font-size: 18px;
  }
</style>

<script>
  // Show all previous semester marksheets with improved UI
  function updateAllPreviousMarksUpload() {
    var selText = $('#semester_select option:selected').text() || '';
    var numMatch = selText.match(/(\d+)/);
    var currentSem = numMatch ? parseInt(numMatch[1], 10) : parseInt($('#semester_select').val(), 10);

    // Clear previous dynamic content
    $('#semester_uploads_container').empty();

    if (!currentSem || currentSem <= 1) {
      $('#semester_uploads_container').html('<p style="color: #999; text-align: center; padding: 20px;">No previous semesters to upload</p>');
      return;
    }

    // Create rows for all previous semesters (1 to currentSem - 1)
    var html = '';
    for (var i = 1; i < currentSem; i++) {
      var inputName = 'mark-list' + i;
      var cardClass = 'semester-upload-card';
      var badgeClass = 'semester-badge';

      html += '<div class="' + cardClass + '" id="sem_card_' + i + '">';
      html += '<div class="semester-label">';
      html += '<span class="' + badgeClass + '">Semester ' + i + '</span>';
      html += '<span style="color: #94a3b8; font-weight: 400;">Upload marksheet</span>';
      html += '</div>';
      html += '<div class="file-input-wrapper">';
      html += '<i class="fa fa-cloud-upload upload-icon"></i>';
      html += '<input type="file" class="form-control semester-file-input" name="' + inputName + '" accept=".pdf,.jpg,.jpeg,.png">';
      html += '</div>';
      html += '<p class="file-input-label">Accepted formats: PDF, JPG, JPEG, PNG (Max 10MB)</p>';
      html += '</div>';
    }

    $('#semester_uploads_container').html(html);

    // Add event listener for file selection to update card styling
    $('.semester-file-input').on('change', function() {
      var cardId = $(this).closest('.semester-upload-card').attr('id');
      if ($(this).val() !== '') {
        $(this).closest('.semester-upload-card').addClass('completed').find('.semester-badge').addClass('completed');
      } else {
        $(this).closest('.semester-upload-card').removeClass('completed').find('.semester-badge').removeClass('completed');
      }
    });
  }

  $(document).ready(function() {
    // Bind change event
    $('#semester_select').on('change', function() {
      updateAllPreviousMarksUpload();
    });

    // Initialize on page load if semester already selected
    updateAllPreviousMarksUpload();
  });
</script>

</div>
<?php include "header/footer.php"; ?>
