<?php
// index.php - Complete Attendance System with Enhanced Department Course Management
require_once 'database.php';
session_start();

// Helper Functions
function sendSMS($phone, $message)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO sms_logs (phone, message, type) VALUES (?, ?, 'attendance')");
        $stmt->execute([$phone, $message]);
    } catch (PDOException $e) {
    }
    $log_file = 'sms_log.txt';
    $log_entry = date('Y-m-d H:i:s') . " - To: $phone - Message: " . str_replace("\n", " ", $message) . "\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    return true;
}

function getCurrentSemester()
{
    $month = date('n');
    return ($month >= 1 && $month <= 6) ? 2 : 1;
}

function getCurrentAcademicYear()
{
    $year = date('Y');
    $month = date('n');
    return ($month >= 7) ? $year . '/' . ($year + 1) : ($year - 1) . '/' . $year;
}

function getDayOfWeek($date = null)
{
    if ($date === null) $date = date('Y-m-d');
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    return $days[date('w', strtotime($date))];
}

function getAttendanceColor($percentage)
{
    if ($percentage >= 85) return '#28a745';
    if ($percentage >= 70) return '#17a2b8';
    if ($percentage >= 50) return '#ffc107';
    if ($percentage >= 30) return '#fd7e14';
    return '#dc3545';
}

function getStatusBadge($status)
{
    $badges = [
        'present' => '<span class="badge badge-present"><i class="fas fa-check-circle"></i> Present</span>',
        'late' => '<span class="badge badge-late"><i class="fas fa-clock"></i> Late</span>',
        'absent' => '<span class="badge badge-absent"><i class="fas fa-times-circle"></i> Absent</span>',
        'excused' => '<span class="badge badge-excused"><i class="fas fa-file-alt"></i> Excused</span>'
    ];
    return $badges[$status] ?? $badges['present'];
}

function getAcademicYears()
{
    $current_year = date('Y');
    $years = [];
    for ($i = 0; $i < 5; $i++) {
        $year = $current_year - $i;
        $years[] = $year . '/' . ($year + 1);
    }
    return $years;
}

function getSemesters()
{
    return [1, 2];
}

function getStudentYears()
{
    return [
        1 => '1st Year',
        2 => '2nd Year',
        3 => '3rd Year',
        4 => '4th Year',
        5 => '5th Year'
    ];
}

// Department-wise course data based on IT Curriculum
function getDepartmentCourses($department_id, $year_level = null, $semester = null)
{
    global $pdo;

    // IT Department Courses (Year 1-4)
    $it_courses = [
        1 => [ // Year 1
            1 => [ // Semester 1
                ['code' => 'Math101', 'name' => 'Basic Mathematics for Natural Sciences', 'credits' => 3],
                ['code' => 'EnLa101', 'name' => 'Communicative English Skills I', 'credits' => 3],
                ['code' => 'GeES101', 'name' => 'Geography of Ethiopia and the Horn', 'credits' => 3],
                ['code' => 'Phys101', 'name' => 'General Physics', 'credits' => 3],
                ['code' => 'Psyc101', 'name' => 'General Psychology and Life Skills', 'credits' => 3],
                ['code' => 'LoCT101', 'name' => 'Critical Thinking', 'credits' => 3]
            ],
            2 => [ // Semester 2
                ['code' => 'EmTe101', 'name' => 'Introduction to Emerging Technologies', 'credits' => 3],
                ['code' => 'EnLa102', 'name' => 'Communicative English Skills II', 'credits' => 3],
                ['code' => 'Hist101', 'name' => 'History of Ethiopia and the Horn', 'credits' => 3],
                ['code' => 'CoSc101', 'name' => 'Basic Computer Programming', 'credits' => 3],
                ['code' => 'Math102', 'name' => 'Applied Mathematics', 'credits' => 3],
                ['code' => 'MCiE101', 'name' => 'Moral and Civic Education', 'credits' => 2]
            ]
        ],
        2 => [ // Year 2
            1 => [ // Semester 1
                ['code' => 'Gltr201', 'name' => 'Global Trends and International Relations', 'credits' => 2],
                ['code' => 'Incl201', 'name' => 'Inclusiveness', 'credits' => 2],
                ['code' => 'ITec204', 'name' => 'Fundamentals of Programming II', 'credits' => 3],
                ['code' => 'ITec207', 'name' => 'Fundamentals of Database Systems', 'credits' => 3],
                ['code' => 'Stat217', 'name' => 'Introduction to Statistics', 'credits' => 3],
                ['code' => 'Eeng216', 'name' => 'Fundamentals of Electricity and Electronics', 'credits' => 3]
            ],
            2 => [ // Semester 2
                ['code' => 'ITec202', 'name' => 'Operating Systems', 'credits' => 3],
                ['code' => 'ITec204', 'name' => 'Computer Organization and Architecture', 'credits' => 3],
                ['code' => 'ITec210', 'name' => 'Data Communication and Computer Networks', 'credits' => 3],
                ['code' => 'ITec205', 'name' => 'Data Structure and Algorithms', 'credits' => 3],
                ['code' => 'Math218', 'name' => 'Discrete Mathematics', 'credits' => 3],
                ['code' => 'ITec209', 'name' => 'Internet Programming I', 'credits' => 3]
            ]
        ],
        3 => [ // Year 3
            1 => [ // Semester 1
                ['code' => 'ITec306', 'name' => 'System Analysis and Design', 'credits' => 3],
                ['code' => 'ITec312', 'name' => 'Multimedia Systems', 'credits' => 3],
                ['code' => 'ITec305', 'name' => 'Object Oriented Programming in Java', 'credits' => 3],
                ['code' => 'ITec309', 'name' => 'Internet Programming II', 'credits' => 3],
                ['code' => 'ITec307', 'name' => 'Advanced Database Systems', 'credits' => 3],
                ['code' => 'ITec303', 'name' => 'Computer Maintenance and Technical Support', 'credits' => 4]
            ],
            2 => [ // Semester 2
                ['code' => 'ITec310', 'name' => 'Introduction to Distributed Systems', 'credits' => 3],
                ['code' => 'ITec308', 'name' => 'Information Technology Project Management', 'credits' => 3],
                ['code' => 'ITec315', 'name' => 'Event-Driven Programming', 'credits' => 3],
                ['code' => 'ITec316', 'name' => 'Information Storage and Retrieval', 'credits' => 3],
                ['code' => 'ITec317', 'name' => 'Advanced Programming', 'credits' => 3],
                ['code' => 'ITec318', 'name' => 'Mobile Application Development', 'credits' => 3]
            ]
        ],
        4 => [ // Year 4
            1 => [ // Semester 1
                ['code' => 'ITec401', 'name' => 'Network Security', 'credits' => 3],
                ['code' => 'ITec402', 'name' => 'Cloud Computing', 'credits' => 3],
                ['code' => 'ITec403', 'name' => 'IT Service Management', 'credits' => 3],
                ['code' => 'ITec404', 'name' => 'Research Methodology', 'credits' => 3],
                ['code' => 'ITec405', 'name' => 'E-Business', 'credits' => 3],
                ['code' => 'ITec406', 'name' => 'Senior Project I', 'credits' => 3]
            ],
            2 => [ // Semester 2
                ['code' => 'ITec407', 'name' => 'IT Governance', 'credits' => 3],
                ['code' => 'ITec408', 'name' => 'Cyber Security', 'credits' => 3],
                ['code' => 'ITec409', 'name' => 'Data Science', 'credits' => 3],
                ['code' => 'ITec410', 'name' => 'Internet of Things', 'credits' => 3],
                ['code' => 'ITec411', 'name' => 'Senior Project II', 'credits' => 4],
                ['code' => 'ITec412', 'name' => 'Internship', 'credits' => 4]
            ]
        ]
    ];

    // CS Department Courses
    $cs_courses = [
        1 => [
            1 => [
                ['code' => 'CS101', 'name' => 'Introduction to Computer Science', 'credits' => 3],
                ['code' => 'CS102', 'name' => 'Programming Fundamentals', 'credits' => 3],
                ['code' => 'CS103', 'name' => 'Discrete Mathematics', 'credits' => 3],
                ['code' => 'CS104', 'name' => 'Digital Logic Design', 'credits' => 3],
                ['code' => 'CS105', 'name' => 'Calculus I', 'credits' => 3],
                ['code' => 'CS106', 'name' => 'English Communication', 'credits' => 3]
            ],
            2 => [
                ['code' => 'CS201', 'name' => 'Object-Oriented Programming', 'credits' => 3],
                ['code' => 'CS202', 'name' => 'Data Structures', 'credits' => 3],
                ['code' => 'CS203', 'name' => 'Computer Organization', 'credits' => 3],
                ['code' => 'CS204', 'name' => 'Database Management Systems', 'credits' => 3],
                ['code' => 'CS205', 'name' => 'Probability and Statistics', 'credits' => 3],
                ['code' => 'CS206', 'name' => 'Linear Algebra', 'credits' => 3]
            ]
        ],
        2 => [
            1 => [
                ['code' => 'CS301', 'name' => 'Algorithms Analysis', 'credits' => 3],
                ['code' => 'CS302', 'name' => 'Operating Systems', 'credits' => 3],
                ['code' => 'CS303', 'name' => 'Software Engineering', 'credits' => 3],
                ['code' => 'CS304', 'name' => 'Computer Networks', 'credits' => 3],
                ['code' => 'CS305', 'name' => 'Theory of Computation', 'credits' => 3],
                ['code' => 'CS306', 'name' => 'Web Technologies', 'credits' => 3]
            ],
            2 => [
                ['code' => 'CS401', 'name' => 'Artificial Intelligence', 'credits' => 3],
                ['code' => 'CS402', 'name' => 'Machine Learning', 'credits' => 3],
                ['code' => 'CS403', 'name' => 'Compiler Design', 'credits' => 3],
                ['code' => 'CS404', 'name' => 'Computer Graphics', 'credits' => 3],
                ['code' => 'CS405', 'name' => 'Information Security', 'credits' => 3],
                ['code' => 'CS406', 'name' => 'Cloud Computing', 'credits' => 3]
            ]
        ],
        3 => [
            1 => [
                ['code' => 'CS501', 'name' => 'Distributed Systems', 'credits' => 3],
                ['code' => 'CS502', 'name' => 'Big Data Analytics', 'credits' => 3],
                ['code' => 'CS503', 'name' => 'Computer Vision', 'credits' => 3],
                ['code' => 'CS504', 'name' => 'Natural Language Processing', 'credits' => 3],
                ['code' => 'CS505', 'name' => 'Blockchain Technology', 'credits' => 3],
                ['code' => 'CS506', 'name' => 'Research Methodology', 'credits' => 3]
            ],
            2 => [
                ['code' => 'CS507', 'name' => 'Deep Learning', 'credits' => 3],
                ['code' => 'CS508', 'name' => 'Robotics', 'credits' => 3],
                ['code' => 'CS509', 'name' => 'Quantum Computing', 'credits' => 3],
                ['code' => 'CS510', 'name' => 'Senior Project I', 'credits' => 3],
                ['code' => 'CS511', 'name' => 'Senior Project II', 'credits' => 4],
                ['code' => 'CS512', 'name' => 'Internship', 'credits' => 4]
            ]
        ]
    ];

    // SWE Department Courses
    $swe_courses = [
        1 => [
            1 => [
                ['code' => 'SWE101', 'name' => 'Introduction to Software Engineering', 'credits' => 3],
                ['code' => 'SWE102', 'name' => 'Programming Basics', 'credits' => 3],
                ['code' => 'SWE103', 'name' => 'Mathematics for Computing', 'credits' => 3],
                ['code' => 'SWE104', 'name' => 'Digital Fundamentals', 'credits' => 3],
                ['code' => 'SWE105', 'name' => 'Technical Writing', 'credits' => 3],
                ['code' => 'SWE106', 'name' => 'Communication Skills', 'credits' => 3]
            ],
            2 => [
                ['code' => 'SWE201', 'name' => 'Object-Oriented Analysis', 'credits' => 3],
                ['code' => 'SWE202', 'name' => 'Data Structures & Algorithms', 'credits' => 3],
                ['code' => 'SWE203', 'name' => 'Database Design', 'credits' => 3],
                ['code' => 'SWE204', 'name' => 'Web Development I', 'credits' => 3],
                ['code' => 'SWE205', 'name' => 'Software Requirements', 'credits' => 3],
                ['code' => 'SWE206', 'name' => 'UI/UX Design', 'credits' => 3]
            ]
        ],
        2 => [
            1 => [
                ['code' => 'SWE301', 'name' => 'Software Design Patterns', 'credits' => 3],
                ['code' => 'SWE302', 'name' => 'Software Testing', 'credits' => 3],
                ['code' => 'SWE303', 'name' => 'Web Development II', 'credits' => 3],
                ['code' => 'SWE304', 'name' => 'Mobile Development', 'credits' => 3],
                ['code' => 'SWE305', 'name' => 'Project Management', 'credits' => 3],
                ['code' => 'SWE306', 'name' => 'DevOps Fundamentals', 'credits' => 3]
            ],
            2 => [
                ['code' => 'SWE401', 'name' => 'Software Architecture', 'credits' => 3],
                ['code' => 'SWE402', 'name' => 'Agile Methodologies', 'credits' => 3],
                ['code' => 'SWE403', 'name' => 'Software Security', 'credits' => 3],
                ['code' => 'SWE404', 'name' => 'Cloud Application Development', 'credits' => 3],
                ['code' => 'SWE405', 'name' => 'Software Maintenance', 'credits' => 3],
                ['code' => 'SWE406', 'name' => 'Capstone Project', 'credits' => 4]
            ]
        ],
        3 => [
            1 => [
                ['code' => 'SWE501', 'name' => 'Enterprise Architecture', 'credits' => 3],
                ['code' => 'SWE502', 'name' => 'Microservices Architecture', 'credits' => 3],
                ['code' => 'SWE503', 'name' => 'Software Quality Assurance', 'credits' => 3],
                ['code' => 'SWE504', 'name' => 'Advanced Web Technologies', 'credits' => 3],
                ['code' => 'SWE505', 'name' => 'Software Deployment', 'credits' => 3],
                ['code' => 'SWE506', 'name' => 'Industry Internship', 'credits' => 4]
            ],
            2 => [
                ['code' => 'SWE507', 'name' => 'Software Metrics', 'credits' => 3],
                ['code' => 'SWE508', 'name' => 'Requirements Engineering', 'credits' => 3],
                ['code' => 'SWE509', 'name' => 'Software Reuse', 'credits' => 3],
                ['code' => 'SWE510', 'name' => 'Senior Project I', 'credits' => 3],
                ['code' => 'SWE511', 'name' => 'Senior Project II', 'credits' => 4],
                ['code' => 'SWE512', 'name' => 'Professional Practice', 'credits' => 3]
            ]
        ]
    ];

    $courses_map = [
        1 => $it_courses,  // IT Department
        2 => $cs_courses,  // CS Department
        3 => $swe_courses   // SWE Department
    ];

    $courses = $courses_map[$department_id] ?? [];

    if ($year_level && $semester) {
        return $courses[$year_level][$semester] ?? [];
    }
    return $courses;
}

