<?php
require 'db.php';
require_once 'functions.php';
require_login();

$courses = $pdo->query("SELECT id, name, course_type FROM courses WHERE status='Active' ORDER BY name")->fetchAll();
$v = ['course_id' => $_GET['course_id'] ?? '', 'name' => '', 'mobile' => '', 'email' => '', 'batch_code' => '', 'address' => ''];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $err['form'] = ' The Session has expired,Please try again.'; }
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');

    if ($v['course_id'] === '')                          $err['course_id'] = 'Select course.';
    if ($v['course_id'] !== '') {
        $q = $pdo->prepare("SELECT seats, (SELECT COUNT(*) FROM students WHERE course_id = courses.id) AS used FROM courses WHERE id = ?");
        $q->execute([(int)$v['course_id']]);
        if (($cs = $q->fetch()) && $cs['seats'] !== null && $cs['used'] >= $cs['seats']) $err['course_id'] = 'The seats for this course are full.';
    }
    if ($v['name'] === '')                               $err['name'] = 'Enter student name.';
    if (!preg_match('/^[0-9]{10}$/', $v['mobile']))      $err['mobile'] = 'Enter 10 digit mobile number.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Enter the correct email Id.';
    if ($v['batch_code'] === '')                         $err['batch_code'] = 'Enter batch code.';
    if ($v['address'] === '')                            $err['address'] = 'Enter full address.';

    if (!$err) {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO students (name, mobile, email, address, course_id, batch_code) VALUES (?,?,?,?,?,?)")
            ->execute([$v['name'], $v['mobile'], $v['email'], $v['address'], (int)$v['course_id'], strtoupper($v['batch_code'])]);
        $sid = $pdo->lastInsertId();
        $pdo->prepare("UPDATE students SET reg_no = ? WHERE id = ?")
            ->execute(['REG' . date('Y') . str_pad($sid, 4, '0', STR_PAD_LEFT), $sid]);
        $pdo->prepare("INSERT INTO certificates (student_id, course_id) VALUES (?,?)")
            ->execute([$sid, (int)$v['course_id']]);
        $pdo->commit();
        flash('ok', 'Student has register: ' . $v['name']);
        header('Location: registrations.php');
        exit;
    }
}

$page_title = 'New Student';
require 'header.php';
?>
<div class="modal-wrap"><div class="modal-box">
    <div class="modal-logo"><span class="logo-box"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/><path d="M9 12l2 2 4-4"/></svg></span><h3>Student</h3></div>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <?php if (!empty($err['form'])): ?><div class="flash err"><?= e($err['form']) ?></div><?php endif; ?>

        <div class="mrow">
            <label for="course_id">Course Name</label>
            <div class="mfield">
                <select id="course_id" name="course_id">
                    <option value="">-- Select course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string)$c['id'] === (string)$v['course_id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['course_type'] ? ' (' . e($c['course_type']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($err['course_id'])): ?><div class="err-text"><?= e($err['course_id']) ?></div><?php endif; ?>
                <div class="hint"><a href="courses.php"><u>New Course</u></a></div>
            </div>
        </div>
        <div class="mrow">
            <label for="name">Student Name</label>
            <div class="mfield">
                <input id="name" name="name" value="<?= e($v['name']) ?>" placeholder="Enter student name">
                <?php if (isset($err['name'])): ?><div class="err-text"><?= e($err['name']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="mobile">Mobile No</label>
            <div class="mfield">
                <input id="mobile" name="mobile" value="<?= e($v['mobile']) ?>" inputmode="numeric" maxlength="10" placeholder="Enter 10 digit mobile number">
                <?php if (isset($err['mobile'])): ?><div class="err-text"><?= e($err['mobile']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="email">Email ID</label>
            <div class="mfield">
                <input id="email" type="email" name="email" value="<?= e($v['email']) ?>" placeholder="Enter email ID">
                <?php if (isset($err['email'])): ?><div class="err-text"><?= e($err['email']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="batch_code">Batch Code</label>
            <div class="mfield">
                <input id="batch_code" name="batch_code" value="<?= e($v['batch_code']) ?>" placeholder="">
                <?php if (isset($err['batch_code'])): ?><div class="err-text"><?= e($err['batch_code']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="address">Address</label>
            <div class="mfield">
                <textarea id="address" name="address" rows="3" placeholder="Enter full address"><?= e($v['address']) ?></textarea>
                <?php if (isset($err['address'])): ?><div class="err-text"><?= e($err['address']) ?></div><?php endif; ?>
            </div>
        </div>

        <button type="submit" class="modal-submit">Submit</button>
        <div class="modal-foot"><a class="btn-close" href="dashboard.php">Cancel</a></div>
    </form>
</div></div>
<?php require 'footer.php'; ?>