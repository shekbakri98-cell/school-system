<?php
if (!is_dir('/tmp/php_sessions')) {
    @mkdir('/tmp/php_sessions', 0700, true);
}
session_save_path('/tmp/php_sessions');
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require_once __DIR__ . '/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");
function ensure_col($conn, $table, $col, $def) {
    $t_chk = $conn->query("SHOW TABLES LIKE '$table'");
    if ($t_chk && $t_chk->num_rows > 0) {
        $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
        if ($res && $res->num_rows === 0) {
            $conn->query("ALTER TABLE `$table` ADD COLUMN `$col` $def");
        }
    }
}
// Ensure Online Exam & Result tables exist
$conn->query("CREATE TABLE IF NOT EXISTS online_exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    section_name VARCHAR(50) DEFAULT '',
    duration_mins INT DEFAULT 30,
    status VARCHAR(20) DEFAULT 'Draft',
    created_by INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->query("CREATE TABLE IF NOT EXISTS online_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    points INT DEFAULT 1
)");
$conn->query("CREATE TABLE IF NOT EXISTS online_exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    score INT DEFAULT 0,
    total_points INT DEFAULT 0,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_exam_stu (exam_id, student_id)
)");

// Ensure missing columns on existing tables (Online Exam, Exams & Marks)
ensure_col($conn, 'online_exams', 'title', 'VARCHAR(200) NULL');
ensure_col($conn, 'online_exams', 'subject_name', 'VARCHAR(100) NULL');
ensure_col($conn, 'online_exams', 'class_id', 'INT NULL');
ensure_col($conn, 'online_exams', 'section_name', "VARCHAR(50) DEFAULT ''");
ensure_col($conn, 'online_exams', 'duration_mins', 'INT DEFAULT 30');
ensure_col($conn, 'online_exams', 'status', "VARCHAR(20) DEFAULT 'Draft'");
ensure_col($conn, 'students', 'reg_date', 'DATE NULL');

ensure_col($conn, 'online_questions', 'exam_id', 'INT NULL');
ensure_col($conn, 'online_questions', 'question_text', 'TEXT NULL');
ensure_col($conn, 'online_questions', 'option_a', 'VARCHAR(255) NULL');
ensure_col($conn, 'online_questions', 'option_b', 'VARCHAR(255) NULL');
ensure_col($conn, 'online_questions', 'option_c', 'VARCHAR(255) NULL');
ensure_col($conn, 'online_questions', 'option_d', 'VARCHAR(255) NULL');
ensure_col($conn, 'online_questions', 'correct_option', 'CHAR(1) NULL');
ensure_col($conn, 'online_questions', 'points', 'INT DEFAULT 1');

ensure_col($conn, 'online_exam_results', 'exam_id', 'INT NULL');
ensure_col($conn, 'online_exam_results', 'student_id', 'INT NULL');
ensure_col($conn, 'online_exam_results', 'score', 'INT DEFAULT 0');
ensure_col($conn, 'online_exam_results', 'total_points', 'INT DEFAULT 0');

ensure_col($conn, 'exams', 'exam_name', 'VARCHAR(150) NULL');
ensure_col($conn, 'exams', 'term', 'VARCHAR(50) NULL');
ensure_col($conn, 'exams', 'academic_year', 'VARCHAR(50) NULL');
ensure_col($conn, 'exams', 'start_date', 'DATE NULL');
ensure_col($conn, 'exams', 'end_date', 'DATE NULL');
ensure_col($conn, 'exams', 'duration_mins', 'INT DEFAULT 60');

ensure_col($conn, 'marks', 'student_id', 'INT NULL');
ensure_col($conn, 'marks', 'exam_id', 'INT NULL');
ensure_col($conn, 'marks', 'subject_id', 'INT NULL');
ensure_col($conn, 'marks', 'mark_obtained', 'DECIMAL(6,2) DEFAULT 0');

$conn->query("CREATE TABLE IF NOT EXISTS voice_sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type VARCHAR(100),
    channel VARCHAR(50),
    message_text TEXT,
    status VARCHAR(50) DEFAULT 'Sent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

ensure_col($conn, 'classes', 'class_name', 'VARCHAR(100) NULL');
ensure_col($conn, 'teachers', 'full_name', 'VARCHAR(150) NULL');
ensure_col($conn, 'teachers', 'teacher_id', 'VARCHAR(50) NULL');
ensure_col($conn, 'teachers', 'gender', 'VARCHAR(20) NULL');
ensure_col($conn, 'teachers', 'subject', 'VARCHAR(100) NULL');
ensure_col($conn, 'teachers', 'phone', 'VARCHAR(50) NULL');
ensure_col($conn, 'teachers', 'address', 'VARCHAR(255) NULL');
ensure_col($conn, 'subjects', 'subject_name', 'VARCHAR(150) NULL');
ensure_col($conn, 'subjects', 'class_id', 'INT NULL');
ensure_col($conn, 'subjects', 'teacher_id', 'INT NULL');
ensure_col($conn, 'students', 'student_id', 'VARCHAR(50) NULL');
ensure_col($conn, 'students', 'first_name', 'VARCHAR(100) NULL');
ensure_col($conn, 'students', 'last_name', 'VARCHAR(100) NULL');
ensure_col($conn, 'students', 'gender', 'VARCHAR(20) NULL');
ensure_col($conn, 'students', 'class_id', 'INT NULL');
ensure_col($conn, 'students', 'section_name', 'VARCHAR(50) NULL');
ensure_col($conn, 'students', 'phone', 'VARCHAR(50) NULL');
ensure_col($conn, 'students', 'address', 'VARCHAR(255) NULL');
ensure_col($conn, 'attendance', 'student_id', 'INT NULL');
ensure_col($conn, 'attendance', 'att_date', 'DATE NULL');
ensure_col($conn, 'attendance', 'status', "VARCHAR(20) DEFAULT 'Present'");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        header("Location: index.php?session_expired=1");
        exit();
    }
}

$role_permissions = [
    'admin'   => ['dashboard', 'school_profile', 'class', 'section', 'subject', 'student_form', 'student_list', 'teacher_form', 'teacher_list', 'attendance', 'exams', 'online_exam', 'mark_manage', 'result', 'promotion', 'voice_sms', 'users', 'settings'],
    'teacher' => ['dashboard', 'school_profile', 'student_list', 'attendance', 'exams', 'online_exam', 'mark_manage', 'result'],
    'student' => ['dashboard', 'school_profile', 'online_exam', 'result']
];

function has_permission($page_name) {
    global $role_permissions;
    $role = $_SESSION['user_role'] ?? '';
    return in_array($page_name, $role_permissions[$role] ?? []);
}

function require_role(array $allowed_roles) {
    if (!in_array($_SESSION['user_role'] ?? '', $allowed_roles)) {
        http_response_code(403);
        die("Access Denied: Your role does not have permission to perform this action.");
    }
}

if (isset($_GET['download_sample_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="exam_questions_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Question', 'A', 'B', 'C', 'D', 'Answer', 'Points']);
    fputcsv($out, ['What is 12 x 8?', '86', '96', '106', '92', 'B', '2']);
    fputcsv($out, ['Which organ pumps blood?', 'Lungs', 'Liver', 'Heart', 'Brain', 'C', '2']);
    fclose($out);
    exit();
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
if (isset($_GET['download_sample_docx'])) {
    $lines = [
        "1. What is the capital city of Ethiopia?",
        "A) Adama",
        "B) Addis Ababa",
        "C) Jimma",
        "D) Hawassa",
        "Answer: B",
        "Points: 2",
        "",
        "2. Which organ pumps blood throughout the human body?",
        "A) Lungs",
        "B) Liver",
        "C) Heart",
        "D) Brain",
        "Answer: C",
        "Points: 2",
        "",
        "3. Which of the following is hardware rather than software?",
        "A) Windows 10",
        "B) Linux",
        "C) Ubuntu",
        "D) RAM",
        "Answer: D",
        "Points: 1"
    ];

    $paragraphs = "";
    foreach ($lines as $line) {
        if ($line === "") {
            $paragraphs .= "<w:p/>";
        } else {
            $safe = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $paragraphs .= "<w:p><w:r><w:t xml:space=\"preserve\">{$safe}</w:t></w:r></w:p>";
        }
    }

    $document_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://openxmlformats.org">'
        . '<w:body>' . $paragraphs . '</w:body></w:document>';

    $content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://openxmlformats.org">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>';

    $rels_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://openxmlformats.org">'
        . '<Relationship Id="rId1" Type="http://openxmlformats.org" Target="word/document.xml"/>'
        . '</Relationships>';

    // Pure-PHP ZIP builder (works without ZipArchive extension)
    $files = [
        '[Content_Types].xml' => $content_types,
        '_rels/.rels'         => $rels_xml,
        'word/document.xml'   => $document_xml,
    ];

    $data_seg = '';
    $cd_seg   = '';
    $offset   = 0;
    $count    = 0;

    foreach ($files as $name => $content) {
        $crc  = crc32($content);
        $comp = gzdeflate($content);
        $ulen = strlen($content);
        $clen = strlen($comp);
        $nlen = strlen($name);

        $local = "\x50\x4b\x03\x04\x14\x00\x00\x00\x08\x00\x00\x00\x00\x00"
               . pack('VVVvv', $crc, $clen, $ulen, $nlen, 0) . $name . $comp;

        $cd = "\x50\x4b\x01\x02\x00\x00\x14\x00\x00\x00\x08\x00\x00\x00\x00\x00"
            . pack('VVVvvvvvVV', $crc, $clen, $ulen, $nlen, 0, 0, 0, 0, 32, $offset) . $name;

        $data_seg .= $local;
        $cd_seg   .= $cd;
        $offset   += strlen($local);
        $count++;
    }

    $eocd = "\x50\x4b\x05\x06\x00\x00\x00\x00"
          . pack('vvVVv', $count, $count, strlen($cd_seg), $offset, 0);

    $docx_binary = $data_seg . $cd_seg . $eocd;

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="sample_exam_questions.docx"');
    header('Content-Length: ' . strlen($docx_binary));
    echo $docx_binary;
    exit();
}


$auth_error = "";
if (isset($_GET['session_expired'])) {
    $auth_error = "Session expired. Please sign in again.";
}

if (isset($_POST['login_submit'])) {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, full_name, password_hash, role, linked_id FROM users WHERE username = ?");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($user = $res->fetch_assoc()) {
            if (password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $username;
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['linked_id'] = $user['linked_id'];
                header("Location: index.php");
                exit();
            }
        }
        $stmt->close();
    }
    $auth_error = "Invalid username or password.";
}

$school_name   = "Boreda Secondary School";
$academic_year = "2018 / 2026";
$school_logo   = file_exists(__DIR__ . '/logo.png') ? 'logo.png' : '';

$col_chk = $conn->query("SHOW COLUMNS FROM settings LIKE 'logo_data'");
if ($col_chk && $col_chk->num_rows === 0) {
    @$conn->query("ALTER TABLE settings ADD COLUMN logo_data LONGTEXT NULL");
}

$student_extra_cols = [
    'fan_number'    => 'VARCHAR(32) NULL',
    'maqaa_wabii'   => 'VARCHAR(150) NULL',
    'bilbila_wabii' => 'VARCHAR(30) NULL'
];
foreach ($student_extra_cols as $col_name => $col_def) {
    $s_chk = $conn->query("SHOW COLUMNS FROM students LIKE '$col_name'");
    if ($s_chk && $s_chk->num_rows === 0) {
        @$conn->query("ALTER TABLE students ADD COLUMN $col_name $col_def");
    }
}
// Auto-detect class name column in 'classes' table
$c_col = 'class_name';
$c_cols_res = $conn->query("SHOW COLUMNS FROM classes");
if ($c_cols_res) {
    $avail_c = [];
    while ($cc = $c_cols_res->fetch_assoc()) $avail_c[] = $cc['Field'];
    foreach (['class_name', 'maqaa_daree', 'name', 'title'] as $cand) {
        if (in_array($cand, $avail_c)) { $c_col = $cand; break; }
    }
}

$set_res = $conn->query("SELECT school_name, academic_year, logo_data FROM settings WHERE id = 1");
if ($set_res && $s_row = $set_res->fetch_assoc()) {
    $school_name   = $s_row['school_name'];
    $academic_year = $s_row['academic_year'];
    if (!empty($s_row['logo_data'])) {
        $school_logo = $s_row['logo_data'];
    }
}

