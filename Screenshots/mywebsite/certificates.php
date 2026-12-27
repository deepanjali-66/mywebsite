<?php
require 'db.php';
require_once 'functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && isset($_POST['issue_id'])) {
    $pdo->prepare("UPDATE certificates SET status='Issued', issued_at=NOW() WHERE id = ? AND status='Pending'")
        ->execute([(int)$_POST['issue_id']]);
    flash('ok', 'Certificate issue ho gaya.');
    header('Location: certificates.php');
    exit;
}

$rows = $pdo->query("SELECT ce.id, ce.status, ce.issued_at, s.name AS student, co.name AS course
                     FROM certificates ce
                     JOIN students s ON s.id = ce.student_id
                     JOIN courses co ON co.id = ce.course_id
                     ORDER BY ce.id DESC")->fetchAll();

$page_title = 'Certificate';
require 'header.php';
?>
<div class="page-head"><h2>Certificate</h2></div>

<div class="panel nopad">
<?php if (!$rows): ?>
    <p class="muted" style="padding:22px">there is no certificate <a href="register.php"><u>New Student</u></a> proceed.</p>
<?php else: ?>
<table class="data">
    <thead><tr><th>#</th><th>Student</th><th>Course</th><th>Status</th><th>Issued On</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td data-label="#"><?= $i + 1 ?></td>
            <td data-label="Student"><strong><?= e($r['student']) ?></strong></td>
            <td data-label="Course"><?= e($r['course']) ?></td>
            <td data-label="Status"><span class="badge <?= $r['status'] === 'Issued' ? 'ok' : 'wait' ?>"><?= $r['status'] ?></span></td>
            <td data-label="Issued On"><?= $r['issued_at'] ? date('d M Y', strtotime($r['issued_at'])) : '-' ?></td>
            <td data-label="">
                <?php if ($r['status'] === 'Pending'): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="issue_id" value="<?= $r['id'] ?>">
                        <button class="btn btn-sm" type="submit">Issue</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-sm" target="_blank" href="certificate.php?id=<?= $r['id'] ?>">&#8595; Download</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
<?php require 'footer.php'; ?>