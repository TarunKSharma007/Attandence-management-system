<?php
session_start();
include("conn.php");

// ================= AUTH CHECK =================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower($_SESSION['role']) !== 'teacher'
) {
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


// ================= DELETE STUDENT (POST - SECURE) =================
if (isset($_POST['delete'])) {
    $id = intval($_POST['delete_id']);

    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='student'");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: managestudent.php");
    exit();
}

// ================= FETCH STUDENTS =================
$result = $conn->query("SELECT * FROM users WHERE role='student' ORDER BY id DESC");
$total_students = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students | Attend</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        .sidebar-brand img { width: 28px; filter: drop-shadow(2px 4px 6px black); }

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

        .nav-link-custom i { width: 20px; text-align: center; font-size: 1.1rem; }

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
        }

        /* --- Stats Card --- */
        .stat-box {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            border-radius: 16px;
            background: rgba(56, 189, 248, 0.05);
            border: 1px solid rgba(56, 189, 248, 0.15);
            margin-bottom: 25px;
        }
        
        .stat-box .icon-wrapper {
            width: 56px; height: 56px;
            background: rgba(56, 189, 248, 0.15);
            color: var(--info-accent);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        /* --- Table Styling --- */
        .table { color: var(--text-main); margin-bottom: 0;}
        .table th { 
            background: rgba(255,255,255,0.03); 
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
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover td { background: rgba(255,255,255,0.02); }

        .avatar-sm {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 0.9rem;
            background: rgba(56, 189, 248, 0.15); color: var(--info-accent);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        /* --- Badges & Buttons --- */
        .badge-status {
            padding: 6px 12px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        .badge-active { background: rgba(16, 185, 129, 0.15); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-inactive { background: rgba(239, 68, 68, 0.15); color: var(--danger-accent); border: 1px solid rgba(239, 68, 68, 0.3); }

        .btn-action-delete {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-accent);
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
        }
        .btn-action-delete:hover {
            background: var(--danger-accent);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        /* --- Sidebar Avatar --- */
        .avatar-sidebar {
            width: 40px; height: 40px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 1.1rem;
            border: 1px solid var(--glass-border);
            background: rgba(255,255,255,0.05);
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
            background: rgba(239, 68, 68, 0.1); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.2); 
            border-radius: 12px; padding: 12px; transition: all 0.3s; font-weight: 500; 
            text-decoration: none; display: block; text-align: center;
        }
        .btn-logout:hover { background: rgba(239, 68, 68, 0.2); color: #fff; transform: translateY(-2px); }
        
        @media (max-width: 991.98px) {
            .sidebar-desktop { display: none; }
            .mobile-nav { display: flex; }
            .main-content { padding: 24px 16px; max-width: 100vw; }
        }
    </style>
</head>
<body>

    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>

    <div class="mobile-nav sticky-top">
        <a href="teacherdashboard.php" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo" style="width: 24px; filter: invert(1);">
            <h5 class="mb-0 fw-bold">Attend</h5>
        </a>
        <button class="btn btn-sm text-white" style="background: rgba(255,255,255,0.08); border: 1px solid var(--glass-border);" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="offcanvas offcanvas-start custom-offcanvas shadow-lg" tabindex="-1" id="sidebarOffcanvas">
        <div class="offcanvas-header p-4 border-bottom" style="border-color: var(--glass-border) !important;">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo" style="width: 24px; filter: invert(1);"> Attend
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <div class="p-3">
                <div class="text-center rounded py-2 fw-medium" style="background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase;">
                    Teacher Panel
                </div>
            </div>
            <div class="nav-links mt-0">
                <a href="teacherdashboard.php" class="nav-link-custom"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="manage-students.php" class="nav-link-custom active"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View Attendance</a>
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
                <div class="text-center rounded py-2 fw-medium" style="background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); font-size: 0.8rem; letter-spacing: 1px; text-transform: uppercase;">
                    Teacher Panel
                </div>
            </div>
            
            <div class="nav-links">
                <a href="teacherdashboard.php" class="nav-link-custom"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="addstudent.php" class="nav-link-custom"><i class="fas fa-user-plus"></i> Add Student</a>
                <a href="manage-students.php" class="nav-link-custom active"><i class="fas fa-users-cog"></i> Manage Students</a>
                <a href="markattendance.php" class="nav-link-custom"><i class="fas fa-clipboard-check"></i> Mark Attendance</a>
                <a href="viewattendance.php" class="nav-link-custom"><i class="fas fa-calendar-alt"></i> View Attendance</a>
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
            
            <div class="d-flex justify-content-between align-items-end mb-4 pb-3 border-bottom animate-fade-up" style="border-color: var(--glass-border) !important;">
                <div>
                    <h3 class="fw-bold mb-1">Student Directory</h3>
                    <p class="text-white mb-0">View, manage, and remove enrolled students from the system.</p>
                </div>
                <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-2" style="background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 8px;">
                    <i class="fas fa-users-cog" style="color: var(--info-accent);"></i>
                    <span class="fw-medium text-white" style="font-size: 0.85rem;">Management Panel</span>
                </div>
            </div>

            <div class="row animate-fade-up" style="animation-delay: 0.1s;">
                <div class="col-12 col-xl-10">
                    <div class="stat-box">
                        <div class="icon-wrapper">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div>
                            <p class="text-white mb-0 fw-medium text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;">Total Enrolled Students</p>
                            <h3 class="fw-bold mb-0 text-white"><?php echo $total_students; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row animate-fade-up" style="animation-delay: 0.2s;">
                <div class="col-12 col-xl-10">
                    <div class="glass-card p-0 overflow-hidden">
                        
                        <div class="table-responsive p-2">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Name</th>
                                        <th>Email</th>
                                        <th>Class</th>
                                        <th>Status</th>
                                        <th class="text-center pe-4" width="120">Action</th>
                                    </tr>
                                </thead>
                                <tbody>

                                <?php if ($total_students > 0) { ?>
                                    <?php while ($row = $result->fetch_assoc()) { 

                                        // Safe values
                                        $name = htmlspecialchars($row['name']);
                                        $email = htmlspecialchars($row['email']);
                                        $class = htmlspecialchars($row['class'] ?? 'N/A');

                                        // Status badge logic
                                        $status = strtolower($row['status'] ?? 'inactive');
                                        $badgeClass = ($status === 'active') ? 'active' : 'inactive';
                                        $label = ucfirst($status);
                                    ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="avatar-sm">
                                                        <?php echo strtoupper(substr($name, 0, 1)); ?>
                                                    </div>
                                                    <span class="fw-semibold text-white"><?php echo $name; ?></span>
                                                </div>
                                            </td>
                                            <td class="text-white"><?php echo $email; ?></td>
                                            <td class="text-white"><?php echo $class; ?></td>
                                            <td>
                                                <span class="badge-status badge-<?php echo $badgeClass; ?>">
                                                    <i class="fas fa-circle me-1" style="font-size: 0.4rem; vertical-align: middle;"></i> <?php echo $label; ?>
                                                </span>
                                            </td>
                                            <td class="pe-4 text-center">
                                                <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this student record?')" class="m-0">
                                                    <input type="hidden" name="delete_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="delete" class="btn-action-delete">
                                                        <i class="fas fa-trash-alt"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center justify-content-center opacity-75">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);">
                                                    <i class="fas fa-users-slash fs-4 text-muted"></i>
                                                </div>
                                                <p class="mb-0 fw-medium text-white">No students found</p>
                                                <p class="small text-muted mt-1">The student directory is currently empty.</p>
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