if (!isset($_SESSION['user_id'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: linear-gradient(135deg, #07192c 0%, #0d2b4b 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-card { background: #fff; width: 100%; max-width: 400px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); overflow: hidden; }
        .login-header { background: linear-gradient(90deg, #0b4f6c 0%, #16a34a 100%); color: #fff; padding: 28px 20px; text-align: center; }
        .login-header i { font-size: 36px; margin-bottom: 10px; color: #fef08a; }
        .login-body { padding: 28px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13.5px; font-weight: 700; color: #0f2942; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
        .btn-login { width: 100%; padding: 12px; background: linear-gradient(90deg, #0a3d7a 0%, #0284c7 100%); color: #fff; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 6px; margin-bottom: 16px; font-size: 13.5px; }
    </style>
</head>
<body>
    <div class="login-card">
       <div class="login-header">
    <?php if (!empty($school_logo)): ?>
        <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="School Logo" style="width:78px; height:78px; object-fit:cover; border-radius:50%; background:#fff; padding:3px; margin-bottom:10px; box-shadow:0 3px 10px rgba(0,0,0,0.25);">
    <?php else: ?>
        <i class="fa-solid fa-graduation-cap"></i>
    <?php endif; ?>
    <h2><?php echo htmlspecialchars($school_name); ?></h2>
    <p style="font-size: 13px; opacity: 0.9; margin-top: 4px;">Staff & Student Portal</p>
</div>
        <div class="login-body">
            <?php if (!empty($auth_error)): ?><div class="alert-error"><?php echo htmlspecialchars($auth_error); ?></div><?php endif; ?>
            <form method="POST" action="index.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required autofocus></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                <button type="submit" name="login_submit" class="btn-login"><i class="fa-solid fa-right-to-bracket"></i> Sign In</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
exit();
endif;
$current_role = $_SESSION['user_role'];
$page = $_GET['page'] ?? 'dashboard';
if (!has_permission($page)) {
    $page = 'unauthorized';
}

$msg = "";
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // SCHOOL PROFILE (with Principal Name & Base64 Logo stored safely in DB)
        $conn->query("CREATE TABLE IF NOT EXISTS school_profile_info (
        id INT PRIMARY KEY DEFAULT 1,
        school_name VARCHAR(150) DEFAULT 'Barodaa Secondary School',
        principal_name VARCHAR(150) DEFAULT '',
        school_logo LONGTEXT NULL,
        region VARCHAR(100) DEFAULT 'Oromiyaa',
        zone_woreda VARCHAR(150) DEFAULT 'Harargee Bahaa / Gooroo Guutuu',
        kebele_town VARCHAR(100) DEFAULT 'Barodaa',
        est_year VARCHAR(50) DEFAULT '2003 A.L.I',
        school_type VARCHAR(100) DEFAULT 'Kan Mootummaa (Public)',
        medium VARCHAR(100) DEFAULT 'Afaan Oromoo fi Ingiliffa',
        grade_level VARCHAR(100) DEFAULT 'Kutaa 9ffaa - 12ffaa',
        phone VARCHAR(50) DEFAULT '',
        school_code VARCHAR(50) DEFAULT '',
        classrooms_info VARCHAR(100) DEFAULT '',
        library_info VARCHAR(100) DEFAULT '',
        lab_info VARCHAR(100) DEFAULT '',
        ict_info VARCHAR(100) DEFAULT '',
        office_info VARCHAR(100) DEFAULT '',
        water_info VARCHAR(100) DEFAULT '',
        toilet_info VARCHAR(100) DEFAULT '',
        electric_info VARCHAR(100) DEFAULT '',
        sport_info VARCHAR(100) DEFAULT '',
        fence_info VARCHAR(100) DEFAULT ''
    )");
    $conn->query("INSERT IGNORE INTO school_profile_info (id) VALUES (1)");
    if (isset($_POST['save_school_profile'])) {
        require_role(['admin']);
        $logo_data = $_POST['existing_logo'] ?? '';
        if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] === UPLOAD_ERR_OK) {
$tmp_path = $_FILES['school_logo']['tmp_name'];
$mime = mime_content_type($tmp_path);
if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif']) && $_FILES['school_logo']['size'] <= 2 * 1024 * 1024) {
$logo_data = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($tmp_path));
} else {
$msg = "Logo must be PNG, JPG, or WEBP under 2MB.";
}
}
if (empty($msg)) {
$stmt = $conn->prepare("UPDATE school_profile_info SET
school_name=?, principal_name=?, school_logo=?,
region=?, zone_woreda=?, kebele_town=?, est_year=?, school_type=?, medium=?, grade_level=?, phone=?, school_code=?,
classrooms_info=?, library_info=?, lab_info=?, ict_info=?, office_info=?, water_info=?, toilet_info=?, electric_info=?, sport_info=?, fence_info=?
WHERE id = 1");
$stmt->bind_param("ssssssssssssssssssssss",
$_POST['school_name'], $_POST['principal_name'], $logo_data,
$_POST['region'], $_POST['zone_woreda'], $_POST['kebele_town'], $_POST['est_year'], $_POST['school_type'],
$_POST['medium'], $_POST['grade_level'], $_POST['phone'], $_POST['school_code'],
$_POST['classrooms_info'], $_POST['library_info'], $_POST['lab_info'], $_POST['ict_info'], $_POST['office_info'],
$_POST['water_info'], $_POST['toilet_info'], $_POST['electric_info'], $_POST['sport_info'], $_POST['fence_info']
);
if ($stmt->execute()) $success_msg = "Odeeffannoon School Profile, Daarektaraa fi Logoon ol-kaa'ameera!";
$stmt->close();
}
}            if (isset($_POST['save_class'])) {
        require_role(['admin']);
        $c_name = trim($_POST['class_name'] ?? '');
        if ($c_name !== '') {
            $has_md = $conn->query("SHOW COLUMNS FROM classes LIKE 'maqaa_daree'");
            if ($has_md && $has_md->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO classes (class_name, maqaa_daree) VALUES (?, ?)");
                $stmt->bind_param("ss", $c_name, $c_name);
            } else {
                $stmt = $conn->prepare("INSERT INTO classes (class_name) VALUES (?)");
                $stmt->bind_param("s", $c_name);
            }
            try {
                if ($stmt->execute()) $success_msg = "Class saved successfully!";
            } catch (mysqli_sql_exception $e) {
                $msg = "Error: Daree kun durumaan galmaa'eera (" . htmlspecialchars($c_name) . ").";
            }
            $stmt->close();
        }
    }


    if (isset($_POST['delete_class_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_class_id'];
        $conn->query("DELETE FROM classes WHERE id = $id");
        $success_msg = "Class deleted successfully.";
    }

    if (isset($_POST['save_section'])) {
        require_role(['admin']);
        $c_id   = (int)$_POST['class_id'];
        $s_name = trim($_POST['section_name'] ?? '');
        $cap    = (int)($_POST['capacity'] ?? 40);
        if ($c_id > 0 && $s_name !== '') {
            $stmt = $conn->prepare("INSERT INTO sections (daree_id, maqaa_kutaa, baayina_barataa) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $c_id, $s_name, $cap);
            if ($stmt->execute()) $success_msg = "Section saved successfully!";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
    if (isset($_POST['delete_section_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_section_id'];
        $conn->query("DELETE FROM sections WHERE id = $id");
        $success_msg = "Section deleted successfully.";
    }

    if (isset($_POST['save_subject'])) {
        require_role(['admin']);
        $c_id   = (int)$_POST['class_id'];
        $sub_nm = trim($_POST['subject_name'] ?? '');
        $t_id   = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        if ($c_id > 0 && $sub_nm !== '') {
            $stmt = $conn->prepare("INSERT INTO subjects (class_id, subject_name, teacher_id) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $c_id, $sub_nm, $t_id);
            if ($stmt->execute()) $success_msg = "Subject saved successfully!";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
    if (isset($_POST['delete_subject_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_subject_id'];
        $conn->query("DELETE FROM subjects WHERE id = $id");
        $success_msg = "Subject deleted successfully.";
    }

    if (isset($_POST['save_student'])) {
        require_role(['admin']);
        $c_id     = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
        $sec      = $_POST['stream'] ?? '';
        $sid      = trim($_POST['student_id'] ?? '');
        $fname    = trim($_POST['first_name'] ?? '');
        $lname    = trim($_POST['last_name'] ?? '');
        $gender   = $_POST['gender'] ?? 'Male';
        $fan_num  = trim($_POST['fan_number'] ?? '');
        $addr     = trim($_POST['address'] ?? '');
        $g_name   = trim($_POST['maqaa_wabii'] ?? '');
        $g_phone  = trim($_POST['bilbila_wabii'] ?? '');
        $reg_date = date('Y-m-d');

        if ($fan_num !== '' && !preg_match('/^\d{16}$/', $fan_num)) {
            $msg = "Error: FAN Number must be exactly 16 digits.";
        } else {
            if ($sid === '') $sid = 'STU-' . rand(1000, 9999);
            $stmt = $conn->prepare("INSERT INTO students (student_id, first_name, last_name, gender, class_id, section_name, phone, address, reg_date, fan_number, maqaa_wabii, bilbila_wabii) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssisssssss", $sid, $fname, $lname, $gender, $c_id, $sec, $g_phone, $addr, $reg_date, $fan_num, $g_name, $g_phone);
            if ($stmt->execute()) $success_msg = "Student registered successfully! (ID: " . htmlspecialchars($sid) . ")";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
    if (isset($_POST['delete_student_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_student_id'];
        $conn->query("DELETE FROM students WHERE id = $id");
        $success_msg = "Student record deleted.";
    }

        if (isset($_POST['save_teacher'])) {
        require_role(['admin']);
        $tid    = trim($_POST['teacher_id'] ?? '');
        $name   = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $subj   = trim($_POST['subject'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $addr   = trim($_POST['address'] ?? '');

        if ($tid === '') {
            $tid = 'TCH-' . random_int(1000, 9999);
        }

        $has_id_nambarii = $conn->query("SHOW COLUMNS FROM teachers LIKE 'id_nambarii'");
        if ($has_id_nambarii && $has_id_nambarii->num_rows > 0) {
            $stmt = $conn->prepare("INSERT INTO teachers (teacher_id, id_nambarii, full_name, gender, subject, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $tid, $tid, $name, $gender, $subj, $phone, $addr);
        } else {
            $stmt = $conn->prepare("INSERT INTO teachers (teacher_id, full_name, gender, subject, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $tid, $name, $gender, $subj, $phone, $addr);
        }

        try {
            if ($stmt->execute()) {
                $success_msg = "Teacher saved successfully!";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $msg = "Error: ID Nambarii kun durumaan galmaa'eera (" . htmlspecialchars($tid) . ").";
            } else {
                $msg = "Error: " . htmlspecialchars($e->getMessage());
            }
        }
        $stmt->close();
    }
    if (isset($_POST['delete_teacher_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_teacher_id'];
        $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Teacher record deleted.";
    }
    if (isset($_POST['update_teacher'])) {
        require_role(['admin']);
        $id     = (int)($_POST['edit_id'] ?? 0);
        $tid    = trim($_POST['teacher_id'] ?? '');
        $name   = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $subj   = trim($_POST['subject'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $addr   = trim($_POST['address'] ?? '');

        $has_id_nambarii = $conn->query("SHOW COLUMNS FROM teachers LIKE 'id_nambarii'");
        if ($has_id_nambarii && $has_id_nambarii->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE teachers SET teacher_id = ?, id_nambarii = ?, full_name = ?, gender = ?, subject = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->bind_param("sssssssi", $tid, $tid, $name, $gender, $subj, $phone, $addr, $id);
        } else {
            $stmt = $conn->prepare("UPDATE teachers SET teacher_id = ?, full_name = ?, gender = ?, subject = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->bind_param("ssssssi", $tid, $name, $gender, $subj, $phone, $addr, $id);
        }

        try {
            if ($stmt->execute()) {
                $success_msg = "Teacher record updated successfully!";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $msg = "Error: ID Nambarii kun durumaan galmaa'eera (" . htmlspecialchars($tid) . ").";
            } else {
                $msg = "Error: " . htmlspecialchars($e->getMessage());
            }
        }
        $stmt->close();
    }
    if (isset($_POST['update_class'])) {
        require_role(['admin']);
        $id     = (int)($_POST['edit_id'] ?? 0);
        $c_name = trim($_POST['class_name'] ?? '');
        if ($id > 0 && $c_name !== '') {
            $has_md = $conn->query("SHOW COLUMNS FROM classes LIKE 'maqaa_daree'");
            if ($has_md && $has_md->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE classes SET class_name = ?, maqaa_daree = ? WHERE id = ?");
                $stmt->bind_param("ssi", $c_name, $c_name, $id);
            } else {
                $stmt = $conn->prepare("UPDATE classes SET class_name = ? WHERE id = ?");
                $stmt->bind_param("si", $c_name, $id);
            }
            try {
                if ($stmt->execute()) $success_msg = "Class updated successfully!";
            } catch (mysqli_sql_exception $e) {
                $msg = "Error: Daree kun durumaan galmaa'eera (" . htmlspecialchars($c_name) . ").";
            }
            $stmt->close();
        }
    }

    if (isset($_POST['update_section'])) {
        require_role(['admin']);
        $id     = (int)($_POST['edit_id'] ?? 0);
        $c_id   = (int)($_POST['class_id'] ?? 0);
        $s_name = trim($_POST['section_name'] ?? '');
        $cap    = (int)($_POST['capacity'] ?? 45);
        if ($id > 0 && $c_id > 0 && $s_name !== '') {
            $stmt = $conn->prepare("UPDATE sections SET daree_id = ?, maqaa_kutaa = ?, baayina_barataa = ? WHERE id = ?");
            $stmt->bind_param("isii", $c_id, $s_name, $cap, $id);
            if ($stmt->execute()) $success_msg = "Section updated successfully!";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }

    if (isset($_POST['update_subject'])) {
        require_role(['admin']);
        $id     = (int)($_POST['edit_id'] ?? 0);
        $c_id   = (int)($_POST['class_id'] ?? 0);
        $sub_nm = trim($_POST['subject_name'] ?? '');
        $t_id   = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        if ($id > 0 && $c_id > 0 && $sub_nm !== '') {
            $stmt = $conn->prepare("UPDATE subjects SET class_id = ?, subject_name = ?, teacher_id = ? WHERE id = ?");
            $stmt->bind_param("isii", $c_id, $sub_nm, $t_id, $id);
            if ($stmt->execute()) $success_msg = "Subject updated successfully!";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }

    if (isset($_POST['update_student'])) {
        require_role(['admin']);
        $id       = (int)($_POST['edit_id'] ?? 0);
        $c_id     = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
        $sec      = trim($_POST['stream'] ?? '');
        $sid      = trim($_POST['student_id'] ?? '');
        $fname    = trim($_POST['first_name'] ?? '');
        $lname    = trim($_POST['last_name'] ?? '');
        $gender   = $_POST['gender'] ?? 'Male';
        $fan_num  = trim($_POST['fan_number'] ?? '');
        $addr     = trim($_POST['address'] ?? '');
        $g_name   = trim($_POST['maqaa_wabii'] ?? '');
        $g_phone  = trim($_POST['bilbila_wabii'] ?? '');

        if ($fan_num !== '' && !preg_match('/^\d{16}$/', $fan_num)) {
            $msg = "Error: FAN Number must be exactly 16 digits.";
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE students SET student_id=?, first_name=?, last_name=?, gender=?, class_id=?, section_name=?, phone=?, address=?, fan_number=?, maqaa_wabii=?, bilbila_wabii=? WHERE id=?");
            $stmt->bind_param("ssssissssssi", $sid, $fname, $lname, $gender, $c_id, $sec, $g_phone, $addr, $fan_num, $g_name, $g_phone, $id);
            try {
                if ($stmt->execute()) $success_msg = "Student record updated successfully!";
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {
                    $msg = "Error: Student ID kun durumaan galmaa'eera (" . htmlspecialchars($sid) . ").";
                } else {
                    $msg = "Error: " . htmlspecialchars($e->getMessage());
                }
            }
            $stmt->close();
        }
    }

    if (isset($_POST['save_attendance'])) {
        require_role(['admin', 'teacher']);
        $att_date = $_POST['att_date'] ?? date('Y-m-d');
        $statuses = $_POST['status'] ?? [];
        $stmt = $conn->prepare("INSERT INTO attendance (student_id, att_date, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
        foreach ($statuses as $stu_db_id => $st) {
            $sid_int = (int)$stu_db_id;
            $stmt->bind_param("iss", $sid_int, $att_date, $st);
            $stmt->execute();
        }
        $stmt->close();
        $success_msg = "Attendance saved for " . htmlspecialchars($att_date) . "!";
    }

    if (isset($_POST['save_exam'])) {
        require_role(['admin', 'teacher']);
        $ename = trim($_POST['exam_name'] ?? '');
        $term  = trim($_POST['term'] ?? '');
        $ayear = trim($_POST['academic_year'] ?? '');
        $sdate = $_POST['start_date'] ?? date('Y-m-d');
        $edate = $_POST['end_date'] ?? date('Y-m-d');
        $dur   = (int)($_POST['duration_mins'] ?? 60);
        $stmt  = $conn->prepare("INSERT INTO exams (exam_name, term, academic_year, start_date, end_date, duration_mins) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $ename, $term, $ayear, $sdate, $edate, $dur);
        if ($stmt->execute()) $success_msg = "Exam schedule created!";
        else $msg = "Error: " . htmlspecialchars($stmt->error);
        $stmt->close();
    }
    if (isset($_POST['delete_exam_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_exam_id'];
        $conn->query("DELETE FROM exams WHERE id = $id");
        $success_msg = "Exam deleted.";
    }
    $conn->query("CREATE TABLE IF NOT EXISTS online_exams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        subject_name VARCHAR(100) NOT NULL,
        class_id INT NOT NULL,
        section_name VARCHAR(50) DEFAULT '',
        duration_mins INT DEFAULT 30,
        status VARCHAR(20) DEFAULT 'Draft',
        created_by INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $conn->query("CREATE TABLE IF NOT EXISTS online_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        question_text TEXT NOT NULL,
        option_a VARCHAR(255) NOT NULL,
        option_b VARCHAR(255) NOT NULL,
        option_c VARCHAR(255) NOT NULL,
        option_d VARCHAR(255) NOT NULL,
        correct_option CHAR(1) NOT NULL,
        points INT DEFAULT 1
    )");
    $conn->query("CREATE TABLE IF NOT EXISTS online_exam_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        student_id INT NOT NULL,
        score INT DEFAULT 0,
        total_points INT DEFAULT 0,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_exam_stu (exam_id, student_id)
    )");

    if (isset($_POST['create_online_exam'])) {
        require_role(['admin', 'teacher']);
        $title = trim($_POST['title'] ?? '');
        $sub   = trim($_POST['subject_name'] ?? '');
        $cid   = (int)($_POST['class_id'] ?? 0);
        $sec   = trim($_POST['section_name'] ?? '');
        $dur   = (int)($_POST['duration_mins'] ?? 30);
        $uid   = (int)$_SESSION['user_id'];
        if ($title !== '' && $sub !== '' && $cid > 0) {
            $stmt = $conn->prepare("INSERT INTO online_exams (title, subject_name, class_id, section_name, duration_mins, status, created_by) VALUES (?, ?, ?, ?, ?, 'Draft', ?)");
            $stmt->bind_param("ssisii", $title, $sub, $cid, $sec, $dur, $uid);
            if ($stmt->execute()) $success_msg = "Online exam created! Now add questions below.";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }

    if (isset($_POST['add_online_question'])) {
        require_role(['admin', 'teacher']);
        $eid  = (int)$_POST['exam_id'];
        $qtxt = trim($_POST['question_text'] ?? '');
        $oa   = trim($_POST['option_a'] ?? '');
        $ob   = trim($_POST['option_b'] ?? '');
        $oc   = trim($_POST['option_c'] ?? '');
        $od   = trim($_POST['option_d'] ?? '');
        $corr = strtoupper(trim($_POST['correct_option'] ?? 'A'));
        $pts  = max(1, (int)($_POST['points'] ?? 1));
        if ($eid > 0 && $qtxt !== '' && in_array($corr, ['A', 'B', 'C', 'D'])) {
            $stmt = $conn->prepare("INSERT INTO online_questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssi", $eid, $qtxt, $oa, $ob, $oc, $od, $corr, $pts);
            if ($stmt->execute()) $success_msg = "Question added to exam!";
            else $msg = "Error: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }

         if (isset($_POST['import_docx_questions'])) {
        require_role(['admin', 'teacher']);
        $exam_id = (int)($_POST['exam_id'] ?? 0);

        if ($exam_id > 0 && isset($_FILES['docx_file']) && $_FILES['docx_file']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['docx_file']['tmp_name'];
            $ext = strtolower(pathinfo($_FILES['docx_file']['name'], PATHINFO_EXTENSION));

            if ($ext !== 'docx') {
                $msg = "Error: Please upload a valid .docx Word file.";
            } else {
                $xml = '';
                if (class_exists('ZipArchive')) {
                    $zip = new ZipArchive();
                    if ($zip->open($tmp) === true) {
                        $xml = $zip->getFromName('word/document.xml') ?: '';
                        $zip->close();
                    }
                } else {
                    // Pure-PHP ZIP reader to extract word/document.xml
                    $bin = file_get_contents($tmp);
                    $pos = 0;
                    $len = strlen($bin);
                    while ($pos + 30 <= $len) {
                        if (substr($bin, $pos, 4) !== "\x50\x4b\x03\x04") break;
                        $hdr = unpack('vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vclen/Vulen/vnlen/velen', substr($bin, $pos + 4, 26));
                        $fname = substr($bin, $pos + 30, $hdr['nlen']);
                        $dstart = $pos + 30 + $hdr['nlen'] + $hdr['elen'];
                        if ($fname === 'word/document.xml') {
                            $raw = substr($bin, $dstart, $hdr['clen']);
                            $xml = ($hdr['method'] === 8) ? @gzinflate($raw) : $raw;
                            break;
                        }
                        $pos = $dstart + $hdr['clen'];
                    }
                }

                if ($xml !== '' && $xml !== false) {
                    $xml   = preg_replace('/<\/w:p>/', "\n", $xml);
                    $text  = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));

                    $inserted = 0;
                    $skipped  = 0;
                    $chk_stmt = $conn->prepare("SELECT id FROM online_questions WHERE exam_id = ? AND LOWER(TRIM(question_text)) = LOWER(TRIM(?)) LIMIT 1");
                    $ins_stmt = $conn->prepare("INSERT INTO online_questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

                    $q = ['q' => '', 'A' => '', 'B' => '', 'C' => '', 'D' => '', 'ans' => 'A', 'pts' => 1];

                    $save_q = function($item) use ($chk_stmt, $ins_stmt, $exam_id, &$inserted, &$skipped) {
                        if ($item['q'] !== '' && $item['A'] !== '' && $item['B'] !== '') {
                            $chk_stmt->bind_param("is", $exam_id, $item['q']);
                            $chk_stmt->execute();
                            $chk_stmt->store_result();

                            if ($chk_stmt->num_rows > 0) {
                                $skipped++;
                            } else {
                                $ins_stmt->bind_param("issssssi", $exam_id, $item['q'], $item['A'], $item['B'], $item['C'], $item['D'], $item['ans'], $item['pts']);
                                if ($ins_stmt->execute()) $inserted++;
                            }
                        }
                    };

                    foreach ($lines as $line) {
                        if (preg_match('/^\d+[\.\)]\s*(.+)$/', $line, $m)) {
                            $save_q($q);
                            $q = ['q' => trim($m[1]), 'A' => '', 'B' => '', 'C' => '', 'D' => '', 'ans' => 'A', 'pts' => 1];
                        } elseif (preg_match('/^([A-Da-d])[\.\)]\s*(.+)$/', $line, $m)) {
                            $q[strtoupper($m[1])] = trim($m[2]);
                        } elseif (preg_match('/^(?:Answer|Ans)\s*[:\-]\s*([A-Da-d])/i', $line, $m)) {
                            $q['ans'] = strtoupper($m[1]);
                        } elseif (preg_match('/^(?:Points|Pts|Mark)\s*[:\-]\s*(\d+)/i', $line, $m)) {
                            $q['pts'] = max(1, (int)$m[1]);
                        } elseif ($q['q'] !== '' && $q['A'] === '') {
                            $q['q'] .= ' ' . $line;
                        }
                    }
                    $save_q($q);
                    $chk_stmt->close();
                    $ins_stmt->close();

                    $success_msg = "Word (.docx) import finished: $inserted added, $skipped duplicate(s) skipped.";
                } else {
                    $msg = "Error: Could not read text from the .docx file.";
                }
            }
        }
    }

    if (isset($_POST['toggle_online_exam_status'])) {
        require_role(['admin', 'teacher']);
        $eid = (int)$_POST['exam_id'];
        $new_st = ($_POST['new_status'] === 'Published') ? 'Published' : 'Draft';
        $stmt = $conn->prepare("UPDATE online_exams SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_st, $eid);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Exam status updated to $new_st.";
    }
if (isset($_POST['update_online_exam'])) {
    require_role(['admin', 'teacher']);
    $eid = (int)$_POST['exam_id'];
    $title = trim($_POST['title']);
    $subject_name = trim($_POST['subject_name']);
    $class_id = (int)$_POST['class_id'];
    $section_name = trim($_POST['section_name']);
    $duration_mins = (int)$_POST['duration_mins'];

    $stmt = $conn->prepare("UPDATE online_exams SET title = ?, subject_name = ?, class_id = ?, section_name = ?, duration_mins = ? WHERE id = ?");
    $stmt->bind_param("ssissi", $title, $subject_name, $class_id, $section_name, $duration_mins, $eid);
    $stmt->execute();
    $stmt->close();

    $success_msg = "Exam updated successfully.";
}

    if (isset($_POST['delete_online_exam_id'])) {
        require_role(['admin']);
        $eid = (int)$_POST['delete_online_exam_id'];
        $conn->query("DELETE FROM online_questions WHERE exam_id = $eid");
        $conn->query("DELETE FROM online_exam_results WHERE exam_id = $eid");
        $conn->query("DELETE FROM online_exams WHERE id = $eid");
        $success_msg = "Online exam deleted.";
    }

          if (isset($_POST['submit_online_exam'])) {
        require_role(['student']);
        $eid = (int)$_POST['exam_id'];
        $stu_id = (int)($_SESSION['linked_id'] ?? 0);
        if ($stu_id <= 0) {
            $uname_esc = $conn->real_escape_string(trim($_SESSION['username'] ?? ''));
            $u_row = $conn->query("SELECT id FROM students WHERE student_id = '$uname_esc' LIMIT 1")->fetch_assoc();
            $stu_id = (int)($u_row['id'] ?? 0);
        }
        $ans = $_POST['ans'] ?? [];
        $q_res = $conn->query("SELECT id, correct_option, points FROM online_questions WHERE exam_id = $eid");
        $score = 0; $total_pts = 0;
        if ($q_res) {
            while ($q = $q_res->fetch_assoc()) {
                $total_pts += (int)$q['points'];
                $chosen = strtoupper(trim($ans[$q['id']] ?? ''));
                if ($chosen !== '' && $chosen === strtoupper($q['correct_option'])) {
                    $score += (int)$q['points'];
                }
            }
        }
        $stmt = $conn->prepare("INSERT IGNORE INTO online_exam_results (exam_id, student_id, score, total_points) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiii", $eid, $stu_id, $score, $total_pts);
        if ($stmt->execute()) {
            $success_msg = "Exam submitted! Your score: $score / $total_pts";

            // Qabxii Online Exam offumaan gara marks (Qabxii Galchuu) dabarsuu
            $oe_row = $conn->query("SELECT title, subject_name, class_id FROM online_exams WHERE id = $eid")->fetch_assoc();
            if ($oe_row) {
                $sub_n = $conn->real_escape_string($oe_row['subject_name']);
                $cid_m = (int)$oe_row['class_id'];
                $tit_m = $conn->real_escape_string($oe_row['title']);

                $sb_q = $conn->query("SELECT id FROM subjects WHERE (LOWER(TRIM(subject_name)) LIKE LOWER(CONCAT('%', TRIM('$sub_n'), '%')) OR LOWER(TRIM('$sub_n')) LIKE LOWER(CONCAT('%', TRIM(subject_name), '%'))) AND class_id = $cid_m LIMIT 1");
                if (!$sb_q || $sb_q->num_rows === 0) {
                    $sb_q = $conn->query("SELECT id FROM subjects WHERE LOWER(TRIM(subject_name)) LIKE LOWER(CONCAT('%', TRIM('$sub_n'), '%')) OR LOWER(TRIM('$sub_n')) LIKE LOWER(CONCAT('%', TRIM(subject_name), '%')) LIMIT 1");
                }
                $ex_q = $conn->query("SELECT id FROM exams WHERE LOWER(TRIM(exam_name)) LIKE LOWER(CONCAT('%', TRIM('$tit_m'), '%')) LIMIT 1");
                if (!$ex_q || $ex_q->num_rows === 0) {
                    $ex_q = $conn->query("SELECT id FROM exams ORDER BY id DESC LIMIT 1");
                }

                if ($sb_q && $sb_q->num_rows > 0 && $ex_q && $ex_q->num_rows > 0) {
                    $real_sub_id = (int)$sb_q->fetch_assoc()['id'];
                    $real_ex_id  = (int)$ex_q->fetch_assoc()['id'];

                    if ($stu_id > 0 && $real_ex_id > 0 && $real_sub_id > 0) {
                        $chk_m = $conn->query("SELECT id FROM marks WHERE (barataa_id = $stu_id OR student_id = $stu_id) AND (qormaataa_id = $real_ex_id OR exam_id = $real_ex_id) AND subject_id = $real_sub_id LIMIT 1");
                        if ($chk_m && $chk_m->num_rows > 0) {
                            $row_id = (int)$chk_m->fetch_assoc()['id'];
                            $conn->query("UPDATE marks SET qabxii = $score, mark_obtained = $score, qormaataa_id = $real_ex_id, barataa_id = $stu_id, exam_id = $real_ex_id, student_id = $stu_id WHERE id = $row_id");
                        } else {
                            $conn->query("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii, student_id, exam_id, mark_obtained) VALUES ($real_ex_id, $stu_id, $real_sub_id, $score, $stu_id, $real_ex_id, $score)");
                        }
                    }
                }
            }
        }
        $stmt->close();
    }


       if (isset($_POST['save_marks'])) {
        require_role(['admin', 'teacher']);
        $exam_id    = (int)($_POST['exam_id'] ?? 0);
        $subject_id = (int)($_POST['subject_id'] ?? 0);
        $marks_arr  = $_POST['marks'] ?? [];

        if ($exam_id > 0 && $subject_id > 0 && is_array($marks_arr)) {
            foreach ($marks_arr as $stu_id => $val) {
                if ($val === '' || $val === null) continue;
                $sid_int = (int)$stu_id;
                if ($sid_int <= 0) continue;
                $m_val = (float)$val;

                $chk = $conn->query("SELECT id FROM marks WHERE (barataa_id = $sid_int OR student_id = $sid_int) AND (qormaataa_id = $exam_id OR exam_id = $exam_id) AND subject_id = $subject_id LIMIT 1");
                if ($chk && $chk->num_rows > 0) {
                    $row_id = (int)$chk->fetch_assoc()['id'];
                    $conn->query("UPDATE marks SET qormaataa_id = $exam_id, barataa_id = $sid_int, qabxii = $m_val, student_id = $sid_int, exam_id = $exam_id, mark_obtained = $m_val WHERE id = $row_id");
                } else {
                    $conn->query("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii, student_id, exam_id, mark_obtained) VALUES ($exam_id, $sid_int, $subject_id, $m_val, $sid_int, $exam_id, $m_val)");
                }
            }
            $success_msg = "Student marks recorded successfully!";
        }
    }

    if (isset($_POST['promote_students'])) {
        require_role(['admin']);
        $to_class = (int)$_POST['to_class_id'];
        $selected = $_POST['promote_ids'] ?? [];
        if ($to_class > 0 && !empty($selected)) {
            $ids_clean = implode(',', array_map('intval', $selected));
            $conn->query("UPDATE students SET class_id = $to_class WHERE id IN ($ids_clean)");
            $success_msg = count($selected) . " student(s) promoted successfully!";
        }
    }

    if (isset($_POST['send_alert'])) {
        require_role(['admin']);
        $rec_type = $_POST['recipient_type'] ?? 'All Parents';
        $channel  = $_POST['channel'] ?? 'SMS';
        $text     = trim($_POST['message_text'] ?? '');
        if ($text !== '') {
            $stmt = $conn->prepare("INSERT INTO voice_sms_logs (recipient_type, channel, message_text, status) VALUES (?, ?, ?, 'Queued / Sent')");
            $stmt->bind_param("sss", $rec_type, $channel, $text);
            if ($stmt->execute()) $success_msg = htmlspecialchars($channel) . " broadcast logged and queued!";
            $stmt->close();
        }
    }

    if (isset($_POST['create_user'])) {
        require_role(['admin']);
        $u_name   = trim($_POST['new_username'] ?? '');
        $f_name   = trim($_POST['new_fullname'] ?? '');
        $u_role   = $_POST['new_role'] ?? 'teacher';
        $pass_raw = $_POST['new_password'] ?? '';
        $linked   = !empty($_POST['linked_id']) ? (int)$_POST['linked_id'] : null;

        if (!in_array($u_role, ['admin', 'teacher', 'student'])) {
            $msg = "Invalid role selected.";
        } elseif ($u_name !== '' && $f_name !== '' && strlen($pass_raw) >= 4) {
            $hash = password_hash($pass_raw, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, full_name, password_hash, role, linked_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $u_name, $f_name, $hash, $u_role, $linked);
            if ($stmt->execute()) $success_msg = "User account '" . htmlspecialchars($u_name) . "' created!";
            else $msg = "Error creating user: " . htmlspecialchars($stmt->error);
            $stmt->close();
        } else {
            $msg = "Please fill all required fields (password minimum 4 characters).";
        }
    }

    if (isset($_POST['delete_user_id'])) {
        require_role(['admin']);
$del_id = (int)$_POST['delete_user_id'];
if ($del_id !== (int)$_SESSION['user_id']) {
$conn->query("DELETE FROM users WHERE id = $del_id");
$success_msg = "User deleted.";
} else {
$msg = "You cannot delete your own active account.";
}
}
if (isset($_POST['change_own_password'])) {
$curr_p = $_POST['current_password'] ?? '';
$new_p  = $_POST['new_password'] ?? '';
$uid    = (int)$_SESSION['user_id'];
$res = $conn->query("SELECT password_hash FROM users WHERE id = $uid");
if ($row = $res->fetch_assoc()) {
if (password_verify($curr_p, $row['password_hash']) && strlen($new_p) >= 4) {
$new_hash = password_hash($new_p, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$stmt->bind_param("si", $new_hash, $uid);
$stmt->execute();
$stmt->close();
$success_msg = "Your password has been updated!";
} else {
$msg = "Incorrect current password or new password too short.";
}
}
}
if (isset($_POST['save_settings'])) {
require_role(['admin']);
$s_name = trim($_POST['school_name'] ?? '');
$a_year = trim($_POST['academic_year'] ?? '');
if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] === UPLOAD_ERR_OK) {
$tmp_path = $_FILES['school_logo']['tmp_name'];
$mime = mime_content_type($tmp_path);
if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif']) && $_FILES['school_logo']['size'] <= 2 * 1024 * 1024) {
$b64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($tmp_path));
$stmt_l = $conn->prepare("UPDATE settings SET logo_data = ? WHERE id = 1");
$stmt_l->bind_param("s", $b64);
$stmt_l->execute();
$stmt_l->close();
$school_logo = $b64;
} else {
$msg = "Logo must be PNG, JPG, or WEBP under 2MB.";
}
}
if ($s_name !== '' && $a_year !== '' && empty($msg)) {
$stmt = $conn->prepare("UPDATE settings SET school_name = ?, academic_year = ? WHERE id = 1");
$stmt->bind_param("ss", $s_name, $a_year);
if ($stmt->execute()) {
$school_name   = $s_name;
$academic_year = $a_year;
$success_msg   = "School settings & logo updated!";
}
$stmt->close();
}
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($school_name); ?></title>
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        body { background-color: #eef2f6; color: #1e293b; display: flex; flex-direction: column; min-height: 100vh; }
        .top-header { background: linear-gradient(90deg, #0b4f6c 0%, #15803d 55%, #16a34a 100%); color: #ffffff; height: 60px; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 6px rgba(0,0,0,0.15); position: sticky; top: 0; z-index: 1000; }
        .brand-area { display: flex; align-items: center; gap: 12px; font-size: 20px; font-weight: 700; }
        .brand-area i { font-size: 24px; color: #fef08a; }
        .header-right { display: flex; align-items: center; gap: 14px; font-size: 13.5px; }
        .role-badge { background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px; font-weight: 600; text-transform: uppercase; font-size: 11px; }
        .btn-logout { background: #dc2626; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 5px; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; }
        .main-container { display: flex; flex: 1; }
        .sidebar { width: 250px; background-color: #07192c; color: #cbd5e1; flex-shrink: 0; padding-top: 12px; }
        .nav-list { list-style: none; }
        .nav-item a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #cbd5e1; text-decoration: none; font-size: 14px; border-left: 4px solid transparent; transition: all 0.2s ease; }
        .nav-item a:hover { background-color: #0d2b4b; color: #ffffff; }
        .nav-item a.active { background-color: #0f345b; color: #ffffff; font-weight: 600; border-left: 4px solid #38bdf8; }
        .content-area { flex: 1; padding: 20px 24px; overflow-x: auto; }
        .card { background: #ffffff; border-radius: 10px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06); overflow: hidden; border: 1px solid #e2e8f0; }
        .card-banner { background: linear-gradient(90deg, #09305a 0%, #0d4b82 100%); color: #ffffff; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; }
        .card-banner-title { display: flex; align-items: center; gap: 10px; font-size: 18px; font-weight: 600; }
        .card-banner-tagline { font-size: 13.5px; color: #e2e8f0; font-style: italic; }
        .card-body { padding: 24px 28px; }
        .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px 22px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full-width { grid-column: span 3; }
        .form-label { font-size: 13.5px; font-weight: 700; color: #0f2942; margin-bottom: 6px; }
        .form-control, .form-select { width: 100%; padding: 10px 13px; font-size: 14px; color: #334155; background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; }
        .form-actions { margin-top: 22px; padding-top: 16px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; gap: 12px; }
        .btn-primary-save { background: linear-gradient(90deg, #0a3d7a 0%, #0284c7 100%); color: #ffffff; border: none; padding: 10px 20px; font-size: 14px; font-weight: 600; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        .btn-reset, .btn-secondary-reset { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 10px 20px; font-size: 14px; font-weight: 600; border-radius: 6px; text-decoration: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; font-weight: 500; }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-danger, .alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-left: 5px solid #0284c7; border-radius: 8px; padding: 18px; }
        .stat-box .num { font-size: 26px; font-weight: 700; color: #0f2942; margin-bottom: 4px; }
        .stat-box .lbl { font-size: 13px; color: #64748b; font-weight: 600; }
        .quick-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn-quick { background: #1d4ed8; color: #fff; text-decoration: none; padding: 9px 15px; border-radius: 6px; font-size: 13.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 7px; }
        .table-responsive { overflow-x: auto; margin-top: 16px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .data-table th { background-color: #0f2942; color: #ffffff; text-align: left; padding: 11px 14px; }
        .data-table td { padding: 10px 14px; border-bottom: 1px solid #e2e8f0; }
        @media (max-width: 900px) { .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } .main-container { flex-direction: column; } .sidebar { width: 100%; } }
    </style>
</head>
<body>
    <header class="top-header">
        <div class="brand-area">
            <?php if (!empty($school_logo)): ?>
                <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="Logo" style="height:36px; width:36px; object-fit:cover; border-radius:50%; background:#fff; padding:2px;">
            <?php else: ?>
                <i class="fa-solid fa-graduation-cap"></i>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($school_name); ?></span>
        </div>
        <div class="header-right">
            <span><i class="fa-solid fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <span class="role-badge"><?php echo htmlspecialchars($current_role); ?></span>
            <a href="index.php?logout=1" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul class="nav-list">
                <?php
                $menu = [
                    'dashboard'      => ['Dashboard', 'fa-gauge-high'],
                    'school_profile' => ['School Profile', 'fa-school'],
                    'class'          => ['Dareewwan (Classes)', 'fa-chalkboard'],
                    'section'        => ['Kutaawwan (Sections)', 'fa-layer-group'],
                    'subject'        => ['Gosa Barnootaa (Subjects)', 'fa-book'],
                    'student_form'   => ['Galmee Barataa (Add)', 'fa-user-plus'],
                    'student_list'   => ['Tarree Barattootaa', 'fa-users'],
                    'teacher_form'   => ['Galmee Barsiisaa (Add)', 'fa-chalkboard-user'],
                    'teacher_list'   => ['Tarree Barsiisotaa', 'fa-user-tie'],
                    'attendance'     => ['Hirmaannaa (Attendance)', 'fa-clipboard-user'],
                    'exams'          => ['Qormaata (Exams)', 'fa-file-pen'],
                    'online_exam'    => ['Online Exam', 'fa-laptop-code'],
                    'mark_manage'    => ['Qabxii Galchuu (Marks)', 'fa-marker'],
                    'result'         => ['Bu\'aa Qormaataa (Result)', 'fa-square-poll-vertical'],
                    'promotion'      => ['Ce\'umsa (Promotion)', 'fa-angles-up'],
                    'voice_sms'      => ['Voice / SMS Alert', 'fa-bullhorn'],
                    'users'          => ['Fayyadamtoota (Users)', 'fa-users-gear'],
                    'settings'       => ['Sajoo (Settings)', 'fa-gear'],
                ];
                foreach ($menu as $key => $item):
                    if (!has_permission($key)) continue;
                    $active = ($page == $key) ? 'active' : '';
                ?>
                    <li class="nav-item">
                        <a href="?page=<?php echo $key; ?>" class="<?php echo $active; ?>">
                            <i class="fa-solid <?php echo $item[1]; ?>"></i>
                            <span><?php echo $item[0]; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <main class="content-area">
            <div class="card">

            <?php if ($page == 'unauthorized'): ?>
                <div class="card-body">
                    <div class="alert alert-danger"><i class="fa-solid fa-lock"></i> Access Denied: You do not have permission to view this page.</div>
                </div>

            <?php elseif ($page == 'dashboard'):
                             $cnt_stu = $conn->query("SELECT COUNT(*) c FROM students")->fetch_assoc()['c'] ?? 0;
                $cnt_tch = $conn->query("SELECT COUNT(*) c FROM teachers")->fetch_assoc()['c'] ?? 0;
                $cnt_cls = $conn->query("SELECT COUNT(*) c FROM classes")->fetch_assoc()['c'] ?? 0;
                $cnt_sec = $conn->query("SELECT COUNT(*) c FROM sections")->fetch_assoc()['c'] ?? 0;
                $cnt_sub = $conn->query("SELECT COUNT(*) c FROM subjects")->fetch_assoc()['c'] ?? 0;
                $today_dt = date('Y-m-d');
                $col_att = $conn->query("SHOW COLUMNS FROM attendance LIKE 'att_date'");
                if ($col_att && $col_att->num_rows === 0) {
                    @$conn->query("ALTER TABLE attendance ADD COLUMN att_date DATE NULL");
                }
                $att_q = @$conn->query("SELECT COUNT(*) c FROM attendance WHERE att_date = '$today_dt' AND status = 'Present'");
                $cnt_att = ($att_q && $row_a = $att_q->fetch_assoc()) ? $row_a['c'] : 0;
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-gauge-high"></i> Dashboard — <?php echo htmlspecialchars($school_name); ?></div>
                    <div class="card-banner-tagline">Bara Barnootaa: <?php echo htmlspecialchars($academic_year); ?></div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

                    <div class="stat-grid">
                        <div class="stat-box" style="border-left-color:#1d4ed8;"><div class="num"><?php echo (int)$cnt_stu; ?></div><div class="lbl">Barattoota (Students)</div></div>
                        <div class="stat-box" style="border-left-color:#16a34a;"><div class="num"><?php echo (int)$cnt_tch; ?></div><div class="lbl">Barsiisota (Teachers)</div></div>
                        <div class="stat-box" style="border-left-color:#d97706;"><div class="num"><?php echo (int)$cnt_cls; ?></div><div class="lbl">Dareewwan (Classes)</div></div>
                        <div class="stat-box" style="border-left-color:#0284c7;"><div class="num"><?php echo (int)$cnt_sec; ?></div><div class="lbl">Kutaawwan (Sections)</div></div>
                        <div class="stat-box" style="border-left-color:#7c3aed;"><div class="num"><?php echo (int)$cnt_sub; ?></div><div class="lbl">Gosa Barnootaa (Subjects)</div></div>
                        <div class="stat-box" style="border-left-color:#059669;"><div class="num"><?php echo (int)$cnt_att; ?></div><div class="lbl">Har'a Kan Argaman (Present)</div></div>
                    </div>

                    <div class="quick-actions" style="margin-bottom:24px;">
                        <?php if (has_permission('school_profile')): ?><a href="?page=school_profile" class="btn-quick" style="background:#0f766e;"><i class="fa-solid fa-school"></i> School Profile</a><?php endif; ?>
                        <?php if (has_permission('student_form')): ?><a href="?page=student_form" class="btn-quick"><i class="fa-solid fa-user-plus"></i> Add Student</a><?php endif; ?>
                        <?php if (has_permission('teacher_form')): ?><a href="?page=teacher_form" class="btn-quick" style="background:#16a34a;"><i class="fa-solid fa-chalkboard-user"></i> Add Teacher</a><?php endif; ?>
                        <?php if (has_permission('online_exam')): ?><a href="?page=online_exam" class="btn-quick" style="background:#7c3aed;"><i class="fa-solid fa-laptop-code"></i> Online Exam</a><?php endif; ?>
                        <?php if (has_permission('result')): ?><a href="?page=result" class="btn-quick" style="background:#0284c7;"><i class="fa-solid fa-square-poll-vertical"></i> View Results</a><?php endif; ?>
                    </div>

                    <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:16px; max-width:520px;">
                        <h4 style="margin-bottom:10px; color:#0f2942;"><i class="fa-solid fa-key"></i> Jecha Iccitii Jijjiiri (Change My Password)</h4>
                        <form method="POST" action="?page=dashboard">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-grid" style="margin-bottom:10px;">
                                <div class="form-group"><label class="form-label">Current Password *</label><input type="password" name="current_password" class="form-control" required></div>
                                <div class="form-group"><label class="form-label">New Password *</label><input type="password" name="new_password" class="form-control" minlength="4" required></div>
                            </div>
                            <button type="submit" name="change_own_password" class="btn-primary-save"><i class="fa-solid fa-check"></i> Update Password</button>
                        </form>
                    </div>
                </div>

                      <?php elseif ($page == 'school_profile'):
                $conn->query("CREATE TABLE IF NOT EXISTS school_profile_info (
                    id INT PRIMARY KEY DEFAULT 1,
                    school_name VARCHAR(150) DEFAULT 'Barodaa Secondary School',
                    principal_name VARCHAR(150) DEFAULT '',
                    school_logo LONGTEXT NULL,
                    region VARCHAR(100) DEFAULT 'Oromiyaa', zone_woreda VARCHAR(150) DEFAULT 'Harargee Bahaa / Gooroo Guutuu',
                    kebele_town VARCHAR(100) DEFAULT 'Barodaa', est_year VARCHAR(50) DEFAULT '2003 A.L.I', school_type VARCHAR(100) DEFAULT 'Kan Mootummaa (Public)',
                    medium VARCHAR(100) DEFAULT 'Afaan Oromoo fi Ingiliffa', grade_level VARCHAR(100) DEFAULT 'Kutaa 9ffaa - 12ffaa',
                    phone VARCHAR(50) DEFAULT '', school_code VARCHAR(50) DEFAULT '', classrooms_info VARCHAR(100) DEFAULT '', library_info VARCHAR(100) DEFAULT '',
                    lab_info VARCHAR(100) DEFAULT '', ict_info VARCHAR(100) DEFAULT '', office_info VARCHAR(100) DEFAULT '', water_info VARCHAR(100) DEFAULT '',
                    toilet_info VARCHAR(100) DEFAULT '', electric_info VARCHAR(100) DEFAULT '', sport_info VARCHAR(100) DEFAULT '', fence_info VARCHAR(100) DEFAULT ''
                )");
                $conn->query("INSERT IGNORE INTO school_profile_info (id) VALUES (1)");
                $prof = $conn->query("SELECT * FROM school_profile_info WHERE id = 1")->fetch_assoc();
                $readonly = ($current_role !== 'admin') ? 'readonly' : '';
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-school"></i> School Profile (Piroofayilii Mana Barnootaa)</div>
                    <div class="card-banner-tagline">Eenyummaa, Daarektara, Logoo fi Tajaajila Bu'uuraa</div>
                </div>
                <div class="card-body">                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

                    <div style="display:flex; align-items:center; gap:20px; background:#f8fafc; padding:16px; border:1px solid #cbd5e1; border-radius:10px; margin-bottom:22px; flex-wrap:wrap;">
                        <?php if (!empty($prof['school_logo'])): ?>
                            <img id="profileLogoPreview" src="<?php echo htmlspecialchars($prof['school_logo']); ?>" alt="School Logo" style="width:90px; height:90px; object-fit:cover; border-radius:50%; border:3px solid #1d4ed8;">
                        <?php else: ?>
                            <div id="profileLogoPlaceholder" style="width:90px; height:90px; border-radius:50%; background:#e2e8f0; display:flex; align-items:center; justify-content:center; color:#475569; font-size:32px; border:2px dashed #94a3b8;">
                                <i class="fa-solid fa-school"></i>
                            </div>
                            <img id="profileLogoPreview" src="" alt="School Logo" style="display:none; width:90px; height:90px; object-fit:cover; border-radius:50%; border:3px solid #1d4ed8;">
                        <?php endif; ?>
                        <div>
                            <h2 style="margin:0; color:#0f2942; font-size:20px;"><?php echo htmlspecialchars($prof['school_name'] ?: 'Mana Barnootaa'); ?></h2>
                            <p style="margin:4px 0 0; color:#475569; font-size:14px;"><strong>Daarektara (Principal):</strong> <?php echo htmlspecialchars($prof['principal_name'] ?: 'Hin galmoofne'); ?></p>
                            <p style="margin:2px 0 0; color:#64748b; font-size:13px;"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($prof['region'] . ' • ' . $prof['zone_woreda'] . ' • ' . $prof['kebele_town']); ?></p>
                        </div>
                    </div>

                    <form action="?page=school_profile" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="existing_logo" value="<?php echo htmlspecialchars($prof['school_logo'] ?? ''); ?>">
                        
                        <h3 style="color:#0f2942; margin-bottom:12px; border-bottom:2px solid #e2e8f0; padding-bottom:6px;">1. Eenyummaa, Daarektara fi Teessoo Mana Barnootaa</h3>
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Maqaa Mana Barnootaa</label><input type="text" name="school_name" class="form-control" value="<?php echo htmlspecialchars($prof['school_name']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Maqaa Daarektaraa (Principal Name)</label><input type="text" name="principal_name" class="form-control" placeholder="Maqaa guutuu Daarektaraa" value="<?php echo htmlspecialchars($prof['principal_name']); ?>" <?php echo $readonly; ?>></div>
                            <?php if ($current_role === 'admin'): ?>
                            <div class="form-group"><label class="form-label">Logoo / Suuraa Mana Barnootaa (JPG/PNG)</label><input type="file" name="school_logo" class="form-control" accept="image/*" onchange="previewProfileLogo(this)"></div>
                            <?php endif; ?>
                            <div class="form-group"><label class="form-label">Naannoo</label><input type="text" name="region" class="form-control" value="<?php echo htmlspecialchars($prof['region']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Godina / Aanaa</label><input type="text" name="zone_woreda" class="form-control" value="<?php echo htmlspecialchars($prof['zone_woreda']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Ganda / Magaalaa</label><input type="text" name="kebele_town" class="form-control" value="<?php echo htmlspecialchars($prof['kebele_town']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Bara Hundeeffama</label><input type="text" name="est_year" class="form-control" value="<?php echo htmlspecialchars($prof['est_year']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Gosa Mana Barnootaa</label><input type="text" name="school_type" class="form-control" value="<?php echo htmlspecialchars($prof['school_type']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Afaan Barnootaa</label><input type="text" name="medium" class="form-control" value="<?php echo htmlspecialchars($prof['medium']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Sadarkaa Barnootaa</label><input type="text" name="grade_level" class="form-control" value="<?php echo htmlspecialchars($prof['grade_level']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Lakk. Bilbilaa</label><input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($prof['phone']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Koodii Mana Barnootaa</label><input type="text" name="school_code" class="form-control" value="<?php echo htmlspecialchars($prof['school_code']); ?>" <?php echo $readonly; ?>></div>
                        </div>

                        <h3 style="color:#0f2942; margin:20px 0 12px; border-bottom:2px solid #e2e8f0; padding-bottom:6px;">2. Tajaajila Bu'uuraa fi Kutaawwan Barnootaa</h3>
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Daree Barnootaa Idilee</label><input type="text" name="classrooms_info" class="form-control" placeholder="Baay'ina / Haala" value="<?php echo htmlspecialchars($prof['classrooms_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Mana Kitaabaa (Library)</label><input type="text" name="library_info" class="form-control" value="<?php echo htmlspecialchars($prof['library_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Laaboraatoorii Saayinsii</label><input type="text" name="lab_info" class="form-control" value="<?php echo htmlspecialchars($prof['lab_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Kutaa ICT / Kompiitaraa</label><input type="text" name="ict_info" class="form-control" value="<?php echo htmlspecialchars($prof['ict_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Biiroo Bulchiinsaa fi Barsiisotaa</label><input type="text" name="office_info" class="form-control" value="<?php echo htmlspecialchars($prof['office_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Tajaajila Bishaanii</label><input type="text" name="water_info" class="form-control" value="<?php echo htmlspecialchars($prof['water_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Mana Fincaanii (Dhi/Dub)</label><input type="text" name="toilet_info" class="form-control" value="<?php echo htmlspecialchars($prof['toilet_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Humna Elektirikii</label><input type="text" name="electric_info" class="form-control" value="<?php echo htmlspecialchars($prof['electric_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Dirree Ispoortii</label><input type="text" name="sport_info" class="form-control" value="<?php echo htmlspecialchars($prof['sport_info']); ?>" <?php echo $readonly; ?>></div>
                            <div class="form-group"><label class="form-label">Dallaa Mana Barnootaa</label><input type="text" name="fence_info" class="form-control" value="<?php echo htmlspecialchars($prof['fence_info']); ?>" <?php echo $readonly; ?>></div>
                        </div>

                        <?php if ($current_role === 'admin'): ?>
                            <div class="form-actions">
                                <button type="submit" name="save_school_profile" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save School Profile</button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                <script>
                function previewProfileLogo(input) {
                    if (input.files && input.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const img = document.getElementById('profileLogoPreview');
                            const ph = document.getElementById('profileLogoPlaceholder');
                            img.src = e.target.result;
                            img.style.display = 'block';
                            if (ph) ph.style.display = 'none';
                        };
                                                reader.readAsDataURL(input.files[0]);
                    }
                }
                </script>

            <!-- ==================== CLASS ==================== -->
            <?php elseif ($page == 'class'):
                $res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-chalkboard"></i> Dareewwan (Manage Classes)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if ($current_role === 'admin'): ?>
                    <form action="?page=class" method="POST" style="margin-bottom:20px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Maqaa Daree (Class Name) *</label>
                                <input type="text" name="class_name" class="form-control" placeholder="fkn: Grade 9" required>
                            </div>
                        </div>
                        <button type="submit" name="save_class" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Class</button>
                    </form>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Maqaa Daree</th><th>Guyyaa Uumame</th><?php if ($current_role === 'admin') echo '<th>Action</th>'; ?></tr></thead>
                            <tbody>
                                <?php if ($res && $res->num_rows > 0): while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['class_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['created_at'] ?? ''); ?></td>
                                        <?php if ($current_role === 'admin'): ?>
                                        <td>
                                            <form action="?page=class" method="POST" style="display:inline;" onsubmit="return confirm('Delete this class?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_class_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                                  <!-- ==================== SECTION ==================== -->
            <?php elseif ($page == 'section'):
                $edit_sec = null;
                if ($current_role === 'admin' && isset($_GET['edit_id'])) {
                    $eid = (int)$_GET['edit_id'];
                    $edit_sec = $conn->query("SELECT * FROM sections WHERE id = $eid")->fetch_assoc();
                }
                $cls_res = $conn->query("SELECT id, `$c_col` AS class_name FROM classes ORDER BY id ASC");
                $sec_res = $conn->query("SELECT s.*, c.`$c_col` AS class_name FROM sections s LEFT JOIN classes c ON s.daree_id = c.id ORDER BY s.id ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-layer-group"></i> Kutaawwan (Manage Sections)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if ($current_role === 'admin'): ?>
                    <form action="?page=section" method="POST" style="margin-bottom:20px; <?php echo $edit_sec ? 'background:#fffbeb; padding:16px; border:1px solid #f59e0b; border-radius:8px;' : ''; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <?php if ($edit_sec): ?><input type="hidden" name="edit_id" value="<?php echo (int)$edit_sec['id']; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Daree (Class) *</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">-- Select Class --</option>
                                    <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>" <?php if(($edit_sec['daree_id'] ?? 0) == $c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Maqaa Kutaa (Section) *</label>
                                <input type="text" name="section_name" class="form-control" placeholder="fkn: A, B, Natural, Social" value="<?php echo htmlspecialchars($edit_sec['maqaa_kutaa'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Baay'ina Barataa</label>
                                <input type="number" name="capacity" class="form-control" value="<?php echo (int)($edit_sec['baayina_barataa'] ?? 45); ?>">
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:12px; padding-top:12px;">
                            <?php if ($edit_sec): ?>
                                <button type="submit" name="update_section" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Update Section</button>
                                <a href="?page=section" class="btn-reset">Cancel</a>
                            <?php else: ?>
                                <button type="submit" name="save_section" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Section</button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Daree</th><th>Maqaa Kutaa</th><th>Baay'ina Barataa</th><?php if ($current_role === 'admin') echo '<th>Action</th>'; ?></tr></thead>
                            <tbody>
                                <?php if ($sec_res && $sec_res->num_rows > 0): while($s = $sec_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$s['id']; ?></td>
                                        <td><?php echo htmlspecialchars($s['class_name'] ?? ''); ?></td>
                                        <td><strong><?php echo htmlspecialchars($s['maqaa_kutaa'] ?? ''); ?></strong></td>
                                        <td><?php echo (int)($s['baayina_barataa'] ?? 0); ?></td>
                                        <?php if ($current_role === 'admin'): ?>
                                        <td style="white-space:nowrap;">
                                            <a href="?page=section&edit_id=<?php echo (int)$s['id']; ?>" style="background:#f59e0b; color:#fff; text-decoration:none; padding:5px 10px; border-radius:5px; font-weight:600; font-size:13px; margin-right:4px;">Edit</a>
                                            <form action="?page=section" method="POST" style="display:inline;" onsubmit="return confirm('Delete section?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_section_id" value="<?php echo (int)$s['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
           
                       <!-- ==================== SUBJECT ==================== -->
            <?php elseif ($page == 'subject'):
                $edit_sub = null;
                if ($current_role === 'admin' && isset($_GET['edit_id'])) {
                    $eid = (int)$_GET['edit_id'];
                    $edit_sub = $conn->query("SELECT * FROM subjects WHERE id = $eid")->fetch_assoc();
                }
                $cls_res = $conn->query("SELECT id, `$c_col` AS class_name FROM classes ORDER BY id ASC");
                $tch_res = $conn->query("SELECT * FROM teachers ORDER BY full_name ASC");
                $sub_res = $conn->query("SELECT sb.*, c.`$c_col` AS class_name, t.full_name AS teacher_name FROM subjects sb LEFT JOIN classes c ON sb.class_id = c.id LEFT JOIN teachers t ON sb.teacher_id = t.id ORDER BY sb.id ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-book"></i> Gosa Barnootaa (Subjects)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if ($current_role === 'admin'): ?>
                    <form action="?page=subject" method="POST" style="margin-bottom:20px; <?php echo $edit_sub ? 'background:#fffbeb; padding:16px; border:1px solid #f59e0b; border-radius:8px;' : ''; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <?php if ($edit_sub): ?><input type="hidden" name="edit_id" value="<?php echo (int)$edit_sub['id']; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Daree (Class) *</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">-- Select Class --</option>
                                    <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>" <?php if(($edit_sub['class_id'] ?? 0) == $c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Maqaa Gosa Barnootaa *</label>
                                <input type="text" name="subject_name" class="form-control" placeholder="fkn: Mathematics" value="<?php echo htmlspecialchars($edit_sub['subject_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Barsiisaa (Teacher)</label>
                                <select name="teacher_id" class="form-select">
                                    <option value="">-- Optional --</option>
                                    <?php if ($tch_res) while($t = $tch_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$t['id']; ?>" <?php if(($edit_sub['teacher_id'] ?? 0) == $t['id']) echo 'selected'; ?>><?php echo htmlspecialchars($t['full_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:12px; padding-top:12px;">
                            <?php if ($edit_sub): ?>
                                <button type="submit" name="update_subject" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Update Subject</button>
                                <a href="?page=subject" class="btn-reset">Cancel</a>
                            <?php else: ?>
                                <button type="submit" name="save_subject" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Subject</button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Daree</th>
                                    <th>Gosa Barnootaa</th>
                                    <th>Barsiisaa</th>
                                    <?php if ($current_role === 'admin') echo '<th>Action</th>'; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($sub_res && $sub_res->num_rows > 0): while($sb = $sub_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$sb['id']; ?></td>
                                        <td><?php echo htmlspecialchars($sb['class_name'] ?? ''); ?></td>
                                        <td><strong><?php echo htmlspecialchars($sb['subject_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($sb['teacher_name'] ?? '-'); ?></td>
                                        <?php if ($current_role === 'admin'): ?>
                                        <td style="white-space:nowrap;">
                                            <a href="?page=subject&edit_id=<?php echo (int)$sb['id']; ?>" style="background:#f59e0b; color:#fff; text-decoration:none; padding:5px 10px; border-radius:5px; font-weight:600; font-size:13px; margin-right:4px;">Edit</a>
                                            <form action="?page=subject" method="POST" style="display:inline;" onsubmit="return confirm('Delete subject?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_subject_id" value="<?php echo (int)$sb['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== STUDENT FORM ==================== -->
            <?php elseif ($page == 'student_form'):
                $cls_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                $sec_res = $conn->query("SELECT DISTINCT maqaa_kutaa FROM sections WHERE maqaa_kutaa != '' ORDER BY maqaa_kutaa ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-user-plus"></i> Student Registration Form</div>
                    <div class="card-banner-tagline">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <form action="?page=student_form" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Class *</label>
                                <select name="class_id" class="form-select" required>
                                    <option value="">Select Class</option>
                                    <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Stream / Section</label>
                                <select name="stream" class="form-select">
                                    <option value="">Select Stream</option>
                                    <?php if ($sec_res && $sec_res->num_rows > 0): while($sc = $sec_res->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>"><?php echo htmlspecialchars($sc['maqaa_kutaa']); ?></option>
                                    <?php endwhile; else: ?>
                                        <option value="Natural Science">Natural Science</option>
                                        <option value="Social Science">Social Science</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Student ID</label><input type="text" name="student_id" class="form-control" placeholder="Auto if empty"></div>
                            <div class="form-group"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="Male">Male (Dhiira)</option>
                                    <option value="Female">Female (Dubartii)</option>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">FAN</label><input type="text" name="fan_number" class="form-control" maxlength="16" pattern="\d{16}" placeholder="16-digit FAN"></div>
                            <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control"></div>
                            <div class="form-group"><label class="form-label">Maqaa Wabii (Guardian Name)</label><input type="text" name="maqaa_wabii" class="form-control"></div>
                            <div class="form-group"><label class="form-label">Bilbila Wabii (Guardian Phone)</label><input type="text" name="bilbila_wabii" class="form-control"></div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="save_student" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Student</button>
                            <a href="?page=student_form" class="btn-reset">Reset</a>
                        </div>
                    </form>
                </div>

                       <!-- ==================== STUDENT LIST ==================== -->
            <?php elseif ($page == 'student_list'):
                $edit_stu = null;
                if ($current_role === 'admin' && isset($_GET['edit_id'])) {
                    $eid = (int)$_GET['edit_id'];
                    $estmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
                    $estmt->bind_param("i", $eid);
                    $estmt->execute();
                    $edit_stu = $estmt->get_result()->fetch_assoc();
                    $estmt->close();
                }

                $filter_sec = trim($_GET['filter_sec'] ?? '');
                $search_q   = trim($_GET['q'] ?? '');

                $cls_res = $conn->query("SELECT id, `$c_col` AS class_name FROM classes ORDER BY id ASC");
                $sec_res = $conn->query("SELECT DISTINCT maqaa_kutaa FROM sections WHERE maqaa_kutaa != '' ORDER BY maqaa_kutaa ASC");
                $sec_filter_res = $conn->query("SELECT DISTINCT section_name FROM students WHERE section_name IS NOT NULL AND section_name != '' ORDER BY section_name ASC");

                $sql = "SELECT s.*, c.`$c_col` AS class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE 1=1";
                $params = [];
                $types  = "";
                if ($filter_sec !== '') {
                    $sql .= " AND s.section_name = ?";
                    $params[] = $filter_sec;
                    $types .= "s";
                }
                if ($search_q !== '') {
                    $sql .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ? OR s.fan_number LIKE ?)";
                    $like = "%" . $search_q . "%";
                    $params = array_merge($params, [$like, $like, $like, $like]);
                    $types .= "ssss";
                }
                $sql .= " ORDER BY s.id DESC";

                if (!empty($params)) {
                    $sstmt = $conn->prepare($sql);
                    $sstmt->bind_param($types, ...$params);
                    $sstmt->execute();
                    $stu_res = $sstmt->get_result();
                } else {
                    $stu_res = $conn->query($sql);
                }
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-users"></i> Tarree Barattootaa (Students List)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

                    <?php if ($current_role === 'admin' && $edit_stu): ?>
                    <div style="background:#fffbeb; border:1px solid #f59e0b; border-radius:8px; padding:18px; margin-bottom:22px;">
                        <h3 style="color:#92400e; margin-bottom:12px;">✏️ Barataa Gulaali (Edit Student: <?php echo htmlspecialchars($edit_stu['first_name'] . ' ' . $edit_stu['last_name']); ?>)</h3>
                        <form action="?page=student_list" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="edit_id" value="<?php echo (int)$edit_stu['id']; ?>">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Class *</label>
                                    <select name="class_id" class="form-select" required>
                                        <option value="">Select Class</option>
                                        <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                            <option value="<?php echo (int)$c['id']; ?>" <?php if(($edit_stu['class_id'] ?? 0) == $c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Stream / Section</label>
                                    <input type="text" name="stream" list="secEditList" class="form-control" value="<?php echo htmlspecialchars($edit_stu['section_name'] ?? ''); ?>" placeholder="fkn: A, B, C, D, E">
                                    <datalist id="secEditList">
                                        <?php if ($sec_res) while($sc = $sec_res->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>">
                                        <?php endwhile; ?>
                                    </datalist>
                                </div>
                                <div class="form-group"><label class="form-label">Student ID *</label><input type="text" name="student_id" class="form-control" value="<?php echo htmlspecialchars($edit_stu['student_id']); ?>" required></div>
                                <div class="form-group"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($edit_stu['first_name']); ?>" required></div>
                                <div class="form-group"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($edit_stu['last_name']); ?>" required></div>
                                <div class="form-group">
                                    <label class="form-label">Gender</label>
                                    <select name="gender" class="form-select">
                                        <option value="Male" <?php if(($edit_stu['gender'] ?? '') === 'Male') echo 'selected'; ?>>Male (Dhiira)</option>
                                        <option value="Female" <?php if(($edit_stu['gender'] ?? '') === 'Female') echo 'selected'; ?>>Female (Dubartii)</option>
                                    </select>
                                </div>
                                <div class="form-group"><label class="form-label">FAN</label><input type="text" name="fan_number" class="form-control" maxlength="16" pattern="\d{16}" value="<?php echo htmlspecialchars($edit_stu['fan_number'] ?? ''); ?>"></div>
                                <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($edit_stu['address'] ?? ''); ?>"></div>
                                <div class="form-group"><label class="form-label">Maqaa Wabii</label><input type="text" name="maqaa_wabii" class="form-control" value="<?php echo htmlspecialchars($edit_stu['maqaa_wabii'] ?? ''); ?>"></div>
                                <div class="form-group"><label class="form-label">Bilbila Wabii</label><input type="text" name="bilbila_wabii" class="form-control" value="<?php echo htmlspecialchars($edit_stu['bilbila_wabii'] ?? ($edit_stu['phone'] ?? '')); ?>"></div>
                            </div>
                            <div class="form-actions" style="margin-top:14px; padding-top:14px;">
                                <button type="submit" name="update_student" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Update Student</button>
                                <a href="?page=student_list" class="btn-reset">Cancel</a>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Search & Section Filter Bar -->
                    <form method="GET" action="index.php" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; align-items:center;">
                        <input type="hidden" name="page" value="student_list">
                        <input type="text" name="q" class="form-control" style="max-width:280px;" placeholder="Barbaadi: Maqaa, Student ID, FAN..." value="<?php echo htmlspecialchars($search_q); ?>">
                        <select name="filter_sec" class="form-select" style="max-width:190px;">
                            <option value="">-- Kutaa Hunda (All Sections) --</option>
                            <?php if ($sec_filter_res) while($sf = $sec_filter_res->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($sf['section_name']); ?>" <?php if($filter_sec === $sf['section_name']) echo 'selected'; ?>>Kutaa <?php echo htmlspecialchars($sf['section_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit" class="btn-primary-save" style="padding:8px 16px;"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
                        <?php if ($search_q !== '' || $filter_sec !== ''): ?>
                            <a href="?page=student_list" class="btn-reset" style="padding:8px 14px;">Reset</a>
                        <?php endif; ?>
                    </form>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>DB ID</th><th>Student ID</th><th>FAN Number</th><th>Maqaa Barataa</th><th>Saala</th><th>Daree / Kutaa</th><th>Maqaa Wabii</th><th>Bilbila Wabii</th><?php if ($current_role === 'admin') echo '<th>Action</th>'; ?></tr></thead>
                            <tbody>
                                <?php if ($stu_res && $stu_res->num_rows > 0): while($st = $stu_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$st['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($st['student_id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($st['fan_number'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($st['gender']); ?></td>
                                        <td><?php echo htmlspecialchars(($st['class_name'] ?? '-') . ($st['section_name'] ? ' - ' . $st['section_name'] : '')); ?></td>
                                        <td><?php echo htmlspecialchars($st['maqaa_wabii'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($st['bilbila_wabii'] ?? ($st['phone'] ?? '-')); ?></td>
                                        <?php if ($current_role === 'admin'): ?>
                                        <td style="white-space:nowrap;">
                                            <a href="?page=student_list&edit_id=<?php echo (int)$st['id']; ?>" style="background:#f59e0b; color:#fff; text-decoration:none; padding:5px 10px; border-radius:5px; font-weight:600; font-size:13px; margin-right:4px;">Edit</a>
                                            <form action="?page=student_list" method="POST" style="display:inline;" onsubmit="return confirm('Barataa kana haquu barbaaddaa?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_student_id" value="<?php echo (int)$st['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr>
                                        <td colspan="9" style="text-align:center; padding:16px;">Barataan hin argamne.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== TEACHER FORM ==================== -->
            <?php elseif ($page == 'teacher_form'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-chalkboard-user"></i> Galmee Barsiisaa (Add Teacher)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <form action="?page=teacher_form" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">ID Nambarii (Teacher ID) *</label><input type="text" name="teacher_id" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Maqaa Barsiisaa (Full Name) *</label><input type="text" name="full_name" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Saala (Gender) *</label>
                                <select name="gender" class="form-select">
                                    <option value="Male">Dhiira (Male)</option>
                                    <option value="Female">Dubartii (Female)</option>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Gosa Barnootaa (Specialization) *</label><input type="text" name="subject" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Bilbila (Phone)</label><input type="text" name="phone" class="form-control"></div>
                            <div class="form-group"><label class="form-label">Teessoo (Address)</label><input type="text" name="address" class="form-control"></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="save_teacher" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Teacher</button></div>
                    </form>
                </div>

                       <!-- ==================== TEACHER LIST ==================== -->
            <?php elseif ($page === 'teacher_list'):
                require_role(['admin']);
                $edit_teacher = null;
                if (isset($_GET['edit_id'])) {
                    $eid = (int)$_GET['edit_id'];
                    $estmt = $conn->prepare("SELECT * FROM teachers WHERE id = ?");
                    $estmt->bind_param("i", $eid);
                    $estmt->execute();
                    $edit_teacher = $estmt->get_result()->fetch_assoc();
                    $estmt->close();
                }
                $teachers = $conn->query("SELECT * FROM teachers ORDER BY id DESC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-chalkboard-user"></i> Tarree Barsiisotaa (Teachers List)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

                    <?php if ($edit_teacher): ?>
                    <div style="background:#fffbeb; border:1px solid #f59e0b; border-radius:8px; padding:18px; margin-bottom:22px;">
                        <h3 style="color:#92400e; margin-bottom:12px;">✏️ Barsiisaa Gulaali (Edit Teacher: <?php echo htmlspecialchars($edit_teacher['full_name']); ?>)</h3>
                        <form method="POST" action="?page=teacher_list">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="edit_id" value="<?php echo (int)$edit_teacher['id']; ?>">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">ID Nambarii *</label>
                                    <input type="text" name="teacher_id" class="form-control" required value="<?php echo htmlspecialchars($edit_teacher['teacher_id'] ?: ($edit_teacher['id_nambarii'] ?? '')); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Maqaa Barsiisaa (Full Name) *</label>
                                    <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($edit_teacher['full_name']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Saala (Gender)</label>
                                    <select name="gender" class="form-select">
                                        <option value="Male" <?php echo ($edit_teacher['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($edit_teacher['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Gosa Barnootaa (Subject)</label>
                                    <input type="text" name="subject" class="form-control" value="<?php echo htmlspecialchars($edit_teacher['subject'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Bilbila (Phone)</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($edit_teacher['phone'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teessoo (Address)</label>
                                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($edit_teacher['address'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-actions" style="margin-top:14px; padding-top:14px;">
                                <button type="submit" name="update_teacher" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Update (Olkaa'i)</button>
                                <a href="?page=teacher_list" class="btn-reset">Cancel (Haqi)</a>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID Nambarii</th>
                                    <th>Maqaa Barsiisaa</th>
                                    <th>Saala</th>
                                    <th>Gosa Barnootaa</th>
                                    <th>Bilbila</th>
                                    <th>Teessoo</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($teachers && $teachers->num_rows > 0): while ($t = $teachers->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($t['teacher_id'] ?: ($t['id_nambarii'] ?? '-')); ?></strong></td>
                                    <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['gender']); ?></td>
                                    <td><?php echo htmlspecialchars($t['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($t['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($t['address']); ?></td>
                                    <td style="white-space: nowrap;">
                                        <a href="?page=teacher_list&edit_id=<?php echo (int)$t['id']; ?>" style="background:#f59e0b; color:#fff; text-decoration:none; padding:5px 10px; border-radius:5px; font-weight:600; font-size:13px; margin-right:4px;">Edit</a>
                                        <form method="POST" action="?page=teacher_list" style="display:inline;" onsubmit="return confirm('Barsiisaa kana haquu barbaaddaa?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="delete_teacher_id" value="<?php echo (int)$t['id']; ?>">
                                            <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                                        <!-- ==================== ATTENDANCE ==================== -->
            <?php elseif ($page == 'attendance'):
                $sel_date = $_GET['att_date'] ?? date('Y-m-d');
                $stu_res = $conn->query("SELECT s.id, s.student_id, s.first_name, s.last_name, c.`$c_col` AS class_name, a.status FROM students s LEFT JOIN classes c ON s.class_id = c.id LEFT JOIN attendance a ON a.student_id = s.id AND a.att_date = '" . $conn->real_escape_string($sel_date) . "' ORDER BY s.id ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-clipboard-user"></i> Hirmaannaa Barattootaa (Attendance)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form method="GET" style="margin-bottom:16px; display:flex; gap:10px; align-items:flex-end;">
                        <input type="hidden" name="page" value="attendance">
                        <div><label class="form-label">Guyyaa (Date)</label><input type="date" name="att_date" class="form-control" value="<?php echo htmlspecialchars($sel_date); ?>"></div>
                        <button type="submit" class="btn-primary-save">Filter Date</button>
                    </form>
                    <form action="?page=attendance&att_date=<?php echo urlencode($sel_date); ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="att_date" value="<?php echo htmlspecialchars($sel_date); ?>">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead><tr><th>Student ID</th><th>Barataa (Student)</th><th>Daree</th><th>Haala Hirmaannaa (Status)</th></tr></thead>
                                <tbody>
                                    <?php if ($stu_res && $stu_res->num_rows > 0): while($st = $stu_res->fetch_assoc()): $cur_st = $st['status'] ?? 'Present'; ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($st['student_id']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($st['class_name'] ?? '-'); ?></td>
                                            <td>
                                                <select name="status[<?php echo (int)$st['id']; ?>]" class="form-select" style="width:150px;">
                                                    <option value="Present" <?php if($cur_st==='Present') echo 'selected'; ?>>Present</option>
                                                    <option value="Absent" <?php if($cur_st==='Absent') echo 'selected'; ?>>Absent</option>
                                                    <option value="Late" <?php if($cur_st==='Late') echo 'selected'; ?>>Late</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-actions"><button type="submit" name="save_attendance" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Attendance</button></div>
                    </form>
                </div>


            <!-- ==================== EXAMS ==================== -->
            <?php elseif ($page == 'exams'):
                $ex_res = $conn->query("SELECT * FROM exams ORDER BY id DESC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-file-pen"></i> Qormaata (Manage Exams)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=exams" method="POST" style="margin-bottom:20px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Maqaa Qormaataa *</label><input type="text" name="exam_name" class="form-control" placeholder="fkn: Mid-Exam, Final Exam" required></div>
                            <div class="form-group">
                                <label class="form-label">Semisteera *</label>
                                <select name="term" class="form-select" required>
                                    <option value="Semisteera 1ffaa">Semisteera 1ffaa</option>
                                    <option value="Semisteera 2ffaa">Semisteera 2ffaa</option>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Bara Barnootaa *</label><input type="text" name="academic_year" class="form-control" value="<?php echo htmlspecialchars($academic_year); ?>" required></div>
                            <div class="form-group"><label class="form-label">Guyyaa Jalqabaa *</label><input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="form-group"><label class="form-label">Guyyaa Xumuraa *</label><input type="date" name="end_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="form-group"><label class="form-label">Yeroo (Minutes) *</label><input type="number" name="duration_mins" class="form-control" value="60" required></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="save_exam" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Exam</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Maqaa Qormaataa</th><th>Semisteera</th><th>Yeroo</th><th>Jalqaba - Xumura</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php if ($ex_res && $ex_res->num_rows > 0): while($ex = $ex_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$ex['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($ex['exam_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($ex['term']); ?></td>
                                        <td><?php echo (int)$ex['duration_mins']; ?> min</td>
                                        <td><?php echo htmlspecialchars($ex['start_date'] . ' - ' . $ex['end_date']); ?></td>
                                        <td>
                                            <form action="?page=exams" method="POST" style="display:inline;" onsubmit="return confirm('Delete exam?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_exam_id" value="<?php echo (int)$ex['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <!-- ==================== ONLINE EXAM ==================== -->
            <?php elseif ($page == 'online_exam'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-laptop-code"></i> Online Exam Portal</div>
                    <div class="card-banner-tagline">Create, Publish & Take Timed Exams</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

                    <?php if (in_array(strtolower($current_role), ['admin', 'teacher'])):
                        $cls_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");

                        // Auto-detect subject name column in 'subjects' table
                        $sub_col = 'subject_name';
                        $sc_chk = $conn->query("SHOW COLUMNS FROM subjects");
                        if ($sc_chk) {
                            $av_s = [];
                            while ($r_s = $sc_chk->fetch_assoc()) $av_s[] = $r_s['Field'];
                            foreach (['subject_name', 'maqaa_gosa_barnootaa', 'name', 'title'] as $cand) {
                                if (in_array($cand, $av_s)) { $sub_col = $cand; break; }
                            }
                        }
                        $sub_res = $conn->query("SELECT DISTINCT `$sub_col` AS subject_name FROM subjects WHERE `$sub_col` IS NOT NULL AND `$sub_col` != '' ORDER BY `$sub_col` ASC");
                        $sec_res = $conn->query("SELECT DISTINCT maqaa_kutaa FROM sections WHERE maqaa_kutaa != '' ORDER BY maqaa_kutaa ASC");
                        $oe_res  = $conn->query("SELECT oe.*, c.`$c_col` AS class_name, (SELECT COUNT(*) FROM online_questions q WHERE q.exam_id = oe.id) AS q_count FROM online_exams oe LEFT JOIN classes c ON oe.class_id = c.id ORDER BY oe.id DESC");
                    ?>

                        <?php if (isset($_GET['edit_exam'])):
                            $ee_id = (int)$_GET['edit_exam'];
                            $ee_info = $conn->query("SELECT * FROM online_exams WHERE id = $ee_id")->fetch_assoc();
                            if ($ee_info):
                        ?>
                        <div style="background:#fefce8; border:1px solid #fde047; border-radius:8px; padding:18px; margin-bottom:24px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <h3 style="color:#854d0e;">Edit Exam: <?php echo htmlspecialchars($ee_info['title']); ?></h3>
                                <a href="?page=online_exam" class="btn-reset" style="padding:6px 12px;">Cancel</a>
                            </div>
                            <form action="?page=online_exam" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="exam_id" value="<?php echo $ee_id; ?>">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Exam Title *</label>
                                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($ee_info['title']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Subject *</label>
                                        <input type="text" name="subject_name" list="subjList" class="form-control" value="<?php echo htmlspecialchars($ee_info['subject_name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Class *</label>
                                        <select name="class_id" class="form-select" required>
                                            <option value="">-- Select Class --</option>
                                            <?php if ($cls_res) { $cls_res->data_seek(0); while($c = $cls_res->fetch_assoc()): ?>
                                                <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)$c['id'] === (int)$ee_info['class_id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['class_name']); ?>
                                                </option>
                                            <?php endwhile; $cls_res->data_seek(0); } ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Section (Optional)</label>
                                        <select name="section_name" class="form-select">
                                            <option value="">All Sections</option>
                                            <?php if ($sec_res) { $sec_res->data_seek(0); while($sc = $sec_res->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>" <?php echo ($sc['maqaa_kutaa'] === ($ee_info['section_name'] ?? '')) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>
                                                </option>
                                            <?php endwhile; $sec_res->data_seek(0); } ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Duration (Minutes) *</label>
                                        <input type="number" name="duration_mins" class="form-control" value="<?php echo (int)$ee_info['duration_mins']; ?>" min="1" required>
                                    </div>
                                </div>
                                <button type="submit" name="update_online_exam" class="btn-primary-save" style="margin-top:12px;"><i class="fa-solid fa-save"></i> Save Changes</button>
                            </form>
                        </div>
                        <?php endif; endif; ?>

                        <h3 style="color:#0f2942; margin-bottom:10px;">1. Create New Online Exam</h3>
                        <form action="?page=online_exam" method="POST" style="background:#f8fafc; padding:16px; border:1px solid #cbd5e1; border-radius:8px; margin-bottom:22px;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-grid">
                                <div class="form-group"><label class="form-label">Exam Title *</label><input type="text" name="title" class="form-control" placeholder="fkn: Grade 10 Biology Quiz 1" required></div>
                                <div class="form-group">
                                    <label class="form-label">Subject *</label>
                                    <input type="text" name="subject_name" list="subjList" class="form-control" placeholder="Select or type subject" required>
                                    <datalist id="subjList">
                                        <?php if ($sub_res) while($sb = $sub_res->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($sb['subject_name']); ?>">
                                        <?php endwhile; ?>
                                    </datalist>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Class *</label>
                                    <select name="class_id" class="form-select" required>
                                        <option value="">-- Select Class --</option>
                                        <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Section (Optional)</label>
                                    <select name="section_name" class="form-select">
                                        <option value="">All Sections</option>
                                        <?php if ($sec_res) while($sc = $sec_res->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>"><?php echo htmlspecialchars($sc['maqaa_kutaa']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="form-group"><label class="form-label">Duration (Minutes) *</label><input type="number" name="duration_mins" class="form-control" value="30" min="1" required></div>
                            </div>
                            <button type="submit" name="create_online_exam" class="btn-primary-save" style="margin-top:12px;"><i class="fa-solid fa-plus"></i> Create Exam</button>
                        </form>

                        <?php if (isset($_GET['manage_q'])):
                            $me_id = (int)$_GET['manage_q'];
                            $me_info = $conn->query("SELECT * FROM online_exams WHERE id = $me_id")->fetch_assoc();
                            $mq_res = $conn->query("SELECT * FROM online_questions WHERE exam_id = $me_id ORDER BY id ASC");
                            if ($me_info):
                        ?>
                        <div style="background:#eff6ff; border:1px solid #93c5fd; border-radius:8px; padding:18px; margin-bottom:24px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                <h3 style="color:#1e3a8a;">Manage Questions: <?php echo htmlspecialchars($me_info['title']); ?></h3>
                                <a href="?page=online_exam" class="btn-reset" style="padding:6px 12px;">Close</a>
                            </div>
                            <form action="?page=online_exam&manage_q=<?php echo $me_id; ?>" method="POST" style="margin-bottom:16px;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="exam_id" value="<?php echo $me_id; ?>">
                                <div class="form-group full-width" style="margin-bottom:10px;">
                                    <label class="form-label">Question Text *</label>
                                    <textarea name="question_text" class="form-control" rows="2" required></textarea>
                                </div>
                                <div class="form-grid">
                                    <div class="form-group"><label class="form-label">Option A *</label><input type="text" name="option_a" class="form-control" required></div>
                                    <div class="form-group"><label class="form-label">Option B *</label><input type="text" name="option_b" class="form-control" required></div>
                                    <div class="form-group"><label class="form-label">Option C *</label><input type="text" name="option_c" class="form-control" required></div>
                                    <div class="form-group"><label class="form-label">Option D *</label><input type="text" name="option_d" class="form-control" required></div>
                                    <div class="form-group">
                                        <label class="form-label">Correct Answer *</label>
                                        <select name="correct_option" class="form-select">
                                            <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                        </select>
                                    </div>
                                    <div class="form-group"><label class="form-label">Points *</label><input type="number" name="points" class="form-control" value="1" min="1" required></div>
                                </div>
                                <button type="submit" name="add_online_question" class="btn-primary-save" style="margin-top:10px;"><i class="fa-solid fa-plus"></i> Add Question</button>
                            </form>

                           <!-- Existing CSV Upload Form -->
<form action="?page=online_exam&manage_q=<?php echo $me_id; ?>" method="POST" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:12px;">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input type="hidden" name="exam_id" value="<?php echo $me_id; ?>">
    <input type="file" name="csv_file" accept=".csv" required>
    <button type="submit" name="import_online_csv" class="btn-primary-save"><i class="fa-solid fa-file-csv"></i> Bulk Import CSV</button>
    <a href="index.php?download_sample_csv=1" style="font-size:13px; color:#1d4ed8; font-weight:600;">Download Sample CSV</a>
    <a href="index.php?download_sample_docx=1" style="font-size:13px; color:#2563eb; font-weight:600; text-decoration:underline;">
        <i class="fa-solid fa-file-word"></i> Download Sample Word (.docx)
    </a>
</form>

<!-- Word (.docx) Upload Form -->
<form action="?page=online_exam&manage_q=<?php echo $me_id; ?>" method="POST" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:10px; padding-top:10px; border-top:1px dashed #cbd5e1;">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input type="hidden" name="exam_id" value="<?php echo $me_id; ?>">
    <input type="file" name="docx_file" accept=".docx" required>
    <button type="submit" name="import_docx_questions" class="btn-primary-save"><i class="fa-solid fa-file-word"></i> Bulk Import Word (.docx)</button>
</form>

                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead><tr><th>#</th><th>Question</th><th>Options</th><th>Ans</th><th>Pts</th></tr></thead>
                                    <tbody>
                                        <?php $qn = 1; if ($mq_res) while($q = $mq_res->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $qn++; ?></td>
                                                <td><?php echo htmlspecialchars($q['question_text']); ?></td>
                                                <td style="font-size:12.5px;">A: <?php echo htmlspecialchars($q['option_a']); ?> | B: <?php echo htmlspecialchars($q['option_b']); ?> | C: <?php echo htmlspecialchars($q['option_c']); ?> | D: <?php echo htmlspecialchars($q['option_d']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($q['correct_option']); ?></strong></td>
                                                <td><?php echo (int)$q['points']; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; endif; ?>
<?php if (isset($_GET['edit_exam'])):
    $ee_id = (int)$_GET['edit_exam'];
    $ee_info = $conn->query("SELECT * FROM online_exams WHERE id = $ee_id")->fetch_assoc();
    if ($ee_info):
?>
<div style="background:#fefce8; border:1px solid #fde047; border-radius:8px; padding:18px; margin-bottom:24px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="color:#854d0e;">Edit Exam: <?php echo htmlspecialchars($ee_info['title']); ?></h3>
        <a href="?page=online_exam" class="btn-reset" style="padding:6px 12px;">Cancel</a>
    </div>
    <form action="?page=online_exam" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="exam_id" value="<?php echo $ee_id; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Exam Title *</label>
                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($ee_info['title']); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Subject *</label>
                <input type="text" name="subject_name" list="subjList" class="form-control" value="<?php echo htmlspecialchars($ee_info['subject_name']); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Class *</label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php if ($cls_res) { $cls_res->data_seek(0); while($c = $cls_res->fetch_assoc()): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)$c['id'] === (int)$ee_info['class_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['class_name']); ?>
                        </option>
                    <?php endwhile; $cls_res->data_seek(0); } ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Section (Optional)</label>
                <select name="section_name" class="form-select">
                    <option value="">All Sections</option>
                    <?php if ($sec_res) { $sec_res->data_seek(0); while($sc = $sec_res->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>" <?php echo ($sc['maqaa_kutaa'] === ($ee_info['section_name'] ?? '')) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sc['maqaa_kutaa']); ?>
                        </option>
                    <?php endwhile; $sec_res->data_seek(0); } ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Duration (Minutes) *</label>
                <input type="number" name="duration_mins" class="form-control" value="<?php echo (int)$ee_info['duration_mins']; ?>" min="1" required>
            </div>
        </div>
        <button type="submit" name="update_online_exam" class="btn-primary-save" style="margin-top:12px;"><i class="fa-solid fa-save"></i> Save Changes</button>
    </form>
</div>
<?php endif; endif; ?>

              <?php if (isset($_GET['view_results'])):
    $v_eid  = (int)$_GET['view_results'];
    $v_ex_q = $conn->query("SELECT title, subject_name FROM online_exams WHERE id = $v_eid LIMIT 1");
    $v_ex   = $v_ex_q ? $v_ex_q->fetch_assoc() : null;

    $v_res = $conn->query("SELECT r.*,
            COALESCE(s.student_id, s2.student_id, u.username, r.student_id) AS stu_code,
            COALESCE(
                NULLIF(TRIM(CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))), ''),
                NULLIF(TRIM(CONCAT(COALESCE(s2.first_name, ''), ' ', COALESCE(s2.last_name, ''))), ''),
                NULLIF(TRIM(u.full_name), ''),
                u.username,
                'Student'
            ) AS full_student_name
        FROM online_exam_results r
        LEFT JOIN students s ON r.student_id = s.id
        LEFT JOIN users u ON r.student_id = u.id
        LEFT JOIN students s2 ON (u.linked_id = s2.id OR (u.username != '' AND u.username = s2.student_id))
        WHERE r.exam_id = $v_eid
        ORDER BY r.id DESC");
?>
    <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:16px; margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h4 style="color:#0369a1;">Results: <?php echo htmlspecialchars(($v_ex['title'] ?? '') . ' - ' . ($v_ex['subject_name'] ?? '')); ?></h4>
            <a href="?page=online_exam" class="btn-reset" style="padding:5px 12px; text-decoration:none;">Close</a>
        </div>
        <table class="data-table">
            <thead><tr><th>Student ID</th><th>Maqaa Barataa</th><th>Qabxii (Score)</th></tr></thead>
            <tbody>
                <?php if ($v_res && $v_res->num_rows > 0): while($vr = $v_res->fetch_assoc()): ?>
    <tr>
        <td><?php echo htmlspecialchars($vr['stu_code'] ?? $vr['student_id']); ?></td>
        <td><strong><?php echo htmlspecialchars($vr['full_student_name'] ?: 'Student'); ?></strong></td>
        <td><strong><?php echo (int)$vr['score'] . ' / ' . (int)$vr['total_points']; ?></strong></td>
    </tr>
<?php endwhile; else: ?>
    <tr><td colspan="3" style="text-align:center;">Ammallee barataan qormaata kana xumure hin jiru.</td></tr>
<?php endif; ?>

            </tbody>
        </table>
    </div>
<?php endif; ?>
   
                    <h3 style="color:#0f2942; margin-bottom:10px;">2. Online Exams List</h3>
<div class="table-responsive">
    <table class="data-table">
        <thead><tr><th>Title</th><th>Subject</th><th>Class</th><th>Duration</th><th>Questions</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php if ($oe_res && $oe_res->num_rows > 0): while($oe = $oe_res->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($oe['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($oe['subject_name']); ?></td>
                    <td><?php echo htmlspecialchars(($oe['class_name'] ?? '') . ($oe['section_name'] ? ' - ' . $oe['section_name'] : '')); ?></td>
                    <td><?php echo (int)$oe['duration_mins']; ?> min</td>
                    <td><?php echo (int)$oe['q_count']; ?> Qs</td>
                    <td><span style="padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600; background:<?php echo $oe['status']==='Published'?'#dcfce7':'#fef3c7'; ?>; color:<?php echo $oe['status']==='Published'?'#166534':'#92400e'; ?>;"><?php echo htmlspecialchars($oe['status']); ?></span></td>
                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                       <a href="?page=online_exam&manage_q=<?php echo (int)$oe['id']; ?>" class="btn-primary-save" style="padding:4px 9px; font-size:12px; text-decoration:none;">Questions</a>
                        <a href="?page=online_exam&edit_exam=<?php echo (int)$oe['id']; ?>" class="btn-reset" style="padding:4px 9px; font-size:12px; text-decoration:none;">Edit</a>
                        <a href="?page=online_exam&view_results=<?php echo (int)$oe['id']; ?>" class="btn-reset" style="padding:4px 9px; font-size:12px; text-decoration:none; background:#e0f2fe; color:#0369a1; border-color:#7dd3fc;">Results</a>

                        <?php if (strtolower($current_role) === 'admin'): ?>
                            <form action="?page=online_exam" method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="exam_id" value="<?php echo (int)$oe['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $oe['status']==='Published'?'Draft':'Published'; ?>">
                                <button type="submit" name="toggle_online_exam_status" class="btn-reset" style="padding:4px 9px; font-size:12px; cursor:pointer;"><?php echo $oe['status']==='Published'?'Unpublish':'Publish'; ?></button>
                            </form>

                            <form action="?page=online_exam" method="POST" style="display:inline;" onsubmit="return confirm('Delete exam?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="delete_online_exam_id" value="<?php echo (int)$oe['id']; ?>">
                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:4px 9px; font-size:12px;">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
        </tbody>
    </table>
</div>


                                        <?php else:
                                $stu_id = (int)($_SESSION['linked_id'] ?? 0);
        if ($stu_id <= 0) {
            $uname_esc = $conn->real_escape_string($_SESSION['username'] ?? '');
            $u_row = $conn->query("SELECT id FROM students WHERE student_id = '$uname_esc' LIMIT 1")->fetch_assoc();
            $stu_id = (int)($u_row['id'] ?? 0);
        }

                        if (isset($_GET['take_exam'])):
                            $tid = (int)$_GET['take_exam'];
                            $chk = $conn->query("SELECT id FROM online_exam_results WHERE exam_id = $tid AND student_id = $stu_id");
                            $ex_info = $conn->query("SELECT * FROM online_exams WHERE id = $tid AND status = 'Published'")->fetch_assoc();
                            if ($ex_info && (!$chk || $chk->num_rows === 0)):
                                $qs = $conn->query("SELECT * FROM online_questions WHERE exam_id = $tid ORDER BY id ASC");
                    ?>
                                                                                    <div style="background:#f1f5f9; border:1px solid #cbd5e1; padding:12px 16px; border-radius:8px; margin-bottom:18px;">
                                <strong><?php echo htmlspecialchars($ex_info['title']); ?> (<?php echo htmlspecialchars($ex_info['subject_name']); ?>)</strong>
                            </div>
                            <div style="position:fixed; top:72px; right:24px; z-index:9999; background:#fef2f2; border:2px solid #dc2626; color:#dc2626; padding:10px 16px; border-radius:8px; font-weight:700; font-size:16px; box-shadow:0 4px 12px rgba(0,0,0,0.18);">
                                <i class="fa-regular fa-clock"></i> Time Left: <span id="examTimer"><?php echo (int)$ex_info['duration_mins']; ?>:00</span>
                            </div>

                            <form id="studentExamForm" action="?page=online_exam" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="exam_id" value="<?php echo $tid; ?>">
                                <?php $num = 1; if ($qs) while($q = $qs->fetch_assoc()): ?>
                                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:14px;">
                                        <p style="font-weight:700; margin-bottom:10px;"><?php echo $num++; ?>. <?php echo htmlspecialchars($q['question_text']); ?> (<?php echo (int)$q['points']; ?> pts)</p>
                                        <label style="display:block; margin-bottom:6px;"><input type="radio" name="ans[<?php echo (int)$q['id']; ?>]" value="A"> A) <?php echo htmlspecialchars($q['option_a']); ?></label>
                                        <label style="display:block; margin-bottom:6px;"><input type="radio" name="ans[<?php echo (int)$q['id']; ?>]" value="B"> B) <?php echo htmlspecialchars($q['option_b']); ?></label>
                                        <label style="display:block; margin-bottom:6px;"><input type="radio" name="ans[<?php echo (int)$q['id']; ?>]" value="C"> C) <?php echo htmlspecialchars($q['option_c']); ?></label>
                                        <label style="display:block;"><input type="radio" name="ans[<?php echo (int)$q['id']; ?>]" value="D"> D) <?php echo htmlspecialchars($q['option_d']); ?></label>
                                    </div>
                                <?php endwhile; ?>
                                <button type="submit" name="submit_online_exam" class="btn-primary-save"><i class="fa-solid fa-paper-plane"></i> Submit Exam</button>
                            </form>
                            <script>
                                let secs = <?php echo (int)$ex_info['duration_mins'] * 60; ?>;
                                const tEl = document.getElementById('examTimer');
                                const iv = setInterval(() => {
                                    secs--;
                                    let m = Math.floor(secs / 60), s = secs % 60;
                                    tEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
                                    if (secs <= 0) { clearInterval(iv); document.getElementById('studentExamForm').submit(); }
                                }, 1000);
                            </script>
                                               <?php else: ?>
                            <div class="alert alert-danger">Exam not available or already submitted.</div>
                        <?php endif; else:
                            $sel_stream  = trim($_GET['stream'] ?? '');
                            $sel_subject = trim($_GET['subject'] ?? '');

                            $st_streams  = $conn->query("SELECT DISTINCT section_name FROM online_exams WHERE status = 'Published' AND section_name IS NOT NULL AND section_name != '' ORDER BY section_name ASC");
                            $st_subjects = $conn->query("SELECT DISTINCT subject_name FROM online_exams WHERE status = 'Published' AND subject_name IS NOT NULL AND subject_name != '' ORDER BY subject_name ASC");

                            $where_sql = "WHERE oe.status = 'Published'";
                            if ($sel_stream !== '') {
                                $esc_stream = $conn->real_escape_string($sel_stream);
                                $where_sql .= " AND (oe.section_name = '$esc_stream' OR oe.section_name = '' OR oe.section_name IS NULL)";
                            }
                            if ($sel_subject !== '') {
                                $esc_sub = $conn->real_escape_string($sel_subject);
                                $where_sql .= " AND oe.subject_name = '$esc_sub'";
                            }

                            $pub_res = $conn->query("SELECT oe.*, c.class_name, r.score, r.total_points FROM online_exams oe LEFT JOIN classes c ON oe.class_id = c.id LEFT JOIN online_exam_results r ON r.exam_id = oe.id AND r.student_id = $stu_id $where_sql ORDER BY oe.id DESC");
                        ?>
                            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:16px; margin-bottom:20px;">
                                <h4 style="color:#0f2942; margin-bottom:12px;"><i class="fa-solid fa-filter"></i> Qormaata Jalqabuu Dura Stream fi Subject Filadhu</h4>
                                <form method="GET" action="index.php" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
                                    <input type="hidden" name="page" value="online_exam">

                                    <div class="form-group" style="min-width:210px; margin-bottom:0;">
                                        <label class="form-label">1. Stream / Section Filadhu *</label>
                                        <select name="stream" class="form-select" required>
                                            <option value="">-- Stream Filadhu --</option>
                                            <?php if ($st_streams && $st_streams->num_rows > 0): while($str = $st_streams->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($str['section_name']); ?>" <?php if($sel_stream === $str['section_name']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($str['section_name']); ?>
                                                </option>
                                            <?php endwhile; else: ?>
                                                <option value="Natural Science" <?php if($sel_stream === 'Natural Science') echo 'selected'; ?>>Natural Science</option>
                                                <option value="Social Science" <?php if($sel_stream === 'Social Science') echo 'selected'; ?>>Social Science</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="form-group" style="min-width:210px; margin-bottom:0;">
                                        <label class="form-label">2. Subject Filadhu *</label>
                                        <select name="subject" class="form-select" required>
                                            <option value="">-- Subject Filadhu --</option>
                                            <?php if ($st_subjects): while($sbj = $st_subjects->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($sbj['subject_name']); ?>" <?php if($sel_subject === $sbj['subject_name']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($sbj['subject_name']); ?>
                                                </option>
                                            <?php endwhile; endif; ?>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn-primary-save"><i class="fa-solid fa-magnifying-glass"></i> Qormaata Argisiisi</button>
                                    <?php if ($sel_stream !== '' || $sel_subject !== ''): ?>
                                        <a href="?page=online_exam" class="btn-reset" style="text-decoration:none;">Reset</a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <?php if ($sel_stream === '' || $sel_subject === ''): ?>
                                <div class="alert" style="background:#eff6ff; color:#1e40af; border:1px solid #93c5fd;">
                                    <i class="fa-solid fa-circle-info"></i> Qormaata keessan argachuu fi jalqabuuf dura <strong>Stream</strong> fi <strong>Subject</strong> filadhaa.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Exam Title</th>
                                                <th>Subject</th>
                                                <th>Class / Stream</th>
                                                <th>Duration</th>
                                                <th>Action / Score</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($pub_res && $pub_res->num_rows > 0): while($pe = $pub_res->fetch_assoc()): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($pe['title']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($pe['subject_name']); ?></td>
                                                    <td><?php echo htmlspecialchars(($pe['class_name'] ?? '') . (!empty($pe['section_name']) ? ' - ' . $pe['section_name'] : '')); ?></td>
                                                    <td><?php echo (int)$pe['duration_mins']; ?> min</td>
                                                    <td>
                                                        <?php if ($pe['score'] !== null): ?>
                                                            <span style="color:#166534; font-weight:700;">Submitted: <?php echo (int)$pe['score'] . ' / ' . (int)$pe['total_points']; ?></span>
                                                        <?php else: ?>
                                                            <a href="?page=online_exam&take_exam=<?php echo (int)$pe['id']; ?>" class="btn-primary-save" style="padding:5px 12px; font-size:12.5px; text-decoration:none;">Start Exam</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; else: ?>
                                                <tr><td colspan="5" style="text-align:center;">No published exams available for this Stream and Subject right now.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                        <!-- ==================== MARK MANAGE ==================== -->
            <?php elseif ($page == 'mark_manage'):
                // Qabxii Online Exam hunda offumaan gara marks tti galchuu (Auto-Sync)
                $sync_q = $conn->query("SELECT oer.student_id AS raw_sid, oer.score, oe.title, oe.subject_name, oe.class_id, u.username 
                    FROM online_exam_results oer 
                    JOIN online_exams oe ON oer.exam_id = oe.id 
                    LEFT JOIN users u ON oer.student_id = u.id");
                if ($sync_q && $sync_q->num_rows > 0) {
                    while ($sr = $sync_q->fetch_assoc()) {
                        $score_s = (float)$sr['score'];
                        $sub_s   = $conn->real_escape_string($sr['subject_name']);
                        $tit_s   = $conn->real_escape_string($sr['title']);
                        $cid_s   = (int)$sr['class_id'];
                        $raw_id  = (int)$sr['raw_sid'];
                        $uname_s = $conn->real_escape_string($sr['username'] ?? '');

                        $st_find = $conn->query("SELECT id FROM students WHERE id = $raw_id OR (student_id != '' AND student_id = '$uname_s') LIMIT 1");
                        if (!$st_find || $st_find->num_rows === 0) continue;
                        $real_st_id = (int)$st_find->fetch_assoc()['id'];

                        $sb_find = $conn->query("SELECT id FROM subjects WHERE (LOWER(TRIM(subject_name)) LIKE LOWER(CONCAT('%', TRIM('$sub_s'), '%')) OR LOWER(TRIM('$sub_s')) LIKE LOWER(CONCAT('%', TRIM(subject_name), '%'))) AND class_id = $cid_s LIMIT 1");
                        if (!$sb_find || $sb_find->num_rows === 0) {
                            $sb_find = $conn->query("SELECT id FROM subjects WHERE LOWER(TRIM(subject_name)) LIKE LOWER(CONCAT('%', TRIM('$sub_s'), '%')) OR LOWER(TRIM('$sub_s')) LIKE LOWER(CONCAT('%', TRIM(subject_name), '%')) LIMIT 1");
                        }

                        $ex_find = $conn->query("SELECT id FROM exams WHERE LOWER(TRIM(exam_name)) LIKE LOWER(CONCAT('%', TRIM('$tit_s'), '%')) OR LOWER(TRIM('$tit_s')) LIKE LOWER(CONCAT('%', TRIM(exam_name), '%')) LIMIT 1");
                        if (!$ex_find || $ex_find->num_rows === 0) {
                            $ex_find = $conn->query("SELECT id FROM exams ORDER BY id ASC LIMIT 1");
                        }

                        if ($sb_find && $sb_find->num_rows > 0 && $ex_find && $ex_find->num_rows > 0) {
                            $r_sub = (int)$sb_find->fetch_assoc()['id'];
                            $r_ex  = (int)$ex_find->fetch_assoc()['id'];
                            if ($real_st_id > 0 && $r_ex > 0 && $r_sub > 0) {
                                $chk_existing = $conn->query("SELECT id FROM marks WHERE (barataa_id = $real_st_id OR student_id = $real_st_id) AND (qormaataa_id = $r_ex OR exam_id = $r_ex) AND subject_id = $r_sub LIMIT 1");
                                if ($chk_existing && $chk_existing->num_rows === 0) {
                                    $conn->query("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii, student_id, exam_id, mark_obtained) VALUES ($r_ex, $real_st_id, $r_sub, $score_s, $real_st_id, $r_ex, $score_s)");
                                }
                            }
                        }
                    }
                }

                $ex_res  = $conn->query("SELECT * FROM exams ORDER BY id DESC");
                $sub_res = $conn->query("SELECT sb.*, c.class_name FROM subjects sb LEFT JOIN classes c ON sb.class_id = c.id ORDER BY sb.id ASC");
                $sel_ex  = (int)($_GET['exam_id'] ?? 0);
                $sel_sub = (int)($_GET['subject_id'] ?? 0);
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-marker"></i> Qabxii Galchuu (Manage Marks)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form method="GET" style="margin-bottom:20px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                        <input type="hidden" name="page" value="mark_manage">
                        <div>
                            <label class="form-label">Qormaata (Exam)</label>
                            <select name="exam_id" class="form-select" required>
                                <option value="">-- Select Exam --</option>
                                <?php if ($ex_res) while($ex = $ex_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$ex['id']; ?>" <?php if($sel_ex===(int)$ex['id']) echo 'selected'; ?>><?php echo htmlspecialchars($ex['exam_name'] . ' (' . $ex['term'] . ')'); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Gosa Barnootaa (Subject)</label>
                            <select name="subject_id" class="form-select" required>
                                <option value="">-- Select Subject --</option>
                                <?php if ($sub_res) while($sb = $sub_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$sb['id']; ?>" <?php if($sel_sub===(int)$sb['id']) echo 'selected'; ?>><?php echo htmlspecialchars(($sb['class_name'] ?? '') . ' - ' . $sb['subject_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary-save">Load Students</button>
                    </form>

                    <?php if ($sel_ex > 0 && $sel_sub > 0):
                        $sub_row  = $conn->query("SELECT class_id, subject_name FROM subjects WHERE id = $sel_sub LIMIT 1");
                        $sub_info = $sub_row ? $sub_row->fetch_assoc() : null;
                        $cid      = (int)($sub_info['class_id'] ?? 0);

                        // Maqaa gosa barnootaa qulqulleessuu (fkn: "Grade 12 - English" -> "English")
                        $raw_sub      = $sub_info['subject_name'] ?? '';
                        $clean_sub    = trim(preg_replace('/^.*-\s*/', '', $raw_sub));
                        $sub_name_esc = $conn->real_escape_string($clean_sub);

                        if ($cid > 0 && $sub_name_esc !== ''):
                            $stu_q = $conn->query("SELECT s.id, s.student_id, s.first_name, s.last_name, 
                                COALESCE(
                                    NULLIF(m.mark_obtained, 0),
                                    m.qabxii,
                                    m.mark_obtained,
                                    (SELECT oer.score FROM online_exam_results oer 
                                     JOIN online_exams oe ON oer.exam_id = oe.id 
                                     WHERE oer.student_id = s.id 
                                       AND (LOWER(TRIM(oe.subject_name)) LIKE CONCAT('%', LOWER('$sub_name_esc'), '%')
                                            OR LOWER('$sub_name_esc') LIKE CONCAT('%', LOWER(TRIM(oe.subject_name)), '%'))
                                     ORDER BY oer.id DESC LIMIT 1)
                                ) AS mark_obtained
                                FROM students s 
                                LEFT JOIN marks m ON (m.barataa_id = s.id OR m.student_id = s.id) 
                                                 AND (m.qormaataa_id = $sel_ex OR m.exam_id = $sel_ex) 
                                                 AND m.subject_id = $sel_sub 
                                WHERE s.class_id = $cid 
                                ORDER BY s.first_name ASC");
                    ?>
                        <form action="?page=mark_manage&exam_id=<?php echo $sel_ex; ?>&subject_id=<?php echo $sel_sub; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="exam_id" value="<?php echo $sel_ex; ?>">
                            <input type="hidden" name="subject_id" value="<?php echo $sel_sub; ?>">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead><tr><th>Student ID</th><th>Maqaa Barataa</th><th>Qabxii (Mark / 100)</th></tr></thead>
                                    <tbody>
                                        <?php if ($stu_q && $stu_q->num_rows > 0): while($st = $stu_q->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($st['student_id']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></strong></td>
                                                <td><input type="number" step="0.01" min="0" max="100" name="marks[<?php echo (int)$st['id']; ?>]" class="form-control" style="width:120px;" value="<?php echo htmlspecialchars($st['mark_obtained'] ?? ''); ?>"></td>
                                            </tr>
                                        <?php endwhile; else: ?>
                                            <tr><td colspan="3">No students found in this class.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="form-actions">
                                <button type="submit" name="save_marks" class="btn-primary-save">
                                    <i class="fa-solid fa-floppy-disk"></i> Save Marks
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>


            <!-- ==================== RESULT ==================== -->
           <?php elseif ($page == 'result'):
                $where_res = "";
                if (strtolower($current_role) === 'student') {
                    $my_linked_id = (int)($_SESSION['linked_id'] ?? 0);
                    $my_username  = $conn->real_escape_string($_SESSION['username'] ?? '');
                    $where_res    = " WHERE (s.id = $my_linked_id OR s.student_id = '$my_username')";
                }

                $res_q = $conn->query("SELECT m.*, s.student_id AS stu_code, s.first_name, s.last_name, e.exam_name, sb.subject_name 
                    FROM marks m 
                    JOIN students s ON m.student_id = s.id 
                    JOIN exams e ON m.exam_id = e.id 
                    JOIN subjects sb ON m.subject_id = sb.id 
                    $where_res 
                    ORDER BY m.id DESC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-square-poll-vertical"></i> Bu'aa Qormaataa (Exam Results)</div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Student ID</th><th>Maqaa Barataa</th><th>Qormaata</th><th>Gosa Barnootaa</th><th>Qabxii</th></tr></thead>
                            <tbody>
                                <?php if ($res_q && $res_q->num_rows > 0): while($r = $res_q->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($r['stu_code']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['exam_name']); ?></td>
                                        <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['mark_obtained']); ?></strong></td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" style="text-align:center;">Qabxiin galmaa'e ammaaf hin jiru.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>


            <!-- ==================== PROMOTION ==================== -->
            <?php elseif ($page == 'promotion'):
                $cls_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                $from_c  = (int)($_GET['from_class'] ?? 0);
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-angles-up"></i> Ce'umsa Barattootaa (Student Promotion)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form method="GET" style="margin-bottom:18px; display:flex; gap:12px; align-items:flex-end;">
                        <input type="hidden" name="page" value="promotion">
                        <div>
                            <label class="form-label">Daree Ammaa (From Class)</label>
                            <select name="from_class" class="form-select" required>
                                <option value="">-- Select Class --</option>
                                <?php if ($cls_res) while($c = $cls_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$c['id']; ?>" <?php if($from_c===(int)$c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary-save">Filter</button>
                    </form>

                    <?php if ($from_c > 0):
                        $to_cls = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                        $stu_p  = $conn->query("SELECT * FROM students WHERE class_id = $from_c ORDER BY first_name ASC");
                    ?>
                        <form action="?page=promotion&from_class=<?php echo $from_c; ?>" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="form-group" style="max-width:320px; margin-bottom:14px;">
                                <label class="form-label">Gara Daree Haaraatti (Promote To Class) *</label>
                                <select name="to_class_id" class="form-select" required>
                                    <option value="">-- Select Target Class --</option>
                                    <?php if ($to_cls) while($tc = $to_cls->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$tc['id']; ?>"><?php echo htmlspecialchars($tc['class_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead><tr><th>Select</th><th>Student ID</th><th>Maqaa Barataa</th></tr></thead>
                                    <tbody>
                                        <?php if ($stu_p && $stu_p->num_rows > 0): while($sp = $stu_p->fetch_assoc()): ?>
                                            <tr>
                                                <td><input type="checkbox" name="promote_ids[]" value="<?php echo (int)$sp['id']; ?>" checked></td>
                                                <td><?php echo htmlspecialchars($sp['student_id']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($sp['first_name'] . ' ' . $sp['last_name']); ?></strong></td>
                                            </tr>
                                        <?php endwhile; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="form-actions"><button type="submit" name="promote_students" class="btn-primary-save"><i class="fa-solid fa-angles-up"></i> Promote Selected</button></div>
                        </form>
                    <?php endif; ?>
                </div>
            <!-- ==================== VOICE / SMS ALERT ==================== -->
            <?php elseif ($page == 'voice_sms'):
                $logs = $conn->query("SELECT * FROM voice_sms_logs ORDER BY id DESC LIMIT 30");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-bullhorn"></i> Voice / SMS Alert</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=voice_sms" method="POST" style="margin-bottom:20px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Fudhattoota (Recipients)</label>
                                <select name="recipient_type" class="form-select">
                                    <option value="All Parents">All Parents (Maatii Hunda)</option>
                                    <option value="All Teachers">All Teachers (Barsiisota Hunda)</option>
                                    <option value="All Students">All Students (Barattoota Hunda)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Karaa Ergaa (Channel)</label>
                                <select name="channel" class="form-select">
                                    <option value="SMS">SMS Text</option>
                                    <option value="Voice Call">Voice Call</option>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label class="form-label">Ergaa (Message) *</label>
                                <textarea name="message_text" class="form-control" rows="3" required></textarea>
                            </div>
                        </div>
                        <button type="submit" name="send_alert" class="btn-primary-save"><i class="fa-solid fa-paper-plane"></i> Send Alert</button>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Recipients</th><th>Channel</th><th>Message</th><th>Status</th><th>Time</th></tr></thead>
                            <tbody>
                                <?php if ($logs && $logs->num_rows > 0): while($lg = $logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$lg['id']; ?></td>
                                        <td><?php echo htmlspecialchars($lg['recipient_type']); ?></td>
                                        <td><?php echo htmlspecialchars($lg['channel']); ?></td>
                                        <td><?php echo htmlspecialchars($lg['message_text']); ?></td>
                                        <td><?php echo htmlspecialchars($lg['status']); ?></td>
                                        <td><?php echo htmlspecialchars($lg['created_at'] ?? ''); ?></td>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== USERS ==================== -->
            <?php elseif ($page == 'users'):
                $u_res = $conn->query("SELECT id, username, full_name, role, linked_id FROM users ORDER BY id ASC");
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-users-gear"></i> Fayyadamtoota (User Accounts)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <form action="?page=users" method="POST" style="margin-bottom:20px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Username *</label><input type="text" name="new_username" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="new_fullname" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Role *</label>
                                <select name="new_role" class="form-select">
                                    <option value="teacher">Teacher</option>
                                    <option value="student">Student</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Password *</label><input type="password" name="new_password" class="form-control" minlength="4" required></div>
                            <div class="form-group"><label class="form-label">Linked Student/Teacher DB ID</label><input type="number" name="linked_id" class="form-control" placeholder="Optional"></div>
                        </div>
                        <button type="submit" name="create_user" class="btn-primary-save"><i class="fa-solid fa-user-plus"></i> Create User</button>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Linked ID</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php if ($u_res && $u_res->num_rows > 0): while($u = $u_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$u['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($u['role']); ?></td>
                                        <td><?php echo htmlspecialchars($u['linked_id'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                            <form action="?page=users" method="POST" style="display:inline;" onsubmit="return confirm('Delete user?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_user_id" value="<?php echo (int)$u['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== SETTINGS ==================== -->
            <?php elseif ($page == 'settings'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-gear"></i> Sajoo (System Settings)</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php if(!empty($msg)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <form action="?page=settings" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">School Name *</label><input type="text" name="school_name" class="form-control" value="<?php echo htmlspecialchars($school_name); ?>" required></div>
                            <div class="form-group"><label class="form-label">Academic Year *</label><input type="text" name="academic_year" class="form-control" value="<?php echo htmlspecialchars($academic_year); ?>" required></div>
                            <div class="form-group"><label class="form-label">System Header Logo (PNG/JPG)</label><input type="file" name="school_logo" class="form-control" accept="image/*"></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="save_settings" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button></div>
                    </form>
                </div>

            <?php else: ?>
                <div class="card-body"><p>Page not found.</p></div>
            <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>



