<?php
// database.php - Database Configuration
$host = 'localhost';
$dbname = 'groupfoursmart';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Create all tables if they don't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        university_id VARCHAR(50) UNIQUE,
        email VARCHAR(100) UNIQUE,
        phone VARCHAR(20),
        age INT,
        gender ENUM('Male', 'Female', 'Other'),
        department_id INT,
        role ENUM('admin', 'teacher', 'student') DEFAULT 'student',
        status ENUM('active', 'inactive') DEFAULT 'active',
        barcode VARCHAR(50) UNIQUE,
        student_year INT DEFAULT 1,
        current_semester INT DEFAULT 1,
        last_login DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        code VARCHAR(10) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_code VARCHAR(20) NOT NULL,
        course_name VARCHAR(200) NOT NULL,
        credits INT DEFAULT 3,
        department_id INT,
        teacher_id INT,
        semester INT DEFAULT 1,
        academic_year VARCHAR(20),
        year_level INT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
        FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
        UNIQUE KEY unique_course (course_code, department_id, semester, academic_year)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        semester INT NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
        enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        UNIQUE KEY unique_enrollment (student_id, course_id, semester, academic_year)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        barcode VARCHAR(50),
        date DATE NOT NULL,
        time TIME NOT NULL,
        day_of_week VARCHAR(20),
        semester INT,
        academic_year VARCHAR(20),
        status ENUM('present', 'late', 'absent', 'excused') DEFAULT 'present',
        location_lat DECIMAL(10,8),
        location_lng DECIMAL(11,8),
        location_name VARCHAR(255),
        device_info VARCHAR(255),
        marked_by VARCHAR(100),
        scan_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_token VARCHAR(255) NOT NULL,
        device_phone VARCHAR(20),
        ip_address VARCHAR(45),
        is_active BOOLEAN DEFAULT TRUE,
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        logout_time TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sms_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(20),
        message TEXT,
        type VARCHAR(50),
        status VARCHAR(20) DEFAULT 'sent',
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        subject VARCHAR(200),
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert default departments
    $stmt = $pdo->prepare("INSERT IGNORE INTO departments (id, name, code, description) VALUES 
        (1, 'Information Technology', 'IT', 'Department of Information Technology'),
        (2, 'Computer Science', 'CS', 'Department of Computer Science'),
        (3, 'Software Engineering', 'SWE', 'Department of Software Engineering')");
    $stmt->execute();

    // Insert default admin user if not exists
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (id, full_name, username, password, university_id, email, phone, role, barcode, student_year, current_semester) VALUES 
        (1, 'Administrator', 'admin', '$admin_pass', 'ADMIN001', 'admin@mau.edu.et', '0912345678', 'admin', 'ADMIN20240001', 1, 1)");
    $stmt->execute();
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