// Check login status
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $is_logged_in ? ($_SESSION['role'] ?? '') : '';
$user_name = $is_logged_in ? ($_SESSION['full_name'] ?? 'User') : '';
$user_phone = $is_logged_in ? ($_SESSION['phone'] ?? '') : '';
$user_barcode = $is_logged_in ? ($_SESSION['barcode'] ?? '') : '';
$user_department_id = $is_logged_in ? ($_SESSION['department_id'] ?? null) : null;
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

// Handle Contact Form Submission
if (isset($_POST['send_message'])) {
    $name = trim($_POST['contact_name']);
    $email = trim($_POST['contact_email']);
    $subject = trim($_POST['contact_subject']);
    $message = trim($_POST['contact_message']);
    if (!empty($name) && !empty($email) && !empty($message)) {
        $log_entry = date('Y-m-d H:i:s') . " | From: $name ($email) | Subject: $subject | Message: $message\n";
        file_put_contents('contact_messages.txt', $log_entry, FILE_APPEND);
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);
        } catch (PDOException $e) {
        }
        $contact_success = "✅ Your message has been sent successfully! We'll get back to you soon.";
    } else {
        $contact_error = "❌ Please fill in all required fields.";
    }
}

// Handle Login
if (isset($_POST['do_login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR university_id = ? OR email = ?) AND status = 'active'");
    $stmt->execute([$username, $username, $username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        if ($user['phone'] == $phone) {
            $session_token = bin2hex(random_bytes(32));
            $stmt = $pdo->prepare("INSERT INTO sessions (user_id, session_token, device_phone, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user['id'], $session_token, $phone, $_SERVER['REMOTE_ADDR']]);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['session_token'] = $session_token;
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department_id'] = $user['department_id'];
            $_SESSION['barcode'] = $user['barcode'];
            $_SESSION['phone'] = $user['phone'];
            $_SESSION['university_id'] = $user['university_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['student_year'] = $user['student_year'] ?? 1;
            $_SESSION['current_semester'] = $user['current_semester'] ?? 1;
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            sendSMS($user['phone'], "✅ Login successful to Attendance System at " . date('Y-m-d H:i:s'));
            header("Location: " . $_SERVER['PHP_SELF'] . "?page=dashboard");
            exit();
        } else {
            $login_error = "❌ Phone number does not match our records!";
        }
    } else {
        $login_error = "❌ Invalid credentials or account inactive!";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    if (isset($_SESSION['session_token'])) {
        $pdo->prepare("UPDATE sessions SET is_active = FALSE, logout_time = NOW() WHERE session_token = ?")->execute([$_SESSION['session_token']]);
    }
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=home");
    exit();
}

// Toggle Student Status (Active/Inactive)
if (isset($_GET['toggle_status']) && $is_logged_in && $user_role == 'admin') {
    $student_id = (int)$_GET['toggle_status'];
    $new_status = $_GET['status'] ?? 'inactive';
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'student'");
        $stmt->execute([$new_status, $student_id]);
        $_SESSION['update_success'] = "✅ Student status updated to " . ucfirst($new_status) . "!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    } catch (PDOException $e) {
        $_SESSION['update_error'] = "❌ Error updating status!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    }
}

// Toggle Teacher Status (Active/Inactive)
if (isset($_GET['toggle_teacher_status']) && $is_logged_in && $user_role == 'admin') {
    $teacher_id = (int)$_GET['toggle_teacher_status'];
    $new_status = $_GET['status'] ?? 'inactive';
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'teacher'");
        $stmt->execute([$new_status, $teacher_id]);
        $_SESSION['update_success'] = "✅ Teacher status updated to " . ucfirst($new_status) . "!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    } catch (PDOException $e) {
        $_SESSION['update_error'] = "❌ Error updating status!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    }
}

// CRUD Operations
if (isset($_POST['update_student']) && $is_logged_in && $user_role == 'admin') {
    $student_id = (int)$_POST['student_id'];
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $university_id = trim($_POST['university_id']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $gender = $_POST['gender'] ?? null;
    $department_id = (int)$_POST['department_id'];
    $student_year = (int)$_POST['student_year'];
    $current_semester = (int)$_POST['current_semester'];
    try {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, university_id = ?, email = ?, phone = ?, age = ?, gender = ?, department_id = ?, student_year = ?, current_semester = ? WHERE id = ? AND role = 'student'");
        $stmt->execute([$full_name, $username, $university_id, $email, $phone, $age, $gender, $department_id, $student_year, $current_semester, $student_id]);
        $_SESSION['update_success'] = "✅ Student updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    } catch (PDOException $e) {
        $_SESSION['update_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    }
}

if (isset($_GET['delete_student']) && $is_logged_in && $user_role == 'admin') {
    $student_id = (int)$_GET['delete_student'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $stmt->execute([$student_id]);
        $_SESSION['delete_success'] = "✅ Student deleted successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    } catch (PDOException $e) {
        $_SESSION['delete_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    }
}

if (isset($_POST['update_teacher']) && $is_logged_in && $user_role == 'admin') {
    $teacher_id = (int)$_POST['teacher_id'];
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $university_id = trim($_POST['university_id']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id = (int)$_POST['department_id'];
    try {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, university_id = ?, email = ?, phone = ?, department_id = ? WHERE id = ? AND role = 'teacher'");
        $stmt->execute([$full_name, $username, $university_id, $email, $phone, $department_id, $teacher_id]);
        $_SESSION['update_success'] = "✅ Teacher updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    } catch (PDOException $e) {
        $_SESSION['update_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    }
}

if (isset($_GET['delete_teacher']) && $is_logged_in && $user_role == 'admin') {
    $teacher_id = (int)$_GET['delete_teacher'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
        $stmt->execute([$teacher_id]);
        $_SESSION['delete_success'] = "✅ Teacher deleted successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    } catch (PDOException $e) {
        $_SESSION['delete_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    }
}

if (isset($_GET['reset_password']) && $is_logged_in && $user_role == 'admin') {
    $user_id_reset = (int)$_GET['reset_password'];
    $role = $_GET['role'] ?? 'student';
    $new_password = ($role == 'teacher') ? 'teacher123' : 'student123';
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed_password, $user_id_reset]);
    $_SESSION['success_message'] = "✅ Password reset successfully to: $new_password";
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=" . ($role == 'teacher' ? 'teachers' : 'students'));
    exit();
}

// Admin: Create Student Account with Year, Semester, and Course Enrollment
if (isset($_POST['create_student']) && $is_logged_in && $user_role == 'admin') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $university_id = trim($_POST['university_id']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $gender = $_POST['gender'] ?? null;
    $department_id = (int)$_POST['department_id'];
    $student_year = (int)$_POST['student_year'];
    $current_semester = (int)$_POST['current_semester'];
    $selected_courses = $_POST['courses'] ?? [];
    $barcode = 'STU' . date('Ymd') . rand(1000, 9999);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, university_id, email, phone, age, gender, department_id, role, status, barcode, student_year, current_semester) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'student', 'active', ?, ?, ?)");
        $stmt->execute([$full_name, $username, $password, $university_id, $email, $phone, $age, $gender, $department_id, $barcode, $student_year, $current_semester]);
        $new_student_id = $pdo->lastInsertId();

        // Enroll student in selected courses
        $academic_year = getCurrentAcademicYear();
        $semester = getCurrentSemester();
        foreach ($selected_courses as $course_id) {
            $check_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND semester = ? AND academic_year = ?");
            $check_stmt->execute([$new_student_id, $course_id, $semester, $academic_year]);
            if ($check_stmt->rowCount() == 0) {
                $enroll_stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, semester, academic_year, status) VALUES (?, ?, ?, ?, 'active')");
                $enroll_stmt->execute([$new_student_id, $course_id, $semester, $academic_year]);
            }
        }

        $pdo->commit();
        $_SESSION['create_success'] = "✅ Student account created successfully! Enrolled in " . count($selected_courses) . " courses.";
        sendSMS($phone, "Welcome! Your account has been created.\nUsername: $username\nBarcode: $barcode");
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=students");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['create_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=create_student");
        exit();
    }
}

// Admin: Create Teacher Account (FIXED)
if (isset($_POST['create_teacher']) && $is_logged_in && $user_role == 'admin') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $university_id = trim($_POST['university_id']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id = (int)$_POST['department_id'];
    $barcode = 'TCH' . date('Ymd') . rand(1000, 9999);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, university_id, email, phone, department_id, role, status, barcode) VALUES (?, ?, ?, ?, ?, ?, ?, 'teacher', 'active', ?)");
        $stmt->execute([$full_name, $username, $password, $university_id, $email, $phone, $department_id, $barcode]);

        $_SESSION['create_success'] = "✅ Teacher account created successfully! Username: $username, Password: " . $_POST['password'];
        sendSMS($phone, "Welcome Teacher! Your account has been created.\nUsername: $username\nPassword: " . $_POST['password'] . "\nBarcode: $barcode");

        header("Location: " . $_SERVER['PHP_SELF'] . "?page=teachers");
        exit();
    } catch (PDOException $e) {
        $_SESSION['create_error'] = "❌ Error creating teacher: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=create_teacher");
        exit();
    }
}

// Admin: Auto-populate courses based on department
if (isset($_POST['auto_populate_courses']) && $is_logged_in && $user_role == 'admin') {
    $department_id = (int)$_POST['department_id'];
    $year_level = (int)$_POST['year_level'];
    $semester = (int)$_POST['semester'];
    $academic_year = trim($_POST['academic_year']);

    $courses_data = getDepartmentCourses($department_id, $year_level, $semester);
    $count = 0;

    foreach ($courses_data as $course) {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO courses (course_code, course_name, credits, department_id, semester, academic_year, year_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$course['code'], $course['name'], $course['credits'], $department_id, $semester, $academic_year, $year_level]);
            if ($stmt->rowCount() > 0) $count++;
        } catch (PDOException $e) {
        }
    }

    $_SESSION['course_success'] = "✅ Added $count courses for selected department!";
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=add_course");
    exit();
}

// Admin: Add Course
if (isset($_POST['add_course']) && $is_logged_in && $user_role == 'admin') {
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $credits = (int)$_POST['credits'];
    $department_id = (int)$_POST['department_id'];
    $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    $semester = (int)$_POST['semester'];
    $academic_year = trim($_POST['academic_year']);
    $year_level = (int)$_POST['year_level'];
    try {
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, credits, department_id, teacher_id, semester, academic_year, year_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$course_code, $course_name, $credits, $department_id, $teacher_id, $semester, $academic_year, $year_level]);
        $_SESSION['course_success'] = "✅ Course added successfully: $course_code - $course_name";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=add_course");
        exit();
    } catch (PDOException $e) {
        $_SESSION['course_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=add_course");
        exit();
    }
}

// Admin: Assign Course to Teacher
if (isset($_POST['assign_course_submit']) && $is_logged_in && $user_role == 'admin') {
    $course_id = (int)$_POST['course_id'];
    $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    try {
        $stmt = $pdo->prepare("UPDATE courses SET teacher_id = ? WHERE id = ?");
        $stmt->execute([$teacher_id, $course_id]);
        $_SESSION['assign_success'] = "✅ Course assignment updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=assign_course");
        exit();
    } catch (PDOException $e) {
        $_SESSION['assign_error'] = "❌ Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF'] . "?page=assign_course");
        exit();
    }
}

// Handle Student Attendance Marking
if (isset($_POST['mark_attendance']) && $is_logged_in && $user_role == 'student') {
    $barcode = trim($_POST['barcode']);
    $course_id = (int)$_POST['course_id'];
    $location_lat = $_POST['location_lat'] ?? null;
    $location_lng = $_POST['location_lng'] ?? null;
    $location_name = $_POST['location_name'] ?? 'Mekdela Amba University Campus';
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    $current_day = getDayOfWeek();
    $semester = getCurrentSemester();
    $academic_year = getCurrentAcademicYear();

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND barcode = ? AND status = 'active'");
    $stmt->execute([$user_id, $barcode]);
    $student = $stmt->fetch();

    if ($student) {
        // Check if already marked today for this course
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND course_id = ? AND date = CURDATE()");
        $stmt->execute([$user_id, $course_id]);
        if ($stmt->rowCount() > 0) {
            $attendance_error = "⚠️ You have already marked attendance for this course today!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id, course_id, barcode, date, time, day_of_week, semester, academic_year, location_lat, location_lng, location_name, device_info, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'present')");
            $stmt->execute([$user_id, $course_id, $barcode, $current_date, $current_time, $current_day, $semester, $academic_year, $location_lat, $location_lng, $location_name, "Student Mobile"]);

            $course_stmt = $pdo->prepare("SELECT course_name, course_code FROM courses WHERE id = ?");
            $course_stmt->execute([$course_id]);
            $course = $course_stmt->fetch();

            $attendance_success = "✅ Attendance marked successfully!\n\n📅 Date: $current_date\n📆 Day: $current_day\n⏰ Time: $current_time\n📚 Course: " . $course['course_name'];
            sendSMS($student['phone'], "✅ ATTENDANCE MARKED!\nStudent: {$student['full_name']}\nCourse: {$course['course_name']}\nDate: $current_date");
        }
    } else {
        $attendance_error = "❌ Invalid barcode! Your barcode is: " . $user_barcode;
    }
}

// Teacher mark attendance handler
if (isset($_POST['teacher_mark_attendance']) && $is_logged_in && $user_role == 'teacher') {
    $course_id = (int)$_POST['course_id'];
    $attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
    $student_ids = $_POST['student_id'] ?? [];

    foreach ($student_ids as $student_id) {
        $student_id = (int)$student_id;
        $status_key = 'status_' . $student_id;
        $status = $_POST[$status_key] ?? 'present';

        $check = $pdo->prepare("SELECT id FROM attendance WHERE student_id=? AND course_id=? AND date=?");
        $check->execute([$student_id, $course_id, $attendance_date]);

        if ($check->rowCount() > 0) {
            $stmt = $pdo->prepare("UPDATE attendance SET status=?, time=NOW() WHERE student_id=? AND course_id=? AND date=?");
            $stmt->execute([$status, $student_id, $course_id, $attendance_date]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id,course_id,date,time,day_of_week,semester,academic_year,status,location_name,device_info,marked_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$student_id, $course_id, $attendance_date, date('H:i:s'), getDayOfWeek($attendance_date), getCurrentSemester(), getCurrentAcademicYear(), $status, "Teacher Panel", "Web", $_SESSION['full_name']]);
        }

        $student_info = $pdo->prepare("SELECT phone FROM users WHERE id=?");
        $student_info->execute([$student_id]);
        $student = $student_info->fetch();
        if ($student) sendSMS($student['phone'], "📚 Attendance marked by Teacher\nDate: $attendance_date\nStatus: " . strtoupper($status));
    }
    $_SESSION['teacher_success'] = "✅ Attendance marked for all selected students!";
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=take_attendance");
    exit();
}

