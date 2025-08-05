
<?php
// Enable error reporting (disable on production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "connection.php";

// Fetch school data
$school_id = $_GET['school_id'] ?? '';
$school_name = "No school selected";
$school_gso_registered = [];
$exam_dates_gco = [];
$exam_dates_gso = [];
$exam_dates_gflo = [];

if ($school_id) {
    $stmt = $conn->prepare("SELECT school_name, gso_registered, exam_dates_gco, exam_dates_gso, exam_dates_gflo FROM school_registrations WHERE school_id = ?");
    $stmt->bind_param("s", $school_id);
    $stmt->execute();
    $stmt->bind_result($fetched_school_name, $fetched_gso_registered, $fetched_gco_dates, $fetched_gso_dates, $fetched_gflo_dates);

    if ($stmt->fetch()) {
        $school_name = $fetched_school_name;
        $school_gso_registered = array_map('trim', explode(',', $fetched_gso_registered));
        $exam_dates_gco = array_filter(array_map('trim', explode(',', $fetched_gco_dates)));
        $exam_dates_gso = array_filter(array_map('trim', explode(',', $fetched_gso_dates)));
        $exam_dates_gflo = array_filter(array_map('trim', explode(',', $fetched_gflo_dates)));
    }
    $stmt->close();
}

// Stop execution if invalid school_id
if ($school_id && $school_name === "No school selected") {
    die("Invalid School ID.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name = $_POST['student_name'] ?? '';
    $salutation = $_POST['salutation'] ?? '';
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_contact = $_POST['parent_contact'] ?? '';
    $parent_email = $_POST['parent_email'] ?? '';
    $school_id = $_POST['school_id'] ?? '';
    $city = $_POST['city'] ?? '';
    $grade = $_POST['grade'] ?? '';
    $section = $_POST['section'] ?? '';
    $gso_registered = isset($_POST['gso_registered']) ? implode(', ', $_POST['gso_registered']) : '';

    // Generate student_id
    $prefix = $school_id;
    $student_id = '';

   $query = $conn->prepare("SELECT student_id FROM india_registration WHERE student_id LIKE CONCAT(?, '-%') COLLATE utf8mb4_general_ci ORDER BY student_id DESC LIMIT 1");
  $query->bind_param("s", $prefix);
    $query->execute();
    $query->bind_result($last_id);
    $query->fetch();
    $query->close();

    $next_number = $last_id ? intval(substr($last_id, strlen($prefix) + 1)) + 1 : 1;
    $student_id = sprintf("%s-%04d", $prefix, $next_number);

    // ✅ Insert into database with section
    $stmt = $conn->prepare("INSERT INTO india_registration 
        (student_id, student_name, parent_name, parent_contact, parent_email, school_name, country, city, grade, section, gso_registered) 
        VALUES (?, ?, ?, ?, ?, ?, 'India', ?, ?, ?, ?)");

    // ✅ Bind parameters (11 values, 11 's')
    $stmt->bind_param("ssssssssss", $student_id, $student_name, $parent_name, $parent_contact, $parent_email, $school_name, $city, $grade, $section, $gso_registered);

    if ($stmt->execute()) {
        echo "<div class='thankyou-overlay'>
        <div class='thankyou-content'>
            <img src='assets/Global-Skill-Olympiads-Final.png' alt='School Logo' class='thankyou-logo'>
            <div class='thankyou-text'>
                <h2>Thank you for registering for Global Skill Olympiad!</h2>
                <p>Your registration has been received.<br>
                <strong>Your Student ID:</strong> <span style='color:#10b981;font-weight:bold;'>$student_id</span><br>
                We look forward to your participation!</p>
            </div>
        </div>
        </div>
        <style>
            body, .thankyou-overlay {
              min-height: 100vh;
              background-image: url('assets/GSO_FormDesktop.jpg');
              background-size: cover;
              background-position: center;
              background-attachment: fixed;
              margin: 0;
              padding: 0;
            }
            .thankyou-overlay {
              position: fixed; top: 0; left: 0; right: 0; bottom: 0;
              display: flex; align-items: center; justify-content: center;
              z-index: 9999;
              background: rgba(30, 23, 90, 0.60);
            }
            .thankyou-content {
              display: flex;
              flex-direction: column;
              align-items: center;
              background: rgba(255,255,255,0.95);
              border-radius: 18px;
              box-shadow: 0 8px 32px rgba(44, 62, 80, 0.18);
              padding: 48px 36px 36px 36px;
              max-width: 400px;
              width: 90vw;
              text-align: center;
            }
            .thankyou-logo {
              width: 120px;
              height: auto;
              margin-bottom: 24px;
              filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
            }
            .thankyou-text h2 {
              color: #10175a;
              font-size: 1.5rem;
              font-weight: 700;
              margin-bottom: 12px;
            }
            .thankyou-text p {
              color: #374151;
              font-size: 1.1rem;
              margin-bottom: 0;
            }
            @media (max-width: 600px) {
              .thankyou-content { padding: 28px 10px 20px 10px; }
              .thankyou-logo { width: 80px; margin-bottom: 16px; }
              .thankyou-text h2 { font-size: 1.1rem; }
              .thankyou-text p { font-size: 0.95rem; }
            }
        </style>
        <script>setTimeout(function() {
            document.querySelector('.thankyou-overlay').style.display = 'none';
            window.location.href = 'index.php';
        }, 5000);</script>";

        exit;
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>



<html>
<head>
  <title>Student Registration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <style>
   * {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  min-height: 100vh;
  background-image: url('assets/GSO_FormDesktop.jpg');
  background-size: cover;
  background-position: center;
  background-attachment: fixed;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Montserrat', Arial, sans-serif;
  padding: 20px;
}

.logo-container {
  text-align: center;
  color: white;
  z-index: 2;
}

.logo-container img {
  max-width: 300px;
  height: auto;
  margin-bottom: 20px;
  filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
}

.logo-container h1 {
  font-size: 2.5rem;
  font-weight: 700;
  margin-bottom: 10px;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.logo-container p {
  font-size: 1.2rem;
  font-weight: 300;
  opacity: 0.9;
  text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}
        
/* Form Container */
form {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  width: 100%;
  max-width: 500px;
  border-radius: 20px;
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
  padding: 40px 30px 30px 30px;
  position: relative;
  border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Form Title */
form h2 {
  text-align: center;
  color: #1a1a2e;
  font-size: 1.8rem;
  font-weight: 700;
  margin-bottom: 8px;
  letter-spacing: 0.5px;
}

/* Form Subtitle */
form .subtitle {
  text-align: center;
  color: #64748b;
  font-size: 0.9rem;
  font-weight: 400;
  margin-bottom: 30px;
  line-height: 1.4;
}

/* Form Labels */
form label {
  display: block;
  color: #374151;
  font-size: 0.9rem;
  margin-bottom: 8px;
  font-weight: 500;
  margin-left: 4px;
}

/* Modern Input Fields */
form input[type="text"],
form input[type="email"],
form input[type="number"],
form input[type="password"],
form textarea,
form select {
  width: 100%;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #ffffff;
  padding: 14px 16px;
  font-size: 1rem;
  margin-bottom: 20px;
  outline: none;
  transition: all 0.3s ease;
  color: #1a1a2e;
  font-family: inherit;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

/* Placeholder Styling */
form input::placeholder,
form textarea::placeholder {
  color: #94a3b8;
  font-weight: 400;
}

/* Focus States */
form input:focus,
form textarea:focus,
form select:focus {
  border-color: #4f46e5;
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
  transform: translateY(-1px);
}

/* Select Dropdown Styling */
form select {
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg fill='none' stroke='%23666' stroke-width='2' viewBox='0 0 24 24'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 12px center;
  background-size: 16px 16px;
  padding-right: 40px;
}

form select:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background-color: #f8fafc;
}

form select option {
  background: #fff;
  color: #1a1a2e;
  padding: 10px;
}

/* Submit Button */
form button[type="submit"],
form .submit-btn {
  width: 100%;
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  color: #ffffff;
  font-weight: 700;
  font-size: 1.1rem;
  border: none;
  border-radius: 12px;
  padding: 16px 0;
  margin: 20px 0 0 0;
  box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
  cursor: pointer;
  transition: all 0.3s ease;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}

form button[type="submit"]:hover,
form .submit-btn:hover {
  background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
  box-shadow: 0 6px 20px rgba(245, 158, 11, 0.6);
  transform: translateY(-2px);
}

form button[type="submit"]:active,
form .submit-btn:active {
  transform: translateY(0);
}

/* Checkbox Styling */
form input[type="checkbox"] {
  margin-right: 12px;
  width: 18px;
  height: 18px;
  accent-color: #f59e0b;
  border-radius: 4px;
  margin-bottom: 0;
}

/* Olympiad Options */
.olympiad-option,
.checkbox-item {
  margin-bottom: 24px;
  padding: 16px;
  background: rgba(255, 255, 255, 0.5);
  border-radius: 12px;
  border: 1px solid rgba(255, 255, 255, 0.3);
  transition: all 0.3s ease;
}

.olympiad-option:hover,
.checkbox-item:hover {
  background: rgba(255, 255, 255, 0.7);
  transform: translateY(-1px);
}

.olympiad-option label,
.checkbox-item label {
  display: flex;
  align-items: center;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 600;
  color: #1a1a2e;
  margin-bottom: 0;
  padding: 4px 0;
}

.olympiad-option input[type="checkbox"],
.checkbox-item input[type="checkbox"] {
  margin-right: 12px;
  transform: scale(1.2);
}

/* Date Information */
.olympiad-dates {
  margin-left: 30px;
  margin-top: 12px;
  padding: 16px;
  background: rgba(79, 70, 229, 0.1);
  border-left: 4px solid #4f46e5;
  border-radius: 8px;
  color: #374151;
  font-size: 0.9rem;
  line-height: 1.6;
}

.olympiad-dates strong {
  color: #4f46e5;
  display: block;
  margin-bottom: 12px;
  font-weight: 600;
}

/* Exam Date Selection Styling */
.exam-date-selection {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.exam-date-option {
  display: flex;
  align-items: center;
  padding: 8px 12px;
  background: rgba(255, 255, 255, 0.8);
  border-radius: 8px;
  transition: background 0.2s ease;
}

.exam-date-option:hover {
  background: rgba(255, 255, 255, 0.95);
}

.exam-date-option input[type="radio"] {
  margin-right: 10px;
  accent-color: #4f46e5;
  transform: scale(1.1);
  margin-bottom: 0;
}

.exam-date-option label {
  cursor: pointer;
  flex-grow: 1;
  font-weight: 500;
  color: #374151;
  margin-bottom: 0;
  padding: 0;
  font-size: 0.9rem;
}

/* Checkbox Group */
.checkbox-group {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-top: 14px;
}

/* Hidden Class */
.hidden {
  display: none;
}

/* Responsive Design */
@media (max-width: 768px) {
  body {
    padding: 15px;
  }
  
  form {
    max-width: 100%;
    padding: 30px 20px 25px 20px;
    border-radius: 16px;
  }
  
  form h2 {
    font-size: 1.5rem;
    margin-bottom: 6px;
  }
  
  form label {
    font-size: 0.85rem;
    margin-bottom: 6px;
  }
  
  form input[type="text"],
  form input[type="email"],
  form input[type="number"],
  form input[type="password"],
  form textarea,
  form select {
    font-size: 0.95rem;
    padding: 12px 14px;
    margin-bottom: 18px;
  }
  
  form button[type="submit"],
  form .submit-btn {
    font-size: 1rem;
    padding: 14px 0;
    margin-top: 16px;
  }
  
  .olympiad-option,
  .checkbox-item {
    margin-bottom: 20px;
    padding: 12px;
  }
  
  .olympiad-dates {
    margin-left: 20px;
    padding: 12px;
    font-size: 0.85rem;
  }
}

@media (max-width: 480px) {
  form {
    padding: 25px 15px 20px 15px;
    border-radius: 12px;
  }
  
  form h2 {
    font-size: 1rem;
    margin-bottom: 10px;
  }
  form h3 {
    margin-bottom: 10px;
    font-size: 0.8rem;
    font-weight: 100;
  }
  
  form input[type="text"],
  form input[type="email"],
  form input[type="number"],
  form input[type="password"],
  form textarea,
  form select {
    font-size: 0.9rem;
    padding: 10px 12px;
    margin-bottom: 15px;
  }
  
  form select {
    padding-right: 35px;
    background-size: 14px 14px;
  }
  
  .olympiad-option,
  .checkbox-item {
    padding: 10px;
  }
  
  .olympiad-dates {
    margin-left: 0;
    font-size: 0.8rem;
  }
}

/* Enhanced Visual Effects */
form input:hover,
form textarea:hover,
form select:hover {
  border-color: #cbd5e1;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

/* Validation Styles */
form input:valid:not(:placeholder-shown) {
  border-color: #10b981;
}

form input:invalid:not(:placeholder-shown) {
  border-color: #ef4444;
}

/* Animation for form appearance */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

form {
  animation: fadeInUp 0.6s ease-out;
}

/* Glassmorphism effect enhancement */
form::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
  border-radius: 20px;
  pointer-events: none;
}

/* Accessibility improvements */
@media (prefers-reduced-motion: reduce) {
  * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}

/* High contrast mode */
@media (prefers-contrast: high) {
  form {
    background: rgba(255, 255, 255, 0.98);
    border: 2px solid #000;
  }
  
  form input,
  form select,
  form textarea {
    border: 2px solid #000;
  }
  
  form button[type="submit"] {
    border: 2px solid #000;
  }
}

.main-container {
  display: flex;
  align-items: center; /* Center items vertically on desktop */
  justify-content: flex-end; /* Shift content to the right on desktop */
  gap: 144px; /* Further increase gap for more right shift */
  width: 100vw;
  max-width: 1600px; /* Prevents the container from stretching too much on large screens */
  height: 100vh;
  margin: 0 auto;
}
.left-side {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100%;
  margin-left: 80px; /* Move logo more to the right on desktop */
}
.right-side {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: center; /* Center form vertically with logo */
  height: 100vh;
}
.form-scrollable {
  width: 100%;
  max-width: 500px;
  height: 90vh;
  overflow-y: auto;
}
@media (max-width: 768px) {
  .main-container {
    flex-direction: column;
    align-items: center;
    gap: 24px;
    height: auto;
    min-height: 100vh;
    width: 100vw;
  }
  .left-side, .right-side {
    position: static !important;
    width: 100%;
    height: auto;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  .right-side {
    align-items: flex-start;
  }
  .form-scrollable {
    max-width: 100%;
    height: auto;
    min-height: unset;
    overflow-y: visible;
    margin-bottom: 24px;
  }
  .logo-container img {
    max-width: 180px;
    margin-bottom: 10px;
  }
  .left-side {
    margin-left: 0; /* Remove margin on mobile */
  }
}

  </style>
  
</head>
<body>
    <div class="main-container">
        <div class="left-side">
            <div class="logo-container">
                <!-- Replace with your logo image -->
                <img src="assets/GSO_white.png" alt="School Logo">
            </div>
        </div>
        <div class="right-side">
            <div class="form-scrollable">
                <form method="POST">
    <h2>Student Registration Form</h2>

    <h3>Last date to register for the Olympiad is 30th July 2025</h3>
    <h2 style="color: #c9a44e;"><?php echo htmlspecialchars($school_name); ?></h2>

    <input type="hidden" name="school_id" value="<?= $school_id ?>">
    
    <input type="text" name="student_name" placeholder="Student full name" required />
    
    <label for="salutation"> </label>
    <select name="salutation" id="salutation" required>
      <option value="" disabled selected> Salutation</option>
      <option value="Mr.">Mr.</option>
      <option value="Ms.">Ms.</option>
      
    </select>
    <input type="text" name="parent_name" placeholder="Parent full name" required />
    <input type="number" name="parent_contact" placeholder="Parent Contact" required pattern="[0-9]{10}" minlength="10" maxlength="10" oninput="if(this.value.length>10)this.value=this.value.slice(0,10);" />
    <input type="email" name="parent_email" placeholder="Parent Email" required />
    <input type="text" name="city" placeholder="City" required />
    
    <label for="grade">Select Grade</label>
    <select name="grade" id="grade" required>
      <option value="" disabled selected>Select Grade</option>
      <?php for ($i = 1; $i <= 9; $i++) {
        echo "<option value='$i'>Grade $i</option>";
      } ?>
    </select>
    <input type="text" name="section" placeholder="Section" />
    

    <div class="checkbox-group" id="gso-options">
  <?php if (in_array('Global Communication Olympiad', $school_gso_registered)): ?>
    <div class="checkbox-item" data-min="1" data-max="9">
      <input type="checkbox" id="gco" name="gso_registered[]" value="Global Communication Olympiad">
      <label for="gco">🗣️ Global Communication Olympiad</label>
    </div>
  <?php endif; ?>

  <?php if (in_array('Global STEM Olympiad', $school_gso_registered)): ?>
    <div class="checkbox-item" data-min="3" data-max="9">
      <input type="checkbox" id="stem" name="gso_registered[]" value="Global STEM Olympiad">
      <label for="stem">🧠 Global STEM Olympiad</label>
    </div>
  <?php endif; ?>
  
<?php
if (in_array('Global Financial Literacy Olympiad', $school_gso_registered)): ?>
  <div class="checkbox-item" data-min="1" data-max="9">
    <input type="checkbox" id="finance" name="gso_registered[]" value="Global Financial Literacy Olympiad">
    <label for="finance">💰 Global Financial Literacy Olympiad</label>
  </div>
<?php endif; ?>
</div>

    <button type="submit" class="submit-btn">Submit</button>
  </form>
            </div>
        </div>
    </div>

  <script>
    const gradeSelect = document.getElementById('grade');
    const gsoOptions = document.querySelectorAll('.checkbox-item');

    // Toggle exam dates visibility when olympiad is selected/deselected
    function toggleDates(checkbox) {
      const olympiadOption = checkbox.closest('.checkbox-item');
      const datesDiv = olympiadOption.querySelector('.olympiad-dates');
      
      if (checkbox.checked) {
        datesDiv.classList.remove('hidden');
        olympiadOption.style.background = 'rgba(255, 255, 255, 0.8)';
        olympiadOption.style.borderColor = '#4f46e5';
      } else {
        datesDiv.classList.add('hidden');
        olympiadOption.style.background = 'rgba(255, 255, 255, 0.5)';
        olympiadOption.style.borderColor = 'rgba(255, 255, 255, 0.3)';
      }
    }

    function updateGSOVisibility() {
      const grade = parseInt(gradeSelect.value);
      
      if (isNaN(grade)) {
        // If no grade selected, hide all olympiads
        gsoOptions.forEach(item => {
          item.style.display = 'none';
        });
        return;
      }

      gsoOptions.forEach(item => {
        const min = parseInt(item.dataset.min);
        const max = parseInt(item.dataset.max);
        
        if (grade >= min && grade <= max) {
          item.style.display = 'flex';
        } else {
          item.style.display = 'none';
          
          // Uncheck olympiad when grade doesn't match
          const olympiadCheckbox = item.querySelector('input[name="gso_registered[]"]');
          const datesDiv = item.querySelector('.olympiad-dates');
          
          if (olympiadCheckbox) {
            olympiadCheckbox.checked = false;
            // Hide dates and reset styling
            if (datesDiv) {
              datesDiv.classList.add('hidden');
            }
            item.style.background = 'rgba(255, 255, 255, 0.5)';
            item.style.borderColor = 'rgba(255, 255, 255, 0.3)';
          }
        }
      });
    }

    // Form validation - only check if olympiad is selected
    document.querySelector('form').addEventListener('submit', function(e) {
      const studentName = document.querySelector('input[name="student_name"]').value.trim();
      const parentName = document.querySelector('input[name="parent_name"]').value.trim();
      const parentContact = document.querySelector('input[name="parent_contact"]').value.trim();
      const parentEmail = document.querySelector('input[name="parent_email"]').value.trim();
      const city = document.querySelector('input[name="city"]').value.trim();
      const grade = document.getElementById('grade').value;
      const section = document.querySelector('input[name="section"]').value.trim();
      const salutation = document.getElementById('salutation').value;
      const selectedOlympiads = document.querySelectorAll('input[name="gso_registered[]"]:checked');

      if (!studentName) {
        alert('Please enter the student name.');
        e.preventDefault(); return false;
      }
      if (!parentName) {
        alert('Please enter the parent name.');
        e.preventDefault(); return false;
      }
      if (!parentContact) {
        alert('Please enter the parent contact.');
        e.preventDefault(); return false;
      }
      if (!/^\d{10}$/.test(parentContact)) {
        alert('Parent contact must be exactly 10 digits.');
        e.preventDefault(); return false;
      }
      if (!parentEmail || !/^\S+@\S+\.\S+$/.test(parentEmail)) {
        alert('Please enter a valid parent email.');
        e.preventDefault(); return false;
      }
      if (!city) {
        alert('Please enter the city.');
        e.preventDefault(); return false;
      }
      if (!grade) {
        alert('Please select a grade.');
        e.preventDefault(); return false;
      }
      if (!section) {
        alert('Please enter the section.');
        e.preventDefault(); return false;
      }
      if (!salutation) {
        alert('Please select the salutation.');
        e.preventDefault(); return false;
      }
      if (selectedOlympiads.length === 0) {
        alert('Please select at least one Olympiad to participate in.');
        e.preventDefault(); return false;
      }
    });

    // Initialize event listeners
    gradeSelect.addEventListener('change', updateGSOVisibility);
    window.addEventListener('DOMContentLoaded', function() {
      updateGSOVisibility(); // Hide all olympiads initially if no grade selected
    });
  </script>
</body>
</html>