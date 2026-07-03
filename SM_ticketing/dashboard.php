<?php
session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) {
    header("Location: auth/login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username'] ?? 'Staff');

require_once __DIR__ . '/config/db.php';

$database = new Database();
$conn = $database->getConnection();

function getDefaultTicketTiers() {
    return [
        ['name' => 'SVIP STANDING', 'price' => '15400.00', 'limit' => 100],
        ['name' => 'VIP A PREMIUM', 'price' => '13250.00', 'limit' => 150],
        ['name' => 'VIP A REGULAR', 'price' => '11700.00', 'limit' => 200],
        ['name' => 'VIP B PREMIUM', 'price' => '10100.00', 'limit' => 250],
    ];
}

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function handleDashboardResponse($success_message = '', $error_message = '', $anchor = '') {
    if (isAjaxRequest()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success_message !== '' && $error_message === '', 'message' => $success_message ?: $error_message]);
        exit;
    } else {
        if ($success_message !== '') {
            $_SESSION['dashboard_success'] = $success_message;
        }
        if ($error_message !== '') {
            $_SESSION['dashboard_error'] = $error_message;
        }
        $target = 'dashboard.php';
        if ($anchor !== '') {
            $target .= '#' . ltrim($anchor, '#');
        }
        header("Location: " . $target);
        exit();
    }
}

// POST processing logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- HANDLE ACCEPT ORDER REQUEST ---
    if ($action === 'accept_order') {
        $orderIdToAccept = $_POST['order_id'] ?? '';
        if (!empty($orderIdToAccept)) {
            try {
                $stmt = $conn->prepare("UPDATE orders SET status = 'ACCEPTED' WHERE order_id = ?");
                if ($stmt) {
                    $stmt->bind_param('s', $orderIdToAccept);
                    $stmt->execute();
                    $stmt->close();
                    handleDashboardResponse("Order tracking reference $orderIdToAccept was successfully approved.", '', 'manage-orders');
                }
            } catch (Exception $e) {
                handleDashboardResponse('', "Failed to approve order: " . $e->getMessage(), 'manage-orders');
            }
        } else {
            handleDashboardResponse('', 'Invalid Order Reference provided.', 'manage-orders');
        }
    }

    // --- HANDLE REJECT ORDER REQUEST ---
    if ($action === 'reject_order') {
        $orderIdToReject = $_POST['order_id'] ?? '';
        if (!empty($orderIdToReject)) {
            try {
                $stmt = $conn->prepare("UPDATE orders SET status = 'REJECTED' WHERE order_id = ?");
                if ($stmt) {
                    $stmt->bind_param('s', $orderIdToReject);
                    $stmt->execute();
                    $stmt->close();
                    handleDashboardResponse("Order tracking reference $orderIdToReject was successfully rejected.", '', 'manage-orders');
                }
            } catch (Exception $e) {
                handleDashboardResponse('', "Failed to reject order: " . $e->getMessage(), 'manage-orders');
            }
        } else {
            handleDashboardResponse('', 'Invalid Order Reference provided.', 'manage-orders');
        }
    }

    // After generating $eventId
