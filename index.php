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
    'admin'   => ['dashboard', 'class', 'section', 'subject', 'student_form', 'student_list', 'teacher_form', 'teacher_list', 'attendance', 'exams', 'online_exam', 'mark_manage', 'result', 'promotion', 'voice_sms', 'users', 'settings'],
    'teacher' => ['dashboard', 'student_list', 'attendance', 'exams', 'online_exam', 'mark_manage', 'result'],
    'student' => ['dashboard', 'online_exam', 'result']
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

// Auto-add logo_data column to settings if missing (stores Data URI so it persists on Render)
$col_chk = $conn->query("SHOW COLUMNS FROM settings LIKE 'logo_data'");
if ($col_chk && $col_chk->num_rows === 0) {
    @$conn->query("ALTER TABLE settings ADD COLUMN logo_data LONGTEXT NULL");
}

// Auto-add fan_number, maqaa_wabii, and bilbila_wabii to students table if missing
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

    // CLASS
    if (isset($_POST['submit_class'])) {
        require_role(['admin']);
        $maqaa = trim($_POST['maqaa_daree'] ?? '');
        if ($maqaa !== '') {
            $stmt = $conn->prepare("INSERT INTO classes (maqaa_daree) VALUES (?)");
            $stmt->bind_param("s", $maqaa);
            try { $stmt->execute(); $success_msg = "Daree (Class) galmaa'eera!"; }
            catch (mysqli_sql_exception $e) { $msg = ($e->getCode() == 1062) ? "Class already exists." : $e->getMessage(); }
            $stmt->close();
        }
    }
    if (isset($_POST['delete_class_id'])) {
        require_role(['admin']);
        $del_cid = (int)$_POST['delete_class_id'];
        $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
        $stmt->bind_param("i", $del_cid);
        try { $stmt->execute(); $success_msg = "Class deleted."; }
        catch (mysqli_sql_exception $e) { $msg = "Cannot delete class: sections or subjects are still linked to it."; }
        $stmt->close();
    }

    // SECTION
    if (isset($_POST['submit_section'])) {
        require_role(['admin']);
        $daree_id = (int)($_POST['daree_id'] ?? 0);
        $maqaa_kutaa = trim($_POST['maqaa_kutaa'] ?? '');
        $baayina = (int)($_POST['baayina_barataa'] ?? 0);
        if ($daree_id > 0 && $maqaa_kutaa !== '') {
            $stmt = $conn->prepare("INSERT INTO sections (daree_id, maqaa_kutaa, baayina_barataa) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $daree_id, $maqaa_kutaa, $baayina);
            try { $stmt->execute(); $success_msg = "Kutaa (Section) galmaa'eera!"; }
            catch (mysqli_sql_exception $e) { $msg = $e->getMessage(); }
            $stmt->close();
        }
    }
    if (isset($_POST['delete_section_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_section_id'];
        $stmt = $conn->prepare("DELETE FROM sections WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Section deleted.";
    }

    // SUBJECT
    if (isset($_POST['submit_subject'])) {
        require_role(['admin']);
        $daree_id = (int)($_POST['daree_id'] ?? 0);
        $maqaa_gosa = trim($_POST['maqaa_gosa_barnootaa'] ?? '');
        $barsiisaa_id = !empty($_POST['barsiisaa_id']) ? (int)$_POST['barsiisaa_id'] : null;
        if ($daree_id > 0 && $maqaa_gosa !== '') {
            $stmt = $conn->prepare("INSERT INTO subjects (daree_id, maqaa_gosa_barnootaa, barsiisaa_id) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $daree_id, $maqaa_gosa, $barsiisaa_id);
            try { $stmt->execute(); $success_msg = "Gosa barnootaa galmaa'eera!"; }
            catch (mysqli_sql_exception $e) { $msg = $e->getMessage(); }
            $stmt->close();
        }
    }
    if (isset($_POST['delete_subject_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_subject_id'];
        $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Subject deleted.";
    }

        // STUDENT
    if (isset($_POST['submit_student'])) {
        require_role(['admin']);
        $fan_number = trim($_POST['fan_number'] ?? '');

        if ($fan_number !== '' && !preg_match('/^\d{16}$/', $fan_number)) {
            $msg = "Lakkoofsi FAN dijiitii 16 ta'uu qaba (FAN Number must be 16 digits).";
        } else {
            $st_cols = [];
            $col_res = $conn->query("SHOW COLUMNS FROM students");
            if ($col_res) while ($c = $col_res->fetch_assoc()) $st_cols[] = $c['Field'];

            $first_name    = trim($_POST['first_name'] ?? '');
            $last_name     = trim($_POST['last_name'] ?? '');
            $combined_name = trim($first_name . ' ' . $last_name);
            if ($combined_name === '') {
                $combined_name = trim($_POST['maqaa_barataa'] ?? '');
            }

            $map = [
                'id_nambarii'   => trim($_POST['id_nambarii'] ?? ''),
                'maqaa_barataa' => $combined_name,
                'full_name'     => $combined_name,
                'saala'         => trim($_POST['saala'] ?? ''),
                'daree_id'      => (int)($_POST['daree_id'] ?? 0),
                'class_id'      => (int)($_POST['daree_id'] ?? 0),
                'kutaa_id'      => (int)($_POST['kutaa_id'] ?? 0),
                'section_id'    => (int)($_POST['kutaa_id'] ?? 0),
                'bilbila'       => trim($_POST['bilbila'] ?? ''),
                'phone'         => trim($_POST['bilbila'] ?? ''),
                'teessoo'       => trim($_POST['teessoo'] ?? ''),
                'fan_number'    => $fan_number,
                'maqaa_wabii'   => trim($_POST['maqaa_wabii'] ?? ''),
                'bilbila_wabii' => trim($_POST['bilbila_wabii'] ?? '')
            ];

            $fields = []; $placeholders = []; $types = ''; $values = [];
            foreach ($map as $col => $val) {
                if (in_array($col, $st_cols)) {
                    $fields[] = "`$col`";
                    $placeholders[] = '?';
                    $types .= is_int($val) ? 'i' : 's';
                    $values[] = $val;
                }
            }
            if (!empty($fields)) {
                $sql = "INSERT INTO students (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$values);
                try { $stmt->execute(); $success_msg = "Barataan (Student) galmaa'eera!"; }
                catch (mysqli_sql_exception $e) { $msg = ($e->getCode() == 1062) ? "Student ID or FAN Number already exists." : $e->getMessage(); }
                $stmt->close();
            }
        }
    }

    if (isset($_POST['delete_student_id'])) {
        require_role(['admin']);
        $del_id = (int)$_POST['delete_student_id'];
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Student deleted.";
    }

    // TEACHER
    if (isset($_POST['submit_teacher'])) {
        require_role(['admin']);
        $id_nambarii     = trim($_POST['id_nambarii'] ?? '');
        $maqaa_barsiisaa = trim($_POST['maqaa_barsiisaa'] ?? '');
        $saala           = trim($_POST['saala'] ?? '');
        $gosa_barnootaa  = trim($_POST['gosa_barnootaa'] ?? '');
        $bilbila         = trim($_POST['bilbila'] ?? '');
        $teessoo         = trim($_POST['teessoo'] ?? '');
        $stmt = $conn->prepare("INSERT INTO teachers (id_nambarii, maqaa_barsiisaa, saala, gosa_barnootaa, bilbila, teessoo) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $id_nambarii, $maqaa_barsiisaa, $saala, $gosa_barnootaa, $bilbila, $teessoo);
        try { $stmt->execute(); $success_msg = "Barsiisaa (Teacher) galmaa'eera!"; }
        catch (mysqli_sql_exception $e) { $msg = ($e->getCode() == 1062) ? "Teacher ID already exists." : $e->getMessage(); }
        $stmt->close();
    }
    if (isset($_POST['delete_teacher_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_teacher_id'];
        $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Teacher deleted.";
    }

    // ATTENDANCE
    if (isset($_POST['submit_attendance'])) {
        require_role(['admin', 'teacher']);
        $guyyaa        = $_POST['guyyaa'] ?? date('Y-m-d');
        $galmeessaa_id = (int)($_SESSION['user_id'] ?? 0);
        $statuses      = $_POST['status'] ?? [];
        $del_stmt = $conn->prepare("DELETE FROM attendance WHERE barataa_id = ? AND guyyaa = ?");
        $ins_stmt = $conn->prepare("INSERT INTO attendance (barataa_id, haala_hirmaannaa, guyyaa, galmeessaa_id) VALUES (?, ?, ?, ?)");
        foreach ($statuses as $barataa_id => $haala) {
            $b_id = (int)$barataa_id;
            if (!in_array($haala, ['Argame', 'Hafe', 'Eeyyamame'])) continue;
            $del_stmt->bind_param("is", $b_id, $guyyaa);
            $del_stmt->execute();
            $ins_stmt->bind_param("issi", $b_id, $haala, $guyyaa, $galmeessaa_id);
            $ins_stmt->execute();
        }
        $del_stmt->close();
        $ins_stmt->close();
        $success_msg = "Hirmaannaan guyyaa " . htmlspecialchars($guyyaa) . " galmaa'eera!";
    }

    // EXAMS
    if (isset($_POST['submit_exam'])) {
        require_role(['admin', 'teacher']);
        $maqaa_qormaataa = trim($_POST['maqaa_qormaataa'] ?? '');
        $semisteera     = trim($_POST['semisteera'] ?? '');
        $bara_barnootaa = trim($_POST['bara_barnootaa'] ?? '');
        $guyyaa_jalqaba = $_POST['guyyaa_jalqaba'] ?? '';
        $guyyaa_xumura  = $_POST['guyyaa_xumura'] ?? '';
        $yeroo_daqiiqaa = max(1, (int)($_POST['yeroo_daqiiqaa'] ?? 30));
        $stmt = $conn->prepare("INSERT INTO exams (maqaa_qormaataa, semisteera, bara_barnootaa, guyyaa_jalqaba, guyyaa_xumura, yeroo_daqiiqaa) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $maqaa_qormaataa, $semisteera, $bara_barnootaa, $guyyaa_jalqaba, $guyyaa_xumura, $yeroo_daqiiqaa);
        $stmt->execute() ? $success_msg = "Qormaanni (Exam) galmaa'eera!" : $msg = $stmt->error;
        $stmt->close();
    }
    if (isset($_POST['delete_exam_id'])) {
        require_role(['admin']);
        $id = (int)$_POST['delete_exam_id'];
        $stmt = $conn->prepare("DELETE FROM exams WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Exam deleted.";
    }

    // ONLINE EXAM: ADD SINGLE QUESTION
    if (isset($_POST['submit_online_question'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $gaaffii     = trim($_POST['gaaffii'] ?? '');
        $fa = trim($_POST['filannoo_a'] ?? ''); $fb = trim($_POST['filannoo_b'] ?? '');
        $fc = trim($_POST['filannoo_c'] ?? ''); $fd = trim($_POST['filannoo_d'] ?? '');
        $ans = $_POST['deebii_sirrii'] ?? 'A';
        $pts = (float)($_POST['qabxii_gaaffii'] ?? 1.0);
        $stmt = $conn->prepare("INSERT INTO online_questions (qormaataa_id, subject_id, gaaffii, filannoo_a, filannoo_b, filannoo_c, filannoo_d, deebii_sirrii, qabxii_gaaffii) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssssd", $qormaataa_id, $subject_id, $gaaffii, $fa, $fb, $fc, $fd, $ans, $pts);
        $stmt->execute() ? $success_msg = "Gaaffiin dabalamera!" : $msg = $stmt->error;
        $stmt->close();
    }

    // ONLINE EXAM: CSV BULK UPLOAD
    if (isset($_POST['upload_exam_csv']) && isset($_FILES['exam_csv'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        if ($_FILES['exam_csv']['error'] === UPLOAD_ERR_OK && $qormaataa_id > 0 && $subject_id > 0) {
            $handle = fopen($_FILES['exam_csv']['tmp_name'], "r");
            $stmt = $conn->prepare("INSERT INTO online_questions (qormaataa_id, subject_id, gaaffii, filannoo_a, filannoo_b, filannoo_c, filannoo_d, deebii_sirrii, qabxii_gaaffii) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $count = 0; $row_num = 0;
            while (($data = fgetcsv($handle, 2000, ",")) !== FALSE) {
                $row_num++;
                if ($row_num === 1 && strtolower(trim($data[0])) === 'question') continue;
                if (count($data) < 6) continue;
                $ans = strtoupper(trim($data[5]));
                if (!in_array($ans, ['A', 'B', 'C', 'D'])) continue;
                $pts = (isset($data[6]) && is_numeric(trim($data[6]))) ? (float)trim($data[6]) : 1.0;
                $q_txt = trim($data[0]); $oa = trim($data[1]); $ob = trim($data[2]); $oc = trim($data[3]); $od = trim($data[4]);
                $stmt->bind_param("iissssssd", $qormaataa_id, $subject_id, $q_txt, $oa, $ob, $oc, $od, $ans, $pts);
                if ($stmt->execute()) $count++;
            }
            fclose($handle);
            $stmt->close();
            $success_msg = "$count gaaffiiwwan CSV irraa fe'amaniiru!";
        } else {
            $msg = "Please select a valid CSV file.";
        }
    }

    // ONLINE EXAM: PDF / WORD UPLOAD
    if (isset($_POST['upload_exam_doc']) && isset($_FILES['exam_doc'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $file_title  = trim($_POST['file_title'] ?? 'Exam Paper');
        $uploader_id = (int)($_SESSION['user_id'] ?? 0);
        if ($_FILES['exam_doc']['error'] === UPLOAD_ERR_OK && $qormaataa_id > 0 && $subject_id > 0) {
            $ext = strtolower(pathinfo($_FILES['exam_doc']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'doc', 'docx'])) {
                $dir = __DIR__ . '/uploads/exams/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $safe = 'exam_' . $qormaataa_id . '_' . $subject_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['exam_doc']['tmp_name'], $dir . $safe)) {
                    $db_path = 'uploads/exams/' . $safe;
                    $stmt = $conn->prepare("INSERT INTO exam_files (qormaataa_id, subject_id, uploader_id, file_title, file_path) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiiss", $qormaataa_id, $subject_id, $uploader_id, $file_title, $db_path);
                    $stmt->execute() ? $success_msg = "Waraqaan qormaataa ol-fe'ameera!" : $msg = $stmt->error;
                    $stmt->close();
                }
            } else {
                $msg = "Only PDF, DOC, or DOCX files are allowed.";
            }
        }
    }
    if (isset($_POST['delete_exam_file_id'])) {
        require_role(['admin', 'teacher']);
        $fid = (int)$_POST['delete_exam_file_id'];
        $f_res = $conn->query("SELECT file_path FROM exam_files WHERE id = $fid");
        if ($f_res && $f_row = $f_res->fetch_assoc()) {
            if (file_exists(__DIR__ . '/' . $f_row['file_path'])) @unlink(__DIR__ . '/' . $f_row['file_path']);
        }
        $conn->query("DELETE FROM exam_files WHERE id = $fid");
        $success_msg = "Exam file deleted.";
    }

    // STUDENT ANSWER SHEET UPLOAD
    if (isset($_POST['submit_answer_sheet']) && isset($_FILES['answer_file'])) {
        require_role(['student', 'admin']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $barataa_id  = (int)($_SESSION['linked_id'] ?? 0);
        if ($barataa_id <= 0) {
            $msg = "Error: Your account is not linked to a Student ID (linked_id).";
        } elseif ($_FILES['answer_file']['error'] === UPLOAD_ERR_OK && $qormaataa_id > 0 && $subject_id > 0) {
            $ext = strtolower(pathinfo($_FILES['answer_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'])) {
                $dir = __DIR__ . '/uploads/submissions/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $safe = 'ans_' . $qormaataa_id . '_' . $subject_id . '_st' . $barataa_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['answer_file']['tmp_name'], $dir . $safe)) {
                    $db_path = 'uploads/submissions/' . $safe;
                    $conn->query("DELETE FROM exam_submissions WHERE qormaataa_id = $qormaataa_id AND subject_id = $subject_id AND barataa_id = $barataa_id");
                    $stmt = $conn->prepare("INSERT INTO exam_submissions (qormaataa_id, subject_id, barataa_id, file_path) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("iiis", $qormaataa_id, $subject_id, $barataa_id, $db_path);
                    $stmt->execute() ? $success_msg = "Deebiin kee ergameera!" : $msg = $stmt->error;
                    $stmt->close();
                }
            } else {
                $msg = "Only PDF, DOC, DOCX, JPG, or PNG files are allowed.";
            }
        }
    }

    // INLINE GRADING
    if (isset($_POST['submit_inline_grade'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $barataa_id  = (int)($_POST['barataa_id'] ?? 0);
        $score       = (float)($_POST['qabxii'] ?? 0);
        if ($qormaataa_id > 0 && $subject_id > 0 && $barataa_id > 0) {
            $conn->query("DELETE FROM marks WHERE qormaataa_id = $qormaataa_id AND barataa_id = $barataa_id AND subject_id = $subject_id");
            $stmt = $conn->prepare("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiid", $qormaataa_id, $barataa_id, $subject_id, $score);
            $stmt->execute() ? $success_msg = "Qabxiin barataa #" . $barataa_id . " galmaa'eera!" : $msg = $stmt->error;
            $stmt->close();
        }
    }

    // STUDENT ONLINE MCQ SUBMISSION
    if (isset($_POST['submit_student_online_exam'])) {
        require_role(['student', 'admin']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $barataa_id  = (int)($_SESSION['linked_id'] ?? 0);
        $answers     = $_POST['ans'] ?? [];
        if ($barataa_id <= 0) {
            $msg = "Error: Your account is not linked to a Student ID.";
        } else {
            $chk = $conn->prepare("SELECT submitted_at FROM exam_attempts WHERE qormaataa_id = ? AND subject_id = ? AND barataa_id = ?");
            $chk->bind_param("iii", $qormaataa_id, $subject_id, $barataa_id);
            $chk->execute();
            $att_row = $chk->get_result()->fetch_assoc();
            $chk->close();
            if ($att_row && !empty($att_row['submitted_at'])) {
                $msg = "Qormaataa kana duraan xumurteetta!";
            } else {
                $q_stmt = $conn->prepare("SELECT id, deebii_sirrii, qabxii_gaaffii FROM online_questions WHERE qormaataa_id = ? AND subject_id = ?");
                $q_stmt->bind_param("ii", $qormaataa_id, $subject_id);
                $q_stmt->execute();
                $q_res = $q_stmt->get_result();
                $total_score = 0; $max_score = 0;
                while ($q = $q_res->fetch_assoc()) {
                    $max_score += (float)$q['qabxii_gaaffii'];
                    $qid = (int)$q['id'];
                    if (isset($answers[$qid]) && $answers[$qid] === $q['deebii_sirrii']) $total_score += (float)$q['qabxii_gaaffii'];
                }
                $q_stmt->close();
                $conn->query("DELETE FROM marks WHERE qormaataa_id = $qormaataa_id AND barataa_id = $barataa_id AND subject_id = $subject_id");
                $ins = $conn->prepare("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii) VALUES (?, ?, ?, ?)");
                $ins->bind_param("iiid", $qormaataa_id, $barataa_id, $subject_id, $total_score);
                $ins->execute();
                $ins->close();
                $lock = $conn->prepare("INSERT INTO exam_attempts (qormaataa_id, subject_id, barataa_id, submitted_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE submitted_at = NOW()");
                $lock->bind_param("iii", $qormaataa_id, $subject_id, $barataa_id);
                $lock->execute();
                $lock->close();
                $success_msg = "Qormaani xumurameera! Qabxiin kee: " . $total_score . " / " . $max_score;
            }
        }
    }

    // RESET EXAM ATTEMPT
    if (isset($_POST['reset_exam_attempt'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $barataa_id  = (int)($_POST['barataa_id'] ?? 0);
        $conn->query("DELETE FROM exam_attempts WHERE qormaataa_id = $qormaataa_id AND subject_id = $subject_id AND barataa_id = $barataa_id");
        $conn->query("DELETE FROM marks WHERE qormaataa_id = $qormaataa_id AND subject_id = $subject_id AND barataa_id = $barataa_id");
        $success_msg = "Carraan qormaataa barataa #" . $barataa_id . " haqameera.";
    }

    // MANUAL MARKS
    if (isset($_POST['submit_marks'])) {
        require_role(['admin', 'teacher']);
        $qormaataa_id = (int)($_POST['qormaataa_id'] ?? 0);
        $subject_id  = (int)($_POST['subject_id'] ?? 0);
        $scores      = $_POST['qabxii'] ?? [];
        $del_stmt = $conn->prepare("DELETE FROM marks WHERE qormaataa_id = ? AND barataa_id = ? AND subject_id = ?");
        $ins_stmt = $conn->prepare("INSERT INTO marks (qormaataa_id, barataa_id, subject_id, qabxii) VALUES (?, ?, ?, ?)");
        foreach ($scores as $barataa_id => $val) {
            if ($val === '' || $val === null) continue;
            $b_id = (int)$barataa_id; $qabxii = (float)$val;
            $del_stmt->bind_param("iii", $qormaataa_id, $b_id, $subject_id);
            $del_stmt->execute();
            $ins_stmt->bind_param("iiid", $qormaataa_id, $b_id, $subject_id, $qabxii);
            $ins_stmt->execute();
        }
        $del_stmt->close();
        $ins_stmt->close();
        $success_msg = "Qabxiin (Marks) galmaa'eera!";
    }

    // PROMOTION
    if (isset($_POST['submit_promotion'])) {
        require_role(['admin']);
        $from_daree = (int)($_POST['from_daree'] ?? 0);
        $to_daree   = (int)($_POST['to_daree'] ?? 0);
        $to_kutaa   = (int)($_POST['to_kutaa'] ?? 0);
        if ($from_daree > 0 && $to_daree > 0) {
            $cols = [];
            $col_res = $conn->query("SHOW COLUMNS FROM students");
            while ($c = $col_res->fetch_assoc()) $cols[] = $c['Field'];
            $class_col = in_array('daree_id', $cols) ? 'daree_id' : (in_array('class_id', $cols) ? 'class_id' : null);
            $sec_col   = in_array('kutaa_id', $cols) ? 'kutaa_id' : (in_array('section_id', $cols) ? 'section_id' : null);
            if ($class_col && $sec_col && $to_kutaa > 0) {
                $stmt = $conn->prepare("UPDATE students SET $class_col = ?, $sec_col = ? WHERE $class_col = ?");
                $stmt->bind_param("iii", $to_daree, $to_kutaa, $from_daree);
                $stmt->execute();
                $success_msg = $stmt->affected_rows . " students promoted!";
                $stmt->close();
            } elseif ($class_col) {
                $stmt = $conn->prepare("UPDATE students SET $class_col = ? WHERE $class_col = ?");
                $stmt->bind_param("ii", $to_daree, $from_daree);
                $stmt->execute();
                $success_msg = $stmt->affected_rows . " students promoted!";
                $stmt->close();
            }
        }
    }

    // VOICE & BULK SMS
    if (isset($_POST['send_bulk_sms'])) {
        require_role(['admin']);
        $group   = $_POST['recipient_group'] ?? 'teachers';
        $custom  = trim($_POST['custom_phones'] ?? '');
        $message = trim($_POST['sms_message'] ?? '');
        $phones  = [];
        if ($group === 'teachers') {
            $res = $conn->query("SELECT bilbila FROM teachers WHERE bilbila IS NOT NULL AND bilbila != ''");
            if ($res) while ($r = $res->fetch_assoc()) $phones[] = trim($r['bilbila']);
        } elseif ($group === 'students') {
            $res = $conn->query("SELECT * FROM students");
            if ($res) while ($r = $res->fetch_assoc()) {
                $p = $r['bilbila'] ?? $r['phone'] ?? $r['parent_phone'] ?? '';
                if (!empty($p)) $phones[] = trim($p);
            }
        } elseif ($group === 'custom' && $custom !== '') {
            $phones = array_filter(array_map('trim', explode(',', $custom)));
        }
if ($message !== '' && !empty($phones)) {
$phone_list = implode(', ', $phones);
$status = "Queued / Logged (" . count($phones) . " recipients)";
$stmt = $conn->prepare("INSERT INTO sms_logs (recipient_group, phone_numbers, message_text, status) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $group, $phone_list, $message, $status);
$stmt->execute();
$stmt->close();
$success_msg = "Ergaan galmaa'eera: " . $status;
} else {
$msg = "Enter a message and ensure recipients have phone numbers.";
}
}
// USERS, PASSWORD RESET & SETTINGS
if (isset($_POST['submit_user'])) {
require_role(['admin']);
$u_name = trim($_POST['new_username'] ?? '');
$f_name = trim($_POST['new_fullname'] ?? '');
$u_role = $_POST['new_role'] ?? 'student';
$l_id   = trim($_POST['linked_id'] ?? '') ?: null;
$p_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, full_name, password_hash, role, linked_id) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $u_name, $f_name, $p_hash, $u_role, $l_id);
try { $stmt->execute(); $success_msg = "User account created!"; }
catch (mysqli_sql_exception $e) { $msg = ($e->getCode() == 1062) ? "Username already exists." : $e->getMessage(); }
$stmt->close();
}
if (isset($_POST['delete_user_id'])) {
require_role(['admin']);
$del_uid = (int)$_POST['delete_user_id'];
if ($del_uid === (int)($_SESSION['user_id'] ?? 0)) {
$msg = "Error: You cannot delete your own active admin account.";
} else {
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $del_uid);
$stmt->execute();
$stmt->close();
$success_msg = "User account deleted.";
}
}
if (isset($_POST['reset_user_password'])) {
require_role(['admin']);
$target_uid = (int)($_POST['target_user_id'] ?? 0);
$new_pass   = $_POST['reset_password'] ?? '';
if ($target_uid > 0 && strlen($new_pass) >= 4) {
$new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$stmt->bind_param("si", $new_hash, $target_uid);
$stmt->execute() ? $success_msg = "Password updated!" : $msg = $stmt->error;
$stmt->close();
} else {
$msg = "Password must be at least 4 characters.";
}
}
if (isset($_POST['change_own_password'])) {
$uid          = (int)($_SESSION['user_id'] ?? 0);
$current_pass = $_POST['current_password'] ?? '';
$new_pass     = $_POST['new_own_password'] ?? '';
if (strlen($new_pass) >= 4) {
$stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($row && password_verify($current_pass, $row['password_hash'])) {
$new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
$up = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$up->bind_param("si", $new_hash, $uid);
$up->execute() ? $success_msg = "Jecha iccitii kee jijjiirameera!" : $msg = $up->error;
$up->close();
} else {
$msg = "Current password is incorrect.";
}
}
}
if (isset($_POST['submit_settings'])) {
    require_role(['admin']);
    $s_name = trim($_POST['school_name'] ?? '');
    $a_year = trim($_POST['academic_year'] ?? '');

    if ($s_name !== '' && $a_year !== '') {
        $new_logo_data = null;

        // Handle logo removal if requested
        if (isset($_POST['remove_logo'])) {
            $conn->query("UPDATE settings SET logo_data = NULL WHERE id = 1");
            $school_logo = file_exists(__DIR__ . '/logo.png') ? 'logo.png' : '';
        }
    
        // Handle new logo upload
        if (isset($_FILES['school_logo_file']) && $_FILES['school_logo_file']['error'] === UPLOAD_ERR_OK) {
            $tmp_path = $_FILES['school_logo_file']['tmp_name'];
            $file_size = $_FILES['school_logo_file']['size'];
            $mime = mime_content_type($tmp_path);
            $allowed_mimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

            if (!in_array($mime, $allowed_mimes)) {
                $msg = "Invalid image format. Please upload a PNG, JPG, or WEBP logo.";
            } elseif ($file_size > 2 * 1024 * 1024) {
                $msg = "Logo file is too large (maximum 2MB).";
            } else {
                $raw_data = file_get_contents($tmp_path);
                $new_logo_data = 'data:' . $mime . ';base64,' . base64_encode($raw_data);

                // Also save physical copy to uploads/logo.png for local convenience
                if (!is_dir(__DIR__ . '/uploads')) {
                    @mkdir(__DIR__ . '/uploads', 0755, true);
                }
                @file_put_contents(__DIR__ . '/uploads/school_logo.png', $raw_data);
            }
        }

        if (empty($msg)) {
            if ($new_logo_data !== null) {
                $stmt = $conn->prepare("INSERT INTO settings (id, school_name, academic_year, logo_data)
                    VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE
                    school_name = VALUES(school_name),
                    academic_year = VALUES(academic_year),
                    logo_data = VALUES(logo_data)");
                $stmt->bind_param("sss", $s_name, $a_year, $new_logo_data);
                if ($stmt->execute()) {
                    $school_name   = $s_name;
                    $academic_year = $a_year;
                    $school_logo   = $new_logo_data;
                    $success_msg   = "Settings and school logo updated!";
                }
                $stmt->close();
            } else {
                $stmt = $conn->prepare("INSERT INTO settings (id, school_name, academic_year)
                    VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE
                    school_name = VALUES(school_name),
                    academic_year = VALUES(academic_year)");
                $stmt->bind_param("ss", $s_name, $a_year);
                if ($stmt->execute()) {
                    $school_name   = $s_name;
                    $academic_year = $a_year;
                    $success_msg   = "Settings updated!";
                }
                $stmt->close();
            }
        }
    }
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($school_name); ?> - Management Portal</title>
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex; flex-direction: column; }
        .topbar { background: linear-gradient(90deg, #07192c 0%, #0f2942 100%); color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .topbar-brand { display: flex; align-items: center; gap: 12px; font-size: 18px; font-weight: 700; }
        .topbar-brand i { color: #fef08a; font-size: 24px; }
        .topbar-user { display: flex; align-items: center; gap: 14px; font-size: 13.5px; }
        .badge-role { background: #0284c7; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; text-transform: uppercase; font-weight: 700; }
        .btn-logout { background: #dc2626; color: #fff; padding: 7px 13px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; }
        .layout { display: flex; flex: 1; }
        .sidebar { width: 250px; background: #0f2942; color: #cbd5e1; padding: 18px 12px; flex-shrink: 0; }
        .sidebar a { display: flex; align-items: center; gap: 10px; color: #e2e8f0; text-decoration: none; padding: 10px 14px; border-radius: 7px; font-size: 14px; margin-bottom: 4px; transition: 0.15s; }
        .sidebar a:hover, .sidebar a.active { background: #0284c7; color: #fff; font-weight: 600; }
        .sidebar a i { width: 18px; text-align: center; }
        .main-content { flex: 1; padding: 24px; max-width: 100%; overflow-x: hidden; }
        .card { background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); overflow: hidden; margin-bottom: 24px; }
        .card-banner { background: linear-gradient(90deg, #0b4f6c 0%, #16a34a 100%); color: #fff; padding: 16px 22px; display: flex; justify-content: space-between; align-items: center; }
        .card-banner-title { font-size: 17px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .banner-motto { font-size: 12.5px; opacity: 0.9; }
        .card-body { padding: 22px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        .form-group { margin-bottom: 12px; }
        .form-label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .form-control, .form-select { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff; }
        .form-actions { margin-top: 12px; }
        .btn-primary-save { background: #0284c7; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; }
        .btn-primary-save:hover { background: #0369a1; }
        .alert { padding: 11px 15px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .table-responsive { overflow-x: auto; margin-top: 18px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .data-table th, .data-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .data-table th { background: #f8fafc; color: #0f2942; font-weight: 700; }
        @media (max-width: 768px) { .layout { flex-direction: column; } .sidebar { width: 100%; } }
        /* Tall Navy Topbar matching mockup */
.topbar {
    background: linear-gradient(90deg, #0b2447 0%, #133863 100%);
    min-height: 82px;
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #fff;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.18);
}

.topbar-brand-wrap {
    display: flex;
    align-items: center;
    gap: 16px;
}

.topbar-logo-box img {
    width: 62px;
    height: 62px;
    object-fit: cover;
    border-radius: 50%;
    background: #fff;
    padding: 3px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.25);
}

.topbar-divider {
    width: 2px;
    height: 54px;
    background: rgba(255, 255, 255, 0.45);
}

.topbar-title-block {
    text-align: center;
}

.topbar-school-name {
    font-size: 24px;
    font-weight: 700;
    letter-spacing: 0.3px;
    line-height: 1.15;
    color: #ffffff;
}

.topbar-year-line {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 4px;
    font-size: 18px;
    font-weight: 700;
    color: #facc15;
}

.topbar-year-line::before,
.topbar-year-line::after {
    content: "";
    display: inline-block;
    width: 36px;
    height: 2px;
    background: rgba(255, 255, 255, 0.75);
}

.topbar-right-tools {
    display: flex;
    align-items: center;
    gap: 16px;
}

.topbar-search {
    background: #ffffff;
    border-radius: 999px;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    width: 210px;
}

.topbar-search input {
    border: none;
    outline: none;
    font-size: 13px;
    width: 100%;
    color: #1e293b;
}

/* Teal-to-Green Card Banner with Tagline */
.card-banner {
    background: linear-gradient(90deg, #0d6e8a 0%, #0ea5a4 52%, #22c55e 100%);
    padding: 15px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #fff;
    border-radius: 10px 10px 0 0;
}

.card-banner-title {
    font-size: 19px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-banner-tagline {
    font-style: italic;
    font-weight: 600;
    font-size: 15px;
    color: #fef9c3;
    letter-spacing: 0.4px;
}

/* 2-Column Mockup Form Grid */
.form-grid-2col {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px 26px;
}

@media (max-width: 768px) {
    .form-grid-2col { grid-template-columns: 1fr; }
    .topbar-search { display: none; }
}

.form-grid-2col .form-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 6px;
    font-size: 14px;
}

.form-grid-2col .form-label i {
    color: #1d4ed8;
    width: 18px;
    text-align: center;
}

.form-actions-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-top: 22px;
}

.btn-save-wide {
    background: linear-gradient(90deg, #0b4a8f 0%, #1d63b8 100%);
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 12px 20px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
}

.btn-reset-wide {
    background: #e2e8f0;
    color: #1e293b;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 12px 20px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
}
    </style>
</head>
<body>
    <header class="topbar">
    <div class="topbar-brand-wrap">
        <div class="topbar-logo-box">
            <?php if (!empty($school_logo)): ?>
                <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="School Logo">
            <?php else: ?>
                <i class="fa-solid fa-graduation-cap" style="font-size:36px; color:#fef08a;"></i>
            <?php endif; ?>
        </div>
        <div class="topbar-divider"></div>
        <div class="topbar-title-block">
            <div class="topbar-school-name"><?php echo htmlspecialchars($school_name); ?></div>
            <div class="topbar-year-line"><?php echo htmlspecialchars($academic_year); ?></div>
        </div>
    </div>

    <div class="topbar-right-tools">
        <form action="?page=student_list" method="GET" class="topbar-search">
            <input type="hidden" name="page" value="student_list">
            <i class="fa-solid fa-magnifying-glass" style="color:#64748b;"></i>
            <input type="text" name="q" placeholder="Search here...">
        </form>
        <div style="height:28px; width:1px; background:rgba(255,255,255,0.35);"></div>
        <div style="display:flex; align-items:center; gap:8px; font-weight:600;">
            <i class="fa-solid fa-circle-user" style="font-size:24px; color:#93c5fd;"></i>
            <span><?php echo htmlspecialchars(ucfirst($current_role)); ?></span>
        </div>
        <a href="?logout=1" class="btn-logout">Logout</a>
    </div>
</header>

    <div class="layout">
        <aside class="sidebar">
            <?php
            $menu = [
                'dashboard'    => ['Dashboard', 'fa-gauge-high'],
                'class'        => ['Dareewwan (Classes)', 'fa-chalkboard'],
                'section'      => ['Kutaawwan (Sections)', 'fa-users-rectangle'],
                'subject'      => ['Gosa Barnootaa (Subjects)', 'fa-book'],
                'student_form' => ['Galmee Barataa (Add Student)', 'fa-user-plus'],
                'student_list' => ['Tarree Barattootaa (Students)', 'fa-user-graduate'],
                'teacher_form' => ['Galmee Barsiisaa (Add Teacher)', 'fa-user-tie'],
                'teacher_list' => ['Tarree Barsiisotaa (Teachers)', 'fa-chalkboard-user'],
                'attendance'   => ['Hirmaannaa (Attendance)', 'fa-clipboard-user'],
                'exams'        => ['Qormaata (Exams)', 'fa-file-pen'],
                'online_exam'  => ['Qormaata Online (Online Exam)', 'fa-laptop-file'],
                'mark_manage'  => ['Galmee Qabxii (Marks)', 'fa-pen-to-square'],
                'result'       => ['Kaardii Bu\'aa (Results)', 'fa-square-poll-vertical'],
                'promotion'    => ['Ce\'umsa (Promotion)', 'fa-angles-up'],
                'voice_sms'    => ['Beeksisa Voice / SMS', 'fa-bullhorn'],
                'users'        => ['Fayyadamtoota (Users)', 'fa-users-gear'],
                'settings'     => ['Qindaa\'ina (Settings)', 'fa-gear']
            ];
            foreach ($menu as $key => [$label, $icon]):
                if (!has_permission($key)) continue;
            ?>
                <a href="?page=<?php echo $key; ?>" class="<?php echo ($page === $key) ? 'active' : ''; ?>">
                    <i class="fa-solid <?php echo $icon; ?>"></i> <?php echo $label; ?>
                </a>
            <?php endforeach; ?>
        </aside>

        <main class="main-content">
            <div class="card">
            <?php if ($page == 'unauthorized'): ?>
                <div class="card-body"><div class="alert alert-error">Access Denied: You do not have permission to view this page.</div></div>

                        <!-- ==================== DASHBOARD ==================== -->
            <?php elseif ($page == 'dashboard'):
                $cnt_students = (int)($conn->query("SELECT COUNT(*) c FROM students")->fetch_assoc()['c'] ?? 0);
                $cnt_teachers = (int)($conn->query("SELECT COUNT(*) c FROM teachers")->fetch_assoc()['c'] ?? 0);
                $cnt_classes  = (int)($conn->query("SELECT COUNT(*) c FROM classes")->fetch_assoc()['c'] ?? 0);
                $cnt_sections = (int)($conn->query("SELECT COUNT(*) c FROM sections")->fetch_assoc()['c'] ?? 0);
                $cnt_subjects = (int)($conn->query("SELECT COUNT(*) c FROM subjects")->fetch_assoc()['c'] ?? 0);
                $today        = date('Y-m-d');
                $cnt_present  = (int)($conn->query("SELECT COUNT(*) c FROM attendance WHERE guyyaa = '$today' AND haala_hirmaannaa = 'Argame'")->fetch_assoc()['c'] ?? 0);
            ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-gauge-high"></i> Dashboard — <?php echo htmlspecialchars($school_name); ?></div>
                    <div class="banner-motto">Bara Barnootaa: <?php echo htmlspecialchars($academic_year); ?></div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:16px; margin-bottom:24px;">
                        <div style="background:linear-gradient(135deg,#0284c7,#0369a1); color:#fff; padding:18px; border-radius:10px;">
                            <div style="font-size:13px; opacity:0.9;"><i class="fa-solid fa-user-graduate"></i> Barattoota (Students)</div>
                            <div style="font-size:28px; font-weight:700; margin-top:6px;"><?php echo $cnt_students; ?></div>
                        </div>
                        <div style="background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; padding:18px; border-radius:10px;">
                            <div style="font-size:13px; opacity:0.9;"><i class="fa-solid fa-chalkboard-user"></i> Barsiisota (Teachers)</div>
                            <div style="font-size:28px; font-weight:700; margin-top:6px;"><?php echo $cnt_teachers; ?></div>
                        </div>
                        <div style="background:linear-gradient(135deg,#7c3aed,#5b21b6); color:#fff; padding:18px; border-radius:10px;">
                            <div style="font-size:13px; opacity:0.9;"><i class="fa-solid fa-chalkboard"></i> Dareewwan (Classes)</div>
                            <div style="font-size:28px; font-weight:700; margin-top:6px;"><?php echo $cnt_classes; ?> <span style="font-size:14px; font-weight:400;">(<?php echo $cnt_sections; ?> Sections)</span></div>
                        </div>
                        <div style="background:linear-gradient(135deg,#d97706,#b45309); color:#fff; padding:18px; border-radius:10px;">
                            <div style="font-size:13px; opacity:0.9;"><i class="fa-solid fa-book"></i> Gosa Barnootaa (Subjects)</div>
                            <div style="font-size:28px; font-weight:700; margin-top:6px;"><?php echo $cnt_subjects; ?></div>
                        </div>
                        <div style="background:linear-gradient(135deg,#0f766e,#115e59); color:#fff; padding:18px; border-radius:10px;">
                            <div style="font-size:13px; opacity:0.9;"><i class="fa-solid fa-clipboard-check"></i> Har'a Kan Argaman (Present)</div>
                            <div style="font-size:28px; font-weight:700; margin-top:6px;"><?php echo $cnt_present; ?></div>
                        </div>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:10px;">
                        <?php if ($current_role === 'admin'): ?>
                            <a href="?page=student_form" class="btn-primary-save" style="text-decoration:none;"><i class="fa-solid fa-user-plus"></i> Add Student</a>
                            <a href="?page=teacher_form" class="btn-primary-save" style="text-decoration:none;"><i class="fa-solid fa-chalkboard-user"></i> Add Teacher</a>
                            <a href="?page=voice_sms" class="btn-primary-save" style="text-decoration:none; background:#0f766e;"><i class="fa-solid fa-bullhorn"></i> Voice / SMS Alert</a>
                        <?php endif; ?>
                        <a href="?page=online_exam" class="btn-primary-save" style="text-decoration:none; background:#7c3aed;"><i class="fa-solid fa-laptop-file"></i> Online Exam</a>
                        <a href="?page=result" class="btn-primary-save" style="text-decoration:none; background:#16a34a;"><i class="fa-solid fa-square-poll-vertical"></i> View Results</a>
                    </div>

                    <form action="?page=dashboard" method="POST" style="margin-top:24px; padding:16px; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc; max-width:520px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <h4 style="margin-bottom:12px; color:#0f2942;"><i class="fa-solid fa-lock"></i> Jecha Iccitii Jijjiiri (Change My Password)</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Current Password *</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">New Password *</label>
                                <input type="password" name="new_own_password" class="form-control" minlength="4" required>
                            </div>
                        </div>
                        <button type="submit" name="change_own_password" class="btn-primary-save"><i class="fa-solid fa-key"></i> Update Password</button>
                    </form>
                </div>

                            <!-- ==================== CLASS ==================== -->
            <?php elseif ($page == 'class'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-chalkboard"></i> Dareewwan (Manage Classes)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=class" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Maqaa Daree (Class Name) *</label><input type="text" name="maqaa_daree" class="form-control" placeholder="e.g. Kutaa 9ffaa" required></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_class" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Class</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Maqaa Daree</th><th>Guyyaa Uumame</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                if ($res) while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['maqaa_daree']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['guyyaa_uumame']); ?></td>
                                        <td>
                                            <form action="?page=class" method="POST" style="display:inline;" onsubmit="return confirm('Delete class?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_class_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== SECTION ==================== -->
            <?php elseif ($page == 'section'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-users-rectangle"></i> Kutaawwan (Manage Sections)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=section" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Daree (Class) *</label>
                                <select name="daree_id" class="form-select" required>
                                    <option value="">-- Select Class --</option>
                                    <?php $c_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                    if ($c_res) while($c = $c_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Maqaa Kutaa (Section) *</label><input type="text" name="maqaa_kutaa" class="form-control" placeholder="e.g. A, B, C" required></div>
                            <div class="form-group"><label class="form-label">Baay'ina Barataa</label><input type="number" name="baayina_barataa" class="form-control" value="40" min="0"></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_section" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Section</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Daree</th><th>Maqaa Kutaa</th><th>Baay'ina Barataa</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT s.*, c.maqaa_daree FROM sections s LEFT JOIN classes c ON s.daree_id = c.id ORDER BY s.id DESC");
                                if ($res) while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><?php echo htmlspecialchars($r['maqaa_daree'] ?? '-'); ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['maqaa_kutaa']); ?></strong></td>
                                        <td><?php echo (int)$r['baayina_barataa']; ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete section?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_section_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                      <!-- ==================== SUBJECT ==================== -->
            <?php elseif ($page == 'subject'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-book"></i> Gosa Barnootaa (Subjects)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=subject" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Daree (Class) *</label>
                                <select name="daree_id" class="form-select" required>
                                    <option value="">-- Select Class --</option>
                                    <?php $c_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                    if ($c_res) while($c = $c_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Maqaa Gosa Barnootaa *</label><input type="text" name="maqaa_gosa_barnootaa" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Barsiisaa (Teacher)</label>
                                <select name="barsiisaa_id" class="form-select">
                                    <option value="">-- Optional --</option>
                                    <?php $t_res = $conn->query("SELECT id, maqaa_barsiisaa FROM teachers ORDER BY maqaa_barsiisaa ASC");
                                    if ($t_res) while($t = $t_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['maqaa_barsiisaa']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_subject" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Subject</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Daree</th><th>Gosa Barnootaa</th><th>Barsiisaa</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT sub.*, c.maqaa_daree, t.maqaa_barsiisaa FROM subjects sub LEFT JOIN classes c ON sub.daree_id = c.id LEFT JOIN teachers t ON sub.barsiisaa_id = t.id ORDER BY sub.id DESC");
                                if ($res) while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><?php echo htmlspecialchars($r['maqaa_daree'] ?? '-'); ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['maqaa_gosa_barnootaa']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['maqaa_barsiisaa'] ?? 'Unassigned'); ?></td>
                                        <td>
                                            <form action="?page=subject" method="POST" style="display:inline;" onsubmit="return confirm('Delete subject?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_subject_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== STUDENT FORM ==================== -->
<?php elseif ($page == 'student_form'): ?>
    <div class="card-banner">
        <div class="card-banner-title"><i class="fa-solid fa-users"></i> Student Registration Form</div>
        <div class="card-banner-tagline">Learn &bull; Grow &bull; Excel</div>
    </div>
    <div class="card-body">
        <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

        <form action="?page=student_form" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-grid-2col">
                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-graduation-cap"></i> Class *</label>
                    <select name="daree_id" class="form-select" required>
                        <option value="">Select Class</option>
                        <?php $c_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                        if ($c_res) while($c = $c_res->fetch_assoc()): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-users-rectangle"></i> Stream / Section</label>
                    <select name="kutaa_id" class="form-select">
                        <option value="0">Select Stream</option>
                        <?php $s_res = $conn->query("SELECT s.*, c.maqaa_daree FROM sections s LEFT JOIN classes c ON s.daree_id = c.id ORDER BY s.id ASC");
                        if ($s_res) while($s = $s_res->fetch_assoc()): ?>
                            <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars(($s['maqaa_daree'] ?? '') . ' - ' . $s['maqaa_kutaa']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-id-card"></i> Student ID</label>
                    <input type="text" name="id_nambarii" class="form-control" placeholder="Enter Student ID">
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-user"></i> First Name *</label>
                    <input type="text" name="first_name" class="form-control" placeholder="Enter First Name" required>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-user"></i> Last Name *</label>
                    <input type="text" name="last_name" class="form-control" placeholder="Enter Last Name" required>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-venus-mars"></i> Gender</label>
                    <select name="saala" class="form-select">
                        <option value="Dhiira">Male (Dhiira)</option>
                        <option value="Dubartii">Female (Dubartii)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-star"></i> FAN</label>
                    <input type="text" name="fan_number" class="form-control" maxlength="16" pattern="\d{16}" placeholder="Enter 16-digit FAN">
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-location-dot"></i> Address</label>
                    <input type="text" name="teessoo" class="form-control" placeholder="Enter Address...">
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-user-shield"></i> Maqaa Wabii (Guardian Name)</label>
                    <input type="text" name="maqaa_wabii" class="form-control" placeholder="Enter Guardian Name">
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fa-solid fa-phone"></i> Bilbila Wabii (Guardian Phone)</label>
                    <input type="text" name="bilbila_wabii" class="form-control" placeholder="09...">
                </div>
            </div>

            <div class="form-actions-2col">
                <button type="submit" name="submit_student" class="btn-save-wide"><i class="fa-solid fa-floppy-disk"></i> Save Student</button>
                <button type="reset" class="btn-reset-wide"><i class="fa-solid fa-rotate-right"></i> Reset</button>
            </div>
        </form>
    </div>

                       <!-- ==================== STUDENT LIST ==================== -->
            <?php elseif ($page == 'student_list'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-user-graduate"></i> Tarree Barattootaa (Students List)</div></div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>DB ID</th>
                                    <th>Student ID</th>
                                    <th>FAN Number</th>
                                    <th>Maqaa Barataa</th>
                                    <th>Saala</th>
                                    <th>Bilbila</th>
                                    <th>Maqaa Wabii</th>
                                    <th>Bilbila Wabii</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT * FROM students ORDER BY id DESC");
                                if ($res) while($r = $res->fetch_assoc()):
                                    $sname = $r['maqaa_barataa'] ?? $r['full_name'] ?? $r['name'] ?? '-';
                                ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><?php echo htmlspecialchars($r['id_nambarii'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars(!empty($r['fan_number']) ? $r['fan_number'] : '-'); ?></td>
                                        <td><strong><?php echo htmlspecialchars($sname); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['saala'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($r['bilbila'] ?? $r['phone'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars(!empty($r['maqaa_wabii']) ? $r['maqaa_wabii'] : '-'); ?></td>
                                        <td><?php echo htmlspecialchars(!empty($r['bilbila_wabii']) ? $r['bilbila_wabii'] : '-'); ?></td>
                                        <td>
                                            <?php if ($current_role === 'admin'): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete student?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_student_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                        <!-- ==================== TEACHER FORM ==================== -->
            <?php elseif ($page == 'teacher_form'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-user-tie"></i> Galmee Barsiisaa (Add Teacher)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=teacher_form" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">ID Nambarii (Teacher ID) *</label>
                                <input type="text" name="id_nambarii" class="form-control" placeholder="e.g. TCH-001" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Maqaa Barsiisaa (Full Name) *</label>
                                <input type="text" name="maqaa_barsiisaa" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Saala (Gender) *</label>
                                <select name="saala" class="form-select" required>
                                    <option value="Dhiira">Dhiira (Male)</option>
                                    <option value="Dubartii">Dubartii (Female)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gosa Barnootaa (Specialization) *</label>
                                <input type="text" name="gosa_barnootaa" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Bilbila (Phone)</label>
                                <input type="text" name="bilbila" class="form-control" placeholder="09...">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Teessoo (Address)</label>
                                <input type="text" name="teessoo" class="form-control">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_teacher" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Teacher</button>
                        </div>
                    </form>
                </div>

            <!-- ==================== TEACHER LIST ==================== -->
            <?php elseif ($page == 'teacher_list'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-chalkboard-user"></i> Tarree Barsiisotaa (Teachers List)</div></div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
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
                                <?php $res = $conn->query("SELECT * FROM teachers ORDER BY id DESC");
                                if ($res) while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($r['id_nambarii']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['maqaa_barsiisaa']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['saala']); ?></td>
                                        <td><?php echo htmlspecialchars($r['gosa_barnootaa']); ?></td>
                                        <td><?php echo htmlspecialchars($r['bilbila'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($r['teessoo'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ($current_role === 'admin'): ?>
                                                <form action="?page=teacher_list" method="POST" style="display:inline;" onsubmit="return confirm('Delete teacher?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="delete_teacher_id" value="<?php echo (int)$r['id']; ?>">
                                                    <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== ATTENDANCE ==================== -->
            <?php elseif ($page == 'attendance'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-clipboard-user"></i> Hirmaannaa Barattootaa (Attendance)</div></div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php $att_date = $_GET['guyyaa'] ?? date('Y-m-d'); ?>
                    <form method="GET" style="margin-bottom:18px; display:flex; gap:10px; align-items:end;">
                        <input type="hidden" name="page" value="attendance">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Guyyaa (Date)</label>
                            <input type="date" name="guyyaa" class="form-control" value="<?php echo htmlspecialchars($att_date); ?>">
                        </div>
                        <button type="submit" class="btn-primary-save">Filter Date</button>
                    </form>
                    <form action="?page=attendance&guyyaa=<?php echo urlencode($att_date); ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="guyyaa" value="<?php echo htmlspecialchars($att_date); ?>">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead><tr><th>ID</th><th>Barataa (Student)</th><th>Haala Hirmaannaa (Status)</th></tr></thead>
                                <tbody>
                                    <?php
                                    $att_map = [];
                                    $a_stmt = $conn->prepare("SELECT barataa_id, haala_hirmaannaa FROM attendance WHERE guyyaa = ?");
                                    $a_stmt->bind_param("s", $att_date);
                                    $a_stmt->execute();
                                    $a_res = $a_stmt->get_result();
                                    while ($ar = $a_res->fetch_assoc()) $att_map[$ar['barataa_id']] = $ar['haala_hirmaannaa'];
                                    $a_stmt->close();

                                    $st_res = $conn->query("SELECT * FROM students ORDER BY id ASC");
                                    if ($st_res) while($st = $st_res->fetch_assoc()):
                                        $sid = (int)$st['id'];
                                        $sname = $st['maqaa_barataa'] ?? $st['full_name'] ?? $st['name'] ?? ('Student #'.$sid);
                                        $cur = $att_map[$sid] ?? 'Argame';
                                    ?>
                                    <tr>
                                        <td><?php echo $sid; ?></td>
                                        <td><strong><?php echo htmlspecialchars($sname); ?></strong></td>
                                        <td>
                                            <label style="margin-right:12px;"><input type="radio" name="status[<?php echo $sid; ?>]" value="Argame" <?php if($cur=='Argame') echo 'checked'; ?>> Argame</label>
                                            <label style="margin-right:12px;"><input type="radio" name="status[<?php echo $sid; ?>]" value="Hafe" <?php if($cur=='Hafe') echo 'checked'; ?>> Hafe</label>
                                            <label><input type="radio" name="status[<?php echo $sid; ?>]" value="Eeyyamame" <?php if($cur=='Eeyyamame') echo 'checked'; ?>> Eeyyamame</label>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_attendance" class="btn-primary-save"><i class="fa-solid fa-check"></i> Save Attendance</button></div>
                    </form>
                </div>

            <!-- ==================== EXAMS ==================== -->
            <?php elseif ($page == 'exams'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-file-pen"></i> Qormaata (Manage Exams)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=exams" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Maqaa Qormaataa *</label><input type="text" name="maqaa_qormaataa" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Semisteera *</label>
                                <select name="semisteera" class="form-select"><option value="Semisteera 1ffaa">Semisteera 1ffaa</option><option value="Semisteera 2ffaa">Semisteera 2ffaa</option></select>
                            </div>
                            <div class="form-group"><label class="form-label">Bara Barnootaa *</label><input type="text" name="bara_barnootaa" class="form-control" value="<?php echo htmlspecialchars($academic_year); ?>" required></div>
                            <div class="form-group"><label class="form-label">Guyyaa Jalqabaa *</label><input type="date" name="guyyaa_jalqaba" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Guyyaa Xumuraa *</label><input type="date" name="guyyaa_xumura" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Yeroo (Minutes) *</label><input type="number" name="yeroo_daqiiqaa" class="form-control" value="30" min="1" required></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_exam" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Exam</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Maqaa Qormaataa</th><th>Semisteera</th><th>Yeroo</th><th>Jalqaba - Xumura</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT * FROM exams ORDER BY id DESC");
                                if ($res) while($r = $res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$r['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($r['maqaa_qormaataa']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($r['semisteera']); ?></td>
                                        <td><?php echo (int)($r['yeroo_daqiiqaa'] ?? 30); ?> min</td>
                                        <td><?php echo htmlspecialchars($r['guyyaa_jalqaba'] . ' → ' . $r['guyyaa_xumura']); ?></td>
                                        <td>
                                            <?php if ($current_role === 'admin'): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete exam?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_exam_id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <!-- ==================== ONLINE EXAM ==================== -->
            <?php elseif ($page == 'online_exam'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-laptop-file"></i> Qormaataa Online (Online Exam)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

                    <?php
                    $oe_exam = (int)($_GET['qormaataa_id'] ?? 0);
                    $oe_sub  = (int)($_GET['subject_id'] ?? 0);

                    $exam_minutes = 30;
                    if ($oe_exam > 0) {
                        $dur_stmt = $conn->prepare("SELECT yeroo_daqiiqaa FROM exams WHERE id = ?");
                        $dur_stmt->bind_param("i", $oe_exam);
                        $dur_stmt->execute();
                        if ($dur_row = $dur_stmt->get_result()->fetch_assoc()) {
                            $exam_minutes = max(1, (int)$dur_row['yeroo_daqiiqaa']);
                        }
                        $dur_stmt->close();
                    }

                    $already_submitted = false;
                    $remaining_seconds = $exam_minutes * 60;
                    $saved_score       = null;

                    if ($current_role === 'student' && $oe_exam > 0 && $oe_sub > 0 && !empty($_SESSION['linked_id'])) {
                        $st_id = (int)$_SESSION['linked_id'];
                        $init_att = $conn->prepare("INSERT IGNORE INTO exam_attempts (qormaataa_id, subject_id, barataa_id) VALUES (?, ?, ?)");
                        $init_att->bind_param("iii", $oe_exam, $oe_sub, $st_id);
                        $init_att->execute();
                        $init_att->close();

                        $get_att = $conn->prepare("SELECT submitted_at, TIMESTAMPDIFF(SECOND, started_at, NOW()) AS elapsed_sec FROM exam_attempts WHERE qormaataa_id = ? AND subject_id = ? AND barataa_id = ?");
                        $get_att->bind_param("iii", $oe_exam, $oe_sub, $st_id);
                        $get_att->execute();
                        $att_info = $get_att->get_result()->fetch_assoc();
                        $get_att->close();

                        if ($att_info && !empty($att_info['submitted_at'])) {
                            $already_submitted = true;
                            $sc_stmt = $conn->prepare("SELECT qabxii FROM marks WHERE qormaataa_id = ? AND subject_id = ? AND barataa_id = ?");
                            $sc_stmt->bind_param("iii", $oe_exam, $oe_sub, $st_id);
                            $sc_stmt->execute();
                            if ($sc_r = $sc_stmt->get_result()->fetch_assoc()) $saved_score = $sc_r['qabxii'];
                            $sc_stmt->close();
                        } elseif ($att_info) {
                            $remaining_seconds = max(0, ($exam_minutes * 60) - (int)$att_info['elapsed_sec']);
                        }
                    }
                    ?>

                    <form method="GET" style="margin-bottom:20px;">
                        <input type="hidden" name="page" value="online_exam">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Qormaata (Exam)</label>
                                <select name="qormaataa_id" class="form-select" required>
                                    <option value="">-- Select Exam --</option>
                                    <?php $e_res = $conn->query("SELECT * FROM exams ORDER BY id DESC");
                                    if ($e_res) while($e = $e_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$e['id']; ?>" <?php if($oe_exam == $e['id']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($e['maqaa_qormaataa'] . ' (' . $e['semisteera'] . ')'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gosa Barnootaa (Subject)</label>
                                <select name="subject_id" class="form-select" required>
                                    <option value="">-- Select Subject --</option>
                                    <?php $sb_res = $conn->query("SELECT sub.*, c.maqaa_daree FROM subjects sub LEFT JOIN classes c ON sub.daree_id = c.id ORDER BY sub.id ASC");
                                    if ($sb_res) while($sb = $sb_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$sb['id']; ?>" <?php if($oe_sub == $sb['id']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($sb['maqaa_gosa_barnootaa'] . ' - ' . ($sb['maqaa_daree'] ?? '')); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary-save">Open Exam</button>
                    </form>

                    <?php if (in_array($current_role, ['admin', 'teacher']) && $oe_exam > 0 && $oe_sub > 0): ?>
                        <div class="form-grid" style="margin-bottom:24px;">
                            <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" enctype="multipart/form-data" style="padding:15px; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                                <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                                <h4 style="margin-bottom:8px;"><i class="fa-solid fa-file-csv"></i> Bulk Upload Questions (CSV)</h4>
                                <p style="font-size:12px; color:#475569; margin-bottom:10px;">
                                    <code>Question, A, B, C, D, Answer, Points</code> — <a href="?download_sample_csv=1" style="color:#0284c7; font-weight:600;">Download Sample CSV</a>
                                </p>
                                <div class="form-group"><input type="file" name="exam_csv" accept=".csv" class="form-control" required></div>
                                <button type="submit" name="upload_exam_csv" class="btn-primary-save"><i class="fa-solid fa-upload"></i> Upload CSV</button>
                            </form>

                            <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" enctype="multipart/form-data" style="padding:15px; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                                <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                                <h4 style="margin-bottom:8px;"><i class="fa-solid fa-file-pdf"></i> Upload Exam Paper (PDF / Word)</h4>
                                <div class="form-group"><input type="text" name="file_title" class="form-control" placeholder="Title (e.g. Midterm Paper)" required></div>
                                <div class="form-group"><input type="file" name="exam_doc" accept=".pdf,.doc,.docx" class="form-control" required></div>
                                <button type="submit" name="upload_exam_doc" class="btn-primary-save"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Document</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if ($oe_exam > 0 && $oe_sub > 0):
                        $doc_stmt = $conn->prepare("SELECT * FROM exam_files WHERE qormaataa_id = ? AND subject_id = ? ORDER BY id DESC");
                        $doc_stmt->bind_param("ii", $oe_exam, $oe_sub);
                        $doc_stmt->execute();
                        $doc_res = $doc_stmt->get_result();
                        if ($doc_res->num_rows > 0): ?>
                            <div style="margin-bottom:20px; padding:14px; border:1px solid #bae6fd; background:#f0f9ff; border-radius:8px;">
                                <h4 style="margin-bottom:10px; color:#0369a1;"><i class="fa-solid fa-download"></i> Waraqaa Qormaataa (Downloadable Exam Files)</h4>
                                <?php while($doc = $doc_res->fetch_assoc()): ?>
                                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #e0f2fe;">
                                        <strong><?php echo htmlspecialchars($doc['file_title']); ?></strong>
                                        <div>
                                            <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" download class="btn-primary-save" style="text-decoration:none; padding:5px 10px; font-size:12.5px;">Download</a>
                                            <?php if (in_array($current_role, ['admin', 'teacher'])): ?>Delete
                                                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete file?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="delete_exam_file_id" value="<?php echo (int)$doc['id']; ?>">
                                                    <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px;">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; $doc_stmt->close();
                    endif; ?>

                    <?php if ($current_role === 'student' && $oe_exam > 0 && $oe_sub > 0): ?>
                        <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" enctype="multipart/form-data" style="margin-bottom:22px; padding:15px; border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                            <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                            <h4 style="margin-bottom:8px; color:#15803d;"><i class="fa-solid fa-file-arrow-up"></i> Deebii Qormaataa Ol-Fe'i (Upload Answer Sheet)</h4>
                            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                <input type="file" name="answer_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control" style="max-width:340px;" required>
                                <button type="submit" name="submit_answer_sheet" class="btn-primary-save"><i class="fa-solid fa-paper-plane"></i> Submit Answer File</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if (in_array($current_role, ['admin', 'teacher']) && $oe_exam > 0 && $oe_sub > 0):
                        $sub_stmt = $conn->prepare("SELECT es.*, st.*, m.qabxii AS current_score FROM exam_submissions es LEFT JOIN students st ON es.barataa_id = st.id LEFT JOIN marks m ON m.qormaata_id = es.qormaataa_id AND m.subject_id = es.subject_id AND m.barataa_id = es.barataa_id WHERE es.qormaataa_id = ? AND es.subject_id = ? ORDER BY es.submitted_at DESC");
                        $sub_stmt->bind_param("ii", $oe_exam, $oe_sub);
                        $sub_stmt->execute();
                        $sub_res = $sub_stmt->get_result();
                        if ($sub_res->num_rows > 0): ?>
                            <div style="margin-bottom:24px;">
                                <h4 style="margin-bottom:10px;"><i class="fa-solid fa-inbox"></i> Student Answer Submissions & Inline Grading</h4>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead><tr><th>ID</th><th>Barataa</th><th>Submitted At</th><th>File</th><th>Qabxii (Grade)</th></tr></thead>
                                        <tbody>
                                            <?php while($sr = $sub_res->fetch_assoc()):
                                                $st_name = $sr['maqaa_barataa'] ?? $sr['full_name'] ?? $sr['name'] ?? ('Student #'.$sr['barataa_id']);
                                            ?>
                                            <tr>
                                                <td><?php echo (int)$sr['barataa_id']; ?></td>
                                                <td><strong><?php echo htmlspecialchars($st_name); ?></strong></td>
                                                <td><?php echo htmlspecialchars($sr['submitted_at']); ?></td>
                                                <td><a href="<?php echo htmlspecialchars($sr['file_path']); ?>" target="_blank" class="btn-primary-save" style="text-decoration:none; padding:5px 10px; font-size:12px;">View File</a></td>
                                                <td>
                                                    <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" style="display:flex; gap:6px;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                                                        <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                                                        <input type="hidden" name="barataa_id" value="<?php echo (int)$sr['barataa_id']; ?>">
                                                        <input type="number" step="0.01" min="0" max="100" name="qabxii" value="<?php echo htmlspecialchars($sr['current_score'] ?? ''); ?>" class="form-control" style="width:85px; padding:5px;" required>
                                                        <button type="submit" name="submit_inline_grade" class="btn-primary-save" style="padding:5px 10px; font-size:12px;">Save</button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; $sub_stmt->close(); ?>

                        <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" style="margin-bottom:25px; padding:15px; border:1px solid #cbd5e1; border-radius:8px;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                            <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                            <h4 style="margin-bottom:12px;">Gaaffii Haaraa Dabali (Add Single Question)</h4>
                            <div class="form-group"><label class="form-label">Gaaffii *</label><input type="text" name="gaaffii" class="form-control" required></div>
                            <div class="form-grid">
                                <div class="form-group"><label class="form-label">A *</label><input type="text" name="filannoo_a" class="form-control" required></div>
                                <div class="form-group"><label class="form-label">B *</label><input type="text" name="filannoo_b" class="form-control" required></div>
                                <div class="form-group"><label class="form-label">C *</label><input type="text" name="filannoo_c" class="form-control" required></div>
                                <div class="form-group"><label class="form-label">D *</label><input type="text" name="filannoo_d" class="form-control" required></div>
                                <div class="form-group"><label class="form-label">Deebii Sirrii *</label><select name="deebii_sirrii" class="form-select"><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select></div>
                                <div class="form-group"><label class="form-label">Qabxii (Points)</label><input type="number" step="0.5" name="qabxii_gaaffii" class="form-control" value="1"></div>
                            </div>
                            <button type="submit" name="submit_online_question" class="btn-primary-save"><i class="fa-solid fa-plus"></i> Add Question</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($oe_exam > 0 && $oe_sub > 0):
                        if ($current_role === 'student' && $already_submitted): ?>
                            <div style="padding:20px; border:1px solid #86efac; background:#f0fdf4; border-radius:8px; text-align:center;">
                                <h3 style="color:#15803d; margin-bottom:6px;"><i class="fa-solid fa-circle-check"></i> Qormaata Kana Xumurteetta (Exam Completed)</h3>
                                <p style="color:#166534;">Qabxiin kee galmaa'e (Recorded Score): <strong><?php echo htmlspecialchars($saved_score ?? '0'); ?></strong></p>
                            </div>
                        <?php else:
                            $q_stmt = $conn->prepare("SELECT * FROM online_questions WHERE qormaataa_id = ? AND subject_id = ? ORDER BY id ASC");
                            $q_stmt->bind_param("ii", $oe_exam, $oe_sub);
                            $q_stmt->execute();
                            $questions_list = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                            $q_stmt->close();

                            if ($current_role === 'student' && count($questions_list) > 1) {
                                shuffle($questions_list);
                            }

                            if (count($questions_list) > 0): ?>
                                <?php if ($current_role === 'student'): ?>
                                    <div id="examTimerBox" style="position:sticky; top:10px; z-index:50; background:#0f2942; color:#fff; padding:12px 18px; border-radius:8px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 4px 10px rgba(0,0,0,0.15);">
                                        <span><i class="fa-solid fa-clock"></i> Yeroo Hafe (Time Remaining):</span>
                                        <strong id="examTimerDisplay" style="font-size:18px; color:#fef08a;">
                                            <?php echo str_pad(floor($remaining_seconds / 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad($remaining_seconds % 60, 2, '0', STR_PAD_LEFT); ?>
                                        </strong>
                                    </div>
                                <?php endif; ?>

                                <form id="studentExamForm" action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                                    <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                                    <input type="hidden" name="submit_student_online_exam" value="1">
                                    <?php $num = 1; foreach ($questions_list as $q): ?>
                                        <div style="padding:14px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:14px; background:#f8fafc;">
                                            <p style="font-weight:700; margin-bottom:8px;">
                                                <?php echo $num++ . ". " . htmlspecialchars($q['gaaffii']); ?>
                                                <span style="color:#0284c7; font-size:12px;">(<?php echo $q['qabxii_gaaffii']; ?> pts)</span>
                                                <?php if ($current_role !== 'student'): ?>
                                                    <span style="color:#16a34a; font-size:12px;">[Answer: <?php echo $q['deebii_sirrii']; ?>]</span>
                                                <?php endif; ?>
                                            </p>
                                            <?php foreach (['A' => 'filannoo_a', 'B' => 'filannoo_b', 'C' => 'filannoo_c', 'D' => 'filannoo_d'] as $opt => $col): ?>
                                                <label style="display:block; margin-bottom:5px; cursor:pointer;">
                                                    <input type="radio" name="ans[<?php echo (int)$q['id']; ?>]" value="<?php echo $opt; ?>">
                                                    <strong><?php echo $opt; ?>.</strong> <?php echo htmlspecialchars($q[$col]); ?>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ($current_role === 'student'): ?>
                                        <button type="submit" class="btn-primary-save" onclick="return confirm('Submit your exam answers?');">
                                            <i class="fa-solid fa-paper-plane"></i> Submit Exam
                                        </button>
                                    <?php endif; ?>
                                </form>

                                <?php if ($current_role === 'student'): ?>
                                <script>
                                (function() {
                                    let totalSeconds = <?php echo (int)$remaining_seconds; ?>;
                                    const display = document.getElementById('examTimerDisplay');
                                    const box = document.getElementById('examTimerBox');
                                    const form = document.getElementById('studentExamForm');
                                    if (totalSeconds <= 0) { form.submit(); return; }
                                    const interval = setInterval(function() {
                                        totalSeconds--;
                                        let mins = Math.floor(Math.max(0, totalSeconds) / 60);
                                        let secs = Math.max(0, totalSeconds) % 60;
                                        display.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                                        if (totalSeconds <= 120) box.style.background = '#991b1b';
                                        if (totalSeconds <= 0) {
                                            clearInterval(interval);
                                            alert('Yeroon qormaataa dhumateera! Deebiin kee ofumaan ergamaa jira.');
                                            form.submit();
                                        }
                                    }, 1000);
                                })();
                                </script>
                                <?php endif; ?>
                            <?php endif;
                        endif;

                        if (in_array($current_role, ['admin', 'teacher'])):
                            $att_list = $conn->prepare("SELECT ea.*, st.*, m.qabxii FROM exam_attempts ea LEFT JOIN students st ON ea.barataa_id = st.id LEFT JOIN marks m ON m.qormaataa_id = ea.qormaataa_id AND m.subject_id = ea.subject_id AND m.barataa_id = ea.barataa_id WHERE ea.qormaataa_id = ? AND ea.subject_id = ? ORDER BY ea.started_at DESC");
                            $att_list->bind_param("ii", $oe_exam, $oe_sub);
                            $att_list->execute();
                            $att_rows = $att_list->get_result();
                            if ($att_rows->num_rows > 0): ?>
                                <div style="margin-top:28px; border-top:2px solid #e2e8f0; padding-top:18px;">
                                    <h4 style="margin-bottom:10px;"><i class="fa-solid fa-rotate-left"></i> Student Exam Attempts</h4>
                                    <div class="table-responsive">
                                        <table class="data-table">
                                            <thead><tr><th>ID</th><th>Barataa</th><th>Started At</th><th>Status</th><th>Score</th><th>Action</th></tr></thead>
                                            <tbody>
                                                <?php while($ar = $att_rows->fetch_assoc()):
                                                    $st_name = $ar['maqaa_barataa'] ?? $ar['full_name'] ?? $ar['name'] ?? ('Student #'.$ar['barataa_id']);
                                                    $is_done = !empty($ar['submitted_at']);
                                                ?>
                                                <tr>
                                                    <td><?php echo (int)$ar['barataa_id']; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($st_name); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($ar['started_at']); ?></td>
                                                    <td><?php echo $is_done ? '<span style="color:#16a34a;font-weight:600;">Submitted</span>' : '<span style="color:#d97706;font-weight:600;">In Progress</span>'; ?></td>
                                                    <td><strong><?php echo $ar['qabxii'] !== null ? htmlspecialchars($ar['qabxii']) : '-'; ?></strong></td>
                                                    <td>
                                                        <form action="?page=online_exam&qormaataa_id=<?php echo $oe_exam; ?>&subject_id=<?php echo $oe_sub; ?>" method="POST" style="display:inline;" onsubmit="return confirm('Reset attempt so student can retake?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                            <input type="hidden" name="qormaataa_id" value="<?php echo $oe_exam; ?>">
                                                            <input type="hidden" name="subject_id" value="<?php echo $oe_sub; ?>">
                                                            <input type="hidden" name="barataa_id" value="<?php echo (int)$ar['barataa_id']; ?>">
                                                            <button type="submit" name="reset_exam_attempt" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Reset Attempt</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; $att_list->close();
                        endif;
                    endif; ?>
                </div>
            <!-- ==================== MANAGE MARKS ==================== -->
            <?php elseif ($page == 'mark_manage'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-pen-to-square"></i> Galmee Qabxii (Manage Marks)</div></div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <?php
                    $sel_exam = (int)($_GET['qormaataa_id'] ?? 0);
                    $sel_sub  = (int)($_GET['subject_id'] ?? 0);
                    ?>
                    <form method="GET" class="form-grid" style="margin-bottom:18px;">
                        <input type="hidden" name="page" value="mark_manage">
                        <div class="form-group">
                            <label class="form-label">Qormaataa (Exam)</label>
                            <select name="qormaataa_id" class="form-select" required>
                                <option value="">-- Select Exam --</option>
                                <?php $ex_res = $conn->query("SELECT * FROM exams ORDER BY id DESC");
                                if ($ex_res) while($ex = $ex_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$ex['id']; ?>" <?php if($sel_exam == $ex['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($ex['maqaa_qormaataa'] . ' (' . $ex['semisteera'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gosa Barnootaa (Subject)</label>
                            <select name="subject_id" class="form-select" required>
                                <option value="">-- Select Subject --</option>
                                <?php $sb_res = $conn->query("SELECT sub.*, c.maqaa_daree FROM subjects sub LEFT JOIN classes c ON sub.daree_id = c.id ORDER BY sub.id ASC");
                                if ($sb_res) while($sb = $sb_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$sb['id']; ?>" <?php if($sel_sub == $sb['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($sb['maqaa_gosa_barnootaa'] . ' - ' . ($sb['maqaa_daree'] ?? '')); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group" style="display:flex; align-items:end;">
                            <button type="submit" class="btn-primary-save">Load Students</button>
                        </div>
                    </form>

                    <?php if ($sel_exam > 0 && $sel_sub > 0): ?>
                    <form action="?page=mark_manage&qormaataa_id=<?php echo $sel_exam; ?>&subject_id=<?php echo $sel_sub; ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="qormaataa_id" value="<?php echo $sel_exam; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo $sel_sub; ?>">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead><tr><th>ID</th><th>Barataa (Student)</th><th>Qabxii (Score)</th></tr></thead>
                                <tbody>
                                    <?php
                                    $mk_map = [];
                                    $m_stmt = $conn->prepare("SELECT barataa_id, qabxii FROM marks WHERE qormaataa_id = ? AND subject_id = ?");
                                    $m_stmt->bind_param("ii", $sel_exam, $sel_sub);
                                    $m_stmt->execute();
                                    $m_res = $m_stmt->get_result();
                                    while ($mr = $m_res->fetch_assoc()) $mk_map[$mr['barataa_id']] = $mr['qabxii'];
                                    $m_stmt->close();

                                    $st_res = $conn->query("SELECT * FROM students ORDER BY id ASC");
                                    if ($st_res) while($st = $st_res->fetch_assoc()):
                                        $sid = (int)$st['id'];
                                        $sname = $st['maqaa_barataa'] ?? $st['full_name'] ?? $st['name'] ?? ('Student #'.$sid);
                                        $val = $mk_map[$sid] ?? '';
                                    ?>
                                    <tr>
                                        <td><?php echo $sid; ?></td>
                                        <td><strong><?php echo htmlspecialchars($sname); ?></strong></td>
                                        <td><input type="number" step="0.01" min="0" max="100" name="qabxii[<?php echo $sid; ?>]" value="<?php echo htmlspecialchars($val); ?>" class="form-control" style="max-width:140px;"></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_marks" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Marks</button></div>
                    </form>
                    <?php endif; ?>
                </div>

            <!-- ==================== PRINTABLE REPORT CARD (RESULT) ==================== -->
            <?php elseif ($page == 'result'): ?>
                <style>
                    @media print {
                        body * { visibility: hidden; }
                        #printableReportCard, #printableReportCard * { visibility: visible; }
                        #printableReportCard { position: absolute; left: 0; top: 0; width: 100%; padding: 20px; background: #fff; }
                        .no-print { display: none !important; }
                    }
                </style>
                <div class="card-banner no-print"><div class="card-banner-title"><i class="fa-solid fa-square-poll-vertical"></i> Kaardii Bu'aa Qormaataa (Report Card)</div></div>
                <div class="card-body">
                    <?php
                    $filter_exam = (int)($_GET['qormaataa_id'] ?? 0);
                    $filter_st   = ($current_role === 'student') ? (int)($_SESSION['linked_id'] ?? 0) : (int)($_GET['barataa_id'] ?? 0);
                    ?>
                    <form method="GET" class="form-grid no-print" style="margin-bottom:20px;">
                        <input type="hidden" name="page" value="result">
                        <div class="form-group">
                            <label class="form-label">Qormaataa (Exam)</label>
                            <select name="qormaataa_id" class="form-select">
                                <option value="0">-- All Exams --</option>
                                <?php $ex_res = $conn->query("SELECT * FROM exams ORDER BY id DESC");
                                if ($ex_res) while($ex = $ex_res->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$ex['id']; ?>" <?php if($filter_exam == $ex['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($ex['maqaa_qormaataa'] . ' (' . $ex['semisteera'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <?php if ($current_role !== 'student'): ?>
                        <div class="form-group">
                            <label class="form-label">Barataa (Student)</label>
                            <select name="barataa_id" class="form-select">
                                <option value="0">-- All Students --</option>
                                <?php $st_list = $conn->query("SELECT * FROM students ORDER BY id ASC");
                                if ($st_list) while($s = $st_list->fetch_assoc()):
                                    $sname = $s['maqaa_barataa'] ?? $s['full_name'] ?? $s['name'] ?? ('Student #'.$s['id']);
                                ?>
                                    <option value="<?php echo (int)$s['id']; ?>" <?php if($filter_st == $s['id']) echo 'selected'; ?>><?php echo htmlspecialchars($sname); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="form-group" style="display:flex; gap:8px; align-items:end;">
                            <button type="submit" class="btn-primary-save"><i class="fa-solid fa-filter"></i> Filter</button>
                            <button type="button" onclick="window.print()" class="btn-primary-save" style="background:#16a34a;"><i class="fa-solid fa-print"></i> Print</button>
                        </div>
                    </form>

                    <div id="printableReportCard" style="border:2px solid #0f2942; border-radius:10px; padding:24px; background:#fff;">
                        <div style="text-align:center; border-bottom:2px solid #0f2942; padding-bottom:14px; margin-bottom:18px;">
    <?php if (!empty($school_logo)): ?>
        <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="School Logo" style="width:68px; height:68px; object-fit:cover; border-radius:50%; margin-bottom:8px;">
    <?php endif; ?>
    <h2 style="color:#0f2942; margin-bottom:4px;"><?php echo htmlspecialchars($school_name); ?></h2>
    <p style="font-size:14px; color:#475569;"><strong>Kaardii Bu'aa Barataa (Official Student Report Card)</strong></p>
    <p style="font-size:13px; color:#64748b;">Bara Barnootaa: <?php echo htmlspecialchars($academic_year); ?></p>
</div>
                        <?php
                        $where = [];
                        if ($filter_exam > 0) $where[] = "m.qormaataa_id = $filter_exam";
                        if ($filter_st > 0)   $where[] = "m.barataa_id = $filter_st";
                        $sql = "SELECT m.*, e.maqaa_qormaataa, e.semisteera, sub.maqaa_gosa_barnootaa, st.* FROM marks m LEFT JOIN exams e ON m.qormaataa_id = e.id LEFT JOIN subjects sub ON m.subject_id = sub.id LEFT JOIN students st ON m.barataa_id = st.id";
                        if (!empty($where)) $sql .= " WHERE " . implode(" AND ", $where);
                        $sql .= " ORDER BY m.barataa_id ASC, sub.id ASC";
                        $res = $conn->query($sql);
                        $rows = []; $total_marks = 0;
                        if ($res) while ($r = $res->fetch_assoc()) { $rows[] = $r; $total_marks += (float)$r['qabxii']; }
                        $subject_count = count($rows);
                        $average = $subject_count > 0 ? round($total_marks / $subject_count, 2) : 0;
                        ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <?php if ($filter_st == 0): ?><th>Barataa</th><?php endif; ?>
                                        <th>Gosa Barnootaa</th>
                                        <th>Qormaataa</th>
                                        <th>Qabxii</th>
                                        <th>Sadarkaa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($subject_count > 0): $i = 1; foreach ($rows as $r):
                                        $st_name = $r['maqaa_barataa'] ?? $r['full_name'] ?? $r['name'] ?? ('Student #'.$r['barataa_id']);
                                        $sc = (float)$r['qabxii'];
                                        $grade = $sc >= 90 ? 'A' : ($sc >= 80 ? 'B' : ($sc >= 65 ? 'C' : ($sc >= 50 ? 'D' : 'F')));
                                    ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <?php if ($filter_st == 0): ?><td><strong><?php echo htmlspecialchars($st_name); ?></strong></td><?php endif; ?>
                                            <td><?php echo htmlspecialchars($r['maqaa_gosa_barnootaa'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars(($r['maqaa_qormaataa'] ?? '') . ' (' . ($r['semisteera'] ?? '') . ')'); ?></td>
                                            <td><strong><?php echo number_format($sc, 2); ?></strong></td>
                                            <td><?php echo $grade; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                        <tr style="background:#f1f5f9; font-weight:700;">
                                            <td colspan="<?php echo ($filter_st == 0) ? 4 : 3; ?>" style="text-align:right;">Total / Average:</td>
                                            <td><?php echo number_format($total_marks, 2); ?></td>
                                            <td>Avg: <?php echo $average; ?>% (<?php echo $average >= 50 ? 'Passed' : 'Failed'; ?>)</td>
                                        </tr>
                                    <?php else: ?>
                                        <tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">No results found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-top:35px; font-size:13px; color:#334155;">
                            <div>Teacher Signature: ______________________</div>
                            <div>Director Signature: ______________________</div>
                        </div>
                    </div>
                </div>
            <!-- ==================== PROMOTION ==================== -->
            <?php elseif ($page == 'promotion'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-angles-up"></i> Ce'umsa Barattootaa (Promotion)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=promotion" method="POST" onsubmit="return confirm('Promote all students from the selected class?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Daree Ammaa (From Class) *</label>
                                <select name="from_daree" class="form-select" required>
                                    <option value="">-- Select Current Class --</option>
                                    <?php $c_res = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                    if ($c_res) while($c = $c_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Daree Haaraa (To Class) *</label>
                                <select name="to_daree" class="form-select" required>
                                    <option value="">-- Select Target Class --</option>
                                    <?php $c_res2 = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                    if ($c_res2) while($c = $c_res2->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Kutaa Haaraa (Target Section)</label>
                                <select name="to_kutaa" class="form-select">
                                    <option value="0">-- Optional --</option>
                                    <?php $s_res = $conn->query("SELECT s.*, c.maqaa_daree FROM sections s LEFT JOIN classes c ON s.daree_id = c.id ORDER BY s.id ASC");
                                    if ($s_res) while($s = $s_res->fetch_assoc()): ?>
                                        <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars(($s['maqaa_daree'] ?? '') . ' - ' . $s['maqaa_kutaa']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_promotion" class="btn-primary-save"><i class="fa-solid fa-angles-up"></i> Promote Students</button></div>
                    </form>
                </div>

            <!-- ==================== VOICE & SMS ALERTS ==================== -->
            <?php elseif ($page == 'voice_sms'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-bullhorn"></i> Beeksisa Sagalee fi SMS (Voice & SMS)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=voice_sms" method="POST" style="margin-bottom:24px;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Garee Ergamuuf (Recipient Group) *</label>
                                <select name="recipient_group" class="form-select" onchange="document.getElementById('customPhoneBox').style.display = (this.value === 'custom') ? 'block' : 'none';">
                                    <option value="teachers">Barsiisota Hunda (All Teachers)</option>
                                    <option value="students">Barattoota Hunda (All Students)</option>
                                    <option value="custom">Lakkoofsa Bilbilaa Filatamaa (Custom Numbers)</option>
                                </select>
                            </div>
                            <div class="form-group" id="customPhoneBox" style="display:none;">
                                <label class="form-label">Lakkoofsota Bilbilaa (Comma-separated)</label>
                                <input type="text" name="custom_phones" class="form-control" placeholder="0911..., 0912...">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ergaa / Beeksisa (Message Text) *</label>
                            <textarea name="sms_message" id="alertMessageText" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="form-actions" style="display:flex; gap:10px; flex-wrap:wrap;">
                            <button type="submit" name="send_bulk_sms" class="btn-primary-save"><i class="fa-solid fa-paper-plane"></i> Send SMS Alert</button>
                            <button type="button" onclick="speakAnnouncement()" class="btn-primary-save" style="background:#0f766e;"><i class="fa-solid fa-volume-high"></i> Play Voice Announcement</button>
                        </div>
                    </form>
                    <script>
                    function speakAnnouncement() {
                        const text = document.getElementById('alertMessageText').value.trim();
                        if (!text) { alert('Please enter a message first.'); return; }
                        if ('speechSynthesis' in window) {
                            window.speechSynthesis.cancel();
                            const u = new SpeechSynthesisUtterance(text);
                            u.rate = 0.95;
                            window.speechSynthesis.speak(u);
                        } else {
                            alert('Voice Text-to-Speech is not supported in this browser.');
                        }
                    }
                    </script>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Group</th><th>Recipients</th><th>Message</th><th>Status</th><th>Sent At</th></tr></thead>
                            <tbody>
                                <?php $logs = $conn->query("SELECT * FROM sms_logs ORDER BY id DESC LIMIT 20");
                                if ($logs) while($l = $logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$l['id']; ?></td>
                                        <td><?php echo htmlspecialchars($l['recipient_group']); ?></td>
                                        <td><?php echo htmlspecialchars($l['phone_numbers']); ?></td>
                                        <td><?php echo htmlspecialchars($l['message_text']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($l['status']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($l['sent_at']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ==================== USERS ==================== -->
            <?php elseif ($page == 'users'): ?>
                <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-users-gear"></i> Fayyadamtoota (User Accounts)</div></div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=users" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label">Username *</label><input type="text" name="new_username" class="form-control" required></div>
                            <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="new_fullname" class="form-control" required></div>
                            <div class="form-group">
                                <label class="form-label">Role *</label>
                                <select name="new_role" class="form-select">
                                    <option value="student">Student</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group"><label class="form-label">Linked Student/Teacher DB ID</label><input type="number" name="linked_id" class="form-control" placeholder="e.g. 1"></div>
                            <div class="form-group"><label class="form-label">Password *</label><input type="password" name="new_password" class="form-control" required></div>
                        </div>
                        <div class="form-actions"><button type="submit" name="submit_user" class="btn-primary-save"><i class="fa-solid fa-user-plus"></i> Create User</button></div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Linked ID</th><th>Reset Password</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $u_res = $conn->query("SELECT id, username, full_name, role, linked_id FROM users ORDER BY id DESC");
                                if ($u_res) while($u = $u_res->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo (int)$u['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($u['role']); ?></td>
                                        <td><?php echo htmlspecialchars($u['linked_id'] ?? '-'); ?></td>
                                        <td>
                                            <form action="?page=users" method="POST" style="display:flex; gap:6px; align-items:center;">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="target_user_id" value="<?php echo (int)$u['id']; ?>">
                                                <input type="password" name="reset_password" placeholder="New password" class="form-control" style="width:125px; padding:5px 8px; font-size:12px;" minlength="4" required>
                                                <button type="submit" name="reset_user_password" class="btn-primary-save" style="padding:5px 10px; font-size:12px;"><i class="fa-solid fa-key"></i> Reset</button>
                                            </form>
                                        </td>
                                        <td>
                                            <?php if ((int)$u['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
                                                <form action="?page=users" method="POST" style="display:inline;" onsubmit="return confirm('Delete user?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="delete_user_id" value="<?php echo (int)$u['id']; ?>">
                                                    <button type="submit" class="btn-logout" style="border:none; cursor:pointer; padding:5px 10px; font-size:12px;">Delete</button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color:#64748b; font-size:12px;">Current User</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

           <!-- ==================== SETTINGS ==================== -->
<?php elseif ($page == 'settings'): ?>
    <div class="card-banner"><div class="card-banner-title"><i class="fa-solid fa-gear"></i> Qindaa'ina Mana Barumsaa (Settings)</div></div>
    <div class="card-body">
        <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

        <form action="?page=settings" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">School Name *</label>
                    <input type="text" name="school_name" class="form-control" value="<?php echo htmlspecialchars($school_name); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Academic Year *</label>
                    <input type="text" name="academic_year" class="form-control" value="<?php echo htmlspecialchars($academic_year); ?>" required>
                </div>
            </div>

            <div style="margin-top:16px; padding:16px; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc; max-width:540px;">
                <label class="form-label"><i class="fa-solid fa-image"></i> Asxaa Mana Barumsaa (School Logo)</label>
                <div style="display:flex; align-items:center; gap:16px; margin-top:10px; flex-wrap:wrap;">
                    <img id="logoPreview"
                         src="<?php echo !empty($school_logo) ? htmlspecialchars($school_logo) : 'https://placeholder.com'; ?>"
                         alt="Logo Preview"
                         style="width:80px; height:80px; object-fit:cover; border-radius:50%; border:2px solid #0284c7; background:#fff; padding:3px;">
                    <div style="flex:1; min-width:220px;">
                        <input type="file" name="school_logo_file" accept="image/png, image/jpeg, image/webp" class="form-control" onchange="previewSelectedLogo(this)">
                        <p style="font-size:12px; color:#64748b; margin-top:6px;">PNG, JPG, or WEBP (Max 2MB). Updates login, header, and report cards.</p>
                        <?php if (!empty($school_logo)): ?>
                            <label style="display:inline-flex; align-items:center; gap:6px; margin-top:8px; font-size:12.5px; color:#dc2626; cursor:pointer;">
                                <input type="checkbox" name="remove_logo" value="1"> Remove custom logo
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="margin-top:18px;">
                <button type="submit" name="submit_settings" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
            </div>
        </form>

        <script>
        function previewSelectedLogo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('logoPreview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        </script>
    </div>

                <div class="card-body"><p>Page not found.</p></div>
            <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
