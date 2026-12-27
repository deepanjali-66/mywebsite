<?php
require 'db.php';
require_once 'functions.php';
require_login();

$types = ['Summer Training', 'Corporate Course', 'EELTP', 'Future Prime Skills', 'Workshop', 'Digital Literacy'];
$filter = in_array($_GET['type'] ?? '', $types, true) ? $_GET['type'] : '';
$blank = ['name' => '', 'course_type' => '', 'seats' => '', 'start_date' => '', 'end_date' => '',
          'duration' => '', 'fee' => '', 'description' => ''];
$v = $blank;
$err = [];
$edit_id = (int)($_POST['edit_id'] ?? $_GET['edit'] ?? 0);
if (!$edit_id && $_SERVER['REQUEST_METHOD'] === 'GET' && $filter) $v['course_type'] = $filter;   // chip dabane par form me wahi type chuna aaye

function valid_date($s) { $d = DateTime::createFromFormat('Y-m-d', $s); return $d && $d->format('Y-m-d') === $s; }
function duration_text($a, $b) {
    $days = (new DateTime($a))->diff(new DateTime($b))->days + 1;
    $m = intdiv($days, 30); $r = $days % 30; $t = [];
    if ($m) $t[] = $m . ($m > 1 ? ' Months' : ' Month');
    if ($r) $t[] = $r . ($r > 1 ? ' Days' : ' Day');
    return implode(' ', $t);
}

// Edit button se aaye to purani details form me bhar do
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $edit_id) {
    $st = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $st->execute([$edit_id]);
    if ($row = $st->fetch()) {
        foreach ($blank as $k => $_) $v[$k] = (string)($row[$k] ?? '');
        if ($v['fee'] !== '') $v['fee'] = rtrim(rtrim($v['fee'], '0'), '.');
    } else {
        $edit_id = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $err['form'] = 'Session expire ho gaya, dobara try karein.';
    } elseif (isset($_POST['toggle_id'])) {
        $pdo->prepare("UPDATE courses SET status = IF(status='Active','Inactive','Active') WHERE id = ?")
            ->execute([(int)$_POST['toggle_id']]);
        flash('ok', 'Course status badal gaya.');
        header('Location: courses.php');
        exit;
    } elseif (isset($_POST['add']) || isset($_POST['update'])) {
        foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');

        if ($v['name'] === '')                          $err['name'] = 'Course ka naam likhein.';
        if (!in_array($v['course_type'], $types, true)) $err['course_type'] = 'Course type chunein.';
        if ($v['seats'] !== '' && !ctype_digit($v['seats'])) $err['seats'] = 'Sirf number likhein.';
        if (!valid_date($v['start_date']))              $err['start_date'] = 'Start date chunein.';
        if (!valid_date($v['end_date']))                $err['end_date'] = 'End date chunein.';
        elseif (!isset($err['start_date']) && $v['end_date'] < $v['start_date']) $err['end_date'] = 'End date, start date se pehle nahi ho sakti.';
        if ($v['duration'] === '' && !isset($err['start_date']) && !isset($err['end_date'])) $v['duration'] = duration_text($v['start_date'], $v['end_date']);
        if ($v['duration'] === '')                      $err['duration'] = 'Duration likhein (jaise 3 Months).';
        if ($v['fee'] === '' || !is_numeric($v['fee']) || $v['fee'] < 0) $err['fee'] = 'Sahi fees likhein (sirf number).';

        if (!$err) {
            $seats = $v['seats'] === '' ? null : (int)$v['seats'];
            try {
                if (isset($_POST['update']) && $edit_id) {
                    $pdo->prepare("UPDATE courses SET name=?, course_type=?, seats=?, start_date=?, end_date=?, duration=?, fee=?, description=? WHERE id=?")
                        ->execute([$v['name'], $v['course_type'], $seats, $v['start_date'], $v['end_date'], $v['duration'], (float)$v['fee'], $v['description'], $edit_id]);
                    flash('ok', 'Course update ho gaya.');
                    header('Location: courses.php');
                } else {
                    $pdo->prepare("INSERT INTO courses (name, course_type, seats, start_date, end_date, duration, fee, description) VALUES (?,?,?,?,?,?,?,?)")
                        ->execute([$v['name'], $v['course_type'], $seats, $v['start_date'], $v['end_date'], $v['duration'], (float)$v['fee'], $v['description']]);
                    flash('ok', 'Course add ho gaya. Ab is course ka student add karein.');
                    header('Location: register.php?course_id=' . $pdo->lastInsertId());   // seedha Student box khulta hai
                }
                exit;
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') $err['name'] = 'Ye course pehle se maujood hai.';
                else throw $ex;
            }
        }
    }
}