if (isset($_FILES['event_images']) && !empty($_FILES['event_images']['name'][0])) {
    $galleryStmt = $conn->prepare("INSERT INTO event_gallery (event_id, image_path) VALUES (?, ?)");
    foreach ($_FILES['event_images']['tmp_name'] as $key => $tmpName) {
        $fileName = $_FILES['event_images']['name'][$key];
        $newFileName = md5(time() . $fileName . $key) . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
        $dest_path = __DIR__ . '/uploads/' . $newFileName;

        if (move_uploaded_file($tmpName, $dest_path)) {
            $path = 'uploads/' . $newFileName;
            $galleryStmt->bind_param('ss', $eventId, $path);
            $galleryStmt->execute();
        }
    }
    $galleryStmt->close();
}

    // --- HANDLE DELETE EVENT REQUEST (UPDATED TO DELETE ASSOCIATED ORDERS) ---
    if ($action === 'delete_event') {
        $eventIdToDelete = $_POST['event_id'] ?? '';

        if (!empty($eventIdToDelete)) {
            $conn->begin_transaction();
            try {
                // Fetch the event title first so we can remove matching entries from the orders table
                $titleStmt = $conn->prepare("SELECT title FROM events WHERE id = ?");
                $eventTitle = '';
                if ($titleStmt) {
                    $titleStmt->bind_param('s', $eventIdToDelete);
                    $titleStmt->execute();
                    $titleStmt->bind_result($eventTitle);
                    $titleStmt->fetch();
                    $titleStmt->close();
                }

                // 1. Delete associated ticket tiers first to preserve foreign key integrity
                $deleteTiersStmt = $conn->prepare("DELETE FROM event_ticket_tiers WHERE event_id = ?");
                if ($deleteTiersStmt) {
                    $deleteTiersStmt->bind_param('s', $eventIdToDelete);
                    $deleteTiersStmt->execute();
                    $deleteTiersStmt->close();
                }

                // 2. Delete the primary event log
                $deleteEventStmt = $conn->prepare("DELETE FROM events WHERE id = ?");
                if ($deleteEventStmt) {
                    $deleteEventStmt->bind_param('s', $eventIdToDelete);
                    $deleteEventStmt->execute();
                    $deleteEventStmt->close();
                }

                // 3. Delete any orders associated with this event title
                if (!empty($eventTitle)) {
                    $deleteOrdersStmt = $conn->prepare("DELETE FROM orders WHERE event_title = ?");
                    if ($deleteOrdersStmt) {
                        $deleteOrdersStmt->bind_param('s', $eventTitle);
                        $deleteOrdersStmt->execute();
                        $deleteOrdersStmt->close();
                    }
                }

                $conn->commit();
                handleDashboardResponse("Event and all its matching ticket orders were successfully purged.", '', 'manage-events');
            } catch (Exception $e) {
                $conn->rollback();
                handleDashboardResponse('', "Database Transaction Failure during deletion: " . $e->getMessage(), 'manage-events');
            }
        } else {
            handleDashboardResponse('', 'Invalid Event ID provided for deletion.', 'manage-events');
        }
    }

    if ($action === 'create_event') {
        $title = trim($_POST['title'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $date = trim($_POST['date'] ?? '');
        $layout = trim($_POST['layout'] ?? '');

        if ($title === '' || $venue === '' || $date === '' || $layout === '') {
            handleDashboardResponse('', 'All basic event info fields are required.', 'create-event');
        }

        // Handle File Upload for Event Image
        $image_path = null;
        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['event_image']['tmp_name'];
            $fileName = $_FILES['event_image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            // Validate allowed formats
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                // Ensure target directory exists
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Create unique file name to avoid overwrite issues
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $dest_path = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $image_path = 'uploads/' . $newFileName;
                }
            }
        }

        // Generate custom alphanumeric ID
        $eventId = 'EVT-' . strtoupper(bin2hex(random_bytes(4)));

        $conn->begin_transaction();

        try {
            // Prepared statement to save image path column
            $stmt = $conn->prepare("INSERT INTO events (id, title, venue, date, layout, image_path) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Events prepare failed: " . $conn->error);
            }
            $stmt->bind_param('ssssss', $eventId, $title, $venue, $date, $layout, $image_path);
            if (!$stmt->execute()) {
                throw new Exception("Events execute failed: " . $stmt->error);
            }
            $stmt->close();

            // Extract dynamic tier metadata configurations including structural limit parameters
            $tier_names = $_POST['tier_name'] ?? [];
            $tier_prices = $_POST['tier_price'] ?? [];
            $tier_limits = $_POST['tier_limit'] ?? [];

            if (!empty($tier_names)) {
                // Modified database template query to map ticket_limit allocations
                $tierStmt = $conn->prepare("INSERT INTO event_ticket_tiers (id, event_id, tier_name, price, ticket_limit) VALUES (?, ?, ?, ?, ?)");
                if (!$tierStmt) {
                    throw new Exception("Tiers prepare failed: " . $conn->error);
                }

                foreach ($tier_names as $index => $rawName) {
                    $tName = trim($rawName);
                    $tPrice = trim($tier_prices[$index] ?? '0.00');
                    $tLimit = intval($tier_limits[$index] ?? 0);

                    if ($tName !== '') {
                        $tierId = 'TIE-' . strtoupper(bin2hex(random_bytes(4)));
                        $tierStmt->bind_param('ssssi', $tierId, $eventId, $tName, $tPrice, $tLimit);
                        if (!$tierStmt->execute()) {
                            throw new Exception("Tiers execution failed: " . $tierStmt->error);
                        }
                    }
                }
                $tierStmt->close();
            }

            $conn->commit();
            handleDashboardResponse("Event successfully saved into memory storage tables.", '', 'create-event');

        } catch (Exception $e) {
            $conn->rollback();
            handleDashboardResponse('', "Database Transaction Failure: " . $e->getMessage(), 'create-event');
        }
    }
}

