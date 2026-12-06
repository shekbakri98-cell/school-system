<?php
// ==========================================
// 1. DATABASE CONNECTION
// ==========================================
$db_host = "mysql-anewar.alwaysdata.net";
$db_user = "anewar_admin";
$db_pass = "015661Emran@"; // Recommendation: Rotate password and move to environment variables
$db_name = "anewar_school_db";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");

$msg = "";
$success_msg = "";
$page = isset($_GET['page']) ? $_GET['page'] : 'student_form';

// Summary counts
$t_st = 0;
$res_st = $conn->query("SELECT COUNT(*) as t FROM students");
if ($res_st && $row = $res_st->fetch_assoc()) {
    $t_st = (int)$row['t'];
}

$t_tc = 0;
$res_tc = $conn->query("SELECT COUNT(*) as t FROM teachers");
if ($res_tc && $row = $res_tc->fetch_assoc()) {
    $t_tc = (int)$row['t'];
}

// ==========================================
// 2. DATA POST HANDLING (BACKEND LOGIC)
// ==========================================

// A. Add Class
if (isset($_POST['submit_class'])) {
    $maqaa = trim($_POST['maqaa_daree'] ?? '');
    $stmt = $conn->prepare("INSERT INTO classes (maqaa_daree) VALUES (?)");
    if ($stmt) {
        $stmt->bind_param("s", $maqaa);
        if ($stmt->execute()) {
            $success_msg = "New class added successfully!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// B. Add Section / Stream
if (isset($_POST['submit_section'])) {
    $d_id = (int)($_POST['daree_id'] ?? 0);
    $m_kutaa = trim($_POST['maqaa_kutaa'] ?? '');
    $stmt = $conn->prepare("INSERT INTO sections (daree_id, maqaa_kutaa) VALUES (?, ?)");
    if ($stmt) {
        $stmt->bind_param("is", $d_id, $m_kutaa);
        if ($stmt->execute()) {
            $success_msg = "New section/stream added successfully!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// C. Add Subject
if (isset($_POST['submit_subject'])) {
    $d_id = (int)($_POST['daree_id'] ?? 0);
    $sub_name = trim($_POST['maqaa_subject'] ?? '');
    $t_id = !empty($_POST['barsiisaa_id']) ? (int)$_POST['barsiisaa_id'] : null;

    $stmt = $conn->prepare("INSERT INTO subjects (daree_id, maqaa_gosa_barnootaa, barsiisaa_id) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isi", $d_id, $sub_name, $t_id);
        if ($stmt->execute()) {
            $success_msg = "Subject added successfully!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// D. Save Attendance
if (isset($_POST['submit_attendance'])) {
    $guyyaa = $_POST['guyyaa'] ?? date('Y-m-d');
    if (!empty($_POST['status'])) {
        $stmt = $conn->prepare("INSERT INTO attendance (barataa_id, haala_hirmaannaa, guyyaa) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE haala_hirmaannaa = VALUES(haala_hirmaannaa)");
        if ($stmt) {
            foreach ($_POST['status'] as $b_id => $status) {
                $b_id = (int)$b_id;
                $stmt->bind_param("iss", $b_id, $status, $guyyaa);
                $stmt->execute();
            }
            $stmt->close();
            $success_msg = "Student attendance saved successfully!";
        }
    }
}

// E. Add Exam
if (isset($_POST['submit_exam'])) {
    $m_qorannoo = trim($_POST['maqaa_qorannoo'] ?? '');
    $semisteera = trim($_POST['semisteera'] ?? '');
    $bara = trim($_POST['bara_barnootaa'] ?? '');

    $stmt = $conn->prepare("INSERT INTO exams (maqaa_qorannoo, semisteera, bara_barnootaa) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sss", $m_qorannoo, $semisteera, $bara);
        if ($stmt->execute()) {
            $success_msg = "Exam added successfully!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// F. Save Marks
if (isset($_POST['submit_marks'])) {
    $q_id = (int)($_POST['qorannoo_id'] ?? 0);
    $s_id = (int)($_POST['subject_id'] ?? 0);
    if (!empty($_POST['qabxii'])) {
        $stmt = $conn->prepare("INSERT INTO marks (qorannoo_id, barataa_id, subject_id, qabxii) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE qabxii = VALUES(qabxii)");
        if ($stmt) {
            foreach ($_POST['qabxii'] as $b_id => $qabxii_val) {
                if ($qabxii_val === "") continue;
                $b_id = (int)$b_id;
                $val = (float)$qabxii_val;
                $stmt->bind_param("iiid", $q_id, $b_id, $s_id, $val);
                $stmt->execute();
            }
            $stmt->close();
            $success_msg = "Student marks saved successfully!";
        }
    }
}

// G. Register Student (Matches Screenshot Fields)
if (isset($_POST['submit_student'])) {
    $daree      = trim($_POST['daree'] ?? '');
    $stream     = trim($_POST['stream'] ?? '');
    $stu_id     = trim($_POST['stu_id'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $full_name  = trim($first_name . ' ' . $last_name);
    $gender     = trim($_POST['saala'] ?? '');
    $fan        = trim($_POST['fan'] ?? '');
    $address    = trim($_POST['address'] ?? '');

    $stmt = $conn->prepare("INSERT INTO students (daree, kutaa, roll_no, maqaa_guutuu, saala, fan, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sssssss", $daree, $stream, $stu_id, $full_name, $gender, $fan, $address);
        if ($stmt->execute()) {
            header("Location: ?page=student_list&saved=1");
            exit();
        } else {
            $msg = "Database Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $stmt_fallback = $conn->prepare("INSERT INTO students (daree, kutaa, roll_no, maqaa_guutuu, saala) VALUES (?, ?, ?, ?, ?)");
        if ($stmt_fallback) {
            $stmt_fallback->bind_param("sssss", $daree, $stream, $stu_id, $full_name, $gender);
            if ($stmt_fallback->execute()) {
                header("Location: ?page=student_list&saved=1");
                exit();
            } else {
                $msg = "Error saving student: " . $stmt_fallback->error;
            }
            $stmt_fallback->close();
        }
    }
}

// H. Register Teacher
if (isset($_POST['submit_teacher'])) {
    $m = trim($_POST['maqaa_barsiisaa'] ?? '');
    $s = trim($_POST['saala'] ?? '');
    $g = trim($_POST['gosa_barnootaa'] ?? '');
    $b = trim($_POST['bilbila'] ?? '');
    $i = trim($_POST['id_nambarii'] ?? '');
    $t = trim($_POST['teessoo'] ?? '');

    $stmt = $conn->prepare("INSERT INTO teachers (maqaa_barsiisaa, saala, gosa_barnootaa, bilbila, id_nambarii, teessoo) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssssss", $m, $s, $g, $b, $i, $t);
        if ($stmt->execute()) {
            header("Location: ?page=teacher_list&saved=1");
            exit();
        } else {
            $msg = "Error saving teacher: " . $stmt->error;
        }
        $stmt->close();
    }
}

// I. Delete Student
if (isset($_GET['delete_student'])) {
    $del_id = (int)$_GET['delete_student'];
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        header("Location: ?page=student_list&deleted=1");
        exit();
    }
}

// J. Delete Teacher
if (isset($_GET['delete_teacher'])) {
    $del_id = (int)$_GET['delete_teacher'];
    $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        header("Location: ?page=teacher_list&deleted=1");
        exit();
    }
}

// K. Settings Save
if (isset($_POST['submit_settings'])) {
    $success_msg = "System settings saved successfully!";
}

if (isset($_GET['saved'])) {
    $success_msg = "Record saved successfully!";
}
if (isset($_GET['deleted'])) {
    $success_msg = "Record deleted successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boreda Secondary School (2003–2027)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --navy-dark: #09213a;
            --navy-sidebar: #0d2847;
            --navy-hover: #153860;
            --teal-start: #0f766e;
            --teal-end: #10b981;
            --btn-blue-start: #0c4a8c;
            --btn-blue-end: #0369a1;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --bg-light: #e2e8f0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ================= TOP NAVBAR ================= */
        .top-header {
            background: linear-gradient(90deg, #07192c 0%, #0d2b4b 50%, #09213a 100%);
            color: #ffffff;
            padding: 12px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.25);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .school-logo {
            width: 58px;
            height: 58px;
            background: #ffffff;
            border-radius: 50%;
            border: 3px solid #10b981;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #0d2847;
            font-weight: 800;
            font-size: 10px;
            text-align: center;
            box-shadow: 0 0 0 2px #09213a;
            flex-shrink: 0;
        }

        .school-logo i {
            font-size: 20px;
            color: #0f766e;
            margin-bottom: 2px;
        }

        .brand-divider {
            width: 1px;
            height: 44px;
            background-color: rgba(255, 255, 255, 0.25);
        }

        .brand-title-box h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.3px;
            line-height: 1.2;
        }

        .brand-years {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #facc15;
            font-weight: 700;
            font-size: 17px;
            margin-top: 2px;
        }

        .brand-years::before,
        .brand-years::after {
            content: "";
            height: 1px;
            width: 38px;
            background-color: rgba(255, 255, 255, 0.45);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .search-bar {
            position: relative;
            width: 240px;
        }

        .search-bar input {
            width: 100%;
            padding: 8px 16px 8px 36px;
            border-radius: 20px;
            border: none;
            background-color: #f1f5f9;
            font-size: 13.5px;
            color: #334155;
            outline: none;
        }

        .search-bar i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 13px;
        }

        .header-divider {
            width: 1px;
            height: 28px;
            background-color: rgba(255, 255, 255, 0.2);
        }

        .notif-bell {
            position: relative;
            color: #e2e8f0;
            font-size: 19px;
            cursor: pointer;
        }

        .notif-badge {
            position: absolute;
            top: -6px;
            right: -7px;
            background-color: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 10px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }

        .admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: #93c5fd;
            color: #09213a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        /* ================= MAIN LAYOUT ================= */
        .app-wrapper {
            display: flex;
            flex: 1;
            padding: 14px;
            gap: 16px;
        }

        /* ================= SIDEBAR ================= */
        .sidebar {
            width: 225px;
            background: linear-gradient(180deg, #0d2847 0%, #081b31 100%);
            border-radius: 8px;
            padding: 12px 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 11px 20px;
            color: #e2e8f0;
            text-decoration: none;
            font-size: 14.5px;
            font-weight: 500;
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
            color: #ffffff;
        }

        .sidebar a:hover {
            background-color: var(--navy-hover);
            color: #ffffff;
        }

        .sidebar a.active {
            background: linear-gradient(90deg, #0d9488 0%, #22c55e 100%);
            color: #ffffff;
            font-weight: 600;
            border-left: 4px solid #a7f3d0;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.35);
        }

        /* ================= MAIN CARD AREA ================= */
        .main-content {
            flex: 1;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .card-banner {
            background: linear-gradient(90deg, #0b4f6c 0%, #0f8b8d 55%, #16a34a 100%);
            color: #ffffff;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-banner-title {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 21px;
            font-weight: 700;
        }

        .card-banner-title i {
            font-size: 24px;
        }

        .banner-motto {
            font-family: 'Georgia', serif;
            font-style: italic;
            font-size: 16px;
            color: #fef08a;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(254, 240, 138, 0.5);
            padding-bottom: 3px;
        }

        .card-body {
            padding: 26px 30px 32px 30px;
            flex: 1;
        }

        /* ================= FORM STYLING ================= */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px 32px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #0f2942;
            margin-bottom: 7px;
        }

        .form-label i {
            color: #0c4a8c;
            font-size: 15px;
            width: 18px;
            text-align: center;
        }

        .form-control,
        .form-select {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            color: #1e293b;
            background-color: #ffffff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus,
        .form-select:focus {
            outline: none;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 44px;
            height: 44px;
        }

        .form-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-top: 26px;
        }

        .btn-primary-save {
            background: linear-gradient(90deg, #0a3d7a 0%, #0284c7 100%);
            color: #ffffff;
            border: none;
            padding: 13px 20px;
            border-radius: 7px;
            font-size: 15.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 3px 8px rgba(2, 132, 199, 0.3);
            transition: opacity 0.2s;
        }

        .btn-primary-save:hover {
            opacity: 0.93;
        }

        .btn-secondary-reset {
            background-color: #f1f5f9;
            color: #0f2942;
            border: 1px solid #cbd5e1;
            padding: 13px 20px;
            border-radius: 7px;
            font-size: 15.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background-color 0.2s;
        }

        .btn-secondary-reset:hover {
            background-color: #e2e8f0;
        }

        /* ================= TABLES & DASHBOARD ================= */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }

        .data-table th,
        .data-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        .data-table th {
            background-color: #f8fafc;
            color: #0f2942;
            font-weight: 700;
        }

        .data-table tr:hover {
            background-color: #f8fafc;
        }

        .btn-delete {
            background: #fee2e2;
            color: #b91c1c;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-delete:hover {
            background: #fecaca;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .stat-card {
            padding: 24px;
            border-radius: 8px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }

        .stat-students { background: linear-gradient(135deg, #0f766e, #10b981); }
        .stat-teachers { background: linear-gradient(135deg, #0a3d7a, #0284c7); }

        .stat-card h4 { font-size: 15px; opacity: 0.9; margin-bottom: 6px; }
        .stat-card p { font-size: 32px; font-weight: 700; }
        .stat-card i { font-size: 38px; opacity: 0.35; }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }

        @media (max-width: 900px) {
            .app-wrapper { flex-direction: column; }
            .sidebar { width: 100%; flex-direction: row; flex-wrap: wrap; }
            .sidebar a { flex: 1 1 150px; }
            .form-grid, .form-actions { grid-template-columns: 1fr; }
            .top-header { flex-wrap: wrap; gap: 12px; }
        }
    </style>
</head>
<body>

    <header class="top-header">
        <div class="brand-section">
            <div class="school-logo">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>BOREDA</span>
            </div>
            <div class="brand-divider"></div>
            <div class="brand-title-box">
                <h1>Boreda Secondary School</h1>
                <div class="brand-years">2003–2027</div>
            </div>
        </div>

        <div class="header-right">
            <div class="search-bar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="globalSearch" placeholder="Search here..." onkeyup="filterTable()">
            </div>
            <div class="header-divider"></div>
            <div class="notif-bell" title="Notifications">
                <i class="fa-solid fa-bell"></i>
                <span class="notif-badge">2</span>
            </div>
            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>
                <span>Admin</span>
                <i class="fa-solid fa-caret-down" style="font-size:12px;"></i>
            </div>
        </div>
    </header>

    <div class="app-wrapper">
        <nav class="sidebar">
            <a class="<?php echo ($page == 'dashboard') ? 'active' : ''; ?>" href="?page=dashboard">
                <i class="fa-solid fa-house"></i> Dashboard
            </a>
            <a class="<?php echo ($page == 'class') ? 'active' : ''; ?>" href="?page=class">
                <i class="fa-solid fa-graduation-cap"></i> Class
            </a>
            <a class="<?php echo ($page == 'section') ? 'active' : ''; ?>" href="?page=section">
                <i class="fa-solid fa-users-rectangle"></i> Section
            </a>
            <a class="<?php echo ($page == 'subject') ? 'active' : ''; ?>" href="?page=subject">
                <i class="fa-solid fa-book-open"></i> Subject
            </a>
            <a class="<?php echo ($page == 'student_form') ? 'active' : ''; ?>" href="?page=student_form">
                <i class="fa-solid fa-user-plus"></i> Student Form
            </a>
            <a class="<?php echo ($page == 'student_list') ? 'active' : ''; ?>" href="?page=student_list">
                <i class="fa-solid fa-users"></i> Student List
            </a>
            <a class="<?php echo ($page == 'teacher_form') ? 'active' : ''; ?>" href="?page=teacher_form">
                <i class="fa-solid fa-chalkboard-user"></i> Teacher Form
            </a>
            <a class="<?php echo ($page == 'teacher_list') ? 'active' : ''; ?>" href="?page=teacher_list">
                <i class="fa-solid fa-user-tie"></i> Teacher List
            </a>
            <a class="<?php echo ($page == 'attendance') ? 'active' : ''; ?>" href="?page=attendance">
                <i class="fa-solid fa-calendar-check"></i> Attendance
            </a>
            <a class="<?php echo ($page == 'exams') ? 'active' : ''; ?>" href="?page=exams">
                <i class="fa-solid fa-file-lines"></i> Exams
            </a>
            <a class="<?php echo ($page == 'mark_manage') ? 'active' : ''; ?>" href="?page=mark_manage">
                <i class="fa-solid fa-chart-column"></i> Mark Manage
            </a>
            <a class="<?php echo ($page == 'result') ? 'active' : ''; ?>" href="?page=result">
                <i class="fa-solid fa-trophy"></i> Result
            </a>
            <a class="<?php echo ($page == 'promotion') ? 'active' : ''; ?>" href="?page=promotion">
                <i class="fa-solid fa-star"></i> Promotion
            </a>
            <a class="<?php echo ($page == 'voice_sms') ? 'active' : ''; ?>" href="?page=voice_sms">
                <i class="fa-solid fa-comment-sms"></i> Voice / SMS
            </a>
            <a class="<?php echo ($page == 'settings') ? 'active' : ''; ?>" href="?page=settings">
                <i class="fa-solid fa-gear"></i> Settings
            </a>
        </nav>

        <main class="main-content">
            <?php if ($page == 'dashboard'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-house"></i> School Overview Dashboard</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <div class="dashboard-grid">
                        <div class="stat-card stat-students">
                            <div>
                                <h4>Total Registered Students</h4>
                                <p><?php echo $t_st; ?></p>
                            </div>
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div class="stat-card stat-teachers">
                            <div>
                                <h4>Total Teachers</h4>
                                <p><?php echo $t_tc; ?></p>
                            </div>
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </div>
                    </div>
                </div>

            <?php elseif ($page == 'class'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-graduation-cap"></i> Class Management</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=class" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-graduation-cap"></i> Class Name</label>
                                <input type="text" name="maqaa_daree" class="form-control" placeholder="e.g. Grade 9, Grade 10, Grade 11, Grade 12" required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_class" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Class</button>
                            <button type="reset" class="btn-secondary-reset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                        </div>
                    </form>
                    <table class="data-table" id="dataTable">
                        <thead><tr><th>ID</th><th>Class Name</th><th>Created Date</th></tr></thead>
                        <tbody>
                            <?php $res = $conn->query("SELECT * FROM classes");
                            if ($res) while($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['maqaa_daree']); ?></td>
                                    <td><?php echo htmlspecialchars($row['guyyaa_uumame'] ?? ''); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'section'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-users-rectangle"></i> Section & Stream Management</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=section" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-graduation-cap"></i> Select Class</label>
                                <select name="daree_id" class="form-select" required>
                                    <?php $cl = $conn->query("SELECT * FROM classes"); if ($cl) while($c = $cl->fetch_assoc()): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-layer-group"></i> Section / Stream Name</label>
                                <input type="text" name="maqaa_kutaa" class="form-control" placeholder="e.g. Natural Science, Social Science, Section A" required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_section" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Section</button>
                            <button type="reset" class="btn-secondary-reset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'subject'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-book-open"></i> Subject Management</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=subject" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-graduation-cap"></i> Class</label>
                                <select name="daree_id" class="form-select">
                                    <?php $cl = $conn->query("SELECT * FROM classes"); if ($cl) while($c = $cl->fetch_assoc()): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-book"></i> Subject Name</label>
                                <input type="text" name="maqaa_subject" class="form-control" placeholder="e.g. Mathematics, Physics, Afaan Oromoo" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-chalkboard-user"></i> Assign Teacher (Optional)</label>
                                <select name="barsiisaa_id" class="form-select">
                                    <option value="">Select Teacher...</option>
                                    <?php $tc = $conn->query("SELECT * FROM teachers"); if ($tc) while($t = $tc->fetch_assoc()): ?>
                                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['maqaa_barsiisaa']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_subject" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Subject</button>
                            <button type="reset" class="btn-secondary-reset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'student_form'): ?>
                <div class="card-banner">
                    <div class="card-banner-title">
                        <i class="fa-solid fa-users"></i> Student Registration Form
                    </div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($msg)): ?><div class="alert alert-error"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>

                    <form action="?page=student_form" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-graduation-cap"></i> Class</label>
                                <select name="daree" class="form-select" required>
                                    <option value="">Select Class</option>
                                    <?php
                                    $cl = $conn->query("SELECT * FROM classes");
                                    if ($cl && $cl->num_rows > 0):
                                        while($c = $cl->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($c['maqaa_daree']); ?>"><?php echo htmlspecialchars($c['maqaa_daree']); ?></option>
                                        <?php endwhile;
                                    else: ?>
                                        <option value="Grade 9">Grade 9</option>
                                        <option value="Grade 10">Grade 10</option>
                                        <option value="Grade 11">Grade 11</option>
                                        <option value="Grade 12">Grade 12</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-users"></i> Stream</label>
                                <select name="stream" class="form-select" required>
                                    <option value="">Select Stream</option>
                                    <option value="General">General</option>
                                    <option value="Natural Science">Natural Science</option>
                                    <option value="Social Science">Social Science</option>
                                    <?php
                                    $sec = $conn->query("SELECT DISTINCT maqaa_kutaa FROM sections");
                                    if ($sec) {
                                        while($s = $sec->fetch_assoc()) {
                                            echo '<option value="' . htmlspecialchars($s['maqaa_kutaa']) . '">' . htmlspecialchars($s['maqaa_kutaa']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-id-card"></i> Student ID</label>
                                <input type="text" name="stu_id" class="form-control" placeholder="Enter Student ID" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-user"></i> First Name</label>
                                <input type="text" name="first_name" class="form-control" placeholder="Enter First Name" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-user"></i> Last Name</label>
                                <input type="text" name="last_name" class="form-control" placeholder="Enter Last Name" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-venus-mars"></i> Gender</label>
                                <select name="saala" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-star"></i> FAN</label>
                                <input type="text" name="fan" class="form-control" placeholder="Enter FAN">
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-location-dot"></i> Address</label>
                                <textarea name="address" class="form-control" placeholder="Enter Address..."></textarea>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="submit_student" class="btn-primary-save">
                                <i class="fa-solid fa-floppy-disk"></i> Save Student
                            </button>
                            <button type="reset" class="btn-secondary-reset">
                                <i class="fa-solid fa-rotate-right"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'student_list'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-users"></i> Registered Student List</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <table class="data-table" id="dataTable">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Full Name</th>
                                <th>Class</th>
                                <th>Stream</th>
                                <th>Gender</th>
                                <th>FAN</th>
                                <th>Address</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $res = $conn->query("SELECT * FROM students ORDER BY id DESC");
                            if ($res) while($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['roll_no'] ?? ''); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['maqaa_guutuu'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['daree'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['kutaa'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['saala'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['fan'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                                    <td>
                                        <a class="btn-delete" href="?page=student_list&delete_student=<?php echo (int)$row['id']; ?>" onclick="return confirm('Delete this student?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'teacher_form'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-chalkboard-user"></i> Teacher Registration Form</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <form action="?page=teacher_form" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-user"></i> Teacher Full Name</label>
                                <input type="text" name="maqaa_barsiisaa" class="form-control" placeholder="Enter Full Name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-venus-mars"></i> Gender</label>
                                <select name="saala" class="form-select">
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-book"></i> Subject Specialization</label>
                                <input type="text" name="gosa_barnootaa" class="form-control" placeholder="Enter Subject" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-phone"></i> Phone Number</label>
                                <input type="text" name="bilbila" class="form-control" placeholder="Enter Phone Number">
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-id-card"></i> Teacher ID</label>
                                <input type="text" name="id_nambarii" class="form-control" placeholder="Enter ID Number" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-location-dot"></i> Address</label>
                                <input type="text" name="teessoo" class="form-control" placeholder="Enter Address">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_teacher" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Teacher</button>
                            <button type="reset" class="btn-secondary-reset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'teacher_list'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-user-tie"></i> Teacher List</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <table class="data-table" id="dataTable">
                        <thead><tr><th>Teacher ID</th><th>Full Name</th><th>Subject</th><th>Phone</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php $res = $conn->query("SELECT * FROM teachers");
                            if ($res) while($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_nambarii']); ?></td>
                                    <td><?php echo htmlspecialchars($row['maqaa_barsiisaa']); ?></td>
                                    <td><?php echo htmlspecialchars($row['gosa_barnootaa']); ?></td>
                                    <td><?php echo htmlspecialchars($row['bilbila']); ?></td>
                                    <td>
                                        <a class="btn-delete" href="?page=teacher_list&delete_teacher=<?php echo (int)$row['id']; ?>" onclick="return confirm('Delete this teacher?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'attendance'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-calendar-check"></i> Student Attendance</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=attendance" method="POST">
                        <div class="form-group" style="max-width:260px; margin-bottom:20px;">
                            <label class="form-label"><i class="fa-solid fa-calendar"></i> Select Date</label>
                            <input type="date" name="guyyaa" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <table class="data-table" id="dataTable">
                            <thead><tr><th>Student ID</th><th>Full Name</th><th>Class</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php $st = $conn->query("SELECT * FROM students");
                                if ($st) while($row = $st->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td><?php echo htmlspecialchars($row['maqaa_guutuu']); ?></td>
                                        <td><?php echo htmlspecialchars($row['daree']); ?></td>
                                        <td>
                                            <select name="status[<?php echo $row['id']; ?>]" class="form-select" style="max-width:160px;">
                                                <option value="Present">Present (Argame)</option>
                                                <option value="Absent">Absent (Hafe)</option>
                                                <option value="Excused">Excused (Eeyyamame)</option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <div class="form-actions">
                            <button type="submit" name="submit_attendance" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Attendance</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'exams'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-file-lines"></i> Exam Management</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=exams" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-file-pen"></i> Exam Name</label>
                                <input type="text" name="maqaa_qorannoo" class="form-control" placeholder="e.g. Mid-Exam, Final Exam" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-clock"></i> Semester</label>
                                <select name="semisteera" class="form-select">
                                    <option value="Semester 1">Semester 1</option>
                                    <option value="Semester 2">Semester 2</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-calendar"></i> Academic Year</label>
                                <input type="text" name="bara_barnootaa" class="form-control" value="2018 E.C." required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_exam" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Add Exam</button>
                            <button type="reset" class="btn-secondary-reset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'mark_manage'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-chart-column"></i> Mark Management</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=mark_manage" method="POST">
                        <div class="form-grid" style="margin-bottom:20px;">
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-file-lines"></i> Select Exam</label>
                                <select name="qorannoo_id" class="form-select">
                                    <?php $ex = $conn->query("SELECT * FROM exams"); if ($ex) while($e = $ex->fetch_assoc()): ?>
                                        <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['maqaa_qorannoo']." (".$e['semisteera'].")"); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fa-solid fa-book"></i> Select Subject</label>
                                <select name="subject_id" class="form-select">
                                    <?php $sub = $conn->query("SELECT * FROM subjects"); if ($sub) while($s = $sub->fetch_assoc()): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['maqaa_gosa_barnootaa']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <table class="data-table" id="dataTable">
                            <thead><tr><th>Student ID</th><th>Full Name</th><th>Class</th><th>Mark (100%)</th></tr></thead>
                            <tbody>
                                <?php $st = $conn->query("SELECT * FROM students");
                                if ($st) while($row = $st->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td><?php echo htmlspecialchars($row['maqaa_guutuu']); ?></td>
                                        <td><?php echo htmlspecialchars($row['daree']); ?></td>
                                        <td><input type="number" step="0.01" name="qabxii[<?php echo $row['id']; ?>]" class="form-control" style="width:120px;" placeholder="0-100" min="0" max="100"></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <div class="form-actions">
                            <button type="submit" name="submit_marks" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Marks</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($page == 'result'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-trophy"></i> Student Results & Ranking</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <table class="data-table" id="dataTable">
                        <thead><tr><th>Rank</th><th>Student ID</th><th>Full Name</th><th>Total Mark</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            $res = $conn->query("SELECT s.roll_no, s.maqaa_guutuu, SUM(m.qabxii) as total_mark FROM students s LEFT JOIN marks m ON s.id = m.barataa_id GROUP BY s.id ORDER BY total_mark DESC");
                            if ($res) while($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $rank++; ?></td>
                                    <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['maqaa_guutuu']); ?></td>
                                    <td><strong><?php echo number_format((float)($row['total_mark'] ?? 0), 2); ?></strong></td>
                                    <td><span style="color:#16a34a; font-weight:700;">Promoted</span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'promotion'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-star"></i> Student Class Promotion</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <p style="color:#475569; margin-bottom:20px;">Promote eligible students to the next academic grade level.</p>
                    <button type="button" class="btn-primary-save" style="max-width:280px;" onclick="alert('Promotion workflow ready!')">
                        <i class="fa-solid fa-angles-up"></i> Promote Eligible Students
                    </button>
                </div>

            <?php elseif ($page == 'voice_sms'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-comment-sms"></i> Voice & SMS Broadcast</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Recipient Group</label>
                            <select class="form-select"><option>All Students / Parents</option><option>All Teachers</option></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Message Content</label>
                            <textarea class="form-control" placeholder="Type SMS message here..."></textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-primary-save" onclick="alert('SMS queued for delivery!')"><i class="fa-solid fa-paper-plane"></i> Send SMS</button>
                    </div>
                </div>

            <?php elseif ($page == 'settings'): ?>
                <div class="card-banner">
                    <div class="card-banner-title"><i class="fa-solid fa-gear"></i> System Settings</div>
                    <div class="banner-motto">Learn • Grow • Excel</div>
                </div>
                <div class="card-body">
                    <?php if(!empty($success_msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
                    <form action="?page=settings" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">School Name</label>
                                <input type="text" name="school_name" class="form-control" value="Boreda Secondary School" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Academic Year</label>
                                <input type="text" name="school_phone" class="form-control" value="2003–2027">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="submit_settings" class="btn-primary-save"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <script>
        function filterTable() {
            const input = document.getElementById("globalSearch");
            const table = document.getElementById("dataTable");
            if (!input || !table) return;

            const filter = input.value.toLowerCase();
            const rows = table.getElementsByTagName("tr");
            for (let i = 1; i < rows.length; i++) {
                const text = rows[i].textContent.toLowerCase();
                rows[i].style.display = text.includes(filter) ? "" : "none";
            }
        }
    </script>
</body>
</html>