// AJAX endpoint for getting courses
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_courses' && $is_logged_in) {
    $dept = (int)$_GET['dept'];
    $year = (int)$_GET['year'];
    $semester = (int)$_GET['semester'];
    $academic_year = getCurrentAcademicYear();

    // First, try to get existing courses from database
    $stmt = $pdo->prepare("SELECT id, course_code, course_name, credits FROM courses WHERE department_id = ? AND year_level = ? AND semester = ? AND academic_year = ?");
    $stmt->execute([$dept, $year, $semester, $academic_year]);
    $courses = $stmt->fetchAll();

    // If no courses exist, get from curriculum and insert
    if (empty($courses)) {
        $curriculum_courses = getDepartmentCourses($dept, $year, $semester);
        foreach ($curriculum_courses as $course) {
            $insert = $pdo->prepare("INSERT IGNORE INTO courses (course_code, course_name, credits, department_id, semester, academic_year, year_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([$course['code'], $course['name'], $course['credits'], $dept, $semester, $academic_year, $year]);
        }
        $stmt = $pdo->prepare("SELECT id, course_code, course_name, credits FROM courses WHERE department_id = ? AND year_level = ? AND semester = ? AND academic_year = ?");
        $stmt->execute([$dept, $year, $semester, $academic_year]);
        $courses = $stmt->fetchAll();
    }

    header('Content-Type: application/json');
    echo json_encode(['courses' => $courses]);
    exit();
}

// Get data for display
$all_students = [];
$all_teachers = [];
$all_attendance = [];
$student_courses = [];
$student_attendance = [];
$departments = [];
$teachers_list = [];
$teacher_courses = [];
$teacher_students = [];
$teacher_attendance = [];
$stats = [];
$today_attendance = [];
$today_count = 0;

// Enhanced Report Data
$daily_report = [];
$weekly_report = [];
$monthly_report = [];
$semester_report = [];
$selected_dept_id = null;
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'daily';
$report_date = isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d');

$edit_student_data = null;
$edit_teacher_data = null;