// Fetch Active Booking Orders from the database - Updated to select status
$ordersList = [];
try {
    $orderQuery = "SELECT order_id, event_title, event_venue, event_date, tiers_summary, grand_total, status, created_at FROM orders ORDER BY created_at DESC";
    $orderResult = $conn->query($orderQuery);
    if ($orderResult && $orderResult->num_rows > 0) {
        while ($row = $orderResult->fetch_assoc()) {
            $ordersList[] = $row;
        }
    }
} catch (Exception $e) {
    // Graceful fallback if table does not exist
}

// Fetch Active Events from the database
$eventsList = [];
try {
    $eventQuery = "SELECT id, title, venue, date, layout FROM events ORDER BY date ASC";
    $eventResult = $conn->query($eventQuery);
    if ($eventResult && $eventResult->num_rows > 0) {
        while ($row = $eventResult->fetch_assoc()) {
            $eventsList[] = $row;
        }
    }
} catch (Exception $e) {
    // Graceful fallback if table does not exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM Tickets - Admin Management Workspace</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background-color: #f8fafc; color: #0f172a; display: flex; min-height: 100vh; }
        
        /* SIDEBAR STYLES */
        .sidebar { width: 280px; background-color: #0b192c; color: #f8fafc; padding: 2rem 1.5rem; display: flex; flex-direction: column; position: fixed; top: 0; bottom: 0; left: 0; z-index: 10; }
        .sidebar-brand { font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem; margin-bottom: 3rem; color: #fff; text-decoration: none; }
        .sidebar-brand i { color: #38bdf8; }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
        .sidebar-link { display: flex; align-items: center; gap: 1rem; padding: 0.85rem 1rem; color: #94a3b8; text-decoration: none; border-radius: 8px; font-weight: 500; transition: all 0.2s; }
        .sidebar-link:hover, .sidebar-link.active { background-color: #1e293b; color: #fff; }
        .sidebar-link.active i { color: #38bdf8; }
        .sidebar-footer { margin-top: auto; padding-top: 1rem; border-top: 1px solid #1e293b; display: flex; justify-content: space-between; align-items: center; }
        .logout-btn { color: #f87171; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }

        /* MAIN CONTENT AREA */
        .main-workspace { margin-left: 280px; flex: 1; padding: 2.5rem; max-width: 1200px; }
        .workspace-header { margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; }
        .workspace-title { font-size: 2rem; font-weight: 700; color: #0f172a; }
        .user-badge { display: flex; align-items: center; gap: 0.5rem; background: #fff; padding: 0.5rem 1rem; border-radius: 9999px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); font-weight: 600; font-size: 0.95rem; }

        /* ALERT MESSAGES */
        .alert { padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 2rem; font-size: 0.95rem; font-weight: 500; display: flex; align-items: center; gap: 0.75rem; }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* PANELS & SECTIONS */
        .workspace-panel { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.02); padding: 2rem; margin-bottom: 3rem; scroll-margin-top: 40px; }
        .panel-heading { font-size: 1.35rem; font-weight: 700; margin-bottom: 1.5rem; color: #1e293b; display: flex; align-items: center; gap: 0.75rem; }
        
        /* FORM GRID SYSTEMS */
        .form-row-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-bottom: 1.5rem; }
        .form-row-grid.three-columns { grid-template-columns: 1fr 1fr 100px; }
        .form-group-block { display: flex; flex-direction: column; gap: 0.5rem; }
        .form-group-block.full-span { grid-column: 1 / -1; }
        label { font-size: 0.9rem; font-weight: 600; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; }
        input[type="text"], input[type="date"], input[type="number"], select { padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; font-family: inherit; color: #0f172a; background-color: #fff; transition: border-color 0.15s; width: 100%; }
        input[type="text"]:focus, input[type="date"]:focus, input[type="number"]:focus, select:focus { outline: none; border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14,165,233,0.1); }
        input[type="file"] { padding: 0.5rem 0; font-size: 0.95rem; }

        /* TIER ROW REPEATER STYLING */
        .tier-management-box { margin-top: 2rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.5rem; }
        .tier-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .tier-grid-container { display: flex; flex-direction: column; gap: 0.75rem; }
        
        /* ADJUSTED TIER GRID DESIGN FOR ACCOMMODATING TICKET QUANTITY PARAMETERS */
        .tier-data-row { display: grid; grid-template-columns: 1fr 160px 140px 50px; gap: 1rem; align-items: center; }
        
        /* ACTION UTILITY BUTTONS */
        .btn { padding: 0.75rem 1.5rem; font-size: 1rem; font-weight: 600; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; transition: background-color 0.15s, transform 0.1s; border: none; font-family: inherit; }
        .btn-primary { background-color: #0ea5e9; color: #fff; }
        .btn-primary:hover { background-color: #0284c7; }
        .btn-secondary { background-color: #e2e8f0; color: #334155; padding: 0.5rem 1rem; font-size: 0.9rem; }
        .btn-secondary:hover { background-color: #cbd5e1; }
        .btn-danger-icon { background: transparent; color: #ef4444; font-size: 1.2rem; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 6px; }
        .btn-danger-icon:hover { background: #fee2e2; }
        .btn-submit-action { margin-top: 1.5rem; width: 100%; justify-content: center; background-color: #10b981; color: #fff; }
        .btn-submit-action:hover { background-color: #059669; }
        
        /* MINI BUTTONS */
        .btn-mini-danger { background-color: #ef4444; color: white; border: none; padding: 0.4rem 0.8rem; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.25rem; }
        .btn-mini-danger:hover { background-color: #dc2626; }
        .btn-mini-success { background-color: #10b981; color: white; border: none; padding: 0.4rem 0.8rem; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.25rem; }
        .btn-mini-success:hover { background-color: #059669; }

        /* DATA TABLE STYLING FOR BOOKINGS & EVENTS */
        .orders-table { width: 100%; border-collapse: collapse; text-align: left; background: #fff; font-size: 0.95rem; }
        .orders-table th { padding: 1rem; background: #f1f5f9; color: #475569; border-bottom: 2px solid #e2e8f0; font-weight: 600; }
        .orders-table td { padding: 1.2rem 1rem; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .orders-row:hover { background: #f8fafc; }

        /* STATUS BADGE STYLES */
        .status-badge { display: inline-block; padding: 0.25rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-pending { background-color: #fef3c7; color: #d97706; }
        .badge-accepted { background-color: #dcfce7; color: #15803d; }
        .badge-rejected { background-color: #fee2e2; color: #b91c1c; }

        /* Update your .workspace-panel styles */
.workspace-panel { 
    display: none; /* Hidden by default */
    background: #fff; 
    border-radius: 12px; 
    border: 1px solid #e2e8f0; 
    box-shadow: 0 1px 3px rgba(0,0,0,0.02); 
    padding: 2rem; 
    margin-bottom: 3rem; 
}

.workspace-panel.active { 
    display: block; /* Visible only when active */
}
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="index.php" class="sidebar-brand">
            <i class="fas fa-ticket-alt"></i> SM TICKETS
        </a>
        <nav style="flex:1;">
            <ul class="sidebar-menu">
                <li><a href="#overview" class="sidebar-link active" data-target="overview"><i class="fas fa-chart-pie"></i> Overview</a></li>
                <li><a href="#create-event" class="sidebar-link" data-target="create-event"><i class="fas fa-plus-circle"></i> Create Event</a></li>
                <li><a href="#manage-events" class="sidebar-link" data-target="manage-events"><i class="fas fa-calendar-alt"></i> Manage Events</a></li>
                <li><a href="#manage-orders" class="sidebar-link" data-target="manage-orders"><i class="fas fa-shopping-bag"></i> Ticket Orders</a></li>
                <li><a href="#system-settings" class="sidebar-link" data-target="system-settings"><i class="fas fa-sliders-h"></i> System Settings</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <div style="font-size:0.85rem; color:#64748b;">Role: Administrator</div>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-workspace">
        <header class="workspace-header">
            <h1 class="workspace-title">Management Workspace</h1>
            <div class="user-badge"><i class="fas fa-user-shield" style="color:#0ea5e9;"></i> <?php echo $username; ?></div>
        </header>

        <?php if(isset($_SESSION['dashboard_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['dashboard_success']; unset($_SESSION['dashboard_success']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['dashboard_error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $_SESSION['dashboard_error']; unset($_SESSION['dashboard_error']); ?>
            </div>
        <?php endif; ?>

        <section id="overview" class="workspace-panel">
            <h2 class="panel-heading"><i class="fas fa-chart-line"></i> Operational Overview</h2>
            <p style="color:#64748b; line-height: 1.6;">Welcome to your administrative command layout center. Use this custom interface workspace environment to dynamically append incoming entertainment configurations, manage active physical seating grids, track transaction tallies, and adjust access tiers.</p>
        </section>

        <section id="create-event" class="workspace-panel">
            <h2 class="panel-heading"><i class="fas fa-calendar-plus"></i> Configure New Event Entry</h2>
            
            <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create_event">
                <div class="form-row-grid">
                    <div class="form-group-block">
                        <label for="event_title">Event Presentation Title</label>
                        <input type="text" id="event_title" name="title" placeholder="e.g., Grand Orchestral Concert Night" required>
                    </div>
                    <div class="form-group-block">
                        <label for="event_venue">Physical Venue Arena</label>
                        <input type="text" id="event_venue" name="venue" placeholder="e.g., SM Mall of Asia Arena, Hall A" required>
                    </div>
                </div>

                <div class="form-row-grid">
                    <div class="form-group-block">
                        <label for="event_date">Performance Schedule Date</label>
                        <input type="date" id="event_date" name="date" required>
                    </div>
                    <div class="form-group-block">
                        <label for="event_layout">Seating Layout Structural Matrix Mapping</label>
                        <select id="event_layout" name="layout" required>
                            <option value="">-- Choose Arena Layout Standard --</option>
                            <option value="Standard Arena Grid A">Standard Arena Grid A (End-stage Concert)</option>
                            <option value="Proscenium Theater Mode">Proscenium Theater Mode (Stage Front Focus)</option>
                            <option value="Center Stage Circular 360">Center Stage Circular 360 (In-The-Round Layout)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-grid">
                    <div class="form-group-block full-span">
                        <label for="event_image">Event Promotional Cover Banner Picture</label>
                        <input type="file" id="event_image" name="event_image" accept="image/png, image/jpeg, image/jpg, image/webp, image/gif">
                        <label for="event_images">Event Seat Plan</label>
                        <input type="file" id="event_images" name="event_images[]" multiple accept="image/*">
                        <small style="color:#64748b; margin-top:-2px;">Supported standard formats: JPEG, PNG, WEBP, or GIF.</small>
                    </div>
                </div>

                <div class="tier-management-box">
    <div class="tier-header-row">
        <label style="margin-bottom:0;">Configure Scalable Ticket Tiers & Limits</label>
        <button type="button" class="btn btn-secondary" id="addNewTierBtn"><i class="fas fa-plus"></i> Append Row</button>
    </div>
    
    <div class="tier-data-row" style="margin-bottom: 0.5rem; font-size: 0.70rem; color: #64748b; font-weight: 600;">
        <div>TIER DESIGNATION</div>
        <div style="text-align:">PRICE (PHP)</div>
        <div>MAX TICKETS</div>
        <div></div> 
    </div>
    
    <div class="tier-grid-container" id="tierGridContainer">
        <?php foreach (getDefaultTicketTiers() as $defaultTier): ?>
            <div class="tier-data-row">
                <input type="text" name="tier_name[]" value="<?php echo htmlspecialchars($defaultTier['name']); ?>" placeholder="Tier Structural Code Designation" required>
                <input type="text" name="tier_price[]" value="<?php echo htmlspecialchars($defaultTier['price']); ?>" placeholder="Price Rate (PHP)" style="text-align:right;" required>
                <input type="number" name="tier_limit[]" value="<?php echo htmlspecialchars($defaultTier['limit']); ?>" placeholder="Max Tickets" min="1" required>
                <button type="button" class="btn-danger-icon remove-tier-row-btn"><i class="fas fa-trash-alt"></i></button>
            </div>
        <?php endforeach; ?>
    </div>
</div>

                <button type="submit" class="btn btn-primary btn-submit-action"><i class="fas fa-cloud-upload-alt"></i> Execute Entry Preservation</button>
            </form>
        </section>

        <section id="manage-events" class="workspace-panel">
            <h2 class="panel-heading"><i class="fas fa-tasks"></i> Active Managed Events</h2>
            <p style="color:#64748b; margin-bottom: 1.5rem;">Review or remove compiled configuration blocks currently active inside the production catalogs.</p>

            <?php if (empty($eventsList)): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 2.5rem; text-align: center; color: #64748b;">
                    <i class="fas fa-calendar-times" style="font-size: 2rem; margin-bottom: 0.75rem; color: #94a3b8;"></i>
                    <p>No managed events are currently deployed in database memory nodes.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th style="width: 20%;">Event ID</th>
                                <th style="width: 35%;">Title / Venue</th>
                                <th style="width: 20%;">Date Scheduled</th>
                                <th style="width: 15%;">Layout Mapping</th>
                                <th style="width: 10%; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($eventsList as $event): ?>
                                <tr class="orders-row">
                                    <td style="font-weight: 700; color: #334155; font-family: monospace;">
                                        <?php echo htmlspecialchars($event['id']); ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #0f172a; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($event['title']); ?></div>
                                        <div style="font-size: 0.85rem; color: #64748b;"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue']); ?></div>
                                    </td>
                                    <td style="color: #334155; font-weight: 500;">
                                        <?php echo htmlspecialchars($event['date']); ?>
                                    </td>
                                    <td style="font-size: 0.85rem; color: #64748b;">
                                        <?php echo htmlspecialchars($event['layout']); ?>
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <form action="dashboard.php" method="POST" onsubmit="return confirm('Are you sure you want to completely delete this event entry? This action will permanently wipe out all associated ticket tiers and booking orders.');">
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($event['id']); ?>">
                                            <button type="submit" class="btn-mini-danger" title="Delete Event">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section id="manage-orders" class="workspace-panel">
            <h2 class="panel-heading"><i class="fas fa-receipt"></i> Active Booking Logs</h2>
            <p style="color:#64748b; margin-bottom: 1.5rem;">Transaction processing indices populate autonomously as transaction triggers fire. You can accept or reject individual pending orders here.</p>

            <?php if (empty($ordersList)): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 2.5rem; text-align: center; color: #64748b;">
                    <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 0.75rem; color: #94a3b8;"></i>
                    <p>No active booking files have been indexed on memory nodes yet.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Order Reference</th>
                                <th style="width: 30%;">Event Details</th>
                                <th style="width: 20%;">Tier Configurations</th>
                                <th style="width: 12%; text-align: right;">Total Paid</th>
                                <th style="width: 10%; text-align: center;">Status</th>
                                <th style="width: 13%; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ordersList as $order): 
                                $order_status = strtoupper($order['status'] ?? 'PENDING');
                                if (empty($order_status)) { $order_status = 'PENDING'; }
                            ?>
                                <tr class="orders-row">
                                    <td style="font-weight: 700; color: #0ea5e9;">
                                        <?php echo htmlspecialchars($order['order_id']); ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #0f172a; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($order['event_title']); ?></div>
                                        <div style="font-size: 0.85rem; color: #64748b; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.15rem;">
                                            <i class="fas fa-map-marker-alt" style="width: 12px;"></i> <?php echo htmlspecialchars($order['event_venue']); ?>
                                        </div>
                                        <div style="font-size: 0.85rem; color: #64748b; display: flex; align-items: center; gap: 0.4rem;">
                                            <i class="fas fa-calendar-alt" style="width: 12px;"></i> <?php echo htmlspecialchars($order['event_date']); ?>
                                        </div>
                                    </td>
                                    <td style="font-size: 0.85rem; color: #334155; line-height: 1.5; white-space: pre-line;"><?php echo htmlspecialchars($order['tiers_summary']); ?></td>
                                    <td style="text-align: right; font-weight: 700; color: #10b981;">
                                        ₱<?php echo number_format($order['grand_total'], 2); ?>
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <?php if ($order_status === 'ACCEPTED'): ?>
                                            <span class="status-badge badge-accepted">Accepted</span>
                                        <?php elseif ($order_status === 'REJECTED'): ?>
                                            <span class="status-badge badge-rejected">Rejected</span>
                                        <?php else: ?>
                                            <span class="status-badge badge-pending">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <?php if ($order_status === 'PENDING'): ?>
                                            <div style="display: flex; gap: 0.4rem; justify-content: center;">
                                                <form action="dashboard.php" method="POST" onsubmit="return confirm('Approve order <?php echo $order['order_id']; ?>?');">
                                                    <input type="hidden" name="action" value="accept_order">
                                                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                    <button type="submit" class="btn-mini-success" title="Accept Order">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form action="dashboard.php" method="POST" onsubmit="return confirm('Reject order <?php echo $order['order_id']; ?>?');">
                                                    <input type="hidden" name="action" value="reject_order">
                                                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['order_id']); ?>">
                                                    <button type="submit" class="btn-mini-danger" title="Reject Order">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-size: 0.85rem; font-style: italic;">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section id="system-settings" class="workspace-panel">
            <h2 class="panel-heading"><i class="fas fa-sliders-h"></i> System Controls</h2>
            <p style="color:#64748b;">Global parameter modifiers governing encryption configurations, webhook distributions, and security gateway pathways.</p>
        </section>
    </main>

  <script>
(function() {
    var buttons = document.querySelectorAll('.sidebar-link');
    var panels = {
        'overview': document.getElementById('overview'),
        'create-event': document.getElementById('create-event'),
        'manage-events': document.getElementById('manage-events'),
        'manage-orders': document.getElementById('manage-orders'),
        'system-settings': document.getElementById('system-settings')
    };

    function showPanel(targetId) {
        // Hide all panels and deactivate buttons
        Object.values(panels).forEach(p => {
            if (p) {
                p.classList.remove('active');
                p.style.display = 'none';
            }
        });
        buttons.forEach(b => b.classList.remove('active'));
        
        // Show selected panel
        if (panels[targetId]) {
            panels[targetId].classList.add('active');
            panels[targetId].style.display = 'block';
            
            var activeBtn = document.querySelector(`[data-target="${targetId}"]`);
            if (activeBtn) activeBtn.classList.add('active');
        }
    }

    buttons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var targetId = btn.getAttribute('data-target');
            showPanel(targetId);
            history.replaceState(null, '', '#' + targetId);
        });
    });

    // Initial Load: Show based on hash, default to 'overview'
    var hash = window.location.hash.substring(1) || 'overview';
    showPanel(hash);

    // Dynamic Form Row Adder Engine
    var addTierBtn = document.getElementById('addNewTierBtn');
    var container = document.getElementById('tierGridContainer');

    if (addTierBtn && container) {
        addTierBtn.addEventListener('click', function() {
            var newRow = document.createElement('div');
            newRow.className = 'tier-data-row';
            newRow.innerHTML = 
                '<input type="text" name="tier_name[]" placeholder="Tier Structural Code Designation" required>' +
                '<input type="text" name="tier_price[]" placeholder="0.00" style="text-align:right;" required>' +
                '<input type="number" name="tier_limit[]" placeholder="Max Tickets" min="1" required>' +
                '<button type="button" class="btn-danger-icon remove-tier-row-btn"><i class="fas fa-trash-alt"></i></button>';
            container.appendChild(newRow);
            attachRowRemoverEvent(newRow.querySelector('.remove-tier-row-btn'));
        });
    }

    function attachRowRemoverEvent(button) {
        if(!button) return;
        button.addEventListener('click', function() {
            var totalRows = container.querySelectorAll('.tier-data-row').length;
            if (totalRows > 1) {
                button.parentElement.remove();
            } else {
                alert("The operational environment schema requires a baseline framework layout minimum of at least one ticket distribution row mapping.");
            }
        });
    }

    if (container) {
        container.querySelectorAll('.remove-tier-row-btn').forEach(function(btn) {
            attachRowRemoverEvent(btn);
        });
    }
})();
</script>
</body>
</html>