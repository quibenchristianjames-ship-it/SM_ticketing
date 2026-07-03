<?php
session_start();

// Redirect to login page if the user tries to view tickets without being authenticated
if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) {
    header("Location: auth/login.php");
    exit();
}

$current_username = $_SESSION['username'];

// Establish connection to the database to sync live order statuses from the Admin Dashboard
require_once __DIR__ . '/config/db.php';
$database = new Database();
$conn = $database->getConnection();

// Handle Cancel/Delete ticket request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_cancel_ticket'])) {
    $cancel_order_id = $_POST['cancel_order_id'] ?? '';
    
    // Admins only allow cancellation of PENDING records, or outright deletion depending on preferences
    if (!empty($cancel_order_id)) {
        $stmt = $conn->prepare("DELETE FROM orders WHERE order_id = ? AND username = ? AND (status = 'PENDING' OR status IS NULL)");
        if ($stmt) {
            $stmt->bind_param("ss", $cancel_order_id, $current_username);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Handle arriving checkout requests from event page forms
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_checkout'])) {
    $event_id = isset($_POST['event_id']) ? trim($_POST['event_id']) : '';
    $event_title = isset($_POST['event_title']) ? trim($_POST['event_title']) : 'Unknown Event';
    $event_venue = isset($_POST['event_venue']) ? trim($_POST['event_venue']) : 'SM Venue';
    $event_date  = isset($_POST['event_date']) ? trim($_POST['event_date']) : 'TBA';
    $event_time  = isset($_POST['event_time']) ? trim($_POST['event_time']) : '7:00 PM';

    $quantities  = isset($_POST['quantities']) ? $_POST['quantities'] : [];
    $prices      = isset($_POST['prices']) ? $_POST['prices'] : [];

    $selected_tiers = [];
    $tiers_summary_lines = [];
    $grand_total = 0.00;

    foreach ($quantities as $tier_name => $qty) {
        $qty = intval($qty);
        if ($qty > 0) {
            $price = isset($prices[$tier_name]) ? floatval($prices[$tier_name]) : 0.00;
            $subtotal = $price * $qty;
            $grand_total += $subtotal;

            $selected_tiers[$tier_name] = $qty;
            $tiers_summary_lines[] = $tier_name . " x " . $qty . " (₱" . number_format($subtotal, 2) . ")";
        }
    }

    if ($grand_total > 0) {
        $order_reference_id = 'SMT-' . strtoupper(bin2hex(random_bytes(3)));
        $database_summary = implode("\n", $tiers_summary_lines);
        $combined_date_string = $event_date . " | " . $event_time;

        try {
            $conn->begin_transaction();

            foreach ($selected_tiers as $tier_name => $qty) {
                $tierStmt = $conn->prepare("SELECT ticket_limit, sold_count FROM event_ticket_tiers WHERE event_id = ? AND tier_name = ? LIMIT 1");
                if ($tierStmt) {
                    $tierStmt->bind_param("ss", $event_id, $tier_name);
                    $tierStmt->execute();
                    $tierRes = $tierStmt->get_result();
                    $tierRow = $tierRes->fetch_assoc();
                    $tierStmt->close();

                    $limit = $tierRow && isset($tierRow['ticket_limit']) ? intval($tierRow['ticket_limit']) : 10;
                    $sold = $tierRow && isset($tierRow['sold_count']) ? intval($tierRow['sold_count']) : 0;
                    $remaining = max(0, $limit - $sold);

                    if ($qty > $remaining) {
                        throw new Exception("Only {$remaining} ticket(s) left for {$tier_name}.");
                    }

                    $updateStmt = $conn->prepare("UPDATE event_ticket_tiers SET sold_count = sold_count + ? WHERE event_id = ? AND tier_name = ?");
                    if ($updateStmt) {
                        $updateStmt->bind_param("iss", $qty, $event_id, $tier_name);
                        $updateStmt->execute();
                        $updateStmt->close();
                    }
                }
            }

            $stmt = $conn->prepare("INSERT INTO orders (order_id, username, event_id, event_title, event_venue, event_date, event_time, tiers_summary, grand_total, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')");
            if ($stmt) {
                $stmt->bind_param("ssssssssd", $order_reference_id, $current_username, $event_id, $event_title, $event_venue, $combined_date_string, $event_time, $database_summary, $grand_total);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                header("Location: tickets.php");
                exit();
            } else {
                throw new Exception($conn->error);
            }
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['checkout_error'] = $e->getMessage();
            header("Location: event.php?id=" . urlencode($event_id));
            exit();
        }
    }
}

// LIVE QUERY: Fetch up-to-date ticket entries directly from database rows matching this specific user
$userOrders = [];
try {
    // Matched columns strictly with database case definitions
    $stmt = $conn->prepare("SELECT order_id, event_title, event_venue, event_date, tiers_summary, grand_total, status, created_at FROM orders WHERE username = ? ORDER BY created_at DESC");
    if ($stmt) {
        $stmt->bind_param("s", $current_username);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $userOrders[] = $row;
        }
        $stmt->close();
    } else {
        throw new Exception($conn->error);
    }
} catch (Exception $e) {
    echo "Database query preparation failure: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Booked Tickets - SM Tickets</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f1f5f9; color: #1e293b; padding-bottom: 3rem; }
        
        /* HEADER NAV BAR */
        header { background-color: #ffffff; padding: 1rem 2rem; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05); }
        .header-container { max-width: 1000px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 0.5rem; font-size: 1.5rem; font-weight: bold; text-decoration: none; color: #0f172a; }
        .logo span { color: #0284c7; }
        .logo i { width: 42px; height: 42px; background: linear-gradient(135deg, #0284c7, #0ea5e9); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; }
        .btn-home-back { text-decoration: none; background: #f8fafc; color: #334155; padding: 0.6rem 1.2rem; border-radius: 6px; border: 1px solid #cbd5e1; font-weight: 600; font-size: 0.9rem; transition: background 0.15s; }
        .btn-home-back:hover { background: #e2e8f0; }

        /* TICKETS LAYOUT WRAPPER */
        .tickets-master-container { max-width: 1000px; margin: 2.5rem auto 0 auto; padding: 0 1rem; }
        .page-title-heading { font-size: 1.8rem; font-weight: 800; color: #0f172a; margin-bottom: 0.5rem; }
        .page-subtitle-caption { color: #64748b; font-size: 0.95rem; margin-bottom: 2rem; }
        
        /* EMPTY TICKETS STATE NOTICE */
        .empty-state-box { background: white; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 4rem 2rem; text-align: center; color: #64748b; margin-top: 1rem; }
        .empty-state-box i { font-size: 3.5rem; color: #94a3b8; margin-bottom: 1.2rem; }
        .empty-state-box p { font-size: 1.1rem; margin-bottom: 1.5rem; }

        /* INDIVIDUAL TICKET BOX COMPONENT CARD */
        .ticket-receipt-card { background: #ffffff; border-radius: 12px; display: flex; justify-content: space-between; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 1.5rem; overflow: hidden; position: relative; transition: transform 0.15s; }
        .ticket-receipt-card:hover { transform: translateY(-2px); }
        
        /* STYLIZED LEFT EDGING STUB TICKET DESIGN */
        .ticket-receipt-card::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: linear-gradient(to bottom, #0284c7, #38bdf8); }

        .ticket-info-side { padding: 1.5rem 2rem; flex: 1; }
        .ticket-ref-id { font-size: 0.85rem; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 0.25rem 0.6rem; border-radius: 4px; width: fit-content; margin-bottom: 0.75rem; letter-spacing: 0.5px; }
        .ticket-event-title { font-size: 1.35rem; font-weight: 700; color: #0f172a; line-height: 1.3; margin-bottom: 0.6rem; }
        .ticket-meta-item { display: flex; align-items: center; gap: 0.5rem; color: #475569; font-size: 0.95rem; margin-bottom: 0.35rem; }
        .ticket-meta-item i { color: #64748b; width: 16px; text-align: center; }
        .ticket-breakdown { margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed #e2e8f0; font-size: 0.9rem; color: #334155; font-weight: 500; }
        .ticket-breakdown i { color: #0284c7; margin-right: 0.25rem; }

        .ticket-status-side { padding: 1.5rem 2rem; display: flex; flex-direction: column; align-items: flex-end; justify-content: center; background: #fafafa; border-left: 1px dashed #e2e8f0; min-width: 220px; text-align: right; }
        
        /* REALTIME BADGE DESIGNS MAPS */
        .status-badge { padding: 0.4rem 0.8rem; border-radius: 9999px; font-weight: 700; font-size: 0.8rem; letter-spacing: 0.5px; margin-bottom: 1rem; display: inline-block; text-transform: uppercase; }
        .badge-pending { background: #fef3c7; color: #d97706; }
        .badge-accepted { background: #dcfce7; color: #15803d; }
        .badge-rejected { background: #fee2e2; color: #b91c1c; }

        .ticket-cost { font-size: 1.6rem; font-weight: 800; color: #0f172a; margin-bottom: 0.25rem; }
        .ticket-date-booked { font-size: 0.8rem; color: #64748b; }

        /* CANCEL FORM FLOATING DESIGN */
        .cancel-form-wrapper { position: absolute; right: 8px; top: 8px; }
        .btn-cancel-ticket { background: transparent; border: none; color: #cbd5e1; font-size: 1.1rem; cursor: pointer; transition: color 0.15s; outline: none; padding: 4px; }
        .btn-cancel-ticket:hover { color: #ef4444; }

        @media (max-width: 768px) {
            .ticket-receipt-card { flex-direction: column; }
            .ticket-status-side { align-items: flex-start; border-left: none; border-top: 1px dashed #e2e8f0; text-align: left; background: #fff; padding-top: 1rem; }
            .cancel-form-wrapper { top: auto; bottom: 12px; right: 16px; }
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
            <a href="index.php" class="btn-home-back"><i class="fas fa-home"></i> Back to Events</a>
        </div>
    </header>

    <div class="tickets-master-container">
        <h1 class="page-title-heading">My Digital Receipts</h1>
        <p class="page-subtitle-caption">Check the live status of your ticket approvals below. Present approved confirmation stubs at the venue gate scanners.</p>

        <?php if (empty($userOrders)): ?>
            <div class="empty-state-box">
                <i class="fas fa-receipt"></i>
                <p>You have not secured or purchased any performance tickets yet.</p>
                <a href="index.php" class="btn-home-back" style="background:#0284c7; color:white; border-color:#0284c7;">Find Events Now</a>
            </div>
        <?php else: ?>
            <?php foreach ($userOrders as $ticket): 
                $status = strtoupper($ticket['status'] ?? 'PENDING');
                if (empty($status)) { $status = 'PENDING'; }
                
                // Set badge styling class configurations dynamically
                $badgeClass = 'badge-pending';
                if ($status === 'ACCEPTED') { $badgeClass = 'badge-accepted'; }
                if ($status === 'REJECTED') { $badgeClass = 'badge-rejected'; }
            ?>
                <div class="ticket-receipt-card">
                    <div class="ticket-info-side">
                        <div class="ticket-ref-id">REF: <?php echo htmlspecialchars($ticket['order_id']); ?></div>
                        <h2 class="ticket-event-title"><?php echo htmlspecialchars($ticket['event_title']); ?></h2>
                        
                        <div class="ticket-meta-item">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($ticket['event_venue']); ?>
                        </div>
                        <div class="ticket-meta-item">
                            <i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($ticket['event_date']); ?>
                        </div>
                        
                        <div class="ticket-breakdown" style="white-space: pre-line;">
                            <i class="fas fa-info-circle"></i> <strong>Tiers Chosen:</strong>
                            <?php echo htmlspecialchars($ticket['tiers_summary']); ?>
                        </div>
                    </div>
                    
                    <div class="ticket-status-side">
                        <span class="status-badge <?php echo $badgeClass; ?>"><?php echo $status; ?></span>
                        <div class="ticket-cost">₱<?php echo number_format($ticket['grand_total'], 2); ?></div>
                        <div class="ticket-date-booked">Filed on <?php if(!empty($ticket['created_at'])) { echo date('M d, Y h:i A', strtotime($ticket['created_at'])); } else { echo "Just Now"; } ?></div>
                    </div>

                    <?php if ($status === 'PENDING'): ?>
                        <div class="cancel-form-wrapper">
                            <form action="tickets.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this pending booking?');">
                                <input type="hidden" name="action_cancel_ticket" value="1">
                                <input type="hidden" name="cancel_order_id" value="<?php echo htmlspecialchars($ticket['order_id']); ?>">
                                <button type="submit" class="btn-cancel-ticket" title="Cancel Booking Request">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>
</html>