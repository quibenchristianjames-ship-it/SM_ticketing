<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MALL TICKETS - Login</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ===== CORE RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: #334155;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 1.5rem;
        }

        /* ===== MAIN LOGIN CARD FRAME CONTAINER ===== */
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            padding: 3rem 2.5rem;
            border: 1px solid #f1f5f9;
        }

        /* Brand Identity Header */
        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
            text-decoration: none;
            margin-bottom: 0.5rem;
        }

        .brand-logo span {
            color: #1da1f2;
        }

        .brand-logo i {
            width: 46px;
            height: 46px;
            background: linear-gradient(135deg, #1da1f2, #1ab99a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.4rem;
        }

        .login-subtitle {
            font-size: 0.95rem;
            color: #64748b;
            font-weight: 500;
        }

        /* ===== INTERACTIVE DATA INPUT FIELDS ===== */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
        }

        .input-icon-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-wrapper i {
            position: absolute;
            left: 1.25rem;
            color: #94a3b8;
            font-size: 1.05rem;
            transition: color 0.2s ease;
        }

        .form-control {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 3rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #1e293b;
            background-color: #f8fafc;
            outline: none;
            transition: all 0.2s ease-in-out;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        /* Focus & Interactive Animations */
        .form-control:focus {
            border-color: #1da1f2;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(29, 161, 242, 0.12);
        }

        .form-control:focus + i {
            color: #1da1f2;
        }

        /* Extra Utilities Form Options */
        .form-options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            font-size: 0.88rem;
        }

        .remember-me-checkbox {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            color: #475569;
            user-select: none;
        }

        .remember-me-checkbox input {
            accent-color: #1ab99a;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .forgot-password-link {
            color: #1da1f2;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password-link:hover {
            text-decoration: underline;
        }

        /* ===== INTERACTIVE CONTROLS / SUBMIT ACTION ===== */
        .btn-submit-login {
            width: 100%;
            padding: 1rem;
            background-color: #1ab99a;
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(26, 185, 154, 0.2);
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-submit-login:hover {
            background-color: #15a88a;
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(26, 185, 154, 0.25);
        }

        .btn-submit-login:active {
            transform: translateY(0);
        }

        /* Account Registration Navigation Link Row */
        .auth-switch-footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.95rem;
            color: #64748b;
            border-top: 1px solid #f1f5f9;
            padding-top: 1.5rem;
        }

        .auth-switch-footer a {
            color: #1da1f2;
            text-decoration: none;
            font-weight: 600;
        }

        .auth-switch-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="session-alert" style="background:#fee2e2;color:#991b1b;border-color:#fecaca;margin:0 auto 1rem;max-width:440px;">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="login-card">
        <div class="login-header">
            <a href="../index.php" class="brand-logo">
                <i class="fas fa-ticket-alt"></i>
                <span>MALL</span> TICKETS
            </a>
            <p class="login-subtitle">Sign in to your account to continue</p>
        </div>

        <form action="login_process.php" method="POST">
            
            <div class="form-group">
                <label for="email">Username</label>
                <div class="input-icon-wrapper">
                    <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" required autocomplete="username">
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon-wrapper">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <div class="form-options-row">
                <label class="remember-me-checkbox">
                    <input type="checkbox" name="remember_me">
                    Remember me
                </label>
                <a href="#" class="forgot-password-link">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-submit-login">Log In</button>
        </form>

        <div class="auth-switch-footer">
            Don't have an account? <a href="register.php">Sign Up</a>
        </div>
    </div>

</body>
</html>