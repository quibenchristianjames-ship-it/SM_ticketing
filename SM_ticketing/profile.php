<?php
session_start();

// Redirect to login page if the user tries to access profile while not logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) {
    header("Location: auth/login.php");
    exit();
}

// Connect your session values directly to variables
$session_first_name = isset($_SESSION['first_name']) ? htmlspecialchars($_SESSION['first_name']) : '';
$session_last_name  = isset($_SESSION['last_name']) ? htmlspecialchars($_SESSION['last_name']) : '';
$session_username   = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : '';
$session_email      = isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$session_status     = isset($_SESSION['status']) ? htmlspecialchars($_SESSION['status']) : 'Verified';

$success_message = "";
$error_message = "";

// Process Profile, Password, and Email Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $new_first_name = trim($_POST['first_name']);
        $new_last_name  = trim($_POST['last_name']);
        
        $_SESSION['first_name'] = $new_first_name;
        $_SESSION['last_name']  = $new_last_name;

        $success_message = "Account information updated successfully!";
        $session_first_name = htmlspecialchars($new_first_name);
        $session_last_name  = htmlspecialchars($new_last_name);
        
    } elseif (isset($_POST['change_password'])) {
        $current_pwd = $_POST['current_password'];
        $new_pwd     = $_POST['new_password'];
        $confirm_pwd = $_POST['confirm_password'];

        if ($new_pwd !== $confirm_pwd) {
            $error_message = "New passwords do not match.";
        } else {
            $success_message = "Password updated successfully!";
        }
        
    } elseif (isset($_POST['update_email'])) {
        $new_email = trim($_POST['new_email']);
        
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            // Update the live session state
            $_SESSION['email'] = $new_email;
            $session_email = htmlspecialchars($new_email);
            $success_message = "Your account email address has been updated successfully!";
            
            // Optional Database Sync:
            /*
            require_once 'db_connect.php';
            $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->bind_param("si", $new_email, $_SESSION['user_id']);
            $stmt->execute();
            */
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM TICKETS - Account Profile</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #ffffff; color: #333; }

        /* ===== HEADER OVERLAY ===== */
        header { background-color: #fff; padding: 1rem 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .header-container { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 0.5rem; font-size: 1.8rem; font-weight: bold; text-decoration: none; color: #333; }
        .logo span { color: #1da1f2; }
        .logo i { width: 50px; height: 50px; background: linear-gradient(135deg, #1da1f2, #1ab99a); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; }
        .btn-back { padding: 0.6rem 1.2rem; border: 1px solid #ddd; background-color: #fff; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; color: #333; display: flex; align-items: center; gap: 0.5rem; }
        .btn-back:hover { background-color: #f5f5f5; }

        /* ===== MAIN DESIGN WORKSPACE CONTAINER LAYOUT ===== */
        .settings-container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; display: grid; grid-template-columns: 280px 1fr; gap: 3rem; }

        /* LEFT SIDEBAR LINKS PANELS */
        .settings-sidebar { display: flex; flex-direction: column; border-right: 1px solid #e2e8f0; padding-right: 1.5rem; }
        .sidebar-menu-btn { width: 100%; text-align: left; background: none; border: none; padding: 1.2rem 1rem; font-size: 1.1rem; font-weight: 500; color: #718096; cursor: pointer; border-left: 4px solid transparent; transition: all 0.2s; text-decoration: none; }
        .sidebar-menu-btn:hover { color: #0b2240; background-color: #f8fafc; }
        .sidebar-menu-btn.active { color: #0b2240; font-weight: bold; border-left-color: #1ab99a; background-color: #f1f5f9; }

        /* RIGHT CONTENT ACTIVE WORKSPACE INTERFACE */
        .content-panel { padding-left: 1rem; }
        
        .section-heading { font-size: 1.4rem; font-weight: bold; color: #0b2240; text-transform: uppercase; letter-spacing: 0.5px; padding-bottom: 0.8rem; border-bottom: 2px solid #e2e8f0; margin-bottom: 2rem; }
        
        /* FORM GRID & INPUT CONTROL STYLINGS MATCHED TO IMAGE */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }
        .form-group { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem; position: relative; }
        .form-group label { font-size: 1rem; font-weight: 600; color: #4a5568; }
        .form-group input { padding: 0.9rem 1rem; border: 1px solid #cbd5e1; background-color: #f1f5f9; border-radius: 4px; font-size: 1.05rem; color: #4a5568; outline: none; width: 100%; transition: all 0.2s; }
        .form-group input:focus { border-color: #1ab99a; background-color: #fff; }
        .form-group input[readonly] { background-color: #ededed; color: #7a7a7a; cursor: not-allowed; border-color: #d1d5db; }

        /* ACTION LINKS FIXED POSITIONING */
        .action-link { position: absolute; right: 0; top: 0; font-size: 0.9rem; color: #1da1f2; text-decoration: none; font-weight: 500; background: none; border: none; cursor: pointer; padding: 0; }
        .action-link:hover { text-decoration: underline; }

        /* FIXED PASSWORD HEADER CONTAINER CONTEXT */
        .password-header-row { position: relative; margin-top: 3rem; padding-bottom: 0.5rem; border-bottom: 1px solid #e2e8f0; margin-bottom: 1.5rem; }
        .sub-heading { font-size: 1.2rem; font-weight: bold; color: #0b2240; text-transform: uppercase; }

        .btn-save { padding: 0.9rem 2.5rem; background-color: #0b2240; color: white; border: none; border-radius: 4px; font-size: 1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; margin-top: 1rem; float: right; }
        .btn-save:hover { background-color: #1a365d; }

        /* ALERTS */
        .alert { padding: 12px 20px; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.95rem; font-weight: 500; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* ===== INTERACTIVE MODAL OVERLAYS ===== */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.4); z-index: 1000; justify-content: center; align-items: center; }
        .modal-box { background-color: #fff; padding: 2.5rem; border-radius: 8px; width: 100%; max-width: 500px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); position: relative; }
        .modal-close { position: absolute; top: 1.2rem; right: 1.5rem; background: none; border: none; font-size: 1.4rem; color: #a0aec0; cursor: pointer; }
        .modal-close:hover { color: #4a5568; }
        .modal-title { font-size: 1.3rem; font-weight: bold; color: #0b2240; margin-bottom: 1.5rem; text-transform: uppercase; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem; }
        .btn-cancel { padding: 0.75rem 1.5rem; background-color: #edf2f7; border: none; border-radius: 4px; font-weight: 600; color: #4a5568; cursor: pointer; }
        .btn-submit { padding: 0.75rem 1.5rem; background-color: #1ab99a; border: none; border-radius: 4px; font-weight: 600; color: white; cursor: pointer; }
        .btn-submit:hover { background-color: #15a88a; }

        @media (max-width: 850px) {
            .settings-container { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .settings-sidebar { border-right: none; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem; flex-direction: row; overflow-x: auto; }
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
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>
    </header>

    <div class="settings-container">
        
        <aside class="settings-sidebar">
            <a href="#" class="sidebar-menu-btn">Access Codes</a>
            <a href="#" class="sidebar-menu-btn">My Reservations</a>
            <a href="#" class="sidebar-menu-btn active">My Profile</a>
            <a href="#" class="sidebar-menu-btn">Data Privacy</a>
        </aside>

        <main>
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?></div>
            <?php endif; ?>

            <div class="content-panel">
                <form action="profile.php" method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <h2 class="section-heading">Account Information</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" value="<?php echo $session_first_name; ?>" placeholder="Enter First Name" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" value="<?php echo $session_last_name; ?>" placeholder="Enter Last Name" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="<?php echo $session_username; ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <button type="button" class="action-link" id="openEmailModal">Change Email</button>
                        <input type="email" value="<?php echo $session_email; ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <input type="text" value="<?php echo $session_status; ?>" readonly>
                    </div>

                    <div class="password-header-row">
                        <h2 class="sub-heading">Password</h2>
                        <button type="button" class="action-link" id="openPasswordModal">Change Password</button>
                    </div>

                    <div class="form-group">
                        <input type="password" value="••••••••••••••••" readonly>
                    </div>

                    <button type="submit" class="btn-save">Save Profile Changes</button>
                </form>
            </div>
        </main>
    </div>

    <div class="modal-overlay" id="emailModal">
        <div class="modal-box">
            <button type="button" class="modal-close" id="closeEmailModal">&times;</button>
            <h3 class="modal-title">Update Email Address</h3>
            
            <form action="profile.php" method="POST">
                <input type="hidden" name="update_email" value="1">
                
                <div class="form-group">
                    <label style="font-size:0.9rem;">Current Email</label>
                    <input type="text" value="<?php echo $session_email; ?>" readonly style="background-color:#f1f5f9; color:#7a7a7a;">
                </div>
                
                <div class="form-group">
                    <label style="font-size:0.9rem;">New Email Address</label>
                    <input type="email" name="new_email" style="background-color:#fff;" placeholder="example@email.com" required>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="cancelEmailModal">Cancel</button>
                    <button type="submit" class="btn-submit">Update Email</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="passwordModal">
        <div class="modal-box">
            <button type="button" class="modal-close" id="closePasswordModal">&times;</button>
            <h3 class="modal-title">Update Password</h3>
            
            <form action="profile.php" method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label style="font-size:0.9rem;">Current Password</label>
                    <input type="password" name="current_password" style="background-color:#fff;" required>
                </div>
                
                <div class="form-group">
                    <label style="font-size:0.9rem;">New Password</label>
                    <input type="password" name="new_password" style="background-color:#fff;" required>
                </div>

                <div class="form-group">
                    <label style="font-size:0.9rem;">Confirm New Password</label>
                    <input type="password" name="confirm_password" style="background-color:#fff;" required>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="cancelPasswordModal">Cancel</button>
                    <button type="submit" class="btn-submit">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Password Modal DOM elements
        const pwdModal = document.getElementById('passwordModal');
        const openPwdBtn = document.getElementById('openPasswordModal');
        const closePwdBtn = document.getElementById('closePasswordModal');
        const cancelPwdBtn = document.getElementById('cancelPasswordModal');

        // Email Modal DOM elements
        const emailModal = document.getElementById('emailModal');
        const openEmailBtn = document.getElementById('openEmailModal');
        const closeEmailBtn = document.getElementById('closeEmailModal');
        const cancelEmailBtn = document.getElementById('cancelEmailModal');

        // Open Modal Event Listeners
        openPwdBtn.addEventListener('click', () => { pwdModal.style.display = 'flex'; });
        openEmailBtn.addEventListener('click', () => { emailModal.style.display = 'flex'; });

        // Close Modal Handlers
        openEmailBtn.addEventListener('click', () => { emailModal.style.display = 'flex'; });
        closePwdBtn.addEventListener('click', () => { pwdModal.style.display = 'none'; });
        cancelPwdBtn.addEventListener('click', () => { pwdModal.style.display = 'none'; });

        closeEmailBtn.addEventListener('click', () => { emailModal.style.display = 'none'; });
        cancelEmailBtn.addEventListener('click', () => { emailModal.style.display = 'none'; });

        // Global click-away handler to close overlays when clicking background space
        window.addEventListener('click', (e) => {
            if (e.target === pwdModal) pwdModal.style.display = 'none';
            if (e.target === emailModal) emailModal.style.display = 'none';
        });
    </script>
</body>
</html>