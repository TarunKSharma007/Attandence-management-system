<?php
session_start();
include("conn.php");

// To define if alert is success or error
$msg_type = "";
$message = "";

if (isset($_POST['register'])) {

    $role = strtolower(trim($_POST['role']));
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $class = trim($_POST['class']);
    $course = trim($_POST['course']);

    // VALIDATION
    if ($password !== $confirm_password) {
        $message = " Passwords do not match!";
        $msg_type = "error";
    } else {

        // CHECK EMAIL 
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email=?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $message = "Email already exists!";
            $msg_type = "error";
        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // INSERT USER
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password, role, class, course) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param($stmt, "ssssss", $name, $email, $hashed_password, $role, $class, $course);

            if (mysqli_stmt_execute($stmt)) {

                $user_id = mysqli_insert_id($conn);

                // STUDENT TABLE INSERT
                if ($role === "student") {
                    $roll_no = "ROLL" . rand(1000, 9999);

                    $stmt2 = mysqli_prepare(
                        $conn,
                        "INSERT INTO students (user_id, roll_no, class) VALUES (?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($stmt2, "iss", $user_id, $roll_no, $class);
                    mysqli_stmt_execute($stmt2);
                }

                // TEACHER TABLE INSERT
                if ($role === "teacher") {
                    $stmt3 = mysqli_prepare(
                        $conn,
                        "INSERT INTO teachers (user_id, department) VALUES (?, ?)"
                    );
                    mysqli_stmt_bind_param($stmt3, "is", $user_id, $course);
                    mysqli_stmt_execute($stmt3);
                }

                $message = "Registration Successful! <a href='login.php' class='alert-link'>Login Now</a>";
                $msg_type = "success";

            } else {
                $message = "Error occurred!";
                $msg_type = "error";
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
    <title>Create Account | Attend Console</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-base: #050505;
            --primary-accent: #10B981;
            --primary-hover: #059669;
            --primary-glow: rgba(16, 185, 129, 0.2);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --glass-bg: rgba(15, 15, 15, 0.6);
            --glass-border: rgba(255, 255, 255, 0.08);
            --glass-highlight: rgba(255, 255, 255, 0.15);
            --input-bg: rgba(0, 0, 0, 0.3);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-base);
            color: var(--text-main);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            margin: 0;
            padding: 40px 20px;
        }

        /* --- Background Shapes --- */
        .shape {
            position: absolute;
            filter: blur(80px);
            z-index: 0;
            border-radius: 50%;
            animation: floatShape 12s infinite alternate ease-in-out;
            pointer-events: none;
        }

        .shape-1 {
            width: 400px;
            height: 400px;
            background: rgba(16, 185, 129, 0.15);
            /* Emerald Glow */
            top: -50px;
            left: -100px;
        }

        .shape-2 {
            width: 350px;
            height: 350px;
            background: rgba(14, 165, 233, 0.1);
            /* Blue Glow */
            bottom: -50px;
            right: -100px;
            animation-delay: -6s;
        }

        @keyframes floatShape {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(40px, -40px) scale(1.05);
            }
        }

        .register-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 600px;
        }

        .register-glass-box {
            background: var(--glass-bg);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            padding: 45px 40px;
            border-radius: 24px;
            border: 1px solid var(--glass-border);
            border-top: 1px solid var(--glass-highlight);
            border-left: 1px solid var(--glass-highlight);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.7);

            opacity: 0;
            transform: translateY(30px);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes slideUpFade {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* --- Branding --- */
        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
            text-decoration: none;
            margin-bottom: 20px;
            transition: opacity 0.3s;
        }

        .brand-logo:hover {
            opacity: 0.8;
            color: var(--text-main);
        }

        .brand-logo img {
            width: 26px;
            filter: drop-shadow(2px 4px 6px black);
        }

        .title {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 30px;
        }

        /* --- Forms & Inputs --- */
        .form-label {
            color: #e2e8f0;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .input-group {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .input-group:focus-within {
            border-color: var(--primary-accent);
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 0 0 4px var(--primary-glow);
        }

        .input-group-text {
            background: transparent;
            border: none;
            color: var(--text-muted);
            padding-left: 16px;
            padding-right: 8px;
            transition: color 0.3s ease;
        }

        .input-group:focus-within .input-group-text {
            color: var(--primary-accent);
        }

        .form-control,
        .form-select {
            background: transparent !important;
            border: none;
            color: var(--text-main) !important;
            padding: 12px 16px 12px 10px;
            font-size: 0.95rem;
            box-shadow: none !important;
        }

        .form-control::placeholder {
            color: #475569;
        }

        .form-select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 1rem center !important;
            background-size: 16px 12px !important;
            appearance: none;
        }

        select option {
            background-color: #121212;
            color: #ffffff;
            padding: 10px;
        }

        select:invalid {
            color: #475569 !important;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #121212 inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* --- Buttons --- */
        .btn-accent {
            background: var(--primary-accent);
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 12px;
            padding: 14px;
            border: none;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            margin-top: 15px;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
        }

        .btn-accent:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-accent:active {
            transform: translateY(0);
        }

        /* --- Alerts --- */
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            border-radius: 12px;
        }

        .alert-success-custom {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
            border-radius: 12px;
        }

        .alert-link {
            color: #ffffff;
            font-weight: bold;
            text-decoration: underline;
        }

        .auth-link {
            color: var(--primary-accent);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .auth-link:hover {
            color: #34d399;
            text-shadow: 0 0 8px rgba(52, 211, 153, 0.4);
        }

        /* Delays for animation */
        .delay-1 {
            animation-delay: 0.1s;
        }

        .delay-2 {
            animation-delay: 0.2s;
        }

        .delay-3 {
            animation-delay: 0.3s;
        }

        /* Mobile Specific Adjustments */
        @media (max-width: 768px) {
            .register-glass-box {
                padding: 35px 25px;
                border-radius: 20px;
            }

            .title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>

    <div class="register-wrapper">
        <div class="register-glass-box">

            <div class="text-center">
                <a href="index.php" class="brand-logo">
                    <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo">
                    Attend
                </a>
                <h2 class="title">Create Account</h2>
                <p class="subtitle">Join the institutional attendance ecosystem.</p>
            </div>

            <?php if ($message != "") {
                $alertClass = ($msg_type == "success") ? "alert-success-custom" : "alert-error";
                ?>
                <div class="alert <?php echo $alertClass; ?> mb-4 p-3 text-center d-flex align-items-center justify-content-center gap-2"
                    style="font-size: 0.95rem;">
                    <?php if ($msg_type == "error") {
                        echo '<i class="fas fa-exclamation-circle"></i>';
                    } ?>
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <form method="POST" class="animate-fade-up delay-2">

                <div class="row">
                    <div class="col-12 col-md-5 mb-3">
                        <label class="form-label">Role</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                            <select name="role" class="form-select" required>
                                <option disabled selected value="">Select Role</option>
                                <option value="teacher">Teacher</option>
                                <option value="student">Student</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-7 mb-3">
                        <label class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="name" class="form-control" placeholder="e.g. John Doe" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="name@institution.com"
                            required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label">Class</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-chalkboard-user"></i></span>
                            <select name="class" class="form-select" required>
                                <option disabled selected value="">Select Class</option>
                                <option>BCA 1st Year</option>
                                <option>BCA 2nd Year</option>
                                <option>BCA 3rd Year</option>
                                <option>B.Tech 1st Year</option>
                                <option>B.Tech 2nd Year</option>
                                <option>B.Tech 3rd Year</option>
                                <option>B.Tech 4th Year</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label">Course</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-book"></i></span>
                            <select name="course" class="form-select" required>
                                <option disabled selected value="">Select Course</option>
                                <option>Computer Science</option>
                                <option>Information Technology</option>
                                <option>Mechanical</option>
                                <option>Civil</option>
                                <option>Electronics</option>
                                <option>BCA</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-md-6 mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 mb-4">
                        <label class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-shield-alt"></i></span>
                            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••"
                                required>
                        </div>
                    </div>
                </div>

                <button type="submit" name="register" class="btn btn-accent w-100">
                    Create Account
                </button>

            </form>

            <div class="text-center mt-4 pt-2 animate-fade-up delay-3">
                <span class="text-muted" style="font-size: 0.9rem;">Already have an account?</span>
                <a href="login.php" class="auth-link ms-1">Sign In</a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>