// Table MySQL se aati hai
$sql = "SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id) AS total FROM courses c"
     . ($filter ? " WHERE c.course_type = ?" : "") . " ORDER BY c.id DESC";
$st = $pdo->prepare($sql);
$st->execute($filter ? [$filter] : []);
$rows = $st->fetchAll();
$counts = $pdo->query("SELECT course_type, COUNT(*) FROM courses GROUP BY course_type")->fetchAll(PDO::FETCH_KEY_PAIR);
$all = array_sum($counts);

$enrolled = 0;
if ($edit_id) {
    $q = $pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id = ?");
    $q->execute([$edit_id]);
    $enrolled = (int)$q->fetchColumn();
}

function type_options($types, $counts, $all, $filter) {
    $h = '<option value=""' . ($filter === '' ? ' selected' : '') . '>All (' . $all . ')</option>';
    foreach ($types as $t) {
        $h .= '<option value="' . e($t) . '"' . ($filter === $t ? ' selected' : '') . '>' . e($t) . ' (' . (int)($counts[$t] ?? 0) . ')</option>';
    }
    return $h;
}

function d($x) { return $x ? date('d-m-Y', strtotime($x)) : '-'; }

$page_title = 'New Course';
require 'header.php';
?>
<div class="modal-wrap"><div class="modal-box">
    <div class="modal-logo"><span class="logo-box"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/><path d="M9 12l2 2 4-4"/></svg></span><h3><?= $edit_id ? 'Edit Course' : 'Course' ?></h3></div>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        <?php if (!empty($err['form'])): ?><div class="flash err"><?= e($err['form']) ?></div><?php endif; ?>

        <div class="mrow">
            <label for="name">Course Name</label>
            <div class="mfield">
                <input id="name" name="name" value="<?= e($v['name']) ?>" placeholder="---">
                <?php if (isset($err['name'])): ?><div class="err-text"><?= e($err['name']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="course_type">Course Type</label>
            <div class="mfield">
                <select id="course_type" name="course_type">
                    <option value="">-- Select type --</option>
                    <?php foreach ($types as $t): ?>
                        <option <?= $v['course_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($err['course_type'])): ?><div class="err-text"><?= e($err['course_type']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="start_date">Start Date</label>
            <div class="mfield">
                <input id="start_date" type="date" name="start_date" value="<?= e($v['start_date']) ?>">
                <?php if (isset($err['start_date'])): ?><div class="err-text"><?= e($err['start_date']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="end_date">End Date</label>
            <div class="mfield">
                <input id="end_date" type="date" name="end_date" value="<?= e($v['end_date']) ?>">
                <?php if (isset($err['end_date'])): ?><div class="err-text"><?= e($err['end_date']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="duration">Duration</label>
            <div class="mfield">
                <input id="duration" name="duration" value="<?= e($v['duration']) ?>" placeholder="---">
                <?php if (isset($err['duration'])): ?><div class="err-text"><?= e($err['duration']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="seats">No of Student</label>
            <div class="mfield">
                <input id="seats" name="seats" value="<?= e($v['seats']) ?>" inputmode="numeric" placeholder="---">
                <?php if (isset($err['seats'])): ?><div class="err-text"><?= e($err['seats']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="fee">Course Fee (&#8377;)</label>
            <div class="mfield">
                <input id="fee" name="fee" value="<?= e($v['fee']) ?>" inputmode="decimal" placeholder="---">
                <?php if (isset($err['fee'])): ?><div class="err-text"><?= e($err['fee']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mrow">
            <label for="description">Description</label>
            <div class="mfield"><textarea id="description" name="description" rows="3" placeholder="About course(optional)"><?= e($v['description']) ?></textarea></div>
        </div>

        <button type="submit" name="<?= $edit_id ? 'update' : 'add' ?>" value="1" class="modal-submit"><?= $edit_id ? 'Update' : 'Submit' ?></button>
        <?php if ($edit_id): ?><div class="modal-foot"><a class="btn-close" href="courses.php">Cancel</a></div><?php endif; ?>
    </form>
</div></div>

<style>
.th-filter{display:block;margin-top:4px;padding:3px 6px;border:1px solid #9fb0c6;border-radius:6px;background:#fff;color:#1e3a5f;font-family:inherit;font-size:.78rem;font-weight:600;text-transform:none;letter-spacing:0;max-width:175px;cursor:pointer}
.type-filter-m{display:none;margin:0 0 12px}
.type-filter-m .th-filter{width:100%;max-width:none;margin:0;padding:10px;font-size:.9rem}
@media(max-width:700px){.type-filter-m{display:block}}
/* Is page ki table: line (grid) + chhota size, scroll na karna pade. Sab kuch isi file me hai. */
@media(min-width:701px){
  table.data.compact{border-collapse:collapse!important;width:100%;table-layout:auto}
  table.data.compact th,table.data.compact td{border:1px solid #b8c4d4!important;padding:8px 8px!important}
  table.data.compact th{background:#e3ebf5!important;color:#1e3a5f!important;font-size:.72rem!important;white-space:nowrap}
  table.data.compact td{font-size:.84rem!important}
  table.data.compact tbody tr:nth-child(even) td{background:#f6f9fc}
  table.data.compact tbody tr:hover td{background:#eaf5f3}
  table.data.compact .row-actions{display:flex;flex-wrap:nowrap!important;gap:4px;align-items:center}
  table.data.compact .row-actions form{margin:0}
  table.data.compact .btn-sm{padding:4px 8px!important;font-size:.75rem!important;white-space:nowrap;line-height:1.3}
  table.data.compact td:first-child{min-width:120px}
}
</style>
<h3 class="panel-title" style="margin:28px 0 12px">Added Courses (<?= count($rows) ?>)</h3>
<div class="type-filter-m"><select class="th-filter" onchange="filterType(this.value)"><?= type_options($types, $counts, $all, $filter) ?></select></div>
<div class="panel nopad" style="overflow-x:auto">
<table class="data compact">
    <thead><tr><th>Course</th><th>Type<select class="th-filter" onchange="filterType(this.value)"><?= type_options($types, $counts, $all, $filter) ?></select></th><th>Start Date</th><th>End Date</th><th>Duration</th><th>Fee</th><th>Students</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9" class="muted" style="padding:18px">Is type me abhi koi course nahi hai. Upar form se naya course add karein.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td data-label="Course"><strong><?= e($r['name']) ?></strong></td>
            <td data-label="Type"><?= e($r['course_type'] ?: '-') ?></td>
            <td data-label="Start Date"><?= d($r['start_date'] ?? null) ?></td>
            <td data-label="End Date"><?= d($r['end_date'] ?? null) ?></td>
            <td data-label="Duration"><?= e($r['duration'] ?: '-') ?></td>
            <td data-label="Fee"><?= $r['fee'] !== null ? '&#8377;' . number_format($r['fee']) : '-' ?></td>
            <td data-label="Students"><?= $r['total'] ?><?= ($r['seats'] ?? null) !== null ? ' / ' . (int)$r['seats'] : '' ?></td>
            <td data-label="Status"><span class="badge <?= $r['status'] === 'Active' ? 'ok' : 'off' ?>"><?= $r['status'] ?></span></td>
            <td data-label="">
                <div class="row-actions">
                    <?php if ($r['status'] === 'Active'): ?>
                        <a class="btn btn-sm" href="register.php?course_id=<?= $r['id'] ?>">+ Student</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-light" href="courses.php?edit=<?= $r['id'] ?>">Edit</a>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="toggle_id" value="<?= $r['id'] ?>">
                        <button class="btn btn-sm btn-light" type="submit"><?= $r['status'] === 'Active' ? 'Disable' : 'Enable' ?></button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<script>
// Start aur End date chunne par Duration apne aap bhar jata hai (chahein to badal sakte hain)
(function () {
    var s = document.getElementById('start_date'), e = document.getElementById('end_date'), d = document.getElementById('duration');
    d.addEventListener('input', function () { d.dataset.auto = '0'; });
    function calc() {
        if (!s.value || !e.value || d.dataset.auto === '0') return;
        var days = Math.round((new Date(e.value) - new Date(s.value)) / 86400000) + 1;
        if (days < 1) return;
        var m = Math.floor(days / 30), r = days % 30, t = [];
        if (m) t.push(m + (m > 1 ? ' Months' : ' Month'));
        if (r) t.push(r + (r > 1 ? ' Days' : ' Day'));
        d.value = t.join(' ');
    }
    s.addEventListener('change', calc); e.addEventListener('change', calc);
})();
</script>
<script>
function filterType(v) { location.href = 'courses.php' + (v ? '?type=' + encodeURIComponent(v) : ''); }
</script>
<?php require 'footer.php'; ?>