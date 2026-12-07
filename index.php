<?php
session_start();
require_once __DIR__ . '/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");

// ==========================================
// 1. CSRF & ROLE PERMISSIONS CONFIG
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security validation failed (Invalid CSRF Token).");
    }
}

// Define allowed pages per role
$role_permissions = [
    'admin'   => ['dashboard', 'class', 'section', 'subject', 'student_form', 'student_list', 'teacher_form', 'teacher_list', 'attendance', 'exams', 'mark_manage', 'result', 'promotion', 'voice_sms', 'users', 'settings'],
    'teacher' => ['dashboard', 'student_list', 'attendance', 'mark_manage', 'result'],
    'student' => ['dashboard', 'result']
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

// ==========================================
// 2. AUTHENTICATION (LOGIN / LOGOUT)
// ==========================================
$auth_error = "";

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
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
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['username']   = $username;
                $_SESSION['full_name']  = $user['full_name'];
                $_SESSION['user_role']  = $user['role'];
                $_SESSION['linked_id']  = $user['linked_id'];
                header("Location: index.php");
                exit();
            }
        }
        $stmt->close();
    }
    $auth_error = "Invalid username or password.";
}

// Fetch School Settings
$school_name = "Boreda Secondary School";
$academic_year = "2003–2027";
$set_res = $conn->query("SELECT school_name, academic_year FROM settings WHERE id = 1");
if ($set_res && $s_row = $set_res->fetch_assoc()) {
    $school_name = $s_row['school_name'];
    $academic_year = $s_row['academic_year'];
}

