<?php
session_start();
include("conn.php");

//  AUTH CHECK
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

//  USER DATA
$user_query = mysqli_prepare($conn, "SELECT name, email FROM users WHERE id=?");
mysqli_stmt_bind_param($user_query, "i", $user_id);
mysqli_stmt_execute($user_query);
$user_result = mysqli_stmt_get_result($user_query);
$user = mysqli_fetch_assoc($user_result);

// TOTAL STUDENTS
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM students"))['total'] ?? 0;

//  TODAY
$today = date("Y-m-d");

//  PRESENT TODAY
$present_today = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM attendance WHERE date='$today' AND status='present'"
))['total'] ?? 0;

// ABSENT TODAY
$absent_today = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM attendance WHERE date='$today' AND status='absent'"
))['total'] ?? 0;

//  CLASSES TAKEN
$classes_taken = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(DISTINCT date) as total FROM attendance"
))['total'] ?? 0;

// RECENT STUDENTS
$students = mysqli_query($conn, 
    "SELECT users.name, users.email 
     FROM students 
     JOIN users ON students.user_id = users.id 
     ORDER BY students.id DESC LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Pannel | Attend</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-base: #050505;
            --primary-accent: #10B981; 
            --danger-accent: #ef4444;
            --warning-accent: #f59e0b;
            --info-accent: #0ea5e9;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --glass-bg: rgba(20, 20, 25, 0.45);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-hover: rgba(30, 30, 35, 0.6);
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
        .shape-1 { width: 400px; height: 400px; background: rgba(16, 185, 129, 0.15); top: -100px; left: -100px; }
        .shape-2 { width: 350px; height: 350px; background: rgba(14, 165, 233, 0.1); bottom: 100px; right: -50px; animation-delay: -5s; }

        @keyframes floatShape {
            0% { transform: translate(0, 0); }
            100% { transform: translate(30px, 50px); }
        }

        /* --- Animations --- */
        .animate-fade-up {
            opacity: 0;
            transform: translateY(20px);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* --- Layout --- */
        .wrapper { 
            display: flex; 
            width: 100%; 
            min-height: 100vh;
            align-items: stretch; 
        }

        /* --- Sidebar --- */
        .sidebar-desktop {
            min-width: 260px;
            max-width: 260px;
            background: rgba(10, 10, 15, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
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
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .sidebar-brand img { width: 28px; filter: drop-shadow(2px 4px 6px black) }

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
            background: rgba(255,255,255,0.05);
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
            padding: 25px;
            height: 100%;
            transition: transform 0.3s ease, border-color 0.3s ease;
        }
        .glass-card:hover { 
            border-color: rgba(255,255,255,0.15);
            transform: translateY(-3px); 
        }

        /* --- Stats Styling --- */
        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
        }
        .icon-primary { background: rgba(79, 70, 229, 0.15); color: #818cf8; border: 1px solid rgba(79, 70, 229, 0.3); }
        .icon-success { background: rgba(16, 185, 129, 0.15); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.3); }
        .icon-danger { background: rgba(239, 68, 68, 0.15); color: var(--danger-accent); border: 1px solid rgba(239, 68, 68, 0.3); }
        .icon-warning { background: rgba(245, 158, 11, 0.15); color: var(--warning-accent); border: 1px solid rgba(245, 158, 11, 0.3); }

        .stat-value { font-size: 2.2rem; font-weight: 700; margin: 0; line-height: 1.2; color: var(--text-main); }
        .stat-label { color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;}

        /* --- Action Buttons --- */
        .action-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--glass-border);
            background: rgba(255,255,255,0.03);
            color: var(--text-main);
        }

        .action-link:hover { 
            transform: translateX(4px); 
            background: rgba(255,255,255,0.08);
            border-color: rgba(255,255,255,0.15);
        }

        .action-primary i { color: #818cf8; }
        .action-success i { color: var(--primary-accent); }
        .action-warning i { color: var(--warning-accent); }
        .action-info i { color: var(--info-accent); }

        /* --- Tables --- */
        .table { color: var(--text-main); margin-bottom: 0;}
        .table th { background: transparent; color: var(--text-muted); border-bottom: 1px solid var(--glass-border); font-weight: 500; font-size: 0.85rem; padding: 15px 10px; text-transform: uppercase; letter-spacing: 0.5px;}
        .table td { background: transparent; border-bottom: 1px solid var(--glass-border); vertical-align: middle; padding: 15px 10px; font-size: 0.95rem;}
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover td { background: rgba(255,255,255,0.02); }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            border: 1px solid rgba(255,255,255,0.1);
        }

        /* --- Mobile Navbar & Offcanvas --- */
        .mobile-nav { 
            display: none; 
            background: rgba(5, 5, 5, 0.8); 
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
        
        .btn-logout { background: rgba(239, 68, 68, 0.1); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 12px; padding: 12px; transition: all 0.3s; font-weight: 500; text-decoration: none; display: block; text-align: center;}
        .btn-logout:hover { background: rgba(239, 68, 68, 0.2); color: #fff; transform: translateY(-2px);}

        @media (max-width: 991.98px) {
            .sidebar-desktop { display: none; }
            .mobile-nav { display: flex; }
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
        <div class="d-flex align-items-center gap-2">
            <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo" style="width: 24px; filter: drop-shadow(2px 4px 6px black)">
            <h5 class="mb-0 fw-bold text-white">Attend</h5>
        </div>
        <button class="btn btn-sm text-white" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="offcanvas offcanvas-start custom-offcanvas shadow-lg" tabindex="-1" id="sidebarOffcanvas">
        <div class="offcanvas-header p-4 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo" style="width: 24px; filter: invert(1);"> Attend
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <div class="p-3">
                <div class="text-center rounded py-2 fw-semibold" style="background: rgba(16, 185, 129, 0.1); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.2); font-size: 0.9rem;">
                    Teacher Panel
                </div>
            </div>
            <div class="nav-links mt-0">
                <a href="#" class="nav-link-custom active"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View Attendance</a>
            </div>
            <div class="p-4 mt-auto">
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt me-2"></i> Secure Logout
                </a>
            </div>
        </div>
    </div>

    <div class="wrapper">
        
        <nav class="sidebar-desktop d-none d-lg-flex">
            <div class="sidebar-brand">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"> Attend
            </div>
            
            <div class="px-3 py-4">
                <div class="text-center rounded py-2 fw-semibold" style="background: rgba(16, 185, 129, 0.15); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.85rem; letter-spacing: 0.5px;">
                    TEACHER PANEL
                </div>
            </div>
            
            <div class="nav-links">
                <a href="#" class="nav-link-custom active"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="managestudent.php" class="nav-link-custom"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View Attendance</a>
            </div>
            
            <div class="mt-auto p-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar" style="background: rgba(255,255,255,0.1); color: var(--text-main);">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                    <div class="overflow-hidden">
                        <p class="mb-0 fw-bold text-truncate text-white" style="font-size: 0.95rem;"><?php echo $user['name']; ?></p>
                        <p class="mb-0 text-truncate" style="color: var(--text-muted); font-size: 0.75rem;"><?php echo $user['email']; ?></p>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout w-100">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </nav>

        <main class="main-content">
            
            <div class="d-flex justify-content-between align-items-end mb-4 pb-3 border-bottom animate-fade-up" style="border-color: rgba(255,255,255,0.05) !important;">
                <div>
                    <h3 class="fw-bold mb-1 text-white" style="text-transform: capitalize;">Welcome back, <?php 
$firstName = explode(' ', trim($user['name']))[0];
echo ucfirst(strtolower($firstName));
?></h3>
                    <p class="text-white mb-0">Here is your class summary for today.</p>
                </div>
                <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-2 rounded" style="background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);">
                    <i class="far fa-calendar-alt" style="color: var(--text-muted);"></i>
                    <span class="fw-medium text-white" style="font-size: 0.85rem;"><?php echo date("l, d M Y"); ?></span>
                </div>
            </div>

            <div class="row g-4 mb-4 animate-fade-up delay-1">
                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="stat-icon icon-primary"><i class="fas fa-users"></i></div>
                            <h2 class="stat-value"><?php echo $total_students; ?></h2>
                        </div>
                        <p class="stat-label mb-0">Total Students</p>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="stat-icon icon-success"><i class="fas fa-user-check"></i></div>
                            <h2 class="stat-value" style="color: var(--primary-accent);"><?php echo $present_today; ?></h2>
                        </div>
                        <p class="stat-label mb-0">Present Today</p>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="stat-icon icon-danger"><i class="fas fa-user-xmark"></i></div>
                            <h2 class="stat-value" style="color: var(--danger-accent);"><?php echo $absent_today; ?></h2>
                        </div>
                        <p class="stat-label mb-0">Absent Today</p>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="glass-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="stat-icon icon-warning"><i class="fas fa-calendar-check"></i></div>
                            <h2 class="stat-value" style="color: var(--warning-accent);"><?php echo $classes_taken; ?></h2>
                        </div>
                        <p class="stat-label mb-0">Classes Taken</p>
                    </div>
                </div>
            </div>

            <div class="row g-4 animate-fade-up delay-2">
                
                <div class="col-xl-4 col-lg-5">
                    <div class="glass-card">
                        <h5 class="fw-bold mb-4 text-white"><i class="fas fa-bolt me-2" style="color: var(--warning-accent);"></i> Quick Actions</h5>
                        
                        <div class="d-flex flex-column gap-3">
                            <a href="markattendance.php" class="action-link action-primary">
                                <div class="stat-icon icon-primary" style="width: 36px; height: 36px; font-size: 1rem;"><i class="fas fa-clipboard-check"></i></div>
                                <span>Mark Today's Attendance</span>
                            </a>
                            <a href="addstudent.php" class="action-link action-success">
                                <div class="stat-icon icon-success" style="width: 36px; height: 36px; font-size: 1rem;"><i class="fas fa-user-plus"></i></div>
                                <span>Register New Student</span>
                            </a>
                            <a href="managestudent.php" class="action-link action-warning">
                                <div class="stat-icon icon-warning" style="width: 36px; height: 36px; font-size: 1rem;"><i class="fas fa-users-cog"></i></div>
                                <span>Manage Student Records</span>
                            </a>
                            <a href="viewattendance.php" class="action-link action-info">
                                <div class="stat-icon" style="width: 36px; height: 36px; font-size: 1rem; background: rgba(14, 165, 233, 0.15); color: var(--info-accent); border: 1px solid rgba(14, 165, 233, 0.3);"><i class="fas fa-calendar-alt"></i></div>
                                <span>View Attendance History</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-xl-8 col-lg-7">
                    <div class="glass-card overflow-hidden" style="padding: 0;">
                        <div class="d-flex justify-content-between align-items-center p-4 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                            <h5 class="fw-bold mb-0 text-white">Recently Added Students</h5>
                            <a href="managestudent.php" class="btn btn-sm px-3" style="background: rgba(255,255,255,0.1); border: 1px solid var(--glass-border); color: var(--text-main); font-weight: 500; border-radius: 8px;">View Directory</a>
                        </div>

                        <div class="table-responsive px-2 pb-2">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col" class="ps-4">Student Name</th>
                                        <th scope="col">Email Address</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($students && mysqli_num_rows($students)>0){ ?>
                                        <?php while($row = mysqli_fetch_assoc($students)){ ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="avatar" style="background: rgba(79, 70, 229, 0.15); color: #818cf8;">
                                                        <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                                    </div>
                                                    <span class="fw-semibold text-white"><?php echo $row['name']; ?></span>
                                                </div>
                                            </td>
                                            <td class="text-white" style="font-size: 0.9rem;"><?php echo $row['email']; ?></td>
                                            <td>
                                                <span class="badge rounded-pill" style="background: rgba(16, 185, 129, 0.15); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.3); padding: 6px 12px; font-weight: 500;">
                                                    <i class="fas fa-circle me-1" style="font-size: 0.4rem; vertical-align: middle;"></i> Active
                                                </span>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="3" class="text-center py-5 text-muted">
                                                <div class="d-flex flex-column align-items-center justify-content-center opacity-75">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px; background: rgba(255,255,255,0.05);">
                                                        <i class="fas fa-user-slash fs-4"></i>
                                                    </div>
                                                    <p class="mb-0 fw-medium text-white">No students registered yet.</p>
                                                    <p class="small">Start by adding a student to the system.</p>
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