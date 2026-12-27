<?php
// functions.php - common helpers (CSRF + flash message)
function csrf_token() {
    if (empty($_SESSION['csrf_app'])) $_SESSION['csrf_app'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf_app'];
}
function csrf_field() { return '<input type="hidden" name="csrf_app" value="' . csrf_token() . '">'; }
function csrf_ok() { return hash_equals($_SESSION['csrf_app'] ?? '', $_POST['csrf_app'] ?? ''); }
function flash($type = null, $msg = null) {
    if ($type !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

// Purane database me naye columns na ho to apne aap jod deta hai ()
function ensure_schema($pdo) {
    if (($_SESSION['schema_v'] ?? 0) >= 4) return;
    try {
        $have = $pdo->query("SHOW COLUMNS FROM courses")->fetchAll(PDO::FETCH_COLUMN);
        $add = ['course_type' => 'VARCHAR(50) NULL', 'duration' => 'VARCHAR(50) NULL', 'fee' => 'DECIMAL(10,2) NULL',
                'career' => 'VARCHAR(255) NULL', 'description' => 'TEXT NULL', 'seats' => 'INT NULL',
                'start_date' => 'DATE NULL', 'end_date' => 'DATE NULL'];
        foreach ($add as $col => $def) {
            if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE courses ADD $col $def");
        }
        $have = $pdo->query("SHOW COLUMNS FROM students")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('batch_code', $have, true)) $pdo->exec("ALTER TABLE students ADD batch_code VARCHAR(30) NULL");
        if (!in_array('reg_no', $have, true)) {
            $pdo->exec("ALTER TABLE students ADD reg_no VARCHAR(30) NULL UNIQUE");
            $pdo->exec("UPDATE students SET reg_no = CONCAT('REG', YEAR(created_at), LPAD(id,4,'0')) WHERE reg_no IS NULL");
        }
        $pdo->exec("UPDATE courses SET course_type = NULL WHERE course_type IN ('Programming','Web Development','Database','Data & AI','Other IT')");
        // jin courses ka type khali hai (purane/setup wale), unhe Corporate Course de do
        $pdo->exec("UPDATE courses SET course_type = 'Corporate Course' WHERE course_type IS NULL");
        $_SESSION['schema_v'] = 4;
    } catch (Throwable $e) { /* tables na ho to pehle setup.php chalayein */ }
}
if (isset($pdo)) ensure_schema($pdo);