// Show Login Screen if Not Logged In
if (!isset($_SESSION['user_id'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="stylesheet" href="https://cloudflare.com">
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
            <i class="fa-solid fa-graduation-cap"></i>
            <h2><?php echo htmlspecialchars($school_name); ?></h2>
            <p style="font-size: 13px; opacity: 0.9; margin-top: 4px;">Staff & Student Portal</p>
        </div>
        <div class="login-body">
            <?php if (!empty($auth_error)): ?>
                <div class="alert-error"><?php echo htmlspecialchars($auth_error); ?></div>
            <?php endif; ?>
            <form method="POST" action="index.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login_submit" class="btn-login"><i class="fa-solid fa-right-to-bracket"></i> Sign In</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
exit();
endif;

// ==========================================
// 3. PAGE ACCESS GUARD & POST HANDLERS
// ==========================================
$current_role = $_SESSION['user_role'];
$page = $_GET['page'] ?? 'dashboard';

// Block unauthorized URL navigation
if (!has_permission($page)) {
    $page = 'unauthorized';
}

$msg = "";
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // ADMIN-ONLY ACTIONS
    if (isset($_POST['submit_class'])) {
        require_role(['admin']);
        $maqaa = trim($_POST['maqaa_daree'] ?? '');
        $stmt = $conn->prepare("INSERT INTO classes (maqaa_daree) VALUES (?)");
        $stmt->bind_param("s", $maqaa);
        $stmt->execute() ? $success_msg = "Class added!" : $msg = $stmt->error;
        $stmt->close();
    }

    if (isset($_POST['submit_user'])) {
        require_role(['admin']);
        $u_name = trim($_POST['new_username'] ?? '');
        $f_name = trim($_POST['new_fullname'] ?? '');
        $u_role = $_POST['new_role'] ?? 'student';
        $l_id   = trim($_POST['linked_id'] ?? '') ?: null;
        $p_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, full_name, password_hash, role, linked_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $u_name, $f_name, $p_hash, $u_role, $l_id);
        try {
            $stmt->execute();
            $success_msg = "User account created!";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $msg = "Error: Username '" . htmlspecialchars($u_name) . "' already exists. Please choose another.";
            } else {
                $msg = "Database error: " . $e->getMessage();
            }
        }
        $stmt->close();

    }

    if (isset($_POST['delete_student_id'])) {
        require_role(['admin']);
        $del_id = (int)$_POST['delete_student_id'];
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        header("Location: ?page=student_list&deleted=1");
        exit();
    }

    // ADMIN & TEACHER ACTIONS
    if (isset($_POST['submit_attendance'])) {
        require_role(['admin', 'teacher']);
        $guyyaa = $_POST['guyyaa'] ?? date('Y-m-d');
        if (!empty($_POST['status'])) {
            $stmt = $conn->prepare("INSERT INTO attendance (barataa_id, haala_hirmaannaa, guyyaa) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE haala_hirmaannaa = VALUES(haala_hirmaannaa)");
            foreach ($_POST['status'] as $b_id => $status) {
                $b_id = (int)$b_id;
                $stmt->bind_param("iss", $b_id, $status, $guyyaa);
                $stmt->execute();
            }
            $stmt->close();
            $success_msg = "Attendance saved successfully!";
        }
    }

    if (isset($_POST['submit_marks'])) {
        require_role(['admin', 'teacher']);
        $q_id = (int)($_POST['qorannoo_id'] ?? 0);
        $s_id = (int)($_POST['subject_id'] ?? 0);
        if (!empty($_POST['qabxii'])) {
            $stmt = $conn->prepare("INSERT INTO marks (qorannoo_id, barataa_id, subject_id, qabxii) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE qabxii = VALUES(qabxii)");
            foreach ($_POST['qabxii'] as $b_id => $qabxii_val) {
                if ($qabxii_val === "") continue;
                $b_id = (int)$b_id;
                $val = (float)$qabxii_val;
                $stmt->bind_param("iiid", $q_id, $b_id, $s_id, $val);
                $stmt->execute();
            }
            $stmt->close();
            $success_msg = "Marks saved successfully!";
        }
    }
    // (Keep your existing Section, Subject, Student, Teacher, Exam, Promotion, SMS, and Settings handlers here wrapped with require_role(['admin']);)
}
?>
<!-- DYNAMIC SIDEBAR -->
<nav class="sidebar">
    <?php if (has_permission('dashboard')): ?>
        <a class="<?php echo ($page == 'dashboard') ? 'active' : ''; ?>" href="?page=dashboard"><i class="fa-solid fa-house"></i> Dashboard</a>
    <?php endif; ?>
    <?php if (has_permission('class')): ?>
        <a class="<?php echo ($page == 'class') ? 'active' : ''; ?>" href="?page=class"><i class="fa-solid fa-graduation-cap"></i> Class</a>
    <?php endif; ?>
    <?php if (has_permission('section')): ?>
        <a class="<?php echo ($page == 'section') ? 'active' : ''; ?>" href="?page=section"><i class="fa-solid fa-users-rectangle"></i> Section</a>
    <?php endif; ?>
    <?php if (has_permission('subject')): ?>
        <a class="<?php echo ($page == 'subject') ? 'active' : ''; ?>" href="?page=subject"><i class="fa-solid fa-book-open"></i> Subject</a>
    <?php endif; ?>
    <?php if (has_permission('student_form')): ?>
        <a class="<?php echo ($page == 'student_form') ? 'active' : ''; ?>" href="?page=student_form"><i class="fa-solid fa-user-plus"></i> Student Form</a>
    <?php endif; ?>
    <?php if (has_permission('student_list')): ?>
        <a class="<?php echo ($page == 'student_list') ? 'active' : ''; ?>" href="?page=student_list"><i class="fa-solid fa-users"></i> Student List</a>
    <?php endif; ?>
    <?php if (has_permission('teacher_form')): ?>
        <a class="<?php echo ($page == 'teacher_form') ? 'active' : ''; ?>" href="?page=teacher_form"><i class="fa-solid fa-chalkboard-user"></i> Teacher Form</a>
    <?php endif; ?>
    <?php if (has_permission('teacher_list')): ?>
        <a class="<?php echo ($page == 'teacher_list') ? 'active' : ''; ?>" href="?page=teacher_list"><i class="fa-solid fa-user-tie"></i> Teacher List</a>
    <?php endif; ?>
    <?php if (has_permission('attendance')): ?>
        <a class="<?php echo ($page == 'attendance') ? 'active' : ''; ?>" href="?page=attendance"><i class="fa-solid fa-calendar-check"></i> Attendance</a>
    <?php endif; ?>
    <?php if (has_permission('exams')): ?>
        <a class="<?php echo ($page == 'exams') ? 'active' : ''; ?>" href="?page=exams"><i class="fa-solid fa-file-lines"></i> Exams</a>
    <?php endif; ?>
    <?php if (has_permission('mark_manage')): ?>
        <a class="<?php echo ($page == 'mark_manage') ? 'active' : ''; ?>" href="?page=mark_manage"><i class="fa-solid fa-chart-column"></i> Mark Manage</a>
    <?php endif; ?>
    <?php if (has_permission('result')): ?>
        <a class="<?php echo ($page == 'result') ? 'active' : ''; ?>" href="?page=result"><i class="fa-solid fa-trophy"></i> Result</a>
    <?php endif; ?>
    <?php if (has_permission('promotion')): ?>
        <a class="<?php echo ($page == 'promotion') ? 'active' : ''; ?>" href="?page=promotion"><i class="fa-solid fa-star"></i> Promotion</a>
    <?php endif; ?>
    <?php if (has_permission('voice_sms')): ?>
        <a class="<?php echo ($page == 'voice_sms') ? 'active' : ''; ?>" href="?page=voice_sms"><i class="fa-solid fa-comment-sms"></i> Voice / SMS</a>
    <?php endif; ?>
    <?php if (has_permission('users')): ?>
        <a class="<?php echo ($page == 'users') ? 'active' : ''; ?>" href="?page=users"><i class="fa-solid fa-user-shield"></i> User Roles</a>
    <?php endif; ?>
    <?php if (has_permission('settings')): ?>
        <a class="<?php echo ($page == 'settings') ? 'active' : ''; ?>" href="?page=settings"><i class="fa-solid fa-gear"></i> Settings</a>
    <?php endif; ?>