if ($is_logged_in && $user_role == 'admin') {
    if (isset($_GET['edit_student']) && is_numeric($_GET['edit_student'])) {
        $edit_id = (int)$_GET['edit_student'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
        $stmt->execute([$edit_id]);
        $edit_student_data = $stmt->fetch();
    }
    if (isset($_GET['edit_teacher']) && is_numeric($_GET['edit_teacher'])) {
        $edit_id = (int)$_GET['edit_teacher'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
        $stmt->execute([$edit_id]);
        $edit_teacher_data = $stmt->fetch();
    }
}

if ($is_logged_in) {
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS student_year INT DEFAULT 1");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS current_semester INT DEFAULT 1");
        $pdo->exec("ALTER TABLE courses ADD COLUMN IF NOT EXISTS year_level INT DEFAULT 1");
    } catch (PDOException $e) {
    }

    $departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $teachers_list = $pdo->query("SELECT id, full_name, email, phone, department_id FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name")->fetchAll();

    if ($user_role == 'admin') {
        $all_students = $pdo->query("SELECT u.*, d.name as department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.role = 'student' ORDER BY u.created_at DESC")->fetchAll();
        $all_teachers = $pdo->query("SELECT u.*, d.name as department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.role = 'teacher' ORDER BY u.created_at DESC")->fetchAll();
        $all_attendance = $pdo->query("SELECT a.*, u.full_name, u.university_id, d.name as department_name, c.course_name, c.course_code FROM attendance a JOIN users u ON a.student_id = u.id JOIN courses c ON a.course_id = c.id JOIN departments d ON u.department_id = d.id ORDER BY a.scan_time DESC LIMIT 500")->fetchAll();
        $today_attendance = $pdo->query("SELECT a.*, u.full_name, u.university_id, u.phone, u.email, u.gender, d.name as department_name, c.course_name, c.course_code, c.credits FROM attendance a JOIN users u ON a.student_id = u.id JOIN courses c ON a.course_id = c.id JOIN departments d ON u.department_id = d.id WHERE a.date = CURDATE() ORDER BY a.time DESC")->fetchAll();
        $today_count = count($today_attendance);
        $stats['total_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn();
        $stats['total_inactive_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'inactive'")->fetchColumn();
        $stats['total_teachers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active'")->fetchColumn();
        $stats['total_inactive_teachers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'inactive'")->fetchColumn();
        $stats['total_courses'] = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        $stats['today_attendance'] = $today_count;
        $stats['total_attendance'] = $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
        $stats['male_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND gender = 'Male' AND status = 'active'")->fetchColumn();
        $stats['female_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND gender = 'Female' AND status = 'active'")->fetchColumn();

        $selected_dept_id = isset($_GET['dept_id']) && $_GET['dept_id'] != '' ? (int)$_GET['dept_id'] : null;
        $dept_filter = $selected_dept_id ? " AND d.id = $selected_dept_id" : "";

        $daily_query = "SELECT d.id as dept_id, d.name as department_name, COUNT(DISTINCT a.student_id) as unique_students, COUNT(a.id) as total_attendance, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count, SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count, (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'student' AND status = 'active') as total_enrolled FROM attendance a JOIN users u ON a.student_id = u.id JOIN departments d ON u.department_id = d.id WHERE a.date = '$report_date' $dept_filter GROUP BY d.id, d.name ORDER BY total_attendance DESC";
        $daily_report = $pdo->query($daily_query)->fetchAll();

        $weekly_query = "SELECT DATE(a.date) as report_date, DAYNAME(a.date) as day_name, d.id as dept_id, d.name as department_name, COUNT(DISTINCT a.student_id) as unique_students, COUNT(a.id) as total_attendance, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count, (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'student' AND status = 'active') as total_enrolled FROM attendance a JOIN users u ON a.student_id = u.id JOIN departments d ON u.department_id = d.id WHERE a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $dept_filter GROUP BY d.id, d.name, DATE(a.date) ORDER BY a.date DESC, d.name";
        $weekly_report = $pdo->query($weekly_query)->fetchAll();

        $monthly_query = "SELECT DATE_FORMAT(a.date, '%Y-%m') as report_month, DATE_FORMAT(a.date, '%M %Y') as month_name, d.id as dept_id, d.name as department_name, COUNT(DISTINCT a.student_id) as unique_students, COUNT(a.id) as total_attendance, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count, (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'student' AND status = 'active') as total_enrolled FROM attendance a JOIN users u ON a.student_id = u.id JOIN departments d ON u.department_id = d.id WHERE a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) $dept_filter GROUP BY d.id, d.name, DATE_FORMAT(a.date, '%Y-%m') ORDER BY report_month DESC, d.name";
        $monthly_report = $pdo->query($monthly_query)->fetchAll();

        $current_semester = getCurrentSemester();
        $current_year = getCurrentAcademicYear();
        $semester_query = "SELECT d.id as dept_id, d.name as department_name, COUNT(DISTINCT a.student_id) as unique_students, COUNT(a.id) as total_attendance, COUNT(DISTINCT a.course_id) as courses_covered, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count, SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count, (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'student' AND status = 'active') as total_enrolled, MIN(a.date) as first_attendance, MAX(a.date) as last_attendance FROM attendance a JOIN users u ON a.student_id = u.id JOIN departments d ON u.department_id = d.id WHERE a.semester = $current_semester AND a.academic_year = '$current_year' $dept_filter GROUP BY d.id, d.name ORDER BY total_attendance DESC";
        $semester_report = $pdo->query($semester_query)->fetchAll();
    }

    if ($user_role == 'teacher') {
        $stmt = $pdo->prepare("SELECT c.*, d.name as department_name FROM courses c LEFT JOIN departments d ON c.department_id = d.id WHERE c.teacher_id = ? ORDER BY c.course_code");
        $stmt->execute([$user_id]);
        $teacher_courses = $stmt->fetchAll();

        if (count($teacher_courses) > 0) {
            $course_ids = array_column($teacher_courses, 'id');
            $placeholders = str_repeat('?,', count($course_ids) - 1) . '?';
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.full_name, u.university_id, u.email, u.phone, u.department_id, d.name as department_name, u.student_year, u.current_semester FROM users u JOIN enrollments e ON u.id = e.student_id LEFT JOIN departments d ON u.department_id = d.id WHERE e.course_id IN ($placeholders) AND u.role = 'student' AND u.status = 'active' ORDER BY u.full_name");
            $stmt->execute($course_ids);
            $teacher_students = $stmt->fetchAll();
        }

        if (count($teacher_courses) > 0) {
            $course_ids = array_column($teacher_courses, 'id');
            $placeholders = str_repeat('?,', count($course_ids) - 1) . '?';
            $stmt = $pdo->prepare("SELECT a.*, u.full_name, u.university_id, u.phone, c.course_name, c.course_code FROM attendance a JOIN users u ON a.student_id = u.id JOIN courses c ON a.course_id = c.id WHERE a.course_id IN ($placeholders) ORDER BY a.date DESC, a.time DESC LIMIT 50");
            $stmt->execute($course_ids);
            $teacher_attendance = $stmt->fetchAll();
        }
    }

    if ($user_role == 'student') {
        $stmt = $pdo->prepare("SELECT c.*, d.name as department_name FROM courses c JOIN enrollments e ON c.id = e.course_id JOIN departments d ON c.department_id = d.id WHERE e.student_id = ? AND e.status = 'active'");
        $stmt->execute([$user_id]);
        $student_courses = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT a.*, c.course_name, c.course_code FROM attendance a JOIN courses c ON a.course_id = c.id WHERE a.student_id = ? ORDER BY a.date DESC, a.time DESC");
        $stmt->execute([$user_id]);
        $student_attendance = $stmt->fetchAll();
    }
}

$page = isset($_GET['page']) ? $_GET['page'] : 'home';

$success_msg = isset($_SESSION['update_success']) ? $_SESSION['update_success'] : (isset($_SESSION['delete_success']) ? $_SESSION['delete_success'] : (isset($_SESSION['create_success']) ? $_SESSION['create_success'] : (isset($_SESSION['course_success']) ? $_SESSION['course_success'] : (isset($_SESSION['assign_success']) ? $_SESSION['assign_success'] : (isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '')))));
$error_msg = isset($_SESSION['update_error']) ? $_SESSION['update_error'] : (isset($_SESSION['delete_error']) ? $_SESSION['delete_error'] : (isset($_SESSION['create_error']) ? $_SESSION['create_error'] : (isset($_SESSION['course_error']) ? $_SESSION['course_error'] : (isset($_SESSION['assign_error']) ? $_SESSION['assign_error'] : ''))));
unset($_SESSION['update_success'], $_SESSION['delete_success'], $_SESSION['create_success'], $_SESSION['course_success'], $_SESSION['assign_success'], $_SESSION['success_message']);
unset($_SESSION['update_error'], $_SESSION['delete_error'], $_SESSION['create_error'], $_SESSION['course_error'], $_SESSION['assign_error']);

// Excel Download Handlers
if (isset($_GET['download_daily']) && $is_logged_in && $user_role == 'admin') {
    $download_date = isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d');
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="daily_report_' . $download_date . '.xls"');
    echo '<html><head><meta charset="UTF-8"><title>Daily Attendance Report</title></head><body>';
    echo '<h2>Daily Attendance Report - ' . $download_date . '</h2><table border="1">';
    echo '<tr><th>Department</th><th>Enrolled</th><th>Present</th><th>Late</th><th>Absent</th><th>Excused</th><th>Unique</th><th>Total</th><th>%</th></tr>';
    foreach ($daily_report as $row) {
        $percentage = $row['total_enrolled'] > 0 ? round(($row['unique_students'] / $row['total_enrolled']) * 100, 2) : 0;
        echo '<tr>
                <td>' . $row['department_name'] . '</td>
                <td>' . $row['total_enrolled'] . '</td>
                <td>' . $row['present_count'] . '</td>
                <td>' . $row['late_count'] . '</td>
                <td>' . $row['absent_count'] . '</td>
                <td>' . $row['excused_count'] . '</td>
                <td>' . $row['unique_students'] . '</td>
                <td>' . $row['total_attendance'] . '</td>
                <td>' . $percentage . '%</td>
              </tr>';
    }
    echo '<table></body></html>';
    exit();
}

if (isset($_GET['download_weekly']) && $is_logged_in && $user_role == 'admin') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="weekly_report_' . date('Y-m-d') . '.xls"');
    echo '<html><head><meta charset="UTF-8"><title>Weekly Report</title></head><body><h2>Weekly Report</h2><table border="1"><tr><th>Date</th><th>Day</th><th>Department</th><th>Enrolled</th><th>Present</th><th>Late</th><th>Absent</th><th>Unique</th><th>Total</th><th>%</th></tr>';
    foreach ($weekly_report as $row) {
        $percentage = $row['total_enrolled'] > 0 ? round(($row['unique_students'] / $row['total_enrolled']) * 100, 2) : 0;
        echo '<tr>
                <td>' . $row['report_date'] . '</td>
                <td>' . $row['day_name'] . '</td>
                <td>' . $row['department_name'] . '</td>
                <td>' . $row['total_enrolled'] . '</td>
                <td>' . $row['present_count'] . '</td>
                <td>' . $row['late_count'] . '</td>
                <td>' . $row['absent_count'] . '</td>
                <td>' . $row['unique_students'] . '</td>
                <td>' . $row['total_attendance'] . '</td>
                <td>' . $percentage . '%</td>
              </tr>';
    }
    echo '</table></body></html>';
    exit();
}

if (isset($_GET['download_monthly']) && $is_logged_in && $user_role == 'admin') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="monthly_report_' . date('Y-m-d') . '.xls"');
    echo '<html><head><meta charset="UTF-8"><title>Monthly Report</title></head><body><h2>Monthly Report</h2><table border="1"></tr><th>Month</th><th>Department</th><th>Enrolled</th><th>Present</th><th>Late</th><th>Absent</th><th>Unique</th><th>Total</th><th>%</th></tr>';
    foreach ($monthly_report as $row) {
        $percentage = $row['total_enrolled'] > 0 ? round(($row['unique_students'] / $row['total_enrolled']) * 100, 2) : 0;
        echo '<tr>
                <td>' . $row['month_name'] . '</td>
                <td>' . $row['department_name'] . '</td>
                <td>' . $row['total_enrolled'] . '</td>
                <td>' . $row['present_count'] . '</td>
                <td>' . $row['late_count'] . '</td>
                <td>' . $row['absent_count'] . '</td>
                <td>' . $row['unique_students'] . '</td>
                <td>' . $row['total_attendance'] . '</td>
                <td>' . $percentage . '%</td>
              </tr>';
    }
    echo '</table></body></html>';
    exit();
}

if (isset($_GET['download_semester']) && $is_logged_in && $user_role == 'admin') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="semester_report_' . date('Y-m-d') . '.xls"');
    echo '<html><head><meta charset="UTF-8"><title>Semester Report</title></head><body><h2>Semester Report</h2><table border="1"><tr><th>Department</th><th>Enrolled</th><th>Present</th><th>Late</th><th>Absent</th><th>Excused</th><th>Unique</th><th>Total</th><th>Courses</th><th>%</th></tr>';
    foreach ($semester_report as $row) {
        $percentage = $row['total_enrolled'] > 0 ? round(($row['unique_students'] / $row['total_enrolled']) * 100, 2) : 0;
        echo '<tr>
                <td>' . $row['department_name'] . '</td>
                <td>' . $row['total_enrolled'] . '</td>
                <td>' . $row['present_count'] . '</td>
                <td>' . $row['late_count'] . '</td>
                <td>' . $row['absent_count'] . '</td>
                <td>' . $row['excused_count'] . '</td>
                <td>' . $row['unique_students'] . '</td>
                <td>' . $row['total_attendance'] . '</td>
                <td>' . $row['courses_covered'] . '</td>
                <td>' . $percentage . '%</td>
              </tr>';
    }
    echo '</table></body></html>';
    exit();
}

if (isset($_GET['download_all_attendance']) && $is_logged_in && $user_role == 'admin') {
    $data = $pdo->query("SELECT a.*,u.full_name,u.university_id,d.name as department_name,c.course_name,c.course_code FROM attendance a JOIN users u ON a.student_id=u.id JOIN courses c ON a.course_id=c.id JOIN departments d ON u.department_id=d.id ORDER BY a.scan_time DESC")->fetchAll();
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="all_attendance_' . date('Ymd_His') . '.xls"');
    echo '<html><head><meta charset="UTF-8"><title>All Attendance Records</title></head><body><h2>Complete Attendance Records</h2><table border="1"><tr><th>Date</th><th>Day</th><th>Student</th><th>ID</th><th>Department</th><th>Course</th><th>Time</th><th>Location</th><th>Status</th></tr>';
    foreach ($data as $row) {
        echo '<tr>
                <td>' . $row['date'] . '</td>
                <td>' . $row['day_of_week'] . '</td>
                <td>' . $row['full_name'] . '</td>
                <td>' . $row['university_id'] . '</td>
                <td>' . $row['department_name'] . '</td>
                <td>' . $row['course_code'] . '</td>
                <td>' . date('h:i A', strtotime($row['time'])) . '</td>
                <td>' . ($row['location_name'] ?? 'Campus') . '</td>
                <td>' . ucfirst($row['status']) . '</td>
              </tr>';
    }
    echo '</table></body></html>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mekdela Amba University - Smart Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }

        .logo h1 {
            font-size: 1.3rem;
            color: #667eea;
        }

        .logo h1 span {
            color: #764ba2;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 25px;
            color: #333;
            font-weight: 500;
            transition: all 0.3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .nav-links a i {
            margin-right: 8px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: linear-gradient(135deg, #764ba2, #667eea);
            padding: 8px 20px;
            border-radius: 50px;
            color: white;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            margin-top: 90px;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            padding: 8px;
            margin-bottom: 10px;
            object-fit: cover;
        }

        .sidebar-header h3 {
            font-size: 1rem;
        }

        .sidebar-header p {
            font-size: 0.7rem;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 25px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            font-size: 14px;
            font-weight: 500;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #f39c12;
            color: #f39c12;
        }

        .sidebar-menu a i {
            width: 24px;
            font-size: 1.1rem;
        }

        .sidebar-menu .menu-section {
            padding: 15px 25px 8px 25px;
            font-size: 0.7rem;
            opacity: 0.8;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-weight: 600;
            color: #f39c12;
        }

        .main-content {
            margin-left: 280px;
            padding: 20px;
            min-height: 100vh;
        }

        .card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header h2 {
            font-size: 1.3rem;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: linear-gradient(135deg, #fff, #f8f9fa);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border: 1px solid #e0e0e0;
            border-top: 4px solid #667eea;
        }

        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #f39c12;
        }

        .stat-card .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #764ba2;
        }

        .stat-card .label {
            color: #666;
            font-size: 0.8rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 13px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #667eea;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #667eea;
            outline: none;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 13px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #bd2130);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }

        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .table-wrapper {
            overflow-x: auto;
            border-radius: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: white;
            border-bottom: 2px solid #f39c12;
            font-size: 13px;
        }

        td {
            padding: 10px 15px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 13px;
        }

        tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-present {
            background: #d4edda;
            color: #155724;
            border-left: 3px solid #28a745;
        }

        .badge-late {
            background: #fff3cd;
            color: #856404;
            border-left: 3px solid #ffc107;
        }

        .badge-absent {
            background: #f8d7da;
            color: #721c24;
            border-left: 3px solid #dc3545;
        }

        .badge-excused {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 3px solid #17a2b8;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
            border-left: 3px solid #28a745;
        }

        .badge-inactive {
            background: #f8d7da;
            color: #721c24;
            border-left: 3px solid #dc3545;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .login-container {
            max-width: 450px;
            margin: 50px auto;
        }

        .login-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }

        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-logo img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #f39c12;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: white;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            margin-top: 20px;
            font-size: 12px;
        }

        .menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .feature-card h3 {
            margin-bottom: 10px;
            color: #667eea;
        }

        .info-item {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
        }

        .info-item i {
            font-size: 1.5rem;
            color: #667eea;
        }

        .scan-area {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 30px;
            border-radius: 20px;
            text-align: center;
        }

        .geolocation-btn {
            background: #f39c12;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            margin-top: 10px;
            cursor: pointer;
            color: white;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #dc3545;
            text-decoration: none;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
            margin-top: 15px;
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            background: #fafafa;
        }

        .course-checkbox {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid #e0e0e0;
        }

        .course-checkbox:hover {
            background: #e3f2fd;
            border-color: #667eea;
            transform: translateX(5px);
        }

        .course-checkbox input {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #667eea;
        }

        .course-checkbox label {
            margin: 0;
            cursor: pointer;
            flex: 1;
            font-size: 13px;
        }

        .course-checkbox label strong {
            color: #667eea;
            font-size: 14px;
            display: block;
            margin-bottom: 4px;
        }

        .course-checkbox label small {
            color: #666;
            font-size: 11px;
        }

        .dept-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .dept-it {
            background: #667eea;
            color: white;
        }

        .dept-cs {
            background: #28a745;
            color: white;
        }

        .dept-swe {
            background: #f39c12;
            color: #333;
        }

        .status-active {
            background: #28a745;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-inactive {
            background: #dc3545;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .report-tabs-modern {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .report-tab-modern {
            padding: 12px 28px;
            background: white;
            border-radius: 50px;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: 2px solid transparent;
        }

        .report-tab-modern:hover,
        .report-tab-modern.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .filter-bar-modern {
            background: white;
            padding: 20px 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: flex-end;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .filter-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-download {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 10px 25px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 260px;
                margin-top: 120px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
            }

            .navbar {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>

<body>
    <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="navbar">
        <div class="logo">
            <img src="Mekdela_Amba_University_logo.jpg" alt="MAU Logo" onerror="this.src='https://via.placeholder.com/60'">
            <h1>Mekdela Amba <span>University</span></h1>
        </div>
        <div class="nav-links">
            <a href="?page=home" class="<?php echo $page == 'home' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Home</a>
            <a href="?page=about" class="<?php echo $page == 'about' ? 'active' : ''; ?>"><i class="fas fa-info-circle"></i> About</a>
            <a href="?page=contact" class="<?php echo $page == 'contact' ? 'active' : ''; ?>"><i class="fas fa-envelope"></i> Contact</a>
            <?php if (!$is_logged_in): ?>
                <a href="?page=login" class="<?php echo $page == 'login' ? 'active' : ''; ?>"><i class="fas fa-sign-in-alt"></i> Login</a>
            <?php else: ?>
                <a href="?logout" onclick="return confirm('Logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
            <?php endif; ?>
        </div>
        <?php if ($is_logged_in): ?>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($user_name); ?></span>
                <span class="badge" style="background:#f39c12; color:#333;"><?php echo ucfirst($user_role); ?></span>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($is_logged_in): ?>
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="Mekdela_Amba_University_logo.jpg" alt="MAU Logo" onerror="this.src='https://via.placeholder.com/80'">
                <h3>Mekdela Amba University</h3>
                <p>Smart Attendance System</p>
            </div>
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <?php if ($user_role == 'admin'): ?>
                    <div class="menu-section">MANAGEMENT</div>
                    <a href="?page=students" class="<?php echo $page == 'students' ? 'active' : ''; ?>"><i class="fas fa-user-graduate"></i> Students</a>
                    <a href="?page=teachers" class="<?php echo $page == 'teachers' ? 'active' : ''; ?>"><i class="fas fa-chalkboard-user"></i> Teachers</a>
                    <a href="?page=attendance_records" class="<?php echo $page == 'attendance_records' ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Attendance Records</a>
                    <a href="?page=reports" class="<?php echo $page == 'reports' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Reports & Analytics</a>
                    <a href="?page=add_course" class="<?php echo $page == 'add_course' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Add Course</a>
                    <a href="?page=assign_course" class="<?php echo $page == 'assign_course' ? 'active' : ''; ?>"><i class="fas fa-chalkboard"></i> Assign Course</a>
                    <a href="?page=create_student" class="<?php echo $page == 'create_student' ? 'active' : ''; ?>"><i class="fas fa-user-plus"></i> Create Student</a>
                    <a href="?page=create_teacher" class="<?php echo $page == 'create_teacher' ? 'active' : ''; ?>"><i class="fas fa-chalkboard-user"></i> Create Teacher</a>
                <?php endif; ?>
                <?php if ($user_role == 'teacher'): ?>
                    <div class="menu-section">MY TEACHING</div>
                    <a href="?page=my_courses" class="<?php echo $page == 'my_courses' ? 'active' : ''; ?>"><i class="fas fa-book"></i> My Courses</a>
                    <a href="?page=my_students" class="<?php echo $page == 'my_students' ? 'active' : ''; ?>"><i class="fas fa-users"></i> My Students</a>
                    <a href="?page=my_attendance_records" class="<?php echo $page == 'my_attendance_records' ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Class Attendance</a>
                    <a href="?page=take_attendance" class="<?php echo $page == 'take_attendance' ? 'active' : ''; ?>"><i class="fas fa-clipboard-list"></i> Take Attendance</a>
                <?php endif; ?>
                <?php if ($user_role == 'student'): ?>
                    <div class="menu-section">ATTENDANCE</div>
                    <a href="?page=mark_attendance" class="<?php echo $page == 'mark_attendance' ? 'active' : ''; ?>"><i class="fas fa-qrcode"></i> Mark Attendance</a>
                    <a href="?page=my_attendance" class="<?php echo $page == 'my_attendance' ? 'active' : ''; ?>"><i class="fas fa-history"></i> My Attendance</a>
                <?php endif; ?>
                <div class="menu-section">ACCOUNT</div>
                <a href="?page=home"><i class="fas fa-home"></i> Back to Home</a>
            </div>
        </div>
    <?php endif; ?>
    <div class="main-content">
        <?php if ($success_msg): ?><div class="alert alert-success"><?php echo $success_msg; ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-error"><?php echo $error_msg; ?></div><?php endif; ?>
        <?php if (isset($attendance_success)): ?><div class="alert alert-success"><?php echo $attendance_success; ?></div><?php endif; ?>
        <?php if (isset($attendance_error)): ?><div class="alert alert-error"><?php echo $attendance_error; ?></div><?php endif; ?>
        <?php if (isset($contact_success)): ?><div class="alert alert-success"><?php echo $contact_success; ?></div><?php endif; ?>
        <?php if (isset($contact_error)): ?><div class="alert alert-error"><?php echo $contact_error; ?></div><?php endif; ?>

        <!-- HOME PAGE -->
        <?php if ($page == 'home'): ?>
            <div class="card" style="text-align:center; background: linear-gradient(135deg, #667eea, #764ba2); color:white;">
                <div style="display:flex; align-items:center; justify-content:center; gap:20px; flex-wrap:wrap;">
                    <img src="Mekdela_Amba_University_logo.jpg" alt="MAU Logo" style="width:100px; height:100px; border-radius:50%; background:white; padding:10px;">
                    <div>
                        <h1 style="font-size:2rem;">Mekdela Amba University</h1>
                        <p>Smart Attendance Management System</p>
                    </div>
                </div>
            </div>
            <div class="card">
                <h2 style="color:#667eea; text-align:center; margin-bottom:20px;"><i class="fas fa-building"></i> Our Departments</h2>
                <div class="features-grid">
                    <div class="feature-card"><i class="fas fa-laptop-code" style="color:#667eea;"></i>
                        <h3>Information Technology (IT)</h3>
                        <p>Comprehensive IT education with focus on modern technologies, networking, and system administration.</p><span class="dept-badge dept-it">6 Courses/Semester</span>
                    </div>
                    <div class="feature-card"><i class="fas fa-microchip" style="color:#28a745;"></i>
                        <h3>Computer Science (CS)</h3>
                        <p>Strong foundation in algorithms, programming, and computational theory.</p><span class="dept-badge dept-cs">6 Courses/Semester</span>
                    </div>
                    <div class="feature-card"><i class="fas fa-code-branch" style="color:#f39c12;"></i>
                        <h3>Software Engineering (SWE)</h3>
                        <p>Focus on software development lifecycle, design patterns, and project management.</p><span class="dept-badge dept-swe">6 Courses/Semester</span>
                    </div>
                </div>
            </div>
            <div class="features-grid">
                <div class="feature-card"><i class="fas fa-qrcode" style="color:#667eea;"></i>
                    <h3>Barcode Scanning</h3>
                    <p>Quick attendance using unique barcodes</p>
                </div>
                <div class="feature-card"><i class="fas fa-sms" style="color:#28a745;"></i>
                    <h3>SMS Notifications</h3>
                    <p>Instant alerts for attendance confirmation</p>
                </div>
                <div class="feature-card"><i class="fas fa-map-marker-alt" style="color:#f39c12;"></i>
                    <h3>Location Tracking</h3>
                    <p>Real-time location verification</p>
                </div>
                <div class="feature-card"><i class="fas fa-chart-line" style="color:#764ba2;"></i>
                    <h3>Analytics & Reports</h3>
                    <p>Comprehensive attendance reports</p>
                </div>
            </div>
            <?php if (!$is_logged_in): ?>
                <div style="text-align:center; margin-top:30px;"><a href="?page=login" class="btn btn-primary" style="padding:15px 30px; font-size:16px;"><i class="fas fa-sign-in-alt"></i> Login to System</a></div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- ABOUT PAGE -->
        <?php if ($page == 'about'): ?>
            <div class="card" style="text-align:center">
                <img src="Mekdela_Amba_University_logo.jpg" alt="MAU Logo" style="width:120px; height:120px; border-radius:50%; margin-bottom:20px;">
                <h1 style="color:#667eea;">About Mekdela Amba University</h1>
                <p style="margin-top:10px">Mekdela Amba University is a premier institution dedicated to quality education and innovation.</p>
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px; margin-top:30px">
                    <div style="background:#f8f9fa; padding:20px; border-radius:15px; border-top:3px solid #667eea"><i class="fas fa-bullseye" style="font-size:2rem; color:#667eea"></i>
                        <h3>Mission</h3>
                        <p>Provide reliable, efficient attendance management</p>
                    </div>
                    <div style="background:#f8f9fa; padding:20px; border-radius:15px; border-top:3px solid #f39c12"><i class="fas fa-eye" style="font-size:2rem; color:#f39c12"></i>
                        <h3>Vision</h3>
                        <p>Lead digital attendance solutions in Ethiopia</p>
                    </div>
                    <div style="background:#f8f9fa; padding:20px; border-radius:15px; border-top:3px solid #28a745"><i class="fas fa-graduation-cap" style="font-size:2rem; color:#28a745"></i>
                        <h3>Values</h3>
                        <p>Integrity, Innovation, Excellence</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- CONTACT PAGE -->
        <?php if ($page == 'contact'): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(350px,1fr)); gap:30px">
                <div class="card">
                    <h2 style="color:#667eea;"><i class="fas fa-address-card"></i> Contact Information</h2>
                    <div class="info-item"><i class="fas fa-map-marker-alt"></i>
                        <div><strong>Address</strong><br>Mekdela Amba, Ethiopia</div>
                    </div>
                    <div class="info-item"><i class="fas fa-phone"></i>
                        <div><strong>Phone</strong><br>+251 99 520 7802</div>
                    </div>
                    <div class="info-item"><i class="fas fa-envelope"></i>
                        <div><strong>Email</strong><br>tsegayehu2@gmail.com</div>
                    </div>
                    <div class="info-item"><i class="fas fa-globe"></i>
                        <div><strong>Website</strong><br>www.mekdela.edu.et</div>
                    </div>
                </div>
                <div class="card">
                    <h2 style="color:#764ba2;"><i class="fas fa-paper-plane"></i> Send Message</h2>
                    <form method="POST">
                        <div class="form-group"><label>Your Name</label><input type="text" name="contact_name" required></div>
                        <div class="form-group"><label>Email</label><input type="email" name="contact_email" required></div>
                        <div class="form-group"><label>Subject</label><input type="text" name="contact_subject" required></div>
                        <div class="form-group"><label>Message</label><textarea name="contact_message" rows="4" required></textarea></div>
                        <button type="submit" name="send_message" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Message</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- LOGIN PAGE -->
        <?php if ($page == 'login' && !$is_logged_in): ?>
            <div class="login-container">
                <div class="login-card">
                    <div class="login-logo"><img src="Mekdela_Amba_University_logo.jpg" alt="MAU Logo" onerror="this.src='https://via.placeholder.com/100'">
                        <h2 style="color:#667eea;">Smart Attendance System</h2>
                        <p>Mekdela Amba University</p>
                    </div>
                    <?php if (isset($login_error)): ?><div class="alert alert-error"><?php echo $login_error; ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="form-group"><label><i class="fas fa-user"></i> Username / ID / Email</label><input type="text" name="username" required placeholder="Enter username, ID, or email"></div>
                        <div class="form-group"><label><i class="fas fa-lock"></i> Password</label><input type="password" name="password" required placeholder="Enter password"></div>
                        <div class="form-group"><label><i class="fas fa-phone"></i> Registered Phone</label><input type="tel" name="phone" required placeholder="Enter your registered phone number"></div>
                        <button type="submit" name="do_login" class="btn btn-primary" style="width:100%"><i class="fas fa-sign-in-alt"></i> Login</button>
                    </form>
                    <hr style="margin:20px 0">
                    <div style="font-size:12px;color:#666;text-align:center">
                        <p><strong>Demo Accounts:</strong></p>
                        <p>👑 Admin: admin / admin123 | Phone: 0912345678</p>
                        <p>🎓 Student: student / student123 | Phone: 0995207802</p>
                    </div>
                    <div style="margin-top:15px; text-align:center;"><a href="?page=home" class="btn btn-info btn-sm"><i class="fas fa-home"></i> Back to Home</a></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- CREATE STUDENT PAGE -->
        <?php if ($is_logged_in && $page == 'create_student' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-user-graduate"></i> Create Student Account with Course Enrollment</h2>
                </div>
                <form method="POST" id="createStudentForm">
                    <div class="form-row">
                        <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" required></div>
                        <div class="form-group"><label>Username *</label><input type="text" name="username" required></div>
                        <div class="form-group"><label>Password *</label><input type="password" name="password" required></div>
                        <div class="form-group"><label>University ID *</label><input type="text" name="university_id" required></div>
                        <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
                        <div class="form-group"><label>Phone *</label><input type="tel" name="phone" required></div>
                        <div class="form-group"><label>Age</label><input type="number" name="age"></div>
                        <div class="form-group"><label>Gender</label><select name="gender">
                                <option>Male</option>
                                <option>Female</option>
                            </select></div>
                        <div class="form-group"><label>Department *</label><select name="department_id" id="dept_select" required onchange="loadCourses()">
                                <option value="">-- Select Department --</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['code']; ?>)</option><?php endforeach; ?>
                            </select></div>
                        <div class="form-group"><label>Student Year *</label><select name="student_year" id="year_select" required onchange="loadCourses()">
                                <option value="">-- Select Year --</option><?php for ($i = 1; $i <= 4; $i++): ?><option value="<?php echo $i; ?>"><?php echo $i; ?> Year</option><?php endfor; ?>
                            </select></div>
                        <div class="form-group"><label>Current Semester *</label><select name="current_semester" id="semester_select" required onchange="loadCourses()">
                                <option value="">-- Select Semester --</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select></div>
                    </div>
                    <div class="form-group"><label><i class="fas fa-book"></i> Select Courses to Enroll</label>
                        <div id="courses_container" class="courses-grid">
                            <div class="alert alert-info">Please select department, year, and semester to view available courses.</div>
                        </div>
                        <div class="alert alert-info" style="margin-top:10px; font-size:12px;"><i class="fas fa-info-circle"></i> Each department offers exactly 6 courses per semester as per the curriculum.</div>
                    </div>
                    <div class="form-group"><button type="button" class="btn btn-info" onclick="selectAllCourses()"><i class="fas fa-check-double"></i> Select All</button> <button type="button" class="btn btn-warning" onclick="deselectAllCourses()"><i class="fas fa-times"></i> Deselect All</button> <button type="submit" name="create_student" class="btn btn-primary"><i class="fas fa-save"></i> Create Student</button></div>
                </form>
            </div>
            <script>
                function loadCourses() {
                    var d = document.getElementById('dept_select').value,
                        y = document.getElementById('year_select').value,
                        s = document.getElementById('semester_select').value;
                    if (d && y && s) {
                        var c = document.getElementById('courses_container');
                        c.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Loading courses...</div>';
                        fetch('?ajax=get_courses&dept=' + d + '&year=' + y + '&semester=' + s).then(function(r) {
                            return r.json()
                        }).then(function(d) {
                            if (d.courses && d.courses.length > 0) {
                                var h = '';
                                for (var i = 0; i < d.courses.length; i++) {
                                    var co = d.courses[i];
                                    h += '<div class="course-checkbox"><input type="checkbox" name="courses[]" value="' + co.id + '" id="course_' + co.id + '"><label for="course_' + co.id + '"><strong><i class="fas fa-book-open"></i> ' + co.course_code + '</strong><small>' + co.course_name + ' (' + co.credits + ' credits)</small></label></div>'
                                }
                                c.innerHTML = h
                            } else {
                                c.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> No courses available.</div>'
                            }
                        }).catch(function(e) {
                            c.innerHTML = '<div class="alert alert-error">Error loading courses.</div>'
                        })
                    } else {
                        document.getElementById('courses_container').innerHTML = '<div class="alert alert-info">Please select department, year, and semester.</div>'
                    }
                }

                function selectAllCourses() {
                    document.querySelectorAll('input[name="courses[]"]').forEach(function(cb) {
                        cb.checked = true
                    })
                }

                function deselectAllCourses() {
                    document.querySelectorAll('input[name="courses[]"]').forEach(function(cb) {
                        cb.checked = false
                    })
                }
            </script>
        <?php endif; ?>

        <!-- ADMIN DASHBOARD -->
        <?php if ($is_logged_in && $page == 'dashboard' && $user_role == 'admin'):
            $dept_attendance_stats = $pdo->query("SELECT d.id, d.name as department_name, d.code, COUNT(DISTINCT u.id) as total_students, COUNT(a.id) as total_attendance, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count, SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count, SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_count, (SELECT COUNT(*) FROM courses WHERE department_id = d.id) as total_courses FROM departments d LEFT JOIN users u ON u.department_id = d.id AND u.role = 'student' AND u.status = 'active' LEFT JOIN attendance a ON a.student_id = u.id GROUP BY d.id, d.name, d.code ORDER BY total_attendance DESC")->fetchAll();
            $overall_total_students = array_sum(array_column($dept_attendance_stats, 'total_students'));
            $overall_total_attendance = array_sum(array_column($dept_attendance_stats, 'total_attendance'));
            $overall_present = array_sum(array_column($dept_attendance_stats, 'present_count'));
            $overall_late = array_sum(array_column($dept_attendance_stats, 'late_count'));
            $overall_absent = array_sum(array_column($dept_attendance_stats, 'absent_count'));
            $overall_excused = array_sum(array_column($dept_attendance_stats, 'excused_count'));
            $overall_percentage = $overall_total_students > 0 ? round(($overall_total_attendance / $overall_total_students) * 100, 2) : 0;
        ?>
            <div class="stats-grid">
                <div class="stat-card"><i class="fas fa-users"></i>
                    <div class="number"><?php echo $stats['total_students']; ?></div>
                    <div class="label">Active Students</div><small style="color:#dc3545;">Inactive: <?php echo $stats['total_inactive_students']; ?></small>
                </div>
                <div class="stat-card"><i class="fas fa-chalkboard-user"></i>
                    <div class="number"><?php echo $stats['total_teachers']; ?></div>
                    <div class="label">Active Teachers</div><small style="color:#dc3545;">Inactive: <?php echo $stats['total_inactive_teachers']; ?></small>
                </div>
                <div class="stat-card"><i class="fas fa-book"></i>
                    <div class="number"><?php echo $stats['total_courses']; ?></div>
                    <div class="label">Courses</div>
                </div>
                <div class="stat-card"><i class="fas fa-calendar-day"></i>
                    <div class="number"><?php echo $stats['today_attendance']; ?></div>
                    <div class="label">Today's Attendance</div>
                </div>
                <div class="stat-card"><i class="fas fa-history"></i>
                    <div class="number"><?php echo $stats['total_attendance']; ?></div>
                    <div class="label">Total Records</div>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-building"></i> Department-wise Attendance Statistics</h2><a href="?page=reports" class="btn btn-primary btn-sm"><i class="fas fa-chart-line"></i> View Full Reports</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Department</th>
                                <th>Code</th>
                                <th>Students</th>
                                <th>Courses</th>
                                <th style="color:#28a745;">Present</th>
                                <th style="color:#ffc107;">Late</th>
                                <th style="color:#dc3545;">Absent</th>
                                <th style="color:#17a2b8;">Excused</th>
                                <th>Total</th>
                                <th>Rate</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody><?php if (count($dept_attendance_stats) > 0): $cnt = 1;
                                    foreach ($dept_attendance_stats as $dept): $rate = $dept['total_students'] > 0 ? round(($dept['total_attendance'] / $dept['total_students']) * 100, 2) : 0;
                                        $color = getAttendanceColor($rate); ?><tr style="border-left:4px solid <?php echo $color; ?>;">
                                        <td><?php echo $cnt++; ?></td>
                                        <td><strong><?php echo $dept['department_name']; ?></strong></td>
                                        <td><span class="dept-badge <?php echo $dept['code'] == 'IT' ? 'dept-it' : ($dept['code'] == 'CS' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $dept['code']; ?></span></td>
                                        <td><span class="badge" style="background:#667eea;"><?php echo $dept['total_students']; ?></span></td>
                                        <td><span class="badge" style="background:#764ba2;"><?php echo $dept['total_courses']; ?></span></td>
                                        <td style="color:#28a745;"><?php echo $dept['present_count']; ?></td>
                                        <td style="color:#ffc107;"><?php echo $dept['late_count']; ?></td>
                                        <td style="color:#dc3545;"><?php echo $dept['absent_count']; ?></td>
                                        <td style="color:#17a2b8;"><?php echo $dept['excused_count']; ?></td>
                                        <td><strong><?php echo $dept['total_attendance']; ?></strong></td>
                                        <td><span style="background:<?php echo $color; ?>; padding:4px 12px; border-radius:20px; color:white;"><?php echo $rate; ?>%</span></td>
                                        <td><span style="background:<?php echo $color; ?>; padding:4px 12px; border-radius:20px; color:white;"><i class="fas <?php echo $rate >= 85 ? 'fa-trophy' : ($rate >= 70 ? 'fa-smile' : ($rate >= 50 ? 'fa-meh' : ($rate >= 30 ? 'fa-frown' : 'fa-skull'))); ?>"></i> <?php echo $rate >= 85 ? 'Excellent' : ($rate >= 70 ? 'Good' : ($rate >= 50 ? 'Average' : ($rate >= 30 ? 'Poor' : 'Critical'))); ?></span></td>
                                    </tr><?php endforeach;
                                    else: ?><tr>
                                    <td colspan="12" style="text-align:center;">No data available</td>
                                </tr><?php endif; ?></tbody>
                        <tfoot>
                            <tr style="background:#f8f9fa;">
                                <td colspan="3"><strong>Total:</strong></td>
                                <td><?php echo $overall_total_students; ?></td>
                                <td><?php echo array_sum(array_column($dept_attendance_stats, 'total_courses')); ?></td>
                                <td style="color:#28a745;"><?php echo $overall_present; ?></td>
                                <td style="color:#ffc107;"><?php echo $overall_late; ?></td>
                                <td style="color:#dc3545;"><?php echo $overall_absent; ?></td>
                                <td style="color:#17a2b8;"><?php echo $overall_excused; ?></td>
                                <td><?php echo $overall_total_attendance; ?></td>
                                <td colspan="2"><span style="background:<?php echo getAttendanceColor($overall_percentage); ?>; padding:4px 12px; border-radius:20px; color:white;"><?php echo $overall_percentage; ?>% Overall</span></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
                <div class="stat-card" style="border-top-color:#28a745;"><i class="fas fa-check-circle" style="color:#28a745;"></i>
                    <div class="number" style="color:#28a745;"><?php echo $overall_present; ?></div>
                    <div class="label">Total Present</div>
                </div>
                <div class="stat-card" style="border-top-color:#ffc107;"><i class="fas fa-clock" style="color:#ffc107;"></i>
                    <div class="number" style="color:#ffc107;"><?php echo $overall_late; ?></div>
                    <div class="label">Total Late</div>
                </div>
                <div class="stat-card" style="border-top-color:#dc3545;"><i class="fas fa-times-circle" style="color:#dc3545;"></i>
                    <div class="number" style="color:#dc3545;"><?php echo $overall_absent; ?></div>
                    <div class="label">Total Absent</div>
                </div>
                <div class="stat-card" style="border-top-color:#17a2b8;"><i class="fas fa-file-alt" style="color:#17a2b8;"></i>
                    <div class="number" style="color:#17a2b8;"><?php echo $overall_excused; ?></div>
                    <div class="label">Total Excused</div>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(400px,1fr)); gap:25px">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-venus-mars"></i> Gender Distribution</h2>
                    </div><canvas id="genderChart" style="max-height:250px"></canvas>
                    <div style="margin-top:15px; text-align:center"><span class="badge" style="background:#667eea;">Male: <?php echo $stats['male_students']; ?></span> <span class="badge" style="background:#28a745;">Female: <?php echo $stats['female_students']; ?></span></div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-line"></i> System Overview</h2>
                    </div>
                    <div style="padding:20px">
                        <p><i class="fas fa-check-circle" style="color:#28a745"></i> Total Attendance: <strong><?php echo $stats['total_attendance']; ?></strong></p>
                        <p><i class="fas fa-calendar-day" style="color:#667eea"></i> Today's Attendance: <strong><?php echo $stats['today_attendance']; ?></strong></p>
                        <p><i class="fas fa-book" style="color:#f39c12"></i> Active Courses: <strong><?php echo $stats['total_courses']; ?></strong></p>
                        <p><i class="fas fa-chalkboard-user" style="color:#764ba2"></i> Active Teachers: <strong><?php echo $stats['total_teachers']; ?></strong></p>
                        <p><i class="fas fa-user-graduate" style="color:#17a2b8"></i> Active Students: <strong><?php echo $stats['total_students']; ?></strong></p>
                        <hr>
                        <p><i class="fas fa-chart-pie" style="color:#f39c12"></i> Overall Rate: <strong style="color:<?php echo getAttendanceColor($overall_percentage); ?>;"><?php echo $overall_percentage; ?>%</strong></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- TEACHER DASHBOARD -->
        <?php if ($is_logged_in && $page == 'dashboard' && $user_role == 'teacher'): ?>
            <div class="card" style="text-align:center; background:linear-gradient(135deg,#667eea,#764ba2); color:white">
                <h2><i class="fas fa-chalkboard-user"></i> Welcome, <?php echo $user_name; ?>!</h2>
                <p>Teacher Dashboard</p>
            </div>
            <div class="stats-grid">
                <div class="stat-card"><i class="fas fa-book"></i>
                    <div class="number"><?php echo count($teacher_courses); ?></div>
                    <div class="label">My Courses</div>
                </div>
                <div class="stat-card"><i class="fas fa-users"></i>
                    <div class="number"><?php echo count($teacher_students); ?></div>
                    <div class="label">My Students</div>
                </div>
                <div class="stat-card"><i class="fas fa-calendar-check"></i>
                    <div class="number"><?php echo count($teacher_attendance); ?></div>
                    <div class="label">Attendance Records</div>
                </div>
            </div>
        <?php endif; ?>

        <!-- STUDENT DASHBOARD -->
        <?php if ($is_logged_in && $page == 'dashboard' && $user_role == 'student'): ?>
            <div class="card" style="text-align:center; background:linear-gradient(135deg,#667eea,#764ba2); color:white">
                <h2><i class="fas fa-user-graduate"></i> Welcome, <?php echo $user_name; ?>!</h2>
                <p>Student Dashboard - Year: <?php echo getStudentYears()[$_SESSION['student_year'] ?? 1]; ?> | Semester: <?php echo $_SESSION['current_semester'] ?? 1; ?></p>
            </div>
            <div class="stats-grid">
                <div class="stat-card"><i class="fas fa-book"></i>
                    <div class="number"><?php echo count($student_courses); ?></div>
                    <div class="label">Enrolled Courses</div>
                </div>
                <div class="stat-card"><i class="fas fa-calendar-check"></i>
                    <div class="number"><?php echo count($student_attendance); ?></div>
                    <div class="label">Attendance Records</div>
                </div>
                <div class="stat-card"><i class="fas fa-qrcode"></i>
                    <div class="number" style="font-size:12px;"><?php echo $user_barcode; ?></div>
                    <div class="label">Your Barcode</div>
                </div>
            </div>
        <?php endif; ?>

        <!-- STUDENTS PAGE -->
        <?php if ($is_logged_in && $page == 'students' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-user-graduate"></i> Students Management</h2><a href="?page=create_student" class="btn btn-success"><i class="fas fa-plus"></i> Add New Student</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>University ID</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Department</th>
                                <th>Year</th>
                                <th>Semester</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th>Barcode</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($all_students as $s): ?><tr>
                                    <td><?php echo $s['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($s['full_name']); ?></strong></td>
                                    <td><?php echo $s['username']; ?></td>
                                    <td><?php echo $s['university_id']; ?></td>
                                    <td><?php echo $s['email']; ?></td>
                                    <td><?php echo $s['phone']; ?></td>
                                    <td><span class="dept-badge <?php echo $s['department_name'] == 'Information Technology' ? 'dept-it' : ($s['department_name'] == 'Computer Science' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $s['department_name'] ?? 'N/A'; ?></span></td>
                                    <td><span class="badge" style="background:#f39c12;"><?php echo getStudentYears()[$s['student_year'] ?? 1]; ?></span></td>
                                    <td><span class="badge" style="background:#17a2b8;">Semester <?php echo $s['current_semester'] ?? 1; ?></span></td>
                                    <td><?php echo $s['gender'] ?? 'N/A'; ?></td>
                                    <td><?php echo $s['status'] == 'active' ? '<span class="status-active"><i class="fas fa-check-circle"></i> Active</span>' : '<span class="status-inactive"><i class="fas fa-ban"></i> Inactive</span>'; ?></td>
                                    <td><code><?php echo $s['barcode']; ?></code></td>
                                    <td>
                                        <div style="display:flex; gap:5px; flex-wrap:wrap;"><a href="?page=students&edit_student=<?php echo $s['id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a><?php if ($s['status'] == 'active'): ?><a href="?toggle_status=<?php echo $s['id']; ?>&status=inactive" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this student?')"><i class="fas fa-ban"></i></a><?php else: ?><a href="?toggle_status=<?php echo $s['id']; ?>&status=active" class="btn btn-success btn-sm" onclick="return confirm('Activate this student?')"><i class="fas fa-check-circle"></i></a><?php endif; ?><a href="?delete_student=<?php echo $s['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this student permanently?')"><i class="fas fa-trash"></i></a><a href="?reset_password=<?php echo $s['id']; ?>&role=student" class="btn btn-primary btn-sm" onclick="return confirm('Reset password to student123?')"><i class="fas fa-key"></i></a></div>
                                    </td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div>
            </div>
            <?php if ($edit_student_data): ?><div class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Edit Student</h3><a href="?page=students" class="close-modal">&times;</a>
                        </div>
                        <form method="POST"><input type="hidden" name="student_id" value="<?php echo $edit_student_data['id']; ?>">
                            <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?php echo htmlspecialchars($edit_student_data['full_name']); ?>" required></div>
                            <div class="form-group"><label>Username</label><input type="text" name="username" value="<?php echo $edit_student_data['username']; ?>" required></div>
                            <div class="form-group"><label>University ID</label><input type="text" name="university_id" value="<?php echo $edit_student_data['university_id']; ?>" required></div>
                            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo $edit_student_data['email']; ?>" required></div>
                            <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?php echo $edit_student_data['phone']; ?>" required></div>
                            <div class="form-group"><label>Age</label><input type="number" name="age" value="<?php echo $edit_student_data['age']; ?>"></div>
                            <div class="form-group"><label>Gender</label><select name="gender">
                                    <option>Male</option>
                                    <option>Female</option>
                                    <option>Other</option>
                                </select></div>
                            <div class="form-group"><label>Department</label><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $edit_student_data['department_id'] == $d['id'] ? 'selected' : ''; ?>><?php echo $d['name']; ?></option><?php endforeach; ?></select></div>
                            <div class="form-group"><label>Student Year</label><select name="student_year"><?php foreach (getStudentYears() as $key => $year): ?><option value="<?php echo $key; ?>" <?php echo ($edit_student_data['student_year'] ?? 1) == $key ? 'selected' : ''; ?>><?php echo $year; ?></option><?php endforeach; ?></select></div>
                            <div class="form-group"><label>Current Semester</label><select name="current_semester"><?php foreach (getSemesters() as $sem): ?><option value="<?php echo $sem; ?>" <?php echo ($edit_student_data['current_semester'] ?? 1) == $sem ? 'selected' : ''; ?>>Semester <?php echo $sem; ?></option><?php endforeach; ?></select></div>
                            <div class="form-group"><button type="submit" name="update_student" class="btn btn-primary">Update Student</button> <a href="?page=students" class="btn btn-danger">Cancel</a></div>
                        </form>
                    </div>
                </div><?php endif; ?>
        <?php endif; ?>

        <!-- TEACHERS PAGE -->
        <?php if ($is_logged_in && $page == 'teachers' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-chalkboard-user"></i> Teachers Management</h2><a href="?page=create_teacher" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Add New Teacher</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>University ID</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Barcode</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($all_teachers as $t): ?><tr>
                                    <td><?php echo $t['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($t['full_name']); ?></strong></td>
                                    <td><?php echo $t['username']; ?></td>
                                    <td><?php echo $t['university_id']; ?></td>
                                    <td><?php echo $t['email']; ?></td>
                                    <td><?php echo $t['phone']; ?></td>
                                    <td><span class="dept-badge <?php echo $t['department_name'] == 'Information Technology' ? 'dept-it' : ($t['department_name'] == 'Computer Science' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $t['department_name'] ?? 'N/A'; ?></span></td>
                                    <td><?php echo $t['status'] == 'active' ? '<span class="status-active"><i class="fas fa-check-circle"></i> Active</span>' : '<span class="status-inactive"><i class="fas fa-ban"></i> Inactive</span>'; ?></td>
                                    <td><code><?php echo $t['barcode']; ?></code></td>
                                    <td>
                                        <div style="display:flex; gap:5px;"><a href="?page=teachers&edit_teacher=<?php echo $t['id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a><?php if ($t['status'] == 'active'): ?><a href="?toggle_teacher_status=<?php echo $t['id']; ?>&status=inactive" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this teacher?')"><i class="fas fa-ban"></i></a><?php else: ?><a href="?toggle_teacher_status=<?php echo $t['id']; ?>&status=active" class="btn btn-success btn-sm" onclick="return confirm('Activate this teacher?')"><i class="fas fa-check-circle"></i></a><?php endif; ?><a href="?delete_teacher=<?php echo $t['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this teacher permanently?')"><i class="fas fa-trash"></i></a><a href="?reset_password=<?php echo $t['id']; ?>&role=teacher" class="btn btn-primary btn-sm" onclick="return confirm('Reset password to teacher123?')"><i class="fas fa-key"></i></a></div>
                                    </td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div>
            </div>
            <?php if ($edit_teacher_data): ?><div class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Edit Teacher</h3><a href="?page=teachers" class="close-modal">&times;</a>
                        </div>
                        <form method="POST"><input type="hidden" name="teacher_id" value="<?php echo $edit_teacher_data['id']; ?>">
                            <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?php echo htmlspecialchars($edit_teacher_data['full_name']); ?>" required></div>
                            <div class="form-group"><label>Username</label><input type="text" name="username" value="<?php echo $edit_teacher_data['username']; ?>" required></div>
                            <div class="form-group"><label>University ID</label><input type="text" name="university_id" value="<?php echo $edit_teacher_data['university_id']; ?>" required></div>
                            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo $edit_teacher_data['email']; ?>" required></div>
                            <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?php echo $edit_teacher_data['phone']; ?>" required></div>
                            <div class="form-group"><label>Department</label><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $edit_teacher_data['department_id'] == $d['id'] ? 'selected' : ''; ?>><?php echo $d['name']; ?></option><?php endforeach; ?></select></div>
                            <div class="form-group"><button type="submit" name="update_teacher" class="btn btn-primary">Update Teacher</button> <a href="?page=teachers" class="btn btn-danger">Cancel</a></div>
                        </form>
                    </div>
                </div><?php endif; ?>
        <?php endif; ?>

        <!-- ADD COURSE PAGE -->
        <?php if ($is_logged_in && $page == 'add_course' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-plus-circle"></i> Add New Course</h2>
                </div>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group"><label>Course Code</label><input type="text" name="course_code" required></div>
                        <div class="form-group"><label>Course Name</label><input type="text" name="course_name" required></div>
                        <div class="form-group"><label>Credits</label><input type="number" name="credits" value="3"></div>
                        <div class="form-group"><label>Department</label><select name="department_id" required><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['code']; ?>)</option><?php endforeach; ?></select></div>
                        <div class="form-group"><label>Year Level</label><select name="year_level">
                                <option value="1">Year 1</option>
                                <option value="2">Year 2</option>
                                <option value="3">Year 3</option>
                                <option value="4">Year 4</option>
                            </select></div>
                        <div class="form-group"><label>Semester</label><select name="semester">
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select></div>
                        <div class="form-group"><label>Academic Year</label><select name="academic_year"><?php foreach (getAcademicYears() as $year): ?><option value="<?php echo $year; ?>"><?php echo $year; ?></option><?php endforeach; ?></select></div>
                        <div class="form-group"><label>Teacher (Optional)</label><select name="teacher_id">
                                <option value="">-- None --</option><?php foreach ($teachers_list as $t): ?><option value="<?php echo $t['id']; ?>"><?php echo $t['full_name']; ?></option><?php endforeach; ?>
                            </select></div>
                    </div><button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
                </form>
                <div class="card" style="margin-top:20px;">
                    <div class="card-header">
                        <h2><i class="fas fa-database"></i> Auto-populate Courses from Curriculum</h2>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group"><label>Department</label><select name="department_id" required><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['code']; ?>)</option><?php endforeach; ?></select></div>
                            <div class="form-group"><label>Year Level</label><select name="year_level">
                                    <option value="1">Year 1</option>
                                    <option value="2">Year 2</option>
                                    <option value="3">Year 3</option>
                                    <option value="4">Year 4</option>
                                </select></div>
                            <div class="form-group"><label>Semester</label><select name="semester">
                                    <option value="1">Semester 1</option>
                                    <option value="2">Semester 2</option>
                                </select></div>
                            <div class="form-group"><label>Academic Year</label><select name="academic_year"><?php foreach (getAcademicYears() as $year): ?><option value="<?php echo $year; ?>"><?php echo $year; ?></option><?php endforeach; ?></select></div>
                        </div><button type="submit" name="auto_populate_courses" class="btn btn-success"><i class="fas fa-download"></i> Populate 6 Courses</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- ASSIGN COURSE PAGE -->
        <?php if ($is_logged_in && $page == 'assign_course' && $user_role == 'admin'): $all_courses = $pdo->query("SELECT c.*, d.name as dept_name, d.code, u.full_name as teacher_name FROM courses c LEFT JOIN departments d ON c.department_id=d.id LEFT JOIN users u ON c.teacher_id=u.id ORDER BY c.course_code")->fetchAll(); ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-chalkboard"></i> Assign Course to Teacher</h2>
                </div>
                <form method="POST">
                    <div class="form-group"><label>Select Course</label><select name="course_id" required>
                            <option value="">-- Select Course --</option><?php foreach ($all_courses as $c): ?><option value="<?php echo $c['id']; ?>">[<?php echo $c['course_code']; ?>] <?php echo $c['course_name']; ?> - <?php echo $c['dept_name']; ?> (<?php echo $c['code']; ?>) - Current: <?php echo $c['teacher_name'] ?: 'Not Assigned'; ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="form-group"><label>Assign Teacher</label><select name="teacher_id">
                            <option value="">-- Unassign --</option><?php foreach ($teachers_list as $t): ?><option value="<?php echo $t['id']; ?>"><?php echo $t['full_name']; ?></option><?php endforeach; ?>
                        </select></div><button type="submit" name="assign_course_submit" class="btn btn-primary">Update Assignment</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- ATTENDANCE RECORDS PAGE -->
        <?php if ($is_logged_in && $page == 'attendance_records' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-calendar-check"></i> All Attendance Records</h2><a href="?download_all_attendance=1" class="btn btn-success btn-sm"><i class="fas fa-download"></i> Download Excel</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Student Name</th>
                                <th>University ID</th>
                                <th>Department</th>
                                <th>Course</th>
                                <th>Time</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody><?php $cnt = 1;
                                foreach ($all_attendance as $att): ?><tr>
                                    <td><?php echo $cnt++; ?></td>
                                    <td><?php echo $att['date']; ?></td>
                                    <td><?php echo $att['day_of_week']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($att['full_name']); ?></strong></td>
                                    <td><?php echo $att['university_id']; ?></td>
                                    <td><span class="dept-badge <?php echo $att['department_name'] == 'Information Technology' ? 'dept-it' : ($att['department_name'] == 'Computer Science' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $att['department_name']; ?></span></td>
                                    <td><?php echo $att['course_code']; ?> - <?php echo $att['course_name']; ?></td>
                                    <td><?php echo date('h:i A', strtotime($att['time'])); ?></td>
                                    <td><?php echo $att['location_name'] ?? 'Campus'; ?></td>
                                    <td><?php echo getStatusBadge($att['status']); ?></td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- REPORTS PAGE -->
        <?php if ($is_logged_in && $page == 'reports' && $user_role == 'admin'): ?>
            <div class="card" style="text-align:center; background:linear-gradient(135deg,#667eea,#764ba2); color:white; margin-bottom:30px;">
                <h1 style="font-size:1.8rem;"><i class="fas fa-chart-line"></i> Attendance Reports & Analytics</h1>
                <p>Department-wise Comprehensive Analysis</p>
            </div>
            <div class="report-tabs-modern"><a href="?page=reports&report_type=daily" class="report-tab-modern <?php echo $report_type == 'daily' ? 'active' : ''; ?>"><i class="fas fa-calendar-day"></i> Daily</a><a href="?page=reports&report_type=weekly" class="report-tab-modern <?php echo $report_type == 'weekly' ? 'active' : ''; ?>"><i class="fas fa-calendar-week"></i> Weekly</a><a href="?page=reports&report_type=monthly" class="report-tab-modern <?php echo $report_type == 'monthly' ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Monthly</a><a href="?page=reports&report_type=semester" class="report-tab-modern <?php echo $report_type == 'semester' ? 'active' : ''; ?>"><i class="fas fa-graduation-cap"></i> Semester</a></div>
            <div class="filter-bar-modern">
                <div class="filter-group"><label>Filter by Department</label><select id="dept_filter" onchange="applyFilter()">
                        <option value="">All Departments</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['code']; ?>)</option><?php endforeach; ?>
                    </select></div><?php if ($report_type == 'daily'): ?><div class="filter-group"><label>Select Date</label><input type="date" id="report_date" value="<?php echo $report_date; ?>" onchange="applyFilter()"></div><?php endif; ?><div class="filter-group"><button class="btn btn-download" onclick="downloadReport()"><i class="fas fa-download"></i> Download Report</button></div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-bar"></i> <?php echo ucfirst($report_type); ?> Attendance Summary <?php if ($report_type == 'daily'): ?>- <?php echo date('F j, Y', strtotime($report_date));
                                                                                                                                                        endif; ?></h2>
                </div>
                <div class="table-wrapper">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Code</th>
                                <th>Enrolled</th>
                                <th><i class="fas fa-check-circle" style="color:#28a745;"></i> Present</th>
                                <th><i class="fas fa-clock" style="color:#ffc107;"></i> Late</th>
                                <th><i class="fas fa-times-circle" style="color:#dc3545;"></i> Absent</th><?php if ($report_type == 'semester'): ?><th><i class="fas fa-file-alt" style="color:#17a2b8;"></i> Excused</th>
                                    <th><i class="fas fa-chalkboard"></i> Courses</th><?php else: ?><th><i class="fas fa-file-alt" style="color:#17a2b8;"></i> Excused</th><?php endif; ?><th><i class="fas fa-users"></i> Unique</th>
                                <th><i class="fas fa-chart-line"></i> Total</th>
                                <th><i class="fas fa-percent"></i> %</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody><?php $rep_data = ${$report_type . '_report'};
                                foreach ($rep_data as $r): $dept_code = '';
                                    foreach ($departments as $d) {
                                        if ($d['name'] == $r['department_name']) {
                                            $dept_code = $d['code'];
                                            break;
                                        }
                                    }
                                    $pct = $r['total_enrolled'] > 0 ? round(($r['unique_students'] / $r['total_enrolled']) * 100, 2) : 0;
                                    $c = getAttendanceColor($pct);
                                    $perf_text = $pct >= 85 ? 'Excellent' : ($pct >= 70 ? 'Good' : ($pct >= 50 ? 'Average' : ($pct >= 30 ? 'Poor' : 'Critical')));
                                    $perf_icon = $pct >= 85 ? 'fa-trophy' : ($pct >= 70 ? 'fa-smile' : ($pct >= 50 ? 'fa-meh' : ($pct >= 30 ? 'fa-frown' : 'fa-skull'))); ?><tr style="border-left:4px solid <?php echo $c; ?>;">
                                    <td><strong><?php echo $r['department_name']; ?></strong></td>
                                    <td><span class="dept-badge <?php echo $dept_code == 'IT' ? 'dept-it' : ($dept_code == 'CS' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $dept_code; ?></span></td>
                                    <td><?php echo $r['total_enrolled']; ?></td>
                                    <td style="color:#28a745; font-weight:bold;"><?php echo $r['present_count']; ?></td>
                                    <td style="color:#ffc107; font-weight:bold;"><?php echo $r['late_count']; ?></td>
                                    <td style="color:#dc3545; font-weight:bold;"><?php echo $r['absent_count']; ?></td>
                                    <td style="color:#17a2b8;"><?php echo $r['excused_count'] ?? 0; ?></td>
                                    <td><strong><?php echo $r['unique_students']; ?></strong></td>
                                    <td><?php echo $r['total_attendance']; ?></td>
                                    <td><span style="background:<?php echo $c; ?>; padding:8px 15px; border-radius:25px; color:white; display:inline-block; font-weight:bold;"><?php echo $pct; ?>%</span></td>
                                    <td><span style="background:<?php echo $c; ?>; padding:5px 12px; border-radius:20px; color:white;"><i class="fas <?php echo $perf_icon; ?>"></i> <?php echo $perf_text; ?></span></td>
                                </tr><?php endforeach;
                                    if (empty($rep_data)): ?><tr>
                                    <td colspan="11" style="text-align:center; padding:40px;"><i class="fas fa-chart-line" style="font-size:48px; color:#ccc;"></i>
                                        <p>No data available</p>
                                    </td>
                                </tr><?php endif; ?></tbody>
                    </table>
                </div>
            </div>
            <script>
                function applyFilter() {
                    var d = document.getElementById('dept_filter')?.value || '',
                        dt = document.getElementById('report_date')?.value || '',
                        url = '?page=reports&report_type=<?php echo $report_type; ?>';
                    if (d) url += '&dept_id=' + d;
                    if (dt && '<?php echo $report_type; ?>' == 'daily') url += '&report_date=' + dt;
                    window.location.href = url;
                }

                function downloadReport() {
                    var d = document.getElementById('dept_filter')?.value || '',
                        dt = document.getElementById('report_date')?.value || '',
                        t = '<?php echo $report_type; ?>',
                        u = t == 'daily' ? '?download_daily=1' : (t == 'weekly' ? '?download_weekly=1' : (t == 'monthly' ? '?download_monthly=1' : '?download_semester=1'));
                    if (d) u += '&dept_id=' + d;
                    if (dt && t == 'daily') u += '&report_date=' + dt;
                    window.location.href = u;
                }
            </script>
        <?php endif; ?>

        <!-- CREATE TEACHER PAGE -->
        <?php if ($is_logged_in && $page == 'create_teacher' && $user_role == 'admin'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-chalkboard-user"></i> Create Teacher Account</h2>
                </div>
                <form method="POST" onsubmit="return validateTeacherForm()">
                    <div class="form-row">
                        <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" id="full_name" required></div>
                        <div class="form-group"><label>Username *</label><input type="text" name="username" id="username" required></div>
                        <div class="form-group"><label>Password *</label><input type="password" name="password" id="password" required><small>Default: teacher123</small></div>
                        <div class="form-group"><label>University ID *</label><input type="text" name="university_id" id="university_id" required></div>
                        <div class="form-group"><label>Email *</label><input type="email" name="email" id="email" required></div>
                        <div class="form-group"><label>Phone *</label><input type="tel" name="phone" id="phone" required></div>
                        <div class="form-group"><label>Department *</label><select name="department_id" id="department_id" required>
                                <option value="">-- Select Department --</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['code']; ?>)</option><?php endforeach; ?>
                            </select></div>
                    </div>
                    <div class="form-group"><button type="submit" name="create_teacher" class="btn btn-primary"><i class="fas fa-save"></i> Create Teacher</button> <a href="?page=teachers" class="btn btn-danger"><i class="fas fa-times"></i> Cancel</a></div>
                </form>
            </div>
            <script>
                function validateTeacherForm() {
                    var p = document.getElementById('phone').value,
                        e = document.getElementById('email').value,
                        u = document.getElementById('username').value,
                        pw = document.getElementById('password').value;
                    if (!/^(09|07)\d{8}$/.test(p)) {
                        alert('Invalid phone number');
                        return false;
                    }
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e)) {
                        alert('Invalid email');
                        return false;
                    }
                    if (u.length < 3) {
                        alert('Username too short');
                        return false;
                    }
                    if (pw.length < 4) {
                        alert('Password too short');
                        return false;
                    }
                    return true;
                }
            </script>
        <?php endif; ?>

        <!-- TEACHER PAGES -->
        <?php if ($is_logged_in && $user_role == 'teacher'): ?>
            <?php if ($page == 'my_courses'): ?><div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-book"></i> My Courses</h2>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Course Name</th>
                                    <th>Department</th>
                                    <th>Credits</th>
                                    <th>Semester</th>
                                    <th>Year</th>
                                    <th>Students</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach ($teacher_courses as $c): $en = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id=?");
                                        $en->execute([$c['id']]); ?><tr>
                                        <td><strong><?php echo $c['course_code']; ?></strong></td>
                                        <td><?php echo $c['course_name']; ?></td>
                                        <td><span class="dept-badge <?php echo $c['department_name'] == 'Information Technology' ? 'dept-it' : ($c['department_name'] == 'Computer Science' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $c['department_name']; ?></span></td>
                                        <td><?php echo $c['credits']; ?></td>
                                        <td>Semester <?php echo $c['semester']; ?></td>
                                        <td>Year <?php echo $c['year_level']; ?></td>
                                        <td><span class="badge" style="background:#667eea;"><?php echo $en->fetchColumn(); ?> Students</span></td>
                                    </tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div><?php endif; ?>
            <?php if ($page == 'my_students'): ?><div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-users"></i> My Students</h2>
                    </div>
                    <div class="table-wrapper">
                        </table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>University ID</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Year</th>
                                <th>Semester</th>
                                <th>Department</th>
                            </tr>
                        </thead>
                        <tbody><?php $cnt = 1;
                                foreach ($teacher_students as $s): ?><tr>
                                    <td><?php echo $cnt++; ?></td>
                                    <td><strong><?php echo $s['full_name']; ?></strong></td>
                                    <td><?php echo $s['university_id']; ?></td>
                                    <td><?php echo $s['email']; ?></td>
                                    <td><?php echo $s['phone']; ?></td>
                                    <td><span class="badge" style="background:#f39c12;"><?php echo getStudentYears()[$s['student_year'] ?? 1]; ?></span></td>
                                    <td><span class="badge" style="background:#17a2b8;">Semester <?php echo $s['current_semester'] ?? 1; ?></span></td>
                                    <td><span class="dept-badge <?php echo $s['department_name'] == 'Information Technology' ? 'dept-it' : ($s['department_name'] == 'Computer Science' ? 'dept-cs' : 'dept-swe'); ?>"><?php echo $s['department_name'] ?? 'N/A'; ?></span></td>
                                </tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div><?php endif; ?>
            <?php if ($page == 'take_attendance'): $sel_course = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;
                $students = [];
                if ($sel_course) {
                    $s = $pdo->prepare("SELECT u.id,u.full_name,u.university_id,u.student_year,u.current_semester FROM users u JOIN enrollments e ON u.id=e.student_id WHERE e.course_id=? AND u.role='student' AND u.status='active'");
                    $s->execute([$sel_course]);
                    $students = $s->fetchAll();
                } ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-clipboard-list"></i> Take Attendance</h2>
                    </div>
                    <form method="GET">
                        <div class="form-group"><label>Select Course</label><select name="course_id" onchange="this.form.submit()">
                                <option value="">-- Select Course --</option><?php foreach ($teacher_courses as $c): ?><option value="<?php echo $c['id']; ?>" <?php echo $sel_course == $c['id'] ? 'selected' : ''; ?>><?php echo $c['course_code']; ?> - <?php echo $c['course_name']; ?></option><?php endforeach; ?>
                            </select></div>
                    </form>
                    <?php if ($sel_course && count($students) > 0): ?><form method="POST"><input type="hidden" name="course_id" value="<?php echo $sel_course; ?>">
                            <div class="form-group"><label>Date</label><input type="date" name="attendance_date" value="<?php echo date('Y-m-d'); ?>"></div>
                            <div class="table-wrapper">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student Name</th>
                                            <th>ID</th>
                                            <th>Year</th>
                                            <th>Semester</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php $cnt = 1;
                                            foreach ($students as $stu): ?><tr>
                                                <td><?php echo $cnt++; ?></td>
                                                <td><strong><?php echo $stu['full_name']; ?></strong></td>
                                                <td><?php echo $stu['university_id']; ?></td>
                                                <td><span class="badge" style="background:#f39c12;"><?php echo getStudentYears()[$stu['student_year'] ?? 1]; ?></span></td>
                                                <td><span class="badge" style="background:#17a2b8;">Semester <?php echo $stu['current_semester'] ?? 1; ?></span></td>
                                                <td><select name="status_<?php echo $stu['id']; ?>" class="form-control" style="width:130px;">
                                                        <option value="present">Present</option>
                                                        <option value="late">Late</option>
                                                        <option value="absent">Absent</option>
                                                        <option value="excused">Excused</option>
                                                    </select><input type="hidden" name="student_id[]" value="<?php echo $stu['id']; ?>"></td>
                                            </tr><?php endforeach; ?></tbody>
                                </table>
                            </div>
                            <div class="form-group"><button type="button" class="btn btn-success" onclick="markAll('present')">All Present</button> <button type="button" class="btn btn-warning" onclick="markAll('late')">All Late</button> <button type="button" class="btn btn-danger" onclick="markAll('absent')">All Absent</button> <button type="button" class="btn btn-info" onclick="markAll('excused')">All Excused</button> <button type="submit" name="teacher_mark_attendance" class="btn btn-primary">Save</button></div>
                        </form><?php elseif ($sel_course): ?><div class="alert alert-info">No students enrolled.</div><?php endif; ?>
                </div>
                <script>
                    function markAll(s) {
                        document.querySelectorAll('select[name^="status_"]').forEach(function(select) {
                            select.value = s;
                        });
                    }
                </script><?php endif; ?>
        <?php endif; ?>

        <!-- STUDENT PAGES -->
        <?php if ($is_logged_in && $user_role == 'student'): ?>
            <?php if ($page == 'mark_attendance'): ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-qrcode"></i> Mark Attendance</h2>
                    </div>
                    <div class="info-grid" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px; margin-bottom:20px">
                        <div class="info-item"><i class="fas fa-user-graduate"></i>
                            <div><strong>Name</strong><br><?php echo $user_name; ?></div>
                        </div>
                        <div class="info-item"><i class="fas fa-id-card"></i>
                            <div><strong>University ID</strong><br><?php echo $_SESSION['university_id'] ?? 'N/A'; ?></div>
                        </div>
                        <div class="info-item"><i class="fas fa-graduation-cap"></i>
                            <div><strong>Year</strong><br><?php echo getStudentYears()[$_SESSION['student_year'] ?? 1]; ?></div>
                        </div>
                        <div class="info-item"><i class="fas fa-calendar-alt"></i>
                            <div><strong>Semester</strong><br><?php echo $_SESSION['current_semester'] ?? 1; ?></div>
                        </div>
                        <div class="info-item"><i class="fas fa-qrcode"></i>
                            <div><strong>Barcode</strong><br><code><?php echo $user_barcode; ?></code></div>
                        </div>
                    </div>
                    <div class="scan-area">
                        <form method="POST" id="attendanceForm">
                            <div class="form-group"><label>Enter Barcode</label><input type="text" name="barcode" id="barcode" value="<?php echo $user_barcode; ?>" required autofocus></div>
                            <div class="form-group"><label>Select Course</label><select name="course_id" required>
                                    <option value="">-- Select Course --</option><?php foreach ($student_courses as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo $c['course_code']; ?> - <?php echo $c['course_name']; ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="form-group"><label>Location</label><input type="text" name="location_name" id="location_name" value="Mekdela Amba University Campus"><input type="hidden" name="location_lat" id="location_lat"><input type="hidden" name="location_lng" id="location_lng"><button type="button" class="geolocation-btn" onclick="getLocation()"><i class="fas fa-location-dot"></i> Get Location</button></div><button type="submit" name="mark_attendance" class="btn btn-success">Mark Attendance</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($page == 'my_attendance'): $total_present = $total_late = $total_absent = $total_excused = 0;
                foreach ($student_attendance as $a) {
                    if ($a['status'] == 'present') $total_present++;
                    elseif ($a['status'] == 'late') $total_late++;
                    elseif ($a['status'] == 'absent') $total_absent++;
                    elseif ($a['status'] == 'excused') $total_excused++;
                } ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-history"></i> My Attendance</h2>
                        <div><span class="badge badge-present">Present: <?php echo $total_present; ?></span> <span class="badge badge-late">Late: <?php echo $total_late; ?></span> <span class="badge badge-absent">Absent: <?php echo $total_absent; ?></span> <span class="badge badge-excused">Excused: <?php echo $total_excused; ?></span></div>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Course</th>
                                    <th>Course Name</th>
                                    <th>Time</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody><?php $cnt = 1;
                                    foreach ($student_attendance as $a): ?><tr>
                                        <td><?php echo $cnt++; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($a['date'])); ?></td>
                                        <td><?php echo $a['day_of_week']; ?></td>
                                        <td><strong><?php echo $a['course_code']; ?></strong></td>
                                        <td><?php echo $a['course_name']; ?></td>
                                        <td><?php echo date('h:i A', strtotime($a['time'])); ?></td>
                                        <td><?php echo $a['location_name'] ?? 'Campus'; ?></td>
                                        <td><?php echo getStatusBadge($a['status']); ?></td>
                                    </tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- FOOTER -->
        <div class="footer">
            <p><i class="fas fa-copyright"></i> 2026 Mekdela Amba University - Smart Attendance Management System</p>
            <p><small>Powered by Barcode Technology | SMS Notifications | Location Tracking | Advanced Analytics | Real-time Reporting</small></p>
            <p><small>Contact: tsegayehu2@gmail.com | Phone: +251 99 520 7802</small></p>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }

        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(p) {
                    document.getElementById('location_lat').value = p.coords.latitude;
                    document.getElementById('location_lng').value = p.coords.longitude;
                    document.getElementById('location_name').value = 'Mekdela Amba University - Live Location';
                    alert('Location captured!');
                }, function() {
                    alert('Unable to get location');
                });
            } else {
                alert('Geolocation not supported');
            }
        }
        var barcodeInput = document.getElementById('barcode');
        if (barcodeInput) {
            barcodeInput.focus();
            barcodeInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    document.getElementById('attendanceForm').submit();
                }
            });
        }
        <?php if ($is_logged_in && $page == 'dashboard' && $user_role == 'admin'): ?>
            var genderCtx = document.getElementById('genderChart')?.getContext('2d');
            if (genderCtx) {
                new Chart(genderCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Male Students', 'Female Students'],
                        datasets: [{
                            data: [<?php echo $stats['male_students']; ?>, <?php echo $stats['female_students']; ?>],
                            backgroundColor: ['#667eea', '#28a745'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        <?php endif; ?>
    </script>
</body>

</html>