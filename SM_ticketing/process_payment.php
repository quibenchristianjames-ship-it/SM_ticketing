<?php
session_start();
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validate inputs and quantities
    // 2. Query 'event_ticket_tiers' to verify 'sold_count' + 'requested_qty' <= 'ticket_limit'
    
    if ($is_stock_available) {
        // 3. Temporarily store booking in session
        $_SESSION['pending_booking'] = $_POST;
        
        // 4. Redirect to a Payment Gateway (or a simulated payment page)
        header("Location: payment_gateway.php");
        exit();
    } else {
        $_SESSION['checkout_error'] = "Some tickets are no longer available.";
        header("Location: event.php?id=" . $_POST['event_id']);
        exit();
    }
}
?>