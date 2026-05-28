<?php
session_start();
include("conn.php");

$message = "";

// LOGIN LOGIC
if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Prepare query
    $stmt = mysqli_prepare($conn, "SELECT id, name, password, role FROM users WHERE email=?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if(mysqli_stmt_num_rows($stmt) > 0){

        mysqli_stmt_bind_result($stmt, $id, $name, $hashed_password, $role);
        mysqli_stmt_fetch($stmt);

        //  password
        if(password_verify($password, $hashed_password)){

            session_regenerate_id(true);

            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = $role;

            // Redirect
            if($role == "teacher"){
                header("Location: teacherdashboard.php");
            } else {
                header("Location: studentdashboard.php");
            }
            exit();

        } else {
            $message = "Invalid Password!";
        }

    } else {
        $message = " Email not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Attend Console</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            overflow: hidden;
            margin: 0;
            padding: 20px; 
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
            top: -150px;
            left: -150px;
        }

        .shape-2 {
            width: 350px;
            height: 350px;
            background: rgba(14, 165, 233, 0.1); /* Blue Glow */
            bottom: -100px;
            right: -100px;
            animation-delay: -6s;
        }

        @keyframes floatShape {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(40px, 50px) scale(1.05); }
        }

        /* ---Login Box --- */
        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
        }

        .login-glass-box {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 40px;
            border-radius: 24px;
            border: 1px solid var(--glass-border);
            border-top: 1px solid var(--glass-highlight);
            border-left: 1px solid var(--glass-highlight);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
            
            opacity: 0;
            transform: translateY(30px);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes slideUpFade {
            to { opacity: 1; transform: translateY(0); }
        }

        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-main);
            text-decoration: none;
            margin-bottom: 30px;
            transition: opacity 0.3s;
        }

        .brand-logo:hover {
            opacity: 0.8;
            color: var(--text-main);
        }

        .brand-logo img {
            width: 26px;
    filter: drop-shadow(2px 4px 6px black);        }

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

        /* --- Inputs & Forms --- */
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
            padding-left: 18px;
            transition: color 0.3s ease;
        }

        .input-group:focus-within .input-group-text {
            color: var(--primary-accent);
        }

        .form-control {
            background: transparent !important;
            border: none;
            color: var(--text-main) !important;
            padding: 14px 18px 14px 10px;
            font-size: 0.95rem;
            box-shadow: none !important;
        }

        .form-control::placeholder {
            color: #475569;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #121212 inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* --- Button --- */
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

        /* --- Utility --- */
        .alert-custom {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .forgot-link {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-link:hover {
            color: var(--text-main);
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .login-glass-box {
                padding: 30px 20px;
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

    <div class="login-wrapper">
        <div class="login-glass-box">
            
            <div class="text-center">
                <a href="index.php" class="brand-logo">
                    <img src="https://cdn-icons-png.flaticon.com/512/5556/5556468.png" alt="logo"> 
                    Attend
                </a>
                <h2 class="title">Welcome Back</h2>
                <p class="subtitle">Enter your credentials to Sign In.</p>
            </div>

            <?php if($message != ""){ ?>
                <div class="alert alert-custom mb-4">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <form method="POST">
                
                <div class="mb-4">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="name@institution.com" required>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Password</label>
                        <a href="#" class="forgot-link">Forgot password?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-accent w-100">
                    Sign In
                </button>

            </form>

            <div class="text-center mt-4 pt-2">
                <span class="text-secondary" style="font-size: 0.9rem;">Don't have an account?</span> 
                <a href="registration.php" class="auth-link ms-1">Register here</a>
            </div>
            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>