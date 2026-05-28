<?php
session_start();
include("conn.php");

// ================= AUTH CHECK (TEACHER ONLY) =================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower($_SESSION['role']) !== 'teacher'
) {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

//  FETCH TEACHER DATA FOR SIDEBAR (UI ONLY)
$user_query = mysqli_prepare($conn, "SELECT name, email FROM users WHERE id=?");
mysqli_stmt_bind_param($user_query, "i", $teacher_id);
mysqli_stmt_execute($user_query);
$user_result = mysqli_stmt_get_result($user_query);
$user = mysqli_fetch_assoc($user_result);

// ================= FILTER =================
$date_filter = "";
if (isset($_GET['date']) && !empty($_GET['date'])) {
    $date_filter = $_GET['date'];
}

// ================= FETCH DATA =================
if ($date_filter != "") {
    $stmt = $conn->prepare("
        SELECT a.*, u.name 
        FROM attendance a
        JOIN users u ON a.student_id = u.id
        WHERE a.date = ?
        ORDER BY a.date DESC
    ");
    $stmt->bind_param("s", $date_filter);
} else {
    $stmt = $conn->prepare("
        SELECT a.*, u.name 
        FROM attendance a
        JOIN users u ON a.student_id = u.id
        ORDER BY a.date DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

// ================= STATS =================
$total = 0;
$present = 0;
$absent = 0;

$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
    $total++;

    if (strtolower($row['status']) === 'present') {
        $present++;
    } else {
        $absent++;
    }
}

$percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Logs | Attend</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-base: #050505;
            --primary-accent: #10B981;
            --danger-accent: #ef4444;
            --info-accent: #38bdf8;
            --warning-accent: #f59e0b;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --glass-bg: rgba(20, 20, 25, 0.45);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-hover: rgba(30, 30, 35, 0.6);
            --input-bg: rgba(255, 255, 255, 0.05);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-base);
            color: var(--text-main);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* --- Ambient Background Shapes --- */
        .shape {
            position: fixed;
            filter: blur(90px);
            z-index: -1;
            border-radius: 50%;
            animation: floatShape 15s infinite alternate ease-in-out;
        }

        .shape-1 {
            width: 400px;
            height: 400px;
            background: rgba(16, 185, 129, 0.15);
            top: -100px;
            left: -100px;
        }

        .shape-2 {
            width: 350px;
            height: 350px;
            background: rgba(14, 165, 233, 0.1);
            bottom: 100px;
            right: -50px;
            animation-delay: -5s;
        }

        @keyframes floatShape {
            0% {
                transform: translate(0, 0);
            }

            100% {
                transform: translate(30px, 50px);
            }
        }

        /* --- Animations --- */
        .animate-fade-up {
            opacity: 0;
            transform: translateY(20px);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes slideUpFade {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .delay-1 {
            animation-delay: 0.1s;
        }

        .delay-2 {
            animation-delay: 0.2s;
        }

        .delay-3 {
            animation-delay: 0.3s;
        }

        /* --- Layout --- */
        .wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
            align-items: stretch;
        }

        /* --- Sidebar Desktop --- */
        .sidebar-desktop {
            min-width: 260px;
            max-width: 260px;
            background: rgba(15, 15, 20, 0.95);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border-right: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 1000;
        }

        .sidebar-brand {
            padding: 24px;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid var(--glass-border);
            text-decoration: none;
        }

        .sidebar-brand img {
            width: 28px;
            filter: drop-shadow(2px 4px 6px black);
        }

        .nav-links {
            padding: 20px 12px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-link-custom {
            padding: 12px 16px;
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .nav-link-custom:hover {
            background: var(--glass-hover);
            color: var(--text-main);
        }

        .nav-link-custom.active {
            background: rgba(16, 185, 129, 0.15);
            color: var(--primary-accent);
            border-color: rgba(16, 185, 129, 0.3);
            font-weight: 600;
        }

        .nav-link-custom i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* --- Main Content & Glass Cards --- */
        .main-content {
            flex-grow: 1;
            padding: 32px;
            max-width: calc(100vw - 260px);
        }

        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 25px;
            height: 100%;
        }

        /* --- Stats Card --- */
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 15px;
        }

        .icon-primary {
            background: rgba(56, 189, 248, 0.15);
            color: var(--info-accent);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        .icon-success {
            background: rgba(16, 185, 129, 0.15);
            color: var(--primary-accent);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .icon-danger {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger-accent);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .icon-warning {
            background: rgba(245, 158, 11, 0.15);
            color: var(--warning-accent);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.2;
            color: var(--text-main);
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* --- Form Inputs (Dark Theme) --- */
        .form-label {
            font-weight: 500;
            color: var(--text-main);
            font-size: 0.9rem;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .form-control {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 12px 16px;
            color: var(--text-main);
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary-accent);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
            outline: none;
            color: #fff;
        }

        .form-control[type="date"] {
            color-scheme: dark;
        }

        .btn-primary-custom {
            background: rgba(56, 189, 248, 0.15);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: var(--info-accent);
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            height: 100%;
        }

        .btn-primary-custom:hover {
            background: var(--info-accent);
            color: #fff;
            transform: translateY(-2px);
        }

        /* --- Table Styling --- */
        .table {
            color: var(--text-main);
            margin-bottom: 0;
        }

        .table th {
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-muted);
            border-bottom: 1px solid var(--glass-border);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            background: transparent;
            border-bottom: 1px solid var(--glass-border);
            vertical-align: middle;
            padding: 16px;
            font-size: 0.95rem;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        .avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
            background: rgba(56, 189, 248, 0.15);
            color: var(--info-accent);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        /* --- Badges & Buttons --- */
        .badge-status {
            padding: 6px 12px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .badge-active {
            background: rgba(16, 185, 129, 0.15);
            color: var(--primary-accent);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .badge-inactive {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger-accent);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* --- Sidebar Avatar --- */
        .avatar-sidebar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            border: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
        }

        /* --- Mobile Navbar & Offcanvas --- */
        .mobile-nav {
            display: none;
            background: rgba(5, 5, 5, 0.7);
            backdrop-filter: blur(20px);
            padding: 16px 24px;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--glass-border);
            z-index: 1000;
        }

        .custom-offcanvas {
            background: rgba(15, 15, 20, 0.95) !important;
            backdrop-filter: blur(25px);
            border-right: 1px solid var(--glass-border);
            color: var(--text-main);
        }

        .btn-logout {
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 12px;
            padding: 12px;
            transition: all 0.3s;
            font-weight: 500;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #fff;
            transform: translateY(-2px);
        }

        @media (max-width: 991.98px) {
            .sidebar-desktop {
                display: none;
            }

            .mobile-nav {
                display: flex;
            }

            .main-content {
                padding: 24px 16px;
                max-width: 100vw;
            }
        }
    </style>
</head>

<body>

    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>

    <div class="mobile-nav sticky-top">
        <a href="teacherdashboard.php" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"
                style="width: 24px; filter: invert(1);">
            <h5 class="mb-0 fw-bold">Attend</h5>
        </a>
        <button class="btn btn-sm text-white"
            style="background: rgba(255,255,255,0.08); border: 1px solid var(--glass-border);" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="offcanvas offcanvas-start custom-offcanvas shadow-lg" tabindex="-1" id="sidebarOffcanvas">
        <div class="offcanvas-header p-4 border-bottom" style="border-color: var(--glass-border) !important;">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"
                    style="width: 24px; filter: invert(1);"> Attend
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <div class="p-3">
                <div class="text-center rounded py-2 fw-medium"
                    style="background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase;">
                    Teacher Panel
                </div>
            </div>
            <div class="nav-links mt-0">
                <a href="teacherdashboard.php" class="nav-link-custom"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark
                    Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom active"><i class="fas fa-calendar-alt"></i> View
                    Attendance</a>
            </div>
            <div class="p-4 mt-auto">
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-2"></i> Secure Logout</a>
            </div>
        </div>
    </div>

    <div class="wrapper">

        <nav class="sidebar-desktop d-none d-lg-flex">
            <a href="teacherdashboard.php" class="sidebar-brand">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"> Attend
            </a>

            <div class="px-3 py-4">
                <div class="text-center rounded py-2 fw-medium"
                    style="background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); font-size: 0.8rem; letter-spacing: 1px; text-transform: uppercase;">
                    Teacher Panel
                </div>
            </div>

            <div class="nav-links">
                <a href="teacherdashboard.php" class="nav-link-custom"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark
                    Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom active"><i class="fas fa-calendar-alt"></i> View
                    Attendance</a>
            </div>

            <div class="mt-auto p-4 border-top" style="border-color: var(--glass-border) !important;">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar-sidebar">
                        <?php echo strtoupper(substr($user['name'] ?? 'T', 0, 1)); ?>
                    </div>
                    <div class="overflow-hidden">
                        <p class="mb-0 fw-bold text-truncate" style="font-size: 0.95rem;">
                            <?php echo $user['name'] ?? 'Teacher'; ?></p>
                        <p class="mb-0 text-truncate text-white" style="font-size: 0.75rem;">
                            <?php echo $user['email'] ?? ''; ?></p>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
            </div>
        </nav>

        <main class="main-content">

            <div class="d-flex justify-content-between align-items-end mb-4 pb-3 border-bottom animate-fade-up"
                style="border-color: var(--glass-border) !important;">
                <div>
                    <h3 class="fw-bold mb-1">Attendance Logs</h3>
                    <p class="text-white mb-0">Review class attendance records and statistics.</p>
                </div>
                <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-2"
                    style="background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 8px;">
                    <i class="fas fa-history" style="color: var(--warning-accent);"></i>
                    <span class="fw-medium text-white" style="font-size: 0.85rem;">History Panel</span>
                </div>
            </div>

            <div class="row g-4 mb-4 animate-fade-up delay-1">
                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card d-flex flex-column justify-content-between">
                        <div class="stat-icon icon-primary"><i class="fas fa-chart-line"></i></div>
                        <div>
                            <p class="stat-label">Overall Rate</p>
                            <h2 class="stat-value"><?php echo $percentage; ?>%</h2>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card d-flex flex-column justify-content-between">
                        <div class="stat-icon icon-warning"><i class="fas fa-users"></i></div>
                        <div>
                            <p class="stat-label">Total Logs</p>
                            <h2 class="stat-value" style="color: var(--warning-accent);"><?php echo $total; ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card d-flex flex-column justify-content-between">
                        <div class="stat-icon icon-success"><i class="fas fa-user-check"></i></div>
                        <div>
                            <p class="stat-label">Total Present</p>
                            <h2 class="stat-value" style="color: var(--primary-accent);"><?php echo $present; ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card d-flex flex-column justify-content-between">
                        <div class="stat-icon icon-danger"><i class="fas fa-user-xmark"></i></div>
                        <div>
                            <p class="stat-label">Total Absent</p>
                            <h2 class="stat-value" style="color: var(--danger-accent);"><?php echo $absent; ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row animate-fade-up delay-2 mb-4">
                <div class="col-xl-8">
                    <div class="glass-card p-4">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label"><i class="far fa-calendar-alt text-white me-2"></i>Filter by
                                    Date</label>
                                <input type="date" name="date" class="form-control"
                                    value="<?php echo htmlspecialchars($date_filter); ?>">
                            </div>
                            <div class="col-md-5">
                                <button type="submit"
                                    class="btn btn-primary-custom w-100 d-flex align-items-center justify-content-center gap-2">
                                    <i class="fas fa-filter"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="row animate-fade-up delay-3">
                <div class="col-12">
                    <div class="glass-card p-0 overflow-hidden">

                        <div class="table-responsive p-2">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Student Name</th>
                                        <th>Recorded Date</th>
                                        <th>Status</th>
                                        <th class="pe-4">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($data)) { ?>
                                        <?php foreach ($data as $row) { ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="avatar-sm">
                                                            <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                                        </div>
                                                        <span
                                                            class="fw-semibold text-white"><?php echo htmlspecialchars($row['name']); ?></span>
                                                    </div>
                                                </td>
                                                <td class="text-white"><i
                                                        class="far fa-calendar text-white me-2 opacity-50"></i><?php echo date("d M Y", strtotime($row['date'])); ?>
                                                </td>
                                                <td>
                                                    <?php if (strtolower($row['status']) === 'present') { ?>
                                                        <span class="badge-status badge-active"><i class="fas fa-circle me-1"
                                                                style="font-size: 0.4rem; vertical-align: middle;"></i>
                                                            Present</span>
                                                    <?php } else { ?>
                                                        <span class="badge-status badge-inactive"><i class="fas fa-circle me-1"
                                                                style="font-size: 0.4rem; vertical-align: middle;"></i>
                                                            Absent</span>
                                                    <?php } ?>
                                                </td>
                                                <td class="pe-4 text-white">
                                                    <i class="far fa-clock text-white me-2 opacity-50"></i>
                                                    <?php
                                                    echo isset($row['created_at'])
                                                        ? date("h:i A", strtotime($row['created_at']))
                                                        : "-";
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5">
                                                <div
                                                    class="d-flex flex-column align-items-center justify-content-center opacity-75">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3"
                                                        style="width: 60px; height: 60px; background: rgb(235, 232, 232); border: 1px solid var(--glass-border);">
                                                        <i class="fas fa-file-invoice fs-4 text-muted"></i>
                                                    </div>
                                                    <p class="mb-0 fw-medium text-white">No attendance records found</p>
                                                    <p class="small text-white mt-1">Try selecting a different date or
                                                        adjusting your filters.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>