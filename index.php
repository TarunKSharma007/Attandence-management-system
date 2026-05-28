<?php
session_start();
include("conn.php");

// Check login
$isLoggedIn = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';
$name = $_SESSION['name'] ?? '';
// Total Students
$total_students = 0;
$res1 = $conn->query("SELECT COUNT(*) as total FROM students");
if ($res1) {
    $total_students = $res1->fetch_assoc()['total'] ?? 0;
}

// Total Attendance Records
$total_records = 0;
$res2 = $conn->query("SELECT COUNT(*) as total FROM attendance");
if ($res2) {
    $total_records = $res2->fetch_assoc()['total'] ?? 0;
}

// Total Present
$total_present = 0;
$res3 = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE status='present'");
if ($res3) {
    $total_present = $res3->fetch_assoc()['total'] ?? 0;
}

// Average Attendance %
$avg_attendance = ($total_records > 0)
    ? round(($total_present / $total_records) * 100, 1)
    : 0;

// Total Classes (unique dates)
$total_classes = 0;
$res4 = $conn->query("SELECT COUNT(DISTINCT date) as total FROM attendance");
if ($res4) {
    $total_classes = $res4->fetch_assoc()['total'] ?? 0;
}

$isLoggedIn = isset($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';
$name = $_SESSION['name'] ?? '';

if ($isLoggedIn) {
    if ($role == 'teacher') {
        header("Location: teacherdashboard.php");
    } elseif ($role == 'student') {
        header("Location: studentdashboard.php");
    } else {
        header("Location: login.php");
    }
    exit();
}


$total_students = '1200+';
$total_records = 0;
$total_present = 0;
$avg_attendance = '92';
$total_classes = '320';

if ($isLoggedIn && $role == 'teacher') {

    $res1 = $conn->query("SELECT COUNT(*) as total FROM students");
    if ($res1) {
        $total_students = $res1->fetch_assoc()['total'] ?? 0;
    }

    $res2 = $conn->query("SELECT COUNT(*) as total FROM attendance");
    if ($res2) {
        $total_records = $res2->fetch_assoc()['total'] ?? 0;
    }

    $res3 = $conn->query("SELECT COUNT(*) as total FROM attendance WHERE status='present'");
    if ($res3) {
        $total_present = $res3->fetch_assoc()['total'] ?? 0;
    }

    $avg_attendance = ($total_records > 0)
        ? round(($total_present / $total_records) * 100, 1)
        : 0;

    $res4 = $conn->query("SELECT COUNT(DISTINCT date) as total FROM attendance");
    if ($res4) {
        $total_classes = $res4->fetch_assoc()['total'] ?? 0;
    }
}

if ($role == 'teacher') {
    $dashboard = "teacherdashboard.php";
} elseif ($role == 'student') {
    $dashboard = "studentdashboard.php";
} else {
    $dashboard = "login.php";
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attend | Smart Attendance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-base: #030303;
            --bg-surface: #0a0a0a;
            --card-bg: rgba(20, 20, 20, 0.4);
            --border-subtle: rgba(255, 255, 255, 0.08);
            --primary-accent: #10B981;
            --primary-glow: rgba(16, 185, 129, 0.15);
            --text-main: #f8fafc;
            --text-muted: #8b96a5;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-base);
            color: var(--text-main);
            min-height: 100vh;
            padding-top: 80px;
            overflow-x: hidden;
            position: relative;
        }

        .hero-glow {
            position: absolute;
            top: 30%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 70vw;
            height: 70vh;
            background: radial-gradient(circle, var(--primary-glow) 0%, transparent 60%);
            z-index: -1;
            filter: blur(60px);
            pointer-events: none;
        }

        @keyframes fadeUp {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-up {
            opacity: 0;
            animation: fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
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

        .delay-4 {
            animation-delay: 0.5s;
        }

        /* --- Navbar --- */
        .navbar {
            background: rgba(3, 3, 3, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 15px 0;
            transition: all 0.3s ease;
        }

        .navbar-brand {
            color: var(--text-main) !important;
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-brand i {
            color: var(--text-main);
        }

        .nav-link {
            color: var(--text-muted) !important;
            font-weight: 500;
            font-size: 0.9rem;
            margin: 0 15px;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: var(--text-main) !important;
        }

        /* --- Buttons --- */
        .btn-accent {
            background: var(--primary-accent);
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 50px;
            padding: 10px 24px;
            border: none;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .btn-accent:hover {
            background: #0ea5e9;
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-glass {
            background: transparent;
            color: var(--text-main);
            font-weight: 500;
            border-radius: 50px;
            padding: 10px 24px;
            transition: all 0.3s;
        }

        .btn-glass:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        /* --- Hero Section --- */
        .hero-section {
            padding: 120px 0 60px;
            position: relative;
        }

        .hero-title {
            font-size: 4.8rem;
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: -1.5px;
            margin-bottom: 24px;
            color: #ffffff;
        }

        .text-gradient {
            background: linear-gradient(180deg, #ffffff 0%, #a1a1aa 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 1.15rem;
            color: var(--text-muted);
            max-width: 600px;
            margin: 0 auto 40px;
            line-height: 1.6;
        }

        .cta-container {
            max-width: 480px;
            margin: 0 auto 60px;
            position: relative;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            padding: 6px;
            display: flex;
            backdrop-filter: blur(10px);
            transition: border-color 0.3s;
        }

        .cta-container:focus-within {
            border-color: rgba(16, 185, 129, 0.5);
        }

        .cta-input {
            background: transparent;
            border: none;
            color: var(--text-main);
            padding: 12px 25px;
            width: 100%;
            outline: none;
            font-size: 0.95rem;
        }

        .cta-input::placeholder {
            color: #64748b;
        }

        /* --- Dashboard  --- */
        .mockup-wrapper {
            perspective: 1000px;
        }

        .dashboard-mockup {
            background: #0d0d0d;
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.03) inset;
            text-align: left;
            position: relative;
            overflow: hidden;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }

            100% {
                transform: translateY(0px);
            }
        }

        /* Mockup Header */
        .mockup-header-dots {
            display: flex;
            gap: 8px;
            margin-bottom: 25px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #333;
        }

        .dot:nth-child(1) {
            background: #ff5f56;
        }

        .dot:nth-child(2) {
            background: #ffbd2e;
        }

        .dot:nth-child(3) {
            background: #27c93f;
        }

        .mockup-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 20px;
        }

        .stat-box h6 {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .stat-box h3 {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
            color: #fff;
        }

        .trend-up {
            color: var(--primary-accent);
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding-left: 8px;
        }

        /* Graphic */
        .mockup-graphic {
            height: 100px;
            background: linear-gradient(180deg, rgba(16, 185, 129, 0.08) 0%, transparent 100%);
            border-bottom: 1px solid var(--primary-accent);
            border-radius: 8px;
            position: relative;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .hero-title {
                font-size: 3.5rem;
                letter-spacing: -1px;
            }

            .mockup-stats {
                grid-template-columns: 1fr;
            }

            .hero-glow {
                width: 100vw;
                height: 50vh;
            }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .cta-container {
                flex-direction: column;
                background: transparent;
                border: none;
                padding: 0;
            }

            .cta-input {
                background: rgba(255, 255, 255, 0.04);
                border: 1px solid var(--border-subtle);
                border-radius: 50px;
                margin-bottom: 15px;
            }

            .btn-accent {
                width: 100%;
            }

            .dashboard-mockup {
                padding: 15px;
                animation: none;
            }
        }
        
    </style>
</head>

<body>

    <div class="hero-glow"></div>

    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo" width="24"
                    style="filter: drop-shadow(2px 4px 6px black);; opacity: 0.9;">
                Attend
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
                style="border: 1px solid var(--border-subtle);">
                <i class="fas fa-bars text-white" style="font-size: 1.2rem; padding: 4px;"></i>
            </button>

            <div class="collapse navbar-collapse" id="nav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Tracker</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Contact</a></li>
                </ul>

                <div class="d-flex align-items-center mt-4 mt-lg-0 gap-2">
                    <?php if ($isLoggedIn) { ?>
                        <span class="text-white fw-medium me-3" style="font-size:0.95rem;"><?php echo $name; ?></span>
                        <a href="<?php echo ($role == 'teacher') ? 'teacherdashboard.php' : 'studentdashboard.php'; ?>"
                            class="btn btn-accent btn-sm px-4">Dashboard</a>
                        <a href="logout.php" class="btn btn-glass btn-sm px-3">Logout</a>
                    <?php } else { ?>
                        <a href="login.php" class="btn btn-glass">Login</a>
                        <a href="registration.php" class="btn btn-accent">Get Started</a>
                    <?php } ?>
                </div>
            </div>
        </div>
    </nav>

    <section class="hero-section text-center">
        <div class="container">

            <h1 class="hero-title animate-fade-up delay-1">
                Manage Attendance Like an <br> Institutional Pro
            </h1>

            <p class="hero-subtitle animate-fade-up delay-2">
                A comprehensive ecosystem for deep analytics, automated tracking, and real-time student performance
                monitoring.
            </p>

            <div class="animate-fade-up delay-3">
                <?php if (!$isLoggedIn) { ?>
                    <div class="cta-container">
                        <input type="email" class="cta-input" placeholder="Input your email">
                        <a href="registration.php" class="btn btn-accent text-nowrap">Get Started</a>
                    </div>
                <?php } else { ?>
                    <div class="mb-5">
                        <a href="<?php echo ($role == 'teacher') ? 'teacherdashboard.php' : 'studentdashboard.php'; ?>"
                            class="btn btn-accent btn-lg px-5">Open Dashboard</a>
                    </div>
                <?php } ?>
            </div>

            <div class="row justify-content-center mockup-wrapper animate-fade-up delay-4">
                <div class="col-lg-10 col-xl-9">
                    <div class="dashboard-mockup">
                        <div class="mockup-header-dots">
                            <div class="dot"></div>
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-end mb-4">
                            <div>
                                <h5 class="text-white mb-1 fw-bold" style="font-size: 1.1rem;">Overview Analytics</h5>
                            </div>
                        </div>

                        <div class="mockup-stats">

                            <div class="stat-box">
                                <h6>Total Students</h6>
                                <div class="d-flex align-items-center">
                                    <h3><?php echo $total_students; ?></h3>
                                    <span class="trend-up">
                                        <i class="fas fa-arrow-up"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="stat-box">
                                <h6>Average Attendance</h6>
                                <div class="d-flex align-items-center">
                                    <h3><?php echo $avg_attendance; ?>%</h3>
                                    <span class="trend-up">
                                        <i class="fas fa-arrow-up"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="stat-box">
                                <h6>Classes Logged</h6>
                                <div class="d-flex align-items-center">
                                    <h3><?php echo $total_classes; ?></h3>
                                    <span class="trend-up">
                                        <i class="fas fa-arrow-up"></i>
                                    </span>
                                </div>
                            </div>

                        </div>

                        <div class="mockup-graphic">
                            <div
                                style="position:absolute; bottom:0; left:10%; width: 3px; height: 30px; background: var(--primary-accent); opacity: 0.4;">
                            </div>
                            <div
                                style="position:absolute; bottom:0; left:30%; width: 3px; height: 60px; background: var(--primary-accent); opacity: 0.6;">
                            </div>
                            <div
                                style="position:absolute; bottom:0; left:50%; width: 3px; height: 40px; background: var(--primary-accent); opacity: 0.5;">
                            </div>
                            <div
                                style="position:absolute; bottom:0; left:70%; width: 3px; height: 80px; background: var(--primary-accent); opacity: 0.8;">
                            </div>
                            <div
                                style="position:absolute; bottom:0; left:90%; width: 3px; height: 100px; background: var(--primary-accent); opacity: 1;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>