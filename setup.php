<?php
// setup.php - safe to run again anytime: http://localhost:8080/mywebsite/setup.php
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS mywebsite CHARACTER SET utf8mb4");
$pdo->exec("USE mywebsite");

$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL DEFAULT 'Administrator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

if (!$pdo->query("SHOW COLUMNS FROM courses LIKE 'course_type'")->fetch()) {
    $pdo->exec("ALTER TABLE courses ADD course_type VARCHAR(50) NULL, ADD duration VARCHAR(50) NULL, ADD fee DECIMAL(10,2) NULL, ADD career VARCHAR(255) NULL, ADD description TEXT NULL");
}

if (!$pdo->query("SHOW COLUMNS FROM courses LIKE 'start_date'")->fetch()) {
    $pdo->exec("ALTER TABLE courses ADD seats INT NULL, ADD start_date DATE NULL, ADD end_date DATE NULL");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    email VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    course_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB");

if (!$pdo->query("SHOW COLUMNS FROM students LIKE 'reg_no'")->fetch()) {
    $pdo->exec("ALTER TABLE students ADD reg_no VARCHAR(30) NULL UNIQUE AFTER id, ADD batch_code VARCHAR(30) NULL AFTER course_id");
}
$pdo->exec("UPDATE students SET reg_no = CONCAT('REG', YEAR(created_at), LPAD(id,4,'0')) WHERE reg_no IS NULL");

$pdo->exec("CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    status ENUM('Pending','Issued') NOT NULL DEFAULT 'Pending',
    issued_at DATETIME NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB");

if (!$pdo->query("SELECT COUNT(*) FROM admins WHERE username='admin'")->fetchColumn()) {
    $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES ('admin', ?)")
        ->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
}
$ins = $pdo->prepare("INSERT IGNORE INTO courses (name) VALUES (?)");
foreach (['HTML', 'CSS', 'AI/ML', 'JavaScript', 'SQL'] as $c) $ins->execute([$c]);

// ---- Corporate courses (type + career ke saath) ----
$seed = [
    'Programming'     => ['Software Developer, Programmer',
                          ['Python Programming', 'Java Programming', 'C and C++', 'Data Structures & Algorithms (DSA)']],
    'Web Development' => ['Web Developer, Frontend Developer',
                          ['HTML', 'CSS', 'JavaScript', 'React.js', 'PHP', 'Full Stack Development']],
    'Database'        => ['SQL Developer, Database Support',
                          ['SQL', 'MySQL', 'Microsoft SQL Server', 'Database Management System (DBMS)']],
    'Data & AI'       => ['Data Analyst, Junior AI Developer',
                          ['Data Analytics', 'Machine Learning', 'Artificial Intelligence (AI)', 'Data Science', 'AI/ML']],
];
$insC = $pdo->prepare("INSERT IGNORE INTO courses (name, career) VALUES (?,?)");
$updC = $pdo->prepare("UPDATE courses SET career = ? WHERE name = ? AND career IS NULL");
foreach ($seed as $group => [$career, $names]) {
    foreach ($names as $n) { $insC->execute([$n, $career]); $updC->execute([$career, $n]); }
}
// Purane course types hata diye (ab: Summer Training, Corporate Course, EELTP, Future Prime Skills, Workshop, Digital Literacy)
$pdo->exec("UPDATE courses SET course_type = NULL WHERE course_type IN ('Programming','Web Development','Database','Data & AI','Other IT')");
// jin courses ka type khali hai, unhe Corporate Course de do
$pdo->exec("UPDATE courses SET course_type = 'Corporate Course' WHERE course_type IS NULL");

echo "Setup complete. <a href='login.php'>Login page par jaayein</a> (admin / admin123)<br>Setup ke baad is file ko delete kar dein.";