<?php
require 'db.php';
require_once 'functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && isset($_POST['delete_id'])) {
    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([(int)$_POST['delete_id']]);
    flash('ok', 'Registration delete ho gaya.');
    header('Location: registrations.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$st = $pdo->prepare("SELECT s.*, c.name AS course FROM students s LEFT JOIN courses c ON c.id = s.course_id
                     WHERE s.name LIKE ? OR s.mobile LIKE ? OR s.email LIKE ?
                     ORDER BY s.id DESC");
$st->execute([$like, $like, $like]);
$rows = $st->fetchAll();

$page_title = 'Total Registration';
require 'header.php';
?>
<div class="page-head">
    <h2>Total Registration <small class="muted">(<?= count($rows) ?>)</small></h2>
    <div class="actions">
        <a class="btn" href="register.php">+ New Student</a>
        <a class="btn btn-light" href="download.php?q=<?= urlencode($q) ?>">&#8595; Download</a>
    </div>
</div>

<form class="search" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, mobile ya email se search karein">
    <button class="btn" type="submit">Search</button>
</form>

<div class="panel nopad">
<?php if (!$rows): ?>
    <p class="muted" style="padding:22px">Koi registration nahi mila.</p>
<?php else: ?>
<table class="data">
    <thead><tr><th>#</th><th>Reg. No</th><th>Name</th><th>Mobile</th><th>Email</th><th>Course</th><th>Batch</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td data-label="#"><?= $i + 1 ?></td>
            <td data-label="Reg. No"><?= e($r['reg_no'] ?? '-') ?></td>
            <td data-label="Name"><strong><?= e($r['name']) ?></strong></td>
            <td data-label="Mobile"><?= e($r['mobile']) ?></td>
            <td data-label="Email"><?= e($r['email']) ?></td>
            <td data-label="Course"><?= e($r['course'] ?? '-') ?></td>
            <td data-label="Batch"><?= e($r['batch_code'] ?: '-') ?></td>
            <td data-label="Date"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td data-label="">
                <form method="post" onsubmit="return confirm('Is registration ko delete karna hai?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
<?php require 'footer.php'; ?>