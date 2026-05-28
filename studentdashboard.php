<?php
session_start();
include("conn.php");

// AUTH CHECK
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// USER DATA
$user_query = mysqli_prepare($conn, "SELECT name, email FROM users WHERE id=?");
mysqli_stmt_bind_param($user_query, "i", $user_id);
mysqli_stmt_execute($user_query);
$user_result = mysqli_stmt_get_result($user_query);
$user = mysqli_fetch_assoc($user_result);

// STUDENT DATA
$student_query = mysqli_prepare($conn, "SELECT id, roll_no, class FROM students WHERE user_id=?");
mysqli_stmt_bind_param($student_query, "i", $user_id);
mysqli_stmt_execute($student_query);
$student_result = mysqli_stmt_get_result($student_query);
$student = mysqli_fetch_assoc($student_result);

$student_id = $student['id'] ?? 0;


$total = 0;
$present = 0;
$absent = 0;

if($student_id){
    $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM attendance WHERE student_id='$student_id'"))['total'];
    $present = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as present FROM attendance WHERE student_id='$student_id' AND status='present'"))['present'];
    $absent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as absent FROM attendance WHERE student_id='$student_id' AND status='absent'"))['absent'];
}

$percentage = ($total > 0) ? round(($present/$total)*100) : 0;

