<?php
declare(strict_types=1);
session_start();

/*
 * STUDENT PORTAL WEB APPLICATION
 * Single-file PHP implementation.
 * Database: SQLite (created automatically in data/student_portal.sqlite).
 * Requirements: PHP 8+, PDO_SQLite, Fileinfo, and write access to this folder.
 */

$baseDir = __DIR__;
$dataDir = $baseDir . DIRECTORY_SEPARATOR . 'data';
$uploadDir = $baseDir . DIRECTORY_SEPARATOR . 'uploads';
foreach ([$dataDir, $uploadDir] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        http_response_code(500);
        exit('Unable to create required storage folders. Check folder permissions.');
    }
}

$dbFile = $dataDir . DIRECTORY_SEPARATOR . 'student_portal.sqlite';
try {
    $pdo = new PDO('sqlite:' . $dbFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            profile_image TEXT NOT NULL,
            first_name TEXT NOT NULL,
            middle_name TEXT,
            last_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            date_of_birth TEXT NOT NULL,
            gender TEXT NOT NULL,
            phone_number TEXT NOT NULL,
            address TEXT NOT NULL,
            state_of_origin TEXT NOT NULL,
            local_government TEXT NOT NULL,
            next_of_kin TEXT NOT NULL,
            jamb_score INTEGER NOT NULL,
            admission_status TEXT NOT NULL DEFAULT 'Undecided',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (Throwable $e) {
    http_response_code(500);
    exit('Database setup failed. Ensure PHP PDO_SQLite is enabled. Details: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function verifyCsrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}
function validDate(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date && $date <= date('Y-m-d');
}

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if ($action === 'register') {
        $fields = [
            'first_name' => trim((string)($_POST['first_name'] ?? '')),
            'middle_name' => trim((string)($_POST['middle_name'] ?? '')),
            'last_name' => trim((string)($_POST['last_name'] ?? '')),
            'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
            'date_of_birth' => trim((string)($_POST['date_of_birth'] ?? '')),
            'gender' => trim((string)($_POST['gender'] ?? '')),
            'phone_number' => trim((string)($_POST['phone_number'] ?? '')),
            'address' => trim((string)($_POST['address'] ?? '')),
            'state_of_origin' => trim((string)($_POST['state_of_origin'] ?? '')),
            'local_government' => trim((string)($_POST['local_government'] ?? '')),
            'next_of_kin' => trim((string)($_POST['next_of_kin'] ?? '')),
            'jamb_score' => trim((string)($_POST['jamb_score'] ?? '')),
        ];
        $required = ['first_name','last_name','email','date_of_birth','gender','phone_number','address','state_of_origin','local_government','next_of_kin','jamb_score'];
        $errors = [];
        foreach ($required as $key) {
            if ($fields[$key] === '') $errors[] = ucfirst(str_replace('_', ' ', $key)) . ' is required.';
        }
        if ($fields['email'] !== '' && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (!in_array($fields['gender'], ['Male','Female','Other'], true)) $errors[] = 'Select a valid gender.';
        if ($fields['date_of_birth'] !== '' && !validDate($fields['date_of_birth'])) $errors[] = 'Enter a valid date of birth.';
        if ($fields['jamb_score'] !== '' && (!ctype_digit($fields['jamb_score']) || (int)$fields['jamb_score'] < 0 || (int)$fields['jamb_score'] > 400)) $errors[] = 'JAMB score must be a number between 0 and 400.';

        $imageName = '';
        if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'A profile image is required.';
        } else {
            $file = $_FILES['profile_image'];
            if ($file['size'] > 3 * 1024 * 1024) {
                $errors[] = 'Profile image must not exceed 3MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Profile image must be JPG, PNG or WEBP.';
                } else {
                    $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                }
            }
        }

        if (!$errors) {
            $target = $uploadDir . DIRECTORY_SEPARATOR . $imageName;
            if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                $errors[] = 'Could not save the profile image. Check uploads folder permissions.';
            } else {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO students
                        (profile_image, first_name, middle_name, last_name, email, date_of_birth, gender, phone_number, address, state_of_origin, local_government, next_of_kin, jamb_score)
                        VALUES
                        (:profile_image, :first_name, :middle_name, :last_name, :email, :date_of_birth, :gender, :phone_number, :address, :state_of_origin, :local_government, :next_of_kin, :jamb_score)
                    ");
                    $stmt->execute($fields + ['profile_image' => $imageName]);
                    flash('success', 'Student registration submitted successfully.');
                    redirect('?page=dashboard');
                } catch (PDOException $ex) {
                    if (is_file($target)) unlink($target);
                    $errors[] = $ex->getCode() === '23000' ? 'That email address is already registered.' : 'Could not save the record. Please try again.';
                }
            }
        }
        $_SESSION['form_errors'] = $errors;
        $_SESSION['old'] = $fields;
        redirect('?page=form');
    }

    if ($action === 'update_admission') {
        $id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
        $admitted = isset($_POST['admitted']) && $_POST['admitted'] === '1';
        if (!$id) {
            flash('error', 'Invalid student record.');
            redirect('?page=dashboard');
        }
        $stmt = $pdo->prepare('UPDATE students SET admission_status = :status WHERE id = :id');
        $stmt->execute(['status' => $admitted ? 'Admitted' : 'Undecided', 'id' => $id]);
        flash('success', 'Admission status updated successfully.');
        redirect('?page=view&id=' . $id);
    }
}

