<?php
session_start();
include("conn.php");

// AUTH CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

//  FETCH TEACHER DATA FOR SIDEBAR
$user_query = mysqli_prepare($conn, "SELECT name, email FROM users WHERE id=?");
mysqli_stmt_bind_param($user_query, "i", $user_id);
mysqli_stmt_execute($user_query);
$user_result = mysqli_stmt_get_result($user_query);
$user = mysqli_fetch_assoc($user_result);

$msg = "";
$msg_type = "info"; // Default alert type

//  FORM SUBMIT
if (isset($_POST['add_student'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $roll_no = trim($_POST['roll_no']);
    $class = trim($_POST['class']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];

    // DEFAULT PASSWORD
    $password = password_hash("123456", PASSWORD_DEFAULT);

    //  VALIDATION
    if (empty($name) || empty($email) || empty($roll_no)) {
        $msg = "All required fields must be filled!";
        $msg_type = "danger";
    } else {

        // CHECK EMAIL EXISTS
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $msg = "Email already exists in the system!";
            $msg_type = "warning";
        } else {

            // 👤 INSERT INTO USERS
            $user_sql = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')"
            );
            mysqli_stmt_bind_param($user_sql, "sss", $name, $email, $password);
            mysqli_stmt_execute($user_sql);

            $new_user_id = mysqli_insert_id($conn);

            //  INSERT INTO STUDENTS
            $student_sql = mysqli_prepare(
                $conn,
                "INSERT INTO students (user_id, roll_no, class, phone, address, dob, gender) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $student_sql,
                "issssss",
                $new_user_id,
                $roll_no,
                $class,
                $phone,
                $address,
                $dob,
                $gender
            );
            mysqli_stmt_execute($student_sql);

            $msg = "Student registered successfully!";
            $msg_type = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student | Attend</title>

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

        /* --- Main Content --- */
        .main-content {
            flex-grow: 1;
            padding: 32px;
            max-width: calc(100vw - 260px);
        }

        /* --- Glass Cards --- */
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 35px;
        }

        /* --- Form Styling (Dark Theme) --- */
        .form-label {
            font-weight: 500;
            color: var(--text-main);
            font-size: 0.9rem;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .form-control,
        .form-select {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 12px 16px;
            color: var(--text-main);
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary-accent);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
            outline: none;
            color: #fff;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        /* Dropdown options need a dark background so they are readable */
        .form-select option {
            background: #111;
            color: #fff;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #10B981, #059669);
            border: none;
            color: white;
            padding: 14px 28px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
            letter-spacing: 0.5px;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            color: white;
        }

        /* Custom Dark Alerts */
        .alert-custom {
            border-radius: 12px;
            backdrop-filter: blur(10px);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fff;
        }

        .alert-success-custom {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .alert-danger-custom {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .alert-warning-custom {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .avatar {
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
                <a href="addstudent.php" class="nav-link-custom active"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark
                    Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View Logs</a>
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
                <a href="addstudent.php" class="nav-link-custom active"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark
                    Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View
                    Attendance</a>
            </div>

            <div class="mt-auto p-4 border-top" style="border-color: var(--glass-border) !important;">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar">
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
                    <h3 class="fw-bold mb-1">Register New Student</h3>
                    <p class="text-white mb-0">Fill in the details below to add a student to the portal.</p>
                </div>
                <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-2"
                    style="background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 8px;">
                    <i class="fas fa-user-plus" style="color: var(--primary-accent);"></i>
                    <span class="fw-medium text-white" style="font-size: 0.85rem;">Enrollment Desk</span>
                </div>
            </div>

            <div class="row animate-fade-up" style="animation-delay: 0.1s;">
                <div class="col-xl-9 col-lg-10">
                    <div class="glass-card">

                        <?php if ($msg != "") { ?>
                            <div class="alert alert-custom alert-<?php echo $msg_type; ?>-custom mb-4" role="alert">
                                <?php if ($msg_type == 'success')
                                    echo '<i class="fas fa-check-circle fs-5" style="color: #10B981;"></i>'; ?>
                                <?php if ($msg_type == 'danger')
                                    echo '<i class="fas fa-exclamation-circle fs-5" style="color: #ef4444;"></i>'; ?>
                                <?php if ($msg_type == 'warning')
                                    echo '<i class="fas fa-exclamation-triangle fs-5" style="color: #f59e0b;"></i>'; ?>
                                <div><?php echo $msg; ?></div>
                            </div>
                        <?php } ?>

                        <form method="POST">
                            <div class="row g-4">

                                <div class="col-md-6">
                                    <label class="form-label"><i class="far fa-user text-white me-2"></i>Full Name <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" placeholder="e.g. John Doe"
                                        required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i class="far fa-envelope text-white me-2"></i>Email
                                        Address <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control"
                                        placeholder="student@example.com" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i class="fas fa-id-badge text-white me-2"></i>Roll Number
                                        <span class="text-danger">*</span></label>
                                    <input type="text" name="roll_no" class="form-control"
                                        placeholder="e.g. CS-2024-001" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i class="fas fa-chalkboard text-white me-2"></i>Class
                                        Enrolled</label>
                                    <input type="text" name="class" class="form-control"
                                        placeholder="e.g. B.Tech Semester 4">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i class="fas fa-phone-alt text-white me-2"></i>Phone
                                        Number</label>
                                    <input type="text" name="phone" class="form-control" placeholder="+91 XXXXX XXXXX">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i class="far fa-calendar-alt text-white me-2"></i>Date of
                                        Birth</label>
                                    <input type="date" name="dob" class="form-control" style="color-scheme: dark;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><i
                                            class="fas fa-venus-mars text-white me-2"></i>Gender</label>
                                    <select name="gender" class="form-select">
                                        <option value="">Select gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label"><i
                                            class="fas fa-map-marker-alt text-white me-2"></i>Residential
                                        Address</label>
                                    <input type="text" name="address" class="form-control"
                                        placeholder="Full residential address">
                                </div>

                                <div class="col-12 mt-5">
                                    <hr style="border-color: rgba(255,255,255,0.1); margin-bottom: 25px;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                        <p class="text-white small mb-0"><i class="fas fa-info-circle me-1"></i> Default
                                            portal password for the student will be set to: <strong
                                                class="text-blue">123456</strong></p>
                                        <button type="submit" name="add_student"
                                            class="btn btn-primary-custom d-flex align-items-center gap-2">
                                            <i class="fas fa-user-plus"></i> Finalize Registration
                                        </button>
                                    </div>
                                </div>

                            </div>
                        </form>

                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>