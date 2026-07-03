<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM Tickets - Register</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ===== HEADER REPLICATED ===== */
        header {
            background-color: #fff;
            padding: 1rem 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.6rem;
            font-weight: bold;
            text-decoration: none;
            color: #1e293b;
        }

        .logo span {
            color: #1da1f2;
        }

        .logo i {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #1da1f2, #1ab99a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn-login-nav {
            padding: 0.7rem 1.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: transparent;
            color: #475569;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-login-nav:hover {
            background-color: #f1f5f9;
            color: #1e293b;
        }

        /* ===== MAIN SECTION CONTAINER ===== */
        .register-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 3rem 1.5rem;
        }

        .register-container {
            width: 100%;
            max-width: 950px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            padding: 3rem;
        }

        .register-title-block {
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .register-title-block h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            text-transform: uppercase;
        }

        /* Responsive Forms Layout Grid */
        .form-sections-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3.5rem;
        }

        .section-heading {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-heading i {
            color: #1da1f2;
        }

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

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i {
            position: absolute;
            left: 1rem;
            color: #94a3b8;
            font-size: 1rem;
            transition: color 0.2s;
        }

        .form-control {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #334155;
            background-color: #f8fafc;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .form-control:focus {
            border-color: #1ab99a;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(26, 185, 154, 0.12);
        }

        .form-control:focus + i {
            color: #1ab99a;
        }

        /* Notice banner widget */
        .important-notice {
            background-color: #f0fdf4;
            border-left: 4px solid #1ab99a;
            padding: 1.25rem;
            border-radius: 0 8px 8px 0;
            margin-top: 2rem;
        }

        .important-notice p {
            font-size: 0.85rem;
            line-height: 1.5;
            color: #1e293b;
        }

        .important-notice strong {
            color: #15803d;
            font-weight: 700;
        }

        /* Registration Submission Footer Row */
        .form-action-row {
            grid-column: span 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f1f5f9;
            padding-top: 2rem;
            margin-top: 1.5rem;
        }

        .auth-switch-text {
            font-size: 0.95rem;
            color: #64748b;
        }

        .auth-switch-text a {
            color: #1da1f2;
            text-decoration: none;
            font-weight: 600;
        }

        .auth-switch-text a:hover {
            text-decoration: underline;
        }

        .btn-submit-signup {
            padding: 1rem 2.5rem;
            background-color: #1ab99a;
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(26, 185, 154, 0.2);
            transition: all 0.2s ease;
        }

        .btn-submit-signup:hover {
            background-color: #15a88a;
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(26, 185, 154, 0.25);
        }

        .btn-submit-signup:active {
            transform: translateY(0);
        }

        /* ===== RESPONSIVE MEDIA BREAKPOINTS ===== */
        @media (max-width: 900px) {
            .form-sections-grid {
                grid-template-columns: 1fr;
                gap: 2.5rem;
            }

            .form-action-row {
                grid-column: span 1;
                flex-direction: column-reverse;
                gap: 1.5rem;
                text-align: center;
            }

            .btn-submit-signup {
                width: 100%;
            }

            .register-container {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>

    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-ticket-alt"></i>
                <span>MALL</span> TICKETS
            </a>
            <div class="header-actions">
                <a href="login.php" class="btn-login-nav">LOGIN</a>
            </div>
        </div>
    </header>

    <div class="register-wrapper">
        <div class="register-container">
            <div class="register-title-block">
                <h1>Register</h1>
            </div>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="session-alert" style="background:#fee2e2;color:#991b1b;border-color:#fecaca;margin-bottom:1.5rem;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form action="register_process.php" method="POST">
                <div class="form-sections-grid">
                    
                    <div class="form-column">
                        <h3 class="section-heading"><i class="fas fa-shield-alt"></i> Username and Password</h3>
                        
                        <div class="form-group">
                            <label for="username">Username</label>
                            <div class="input-wrapper">
                                <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" required>
                                <i class="fas fa-user"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                                <i class="fas fa-lock"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Re-type your password</label>
                            <div class="input-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type your password" required>
                                <i class="fas fa-check-double"></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-column">
                        <h3 class="section-heading"><i class="fas fa-id-card"></i> Personal Information</h3>
                        
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <div class="input-wrapper">
                                <input type="text" id="first_name" name="first_name" class="form-control" placeholder="Enter Your First Name" required>
                                <i class="fas fa-address-book"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <div class="input-wrapper">
                                <input type="text" id="last_name" name="last_name" class="form-control" placeholder="Enter Your Last Name" required>
                                <i class="fas fa-address-book"></i>
                            </div>
                        </div>

                        <div class="important-notice">
                            <p><strong>IMPORTANT:</strong> Please make sure that the First Name and Last Name you entered in this registration matches your acceptable valid government ID. In case of discrepancy, we reserve the right to require you to submit supporting documentation.</p>
                        </div>
                    </div>

                    <div class="form-action-row">
                        <div class="auth-switch-text">
                            Already have an account? <a href="login.php">Log In</a>
                        </div>
                        <button type="submit" class="btn-submit-signup">SIGN UP</button>
                    </div>

                </div>
            </form>
        </div>
    </div>

</body>
</html>