$page = $_GET['page'] ?? 'home';
$flash = getFlash();
$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old']);

$student = null;
if ($page === 'view') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->execute([$id]);
        $student = $stmt->fetch();
    }
    if (!$student) {
        flash('error', 'Student record was not found.');
        redirect('?page=dashboard');
    }
}

$students = [];
$totalStudents = 0;
if ($page === 'dashboard') {
    $name = trim((string)($_GET['name'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $gender = trim((string)($_GET['gender'] ?? ''));
    $minScore = trim((string)($_GET['min_score'] ?? ''));
    $maxScore = trim((string)($_GET['max_score'] ?? ''));
    $where = [];
    $params = [];
    if ($name !== '') { $where[] = "(first_name || ' ' || middle_name || ' ' || last_name) LIKE :name"; $params['name'] = '%' . $name . '%'; }
    if (in_array($status, ['Admitted','Undecided'], true)) { $where[] = 'admission_status = :status'; $params['status'] = $status; }
    if (in_array($gender, ['Male','Female','Other'], true)) { $where[] = 'gender = :gender'; $params['gender'] = $gender; }
    if ($minScore !== '' && ctype_digit($minScore)) { $where[] = 'jamb_score >= :min_score'; $params['min_score'] = (int)$minScore; }
    if ($maxScore !== '' && ctype_digit($maxScore)) { $where[] = 'jamb_score <= :max_score'; $params['max_score'] = (int)$maxScore; }
    $sql = 'SELECT id, first_name, middle_name, last_name, gender, jamb_score, admission_status FROM students';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
    $totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
}

$states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student Portal</title>
<style>
:root{--navy:#14213d;--blue:#2457c5;--ink:#182230;--muted:#64748b;--line:#e5eaf1;--bg:#f4f7fb;--white:#fff;--green:#147d4b;--red:#b42318}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.55 Arial,Helvetica,sans-serif}
a{color:var(--blue);text-decoration:none}a:hover{text-decoration:underline}
header{background:var(--navy);color:#fff;padding:17px 5%;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.brand{font-size:20px;font-weight:800;letter-spacing:.2px;color:#fff}.nav{display:flex;gap:18px;flex-wrap:wrap}.nav a{color:#e8eefc;font-weight:600}
main{max-width:1120px;margin:34px auto;padding:0 18px}.hero{background:linear-gradient(125deg,#14213d,#2457c5);color:#fff;border-radius:20px;padding:58px 7%;box-shadow:0 16px 38px #14213d20}.hero h1{font-size:clamp(30px,5vw,48px);line-height:1.12;margin:0 0 16px}.hero p{max-width:650px;color:#e4ebfa;font-size:17px}.btn{display:inline-block;border:0;border-radius:9px;background:var(--blue);color:white;padding:11px 17px;font-weight:700;cursor:pointer;font-size:14px}.btn:hover{filter:brightness(.92);text-decoration:none}.btn.light{background:#fff;color:var(--navy)}.btn.secondary{background:#e9efff;color:#1d4299}.btn.small{padding:7px 12px;font-size:13px}
.card{background:#fff;border:1px solid var(--line);border-radius:15px;padding:24px;box-shadow:0 5px 20px #14213d08;margin-bottom:20px}.heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px}.heading h1,.heading h2{margin:0;color:var(--navy)}h1{font-size:28px}h2{font-size:20px}
.notice{padding:13px 16px;border-radius:9px;margin:0 0 18px}.notice.success{background:#e8f7ef;color:#12613b;border:1px solid #b9e5cc}.notice.error{background:#fff0ef;color:#9f2118;border:1px solid #f2c5c1}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.field{display:flex;flex-direction:column;gap:6px}.field.full{grid-column:1/-1}label{font-weight:700;color:#344054;font-size:13px}input,select,textarea{width:100%;padding:11px 12px;border:1px solid #cfd7e3;border-radius:8px;background:#fff;font:inherit;color:var(--ink)}input:focus,select:focus,textarea:focus{outline:2px solid #c8d8ff;border-color:var(--blue)}.help{font-size:12px;color:var(--muted)}
.filters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:10px;align-items:end}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:680px}th,td{text-align:left;padding:13px 12px;border-bottom:1px solid var(--line)}th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;background:#f8faff}td{font-size:14px}.pill{display:inline-block;padding:5px 9px;border-radius:20px;font-size:12px;font-weight:700}.pill.admitted{background:#e7f7ee;color:#12613b}.pill.undecided{background:#fff4df;color:#895600}.empty{text-align:center;padding:30px;color:var(--muted)}
.profile-top{display:flex;align-items:center;gap:20px;margin-bottom:22px}.avatar{width:112px;height:112px;border-radius:50%;object-fit:cover;border:4px solid #e9efff}.details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 22px}.detail{padding:13px 0;border-bottom:1px solid var(--line)}.detail span{display:block;color:var(--muted);font-size:12px;margin-bottom:4px}.detail strong{overflow-wrap:anywhere}.status-form{background:#f7f9ff;padding:16px;border-radius:10px;margin-top:22px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.checkline{display:flex;align-items:center;gap:10px}.checkline input{width:18px;height:18px}
footer{text-align:center;color:var(--muted);padding:30px 16px;font-size:13px}
@media(max-width:850px){.filters{grid-template-columns:repeat(2,minmax(0,1fr))}.filters .filter-actions{grid-column:1/-1}}
@media(max-width:600px){main{margin:20px auto}.hero{padding:38px 25px}.form-grid,.details{grid-template-columns:1fr}.field.full{grid-column:auto}.filters{grid-template-columns:1fr}.filters .filter-actions{grid-column:auto}.card{padding:18px}.profile-top{align-items:flex-start}}
</style>
</head>
<body>
<header>
<a class="brand" href="?page=home">STUDENT PORTAL</a>
<nav class="nav">
<a href="?page=home">Home</a><a href="?page=form">Register</a><a href="?page=dashboard">Dashboard</a>
</nav>
</header>
<main>
<?php if ($flash): ?>
<div class="notice <?=e($flash['type'])?>"><?=e($flash['message'])?></div>
<?php endif; ?>

<?php if ($page === 'home'): ?>
<section class="hero">
<h1>Welcome to the Student Portal</h1>
<p>A simple and secure portal for student registration, student records and admission status management.</p>
<a class="btn light" href="?page=form">Register as a Student</a>
<a class="btn" href="?page=dashboard" style="margin-left:8px">View Dashboard</a>
</section>
<?php elseif ($page === 'form'): ?>
<div class="heading"><div><h1>Student Registration</h1><div class="help">Complete all required fields to create a student record.</div></div><a class="btn secondary" href="?page=dashboard">Go to Dashboard</a></div>
<?php if ($errors): ?><div class="notice error"><strong>Please correct the following:</strong><ul><?php foreach ($errors as $error): ?><li><?=e($error)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="card">
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="register">
<div class="form-grid">
<div class="field full"><label for="profile_image">Profile Image *</label><input id="profile_image" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" required><span class="help">JPG, PNG or WEBP; maximum 3MB.</span></div>
<div class="field"><label>First Name *</label><input name="first_name" required value="<?=e($old['first_name']??'')?>"></div>
<div class="field"><label>Middle Name</label><input name="middle_name" value="<?=e($old['middle_name']??'')?>"></div>
<div class="field"><label>Last Name *</label><input name="last_name" required value="<?=e($old['last_name']??'')?>"></div>
<div class="field"><label>Email *</label><input type="email" name="email" required value="<?=e($old['email']??'')?>"></div>
<div class="field"><label>Date of Birth *</label><input type="date" name="date_of_birth" max="<?=date('Y-m-d')?>" required value="<?=e($old['date_of_birth']??'')?>"></div>
<div class="field"><label>Gender *</label><select name="gender" required><option value="">Select gender</option><?php foreach(['Male','Female','Other'] as $v): ?><option value="<?=$v?>" <?=($old['gender']??'')===$v?'selected':''?>><?=$v?></option><?php endforeach; ?></select></div>
<div class="field"><label>Phone Number *</label><input type="tel" name="phone_number" required value="<?=e($old['phone_number']??'')?>"></div>
<div class="field full"><label>Address *</label><textarea name="address" rows="2" required><?=e($old['address']??'')?></textarea></div>
<div class="field"><label>State of Origin *</label><select name="state_of_origin" required><option value="">Select state</option><?php foreach($states as $v): ?><option value="<?=e($v)?>" <?=($old['state_of_origin']??'')===$v?'selected':''?>><?=e($v)?></option><?php endforeach; ?></select></div>
<div class="field"><label>Local Government Area *</label><input name="local_government" required placeholder="Enter local government area" value="<?=e($old['local_government']??'')?>"></div>
<div class="field"><label>Next of Kin *</label><input name="next_of_kin" required value="<?=e($old['next_of_kin']??'')?>"></div>
<div class="field"><label>JAMB Score (0–400) *</label><input type="number" name="jamb_score" min="0" max="400" required value="<?=e($old['jamb_score']??'')?>"></div>
<div class="field full"><button class="btn" type="submit">Submit Registration</button></div>
</div>
</form>
</section>
<?php elseif ($page === 'dashboard'): ?>
<div class="heading"><div><h1>Student Dashboard</h1><div class="help"><?=count($students)?> result(s) shown · <?=$totalStudents?> total student record(s)</div></div><a class="btn" href="?page=form">+ Register Student</a></div>
<section class="card">
<form method="get" class="filters">
<input type="hidden" name="page" value="dashboard">
<div class="field"><label>Filter by Name</label><input name="name" placeholder="Search student name" value="<?=e($_GET['name']??'')?>"></div>
<div class="field"><label>Admission Status</label><select name="status"><option value="">All</option><?php foreach(['Admitted','Undecided'] as $v): ?><option <?=($_GET['status']??'')===$v?'selected':''?>><?=$v?></option><?php endforeach; ?></select></div>
<div class="field"><label>Gender</label><select name="gender"><option value="">All</option><?php foreach(['Male','Female','Other'] as $v): ?><option <?=($_GET['gender']??'')===$v?'selected':''?>><?=$v?></option><?php endforeach; ?></select></div>
<div class="field"><label>Minimum JAMB</label><input type="number" name="min_score" min="0" max="400" value="<?=e($_GET['min_score']??'')?>"></div>
<div class="field"><label>Maximum JAMB</label><input type="number" name="max_score" min="0" max="400" value="<?=e($_GET['max_score']??'')?>"></div>
<div class="filter-actions"><button class="btn" type="submit">Filter</button> <a class="btn secondary" href="?page=dashboard">Reset</a></div>
</form>
</section>
<section class="card table-wrap">
<table><thead><tr><th>Student Name</th><th>Gender</th><th>JAMB Score</th><th>Admission Status</th><th>Action</th></tr></thead><tbody>
<?php if (!$students): ?><tr><td colspan="5" class="empty">No student records found. Register a student or change your filters.</td></tr>
<?php else: foreach($students as $s): ?><tr>
<td><strong><?=e(trim($s['first_name'].' '.$s['middle_name'].' '.$s['last_name']))?></strong></td>
<td><?=e($s['gender'])?></td><td><?=e((string)$s['jamb_score'])?></td>
<td><span class="pill <?=$s['admission_status']==='Admitted'?'admitted':'undecided'?>"><?=e($s['admission_status'])?></span></td>
<td><a class="btn small" href="?page=view&id=<?=(int)$s['id']?>">View</a></td>
</tr><?php endforeach; endif; ?>
</tbody></table>
</section>
<?php elseif ($page === 'view' && $student): ?>
<div class="heading"><div><h1>Student Profile</h1><div class="help">Full details for this student record.</div></div><a class="btn secondary" href="?page=dashboard">← Back to Dashboard</a></div>
<section class="card">
<div class="profile-top">
<img class="avatar" src="<?=e('uploads/'.$student['profile_image'])?>" alt="Student profile image">
<div><h2><?=e(trim($student['first_name'].' '.$student['middle_name'].' '.$student['last_name']))?></h2><span class="pill <?=$student['admission_status']==='Admitted'?'admitted':'undecided'?>"><?=e($student['admission_status'])?></span></div>
</div>
<div class="details">
<?php
$details = [
'First Name'=>$student['first_name'],'Middle Name'=>$student['middle_name'] ?: '—','Last Name'=>$student['last_name'],
'Email'=>$student['email'],'Date of Birth'=>$student['date_of_birth'],'Gender'=>$student['gender'],
'Phone Number'=>$student['phone_number'],'Address'=>$student['address'],'State of Origin'=>$student['state_of_origin'],
'Local Government'=>$student['local_government'],'Next of Kin'=>$student['next_of_kin'],'JAMB Score'=>(string)$student['jamb_score'],
'Admission Status'=>$student['admission_status'],'Registration Date'=>$student['created_at']
];
foreach($details as $label=>$value): ?>
<div class="detail"><span><?=e($label)?></span><strong><?=e((string)$value)?></strong></div>
<?php endforeach; ?>
</div>
<form method="post" class="status-form">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="update_admission"><input type="hidden" name="student_id" value="<?=(int)$student['id']?>">
<label class="checkline"><input type="checkbox" name="admitted" value="1" <?=$student['admission_status']==='Admitted'?'checked':''?>> Mark this student as admitted</label>
<button class="btn" type="submit">Save Admission Status</button>
</form>
<p class="help">When the checkbox is selected, the status becomes Admitted. When it is cleared, the status becomes Undecided. Save to update the dashboard.</p>
</section>
<?php else: ?>
<section class="card"><h1>Page not found</h1><p>The page you requested does not exist.</p><a class="btn" href="?page=home">Return Home</a></section>
<?php endif; ?>
</main>
<footer>Student Portal · Backend PHP Capstone Project</footer>
</body>
</html>
