<?php
$page_title = 'Dashboard';
require 'header.php';

$total   = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$courses = $pdo->query("SELECT COUNT(*) FROM courses WHERE status='Active'")->fetchColumn();
$issued  = $pdo->query("SELECT COUNT(*) FROM certificates WHERE status='Issued'")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM certificates WHERE status='Pending'")->fetchColumn();

$rows = $pdo->query("SELECT s.id, s.reg_no, s.name, s.batch_code, c.name AS course, ce.id AS cid, ce.status
                     FROM students s
                     LEFT JOIN courses c ON c.id = s.course_id
                     LEFT JOIN certificates ce ON ce.student_id = s.id
                     ORDER BY s.id DESC LIMIT 10")->fetchAll();
?>
<div class="page-head">
    <h2>Dashboard</h2>
    <a class="btn" href="register.php">+ New Student</a>
</div>

<div class="cards">
    <a class="card" href="registrations.php"><span>Total Registration</span><strong><?= $total ?></strong></a>
    <a class="card" href="courses.php"><span>Active Course</span><strong><?= $courses ?></strong></a>
    <a class="card" href="certificates.php"><span>Certificate Issued</span><strong><?= $issued ?></strong></a>
    <a class="card" href="certificates.php"><span>Certificate Pending</span><strong><?= $pending ?></strong></a>
</div>

<div class="panel nopad dash-panel" style="margin-top:24px">
    <div class="dash-head">
        <span>Student Dashboard</span>
        <a class="view-all" href="registrations.php">view all</a>
    </div>
    <?php if (!$rows): ?>
        <p class="muted" style="padding:22px">There are no students. <a href="register.php"><u>New Student</u></a> Create.</p>
    <?php else: ?>
    <table class="data">
        <thead><tr><th>Registration Number</th><th>Student</th><th>Course Name</th><th>Batch Code</th><th>Certificate</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td data-label="Registration No"><?= e($r['reg_no'] ?? '-') ?></td>
                <td data-label="Student"><strong><?= e($r['name']) ?></strong></td>
                <td data-label="Course Name"><?= e($r['course'] ?? '-') ?></td>
                <td data-label="Batch Code"><?= e($r['batch_code'] ?: '-') ?></td>
                <td data-label="Certificate">
                    <?php if ($r['cid'] && $r['status'] === 'Issued'): ?>
                        <a class="btn btn-sm" target="_blank" href="certificate.php?id=<?= $r['cid'] ?>">&#8595; Download</a>
                    <?php elseif ($r['cid']): ?>
                        <span class="badge wait">Pending</span>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require 'footer.php'; ?>