</nav>

<!-- ADD THIS CASE IN YOUR MAIN CONTENT SWITCH -->
<?php if ($page == 'unauthorized'): ?>
    <div class="card-banner" style="background: #991b1b;">
        <div class="card-banner-title"><i class="fa-solid fa-ban"></i> Access Denied (403)</div>
    </div>
    <div class="card-body">
        <div class="alert alert-error">
            Sorry <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>, your current role (<strong><?php echo strtoupper(htmlspecialchars($current_role)); ?></strong>) does not have permission to view this page.
        </div>
    </div>

<?php elseif ($page == 'users'): ?>
    <div class="card-banner">
        <div class="card-banner-title"><i class="fa-solid fa-user-shield"></i> User Role Management</div>
        <div class="banner-motto">Learn • Grow • Excel</div>
    </div>
    <div class="card-body">
        <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

        <form action="?page=users" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="new_fullname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="new_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Assign Role</label>
                    <select name="new_role" class="form-select" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Linked Student/Teacher ID (Optional)</label>
                    <input type="text" name="linked_id" class="form-control" placeholder="e.g. STU-101 or TCH-05">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit_user" class="btn-primary-save"><i class="fa-solid fa-user-plus"></i> Create User Account</button>
            </div>
        </form>

        <table class="data-table">
            <thead><tr><th>Username</th><th>Full Name</th><th>Role</th><th>Linked ID</th></tr></thead>
            <tbody>
                <?php $u_res = $conn->query("SELECT username, full_name, role, linked_id FROM users ORDER BY role ASC");
                if ($u_res) while($u = $u_res->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><span style="text-transform:uppercase; font-weight:700; color:#0284c7;"><?php echo htmlspecialchars($u['role']); ?></span></td>
                        <td><?php echo htmlspecialchars($u['linked_id'] ?? '-'); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php
if ($current_role === 'student' && !empty($_SESSION['linked_id'])) {
    $stmt = $conn->prepare("SELECT s.roll_no, s.maqaa_guutuu, s.daree, SUM(m.qabxii) as total_mark 
                            FROM students s LEFT JOIN marks m ON s.id = m.barataa_id 
                            WHERE s.roll_no = ? GROUP BY s.id");
    $stmt->bind_param("s", $_SESSION['linked_id']);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query("SELECT s.roll_no, s.maqaa_guutuu, s.daree, SUM(m.qabxii) as total_mark 
                         FROM students s LEFT JOIN marks m ON s.id = m.barataa_id 
                         GROUP BY s.id ORDER BY total_mark DESC");
}
?>