$recent = ($student_id) 
    ? mysqli_query($conn, "SELECT * FROM attendance WHERE student_id='$student_id' ORDER BY date DESC LIMIT 5")
    : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Console | Attend</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-base: #030303; /* Deeper black for higher contrast */
            --primary-accent: #10B981; 
            --primary-hover: #059669;
            --primary-glow: rgba(16, 185, 129, 0.3);
            --danger-accent: #ef4444;
            --danger-glow: rgba(239, 68, 68, 0.3);
            --info-accent: #38bdf8;
            --text-main: #ffffff; /* Pure white for max clarity */
            --text-muted: #a1a1aa; /* Brighter muted text for readability */
            --glass-bg: rgba(20, 20, 25, 0.7); /* Slightly darker glass */
            --glass-border: rgba(255, 255, 255, 0.1);
            --glass-highlight: rgba(255, 255, 255, 0.15);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-base);
            color: var(--text-main);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            padding-bottom: 60px;
            -webkit-font-smoothing: antialiased; /* Crisper fonts */
        }

        /* --- Ambient Background Shapes --- */
        .shape {
            position: absolute;
            filter: blur(100px);
            z-index: -1;
            border-radius: 50%;
            animation: floatShape 18s infinite alternate ease-in-out;
            pointer-events: none;
        }
        .shape-1 { width: 500px; height: 500px; background: rgba(16, 185, 129, 0.15); top: -100px; left: -150px; }
        .shape-2 { width: 400px; height: 400px; background: rgba(14, 165, 233, 0.1); bottom: 100px; right: -100px; animation-delay: -5s; }

        @keyframes floatShape {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(40px, 50px) scale(1.1); }
        }

        /* --- Entry Animations --- */
        .animate-fade-up {
            opacity: 0;
            transform: translateY(20px);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes slideUpFade { to { opacity: 1; transform: translateY(0); } }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* --- Navbar --- */
        .navbar-glass {
            background: rgba(5, 5, 5, 0.85);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-bottom: 1px solid var(--glass-border);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .brand-logo { color: var(--text-main); font-weight: 700; font-size: 1.25rem; text-decoration: none; display: flex; align-items: center; gap: 10px; transition: opacity 0.3s;}
        .brand-logo:hover { opacity: 0.8; color: var(--text-main); }
        .brand-logo img { width: 26px; filter: drop-shadow(2px 4px 6px black); }

        /* --- Profile Button --- */
        .profile-btn {
            width: 42px; 
            height: 42px; 
            background: rgba(255,255,255,0.08); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid var(--glass-border);
        }
        .profile-btn:hover {
            background: rgba(255,255,255,0.15);
            border-color: var(--glass-highlight);
            transform: scale(1.05);
            box-shadow: 0 0 20px rgba(255,255,255,0.1);
        }

        /* --- Glass Cards --- */
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-top: 1px solid var(--glass-highlight);
            border-left: 1px solid var(--glass-highlight);
            border-radius: 24px;
            padding: 28px;
            height: 100%;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            text-decoration-color: white;
        }
        .glass-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 20px 45px rgba(0,0,0,0.7);
        }

        /* --- Stats Styling --- */
        .stat-icon {
            width: 52px; height: 52px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 20px;
        }
        .icon-total { background: rgba(56, 189, 248, 0.15); color: var(--info-accent); border: 1px solid rgba(56, 189, 248, 0.3); }
        .icon-present { background: rgba(16, 185, 129, 0.15); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.3); }
        .icon-absent { background: rgba(239, 68, 68, 0.15); color: var(--danger-accent); border: 1px solid rgba(239, 68, 68, 0.3); }

        .stat-value { font-size: 2.6rem; font-weight: 800; margin: 0; line-height: 1.2; letter-spacing: -0.5px;}
        .stat-label { color: var(--text-muted); font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;}

        /* --- Progress Bar --- */
        .progress-container { margin-top: 25px; margin-bottom: 15px; }
        .progress {
            height: 12px;
            background: rgba(0, 0, 0, 0.6);
            border-radius: 50px;
            overflow: visible;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .progress-bar-custom {
            background: linear-gradient(90deg, var(--primary-hover), var(--primary-accent));
            border-radius: 50px;
            box-shadow: 0 0 20px var(--primary-glow);
            transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .progress-bar-custom::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 8px;
            height: 8px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 0 12px #fff;
        }
        .percentage-text {
            font-size: 3.5rem;
            font-weight: 800;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            letter-spacing: -1px;
        }

        /* --- Tables --- */
        .table-container {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 16px;
            border: 1px solid var(--glass-border);
            padding: 1px;
            overflow: hidden;
        }
        .table { color: var(--text-main); margin-bottom: 0; border-collapse: separate; border-spacing: 0;}
        .table th { 
            background: rgba(255, 255, 255, 0.04); 
            color: var(--text-muted); 
            border-bottom: 1px solid var(--glass-border); 
            font-weight: 600; 
            font-size: 0.85rem; 
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 18px 20px;
        }
        .table td { 
            background: transparent; 
            border-bottom: 1px solid rgba(255, 255, 255, 0.05); 
            vertical-align: middle; 
            padding: 18px 20px; 
            font-size: 0.95rem;
            font-weight: 500;
        }
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover td { background: rgba(255, 255, 255, 0.05); }

        /* Badges */
        .badge-custom { 
            padding: 6px 14px; 
            border-radius: 50px; 
            font-weight: 600; 
            font-size: 0.8rem; 
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-present { background: rgba(16, 185, 129, 0.15); color: var(--primary-accent); border: 1px solid rgba(16, 185, 129, 0.4); }
        .badge-absent { background: rgba(239, 68, 68, 0.15); color: var(--danger-accent); border: 1px solid rgba(239, 68, 68, 0.4); }

        /* --- Offcanvas Profile Menu --- */
        .custom-offcanvas {
            background: rgba(12, 12, 15, 0.98) !important;
            backdrop-filter: blur(40px);
            -webkit-backdrop-filter: blur(40px);
            border-left: 1px solid var(--glass-highlight);
            color: var(--text-main);
        }
        .custom-offcanvas .offcanvas-header {
            border-bottom: 1px solid var(--glass-border);
        }
        
        .profile-pic-large { 
            width: 90px; 
            height: 90px; 
            border-radius: 50%; 
            background: rgba(255,255,255,0.08); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 2.2rem; 
            color: #fff; 
            margin: 0 auto 20px auto; 
            border: 2px solid var(--glass-highlight);
            box-shadow: 0 10px 30px rgba(0,0,0,0.8);
            position: relative;
        }
        .profile-pic-large::after {
            content: '';
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 20px;
            height: 20px;
            background: var(--primary-accent);
            border: 4px solid #0c0c0f;
            border-radius: 50%;
        }
        
        .info-row { display: flex; justify-content: space-between; align-items: center; padding: 18px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 0.95rem;}
        .info-row:last-child { border-bottom: none; }
        .info-label { color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;}
        
        .btn-logout { 
            background: rgba(239, 68, 68, 0.1); 
            color: #fca5a5; 
            border: 1px solid rgba(239, 68, 68, 0.4); 
            border-radius: 14px; 
            padding: 14px; 
            transition: all 0.3s; 
            font-weight: 600; 
            text-decoration: none; 
            display: flex; 
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 30px;
        }
        .btn-logout:hover { 
            background: rgba(239, 68, 68, 0.25); 
            color: #fff; 
            transform: translateY(-2px);
            box-shadow: 0 5px 20px var(--danger-glow);
        }

        /* Responsive tweaks */
        @media (max-width: 768px) {
            .glass-card { padding: 22px; }
            .stat-value { font-size: 2.2rem; }
            .percentage-text { font-size: 3rem; }
            .table th, .table td { padding: 14px 15px; }
            h3.fw-bold { font-size: 1.5rem; }
        }
    </style>
</head>

<body>

    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>

    <nav class="navbar-glass mb-5">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="#" class="brand-logo">
                <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"> Attend
            </a>
            
            <div class="d-flex align-items-center gap-3">
                <span class="text-white d-none d-sm-inline fw-semibold" style="font-size: 0.9rem; letter-spacing: 0.5px;">STUDENT PANEL</span>
                <div class="profile-btn" data-bs-toggle="offcanvas" data-bs-target="#profileOffcanvas" title="Open Profile">
                    <i class="fas fa-user text-white" style="font-size: 0.9rem;"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">

        <div class="mb-4 animate-fade-up">
            <h3 class="fw-bold mb-1">Welcome back, <?php echo htmlspecialchars(explode(' ', trim($user['name']))[0]); ?></h3>
            <p class=" fw-high bs-light">Here is your attendance overview for this semester.</p>
        </div>

        <div class="row g-4 mb-4 animate-fade-up delay-1">
            <div class="col-md-4 col-sm-6">
                <div class="glass-card">
                    <div class="stat-icon icon-total"><i class="fas fa-calendar-days"></i></div>
                    <p class="stat-label">Total Classes</p>
                    <h2 class="stat-value text-white"><?php echo $total; ?></h2>
                </div>
            </div>

            <div class="col-md-4 col-sm-6">
                <div class="glass-card">
                    <div class="stat-icon icon-present"><i class="fas fa-user-check"></i></div>
                    <p class="stat-label">Classes Attended</p>
                    <h2 class="stat-value text-white"><?php echo $present; ?></h2>
                </div>
            </div>

            <div class="col-md-4 col-sm-12">
                <div class="glass-card">
                    <div class="stat-icon icon-absent"><i class="fas fa-user-xmark"></i></div>
                    <p class="stat-label">Classes Missed</p>
                    <h2 class="stat-value text-white"><?php echo $absent; ?></h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            
            <div class="col-lg-8 animate-fade-up delay-2">
                <div class="glass-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-semibold mb-0 text-white">Recent Attendance</h5>
                        <button class="btn btn-sm btn-outline-secondary text-white" style="border-radius: 8px; font-size: 0.8rem; border-color: rgba(255,255,255,0.2); transition: all 0.3s; font-weight: 500;">View All</button>
                    </div>

                    <div class="table-responsive table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if($recent && mysqli_num_rows($recent) > 0){ ?>
                                <?php while($row = mysqli_fetch_assoc($recent)){ ?>
                                <tr>
                                    <td>
                                        <i class="far fa-calendar-alt text-white me-2"></i>
                                        <span class="fw-medium text-white"><?php echo date("d M Y", strtotime($row['date'])); ?></span>
                                    </td>
                                    <td class="text-white fw-medium"><?php echo date("l", strtotime($row['date'])); ?></td>
                                    <td>
                                        <?php if($row['status'] == 'present'){ ?>
                                            <span class="badge-custom badge-present"><i class="fas fa-check-circle"></i> Present</span>
                                        <?php } else { ?>
                                            <span class="badge-custom badge-absent"><i class="fas fa-times-circle"></i> Absent</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-white">
                                        <i class="fas fa-box-open fs-2 mb-3 d-block opacity-50"></i>
                                        No attendance data recorded yet.
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 animate-fade-up delay-3">
                <div class="glass-card mb-4 d-flex flex-column justify-content-center">
                    <h5 class="fw-semibold mb-1 text-white">Overall Performance</h5>
                    <p class="mb-4 fw-medium" style="font-size: 0.85rem;">Your current attendance rate</p>
                    
                    <div class="d-flex align-items-end gap-2 mt-2">
                        <span class="percentage-text"><?php echo $percentage; ?>%</span>
                    </div>

                    <div class="progress-container">
                        <div class="progress">
                            <div class="progress-bar-custom" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </div>
                    
                    <?php if($percentage >= 75) { ?>
                        <div class="mt-3 p-3 rounded-3" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3);">
                            <p class="text-success mb-0 fw-semibold" style="font-size: 0.85rem;"><i class="fas fa-shield-check me-2"></i> Excellent! You are on track.</p>
                        </div>
                    <?php } else if($percentage > 0) { ?>
                        <div class="mt-3 p-3 rounded-3" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3);">
                            <p class="text-danger mb-0 fw-semibold" style="font-size: 0.85rem;"><i class="fas fa-circle-exclamation me-2"></i> Below required attendance (75%).</p>
                        </div>
                    <?php } else { ?>
                        <div class="mt-3 p-3 rounded-3" style="background: rgba(255, 255, 255, 0.05); border: 1px solid var(--glass-border);">
                            <p class="text-white mb-0 fw-semibold" style="font-size: 0.85rem;"><i class="fas fa-info-circle me-2"></i> No data to calculate performance.</p>
                        </div>
                    <?php } ?>
                </div>
            </div>

        </div>

    </div>

    <div class="offcanvas offcanvas-end custom-offcanvas shadow-lg" tabindex="-1" id="profileOffcanvas" aria-labelledby="profileOffcanvasLabel">
        <div class="offcanvas-header p-4">
            <h6 class="offcanvas-title fw-semibold text-uppercase tracking-wider" id="profileOffcanvasLabel" style="letter-spacing: 1px; font-size: 0.85rem;">
                <i class="fas fa-id-badge me-2 text-white"></i> Student Identity
            </h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        
        <div class="offcanvas-body p-4 d-flex flex-column">
            
            <div class="text-center mb-5 mt-3">
                <div class="profile-pic-large">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h4 class="mb-2 fw-bold text-white"><?php echo htmlspecialchars($user['name']); ?></h4>
                <span class="badge" style="background: rgba(255,255,255,0.1); color: #fff; font-weight: 600; padding: 8px 14px; border: 1px solid var(--glass-highlight); border-radius: 50px;">
                    Roll No: <?php echo htmlspecialchars($student['roll_no'] ?? 'Unassigned'); ?>
                </span>
            </div>

            <div>
                <h6 class="text-white text-uppercase mb-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1px;">Account Details</h6>
                
                <div class="info-row">
                    <span class="info-label"><i class="fas fa-envelope me-2"></i>Email</span>
                    <span class="fw-medium text-white text-truncate ms-3" title="<?php echo htmlspecialchars($user['email']); ?>"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label"><i class="fas fa-chalkboard me-2"></i>Class</span>
                    <span class="fw-medium text-white text-end ms-3"><?php echo htmlspecialchars($student['class'] ?? 'N/A'); ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label"><i class="fas fa-calendar me-2"></i>Joined</span>
                    <span class="fw-medium text-white text-end ms-3">This Semester</span>
                </div>
            </div>

            <div class="mt-auto pt-4">
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Secure Logout
                </a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>