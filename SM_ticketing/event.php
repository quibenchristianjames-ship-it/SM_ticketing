<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['username']);
$display_username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Account';
$checkout_error = '';
if (isset($_SESSION['checkout_error'])) {
    $checkout_error = $_SESSION['checkout_error'];
    unset($_SESSION['checkout_error']);
}

// Establish connection to the database
require_once __DIR__ . '/config/db.php';
$database = new Database();
$conn = $database->getConnection();

// Get current ID from URL parameters, fallback to first entry if empty
$id = isset($_GET['id']) ? $_GET['id'] : '';

$current_event = null;

if (!empty($id)) {
    // Attempt to pull event details dynamically from the database
    $stmt = $conn->prepare("SELECT id, title, venue, date, image_path FROM events WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $db_event = $res->fetch_assoc();
        
        // Structure standard variables to match your existing frontend keys
        $formattedDate = ($db_event['date'] !== '') ? date('M d, Y', strtotime($db_event['date'])) : 'TBA';
        $current_event = [
            "id" => $db_event['id'],
            "title" => $db_event['title'],
            "venue" => $db_event['venue'],
            "date" => $formattedDate,
            "time" => "7:00 PM", // Default placeholder time if not uniquely stored in events row
            "thumb" => (!empty($db_event['image_path'])) ? $db_event['image_path'] : 'img/img18.jpg',
            "about_img" => (!empty($db_event['image_path'])) ? $db_event['image_path'] : 'img/img18.jpg'
        ];
    }
    $stmt->close();
}

// Fallback to a baseline default mock dictionary item if no database match exists
if (!$current_event) {
    $current_event = [
        "id" => 1,
        "title" => "Concert Night A: 2026 AHOF 1ST TOUR THE FIRST SPARK IN MANILA",
        "venue" => "SM Mall Of Asia Arena",
        "date" => "SEP 10, 2026",
        "time" => "6:30 PM",
        "thumb" => "img/img18.jpg",
        "about_img" => "img/img18.jpg"
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($current_event['title']); ?> - SM Tickets</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #0b2240; color: #fff; }

        /* HEADER */
        header { background-color: #fff; padding: 1rem 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .header-container { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 0.5rem; font-size: 1.8rem; font-weight: bold; text-decoration: none; color: #333; }
        .logo span { color: #1da1f2; }
        .logo i { width: 50px; height: 50px; background: linear-gradient(135deg, #1da1f2, #1ab99a); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; }
        .btn-login { padding: 0.8rem 1.5rem; border: 1px solid #ddd; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; color: #333; }

        /* VIEW CONTAINER */
        .details-banner { background-color: #0d386c; padding: 3rem 2rem; }
        .banner-container { max-width: 1200px; margin: 0 auto; display: flex; gap: 2rem; align-items: flex-start; position: relative; }
        
        .event-poster { width: 180px; height: 250px; object-fit: cover; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); }
        .banner-info { flex: 1; }
        .event-main-title { font-size: 2rem; font-weight: bold; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.3; }
        .event-main-venue { font-size: 1.2rem; color: #cbd5e1; margin-bottom: 2rem; }
        
        .date-badge { background-color: #1ab99a; width: fit-content; padding: 1rem 2rem; border-radius: 8px; font-weight: bold; }
        .date-badge .d-lbl { font-size: 1.1rem; }
        .date-badge .t-lbl { font-size: 0.9rem; opacity: 0.9; margin-top: 0.2rem; }
        
        .show-more-btn { position: absolute; right: 0; top: 0; color: #fff; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }

        /* ABOUT SECTION */
        .about-section { max-width: 1200px; margin: 0 auto; padding: 3rem 2rem; background-color: #0b2240; }
        .about-title { font-size: 1.5rem; font-weight: bold; border-bottom: 2px solid #1ba387; padding-bottom: 0.5rem; margin-bottom: 2rem; letter-spacing: 1px; }
        .about-layout { display: flex; flex-direction: column; align-items: center; gap: 2rem; }
        .about-banner-img { width: 100%; max-width: 700px; border-radius: 6px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }

        /* SEAT PLAN & TICKETS SECTION */
        .booking-section { background-color: #ffffff; color: #0b2240; padding: 4rem 2rem; }
        .booking-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 2.4fr; gap: 4rem; }
        
        .section-heading { font-size: 1.6rem; font-weight: bold; text-transform: uppercase; color: #071c35; margin-bottom: 2rem; letter-spacing: 0.5px; }
        
        .seat-plan-wrapper img { width: 100%; max-width: 320px; border-radius: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: block; }
        
        .ticket-table { width: 100%; border-collapse: collapse; }
        .ticket-table th { text-align: left; padding: 1rem; color: #8a99ad; font-size: 1.1rem; font-weight: 600; border-bottom: 1px solid #eef2f6; }
        .ticket-table td { padding: 1.8rem 1rem; border-bottom: 1px solid #f4f7f9; }
        
        .ticket-row { transition: background-color 0.2s; }
        .ticket-row:hover { background-color: #fcfdfe; }
        
        .t-loc { font-size: 1.2rem; font-weight: bold; color: #071c35; text-transform: uppercase; }
        .t-sec { font-size: 0.95rem; color: #78889b; margin-top: 0.2rem; }
        .t-price { font-size: 1.2rem; font-weight: bold; color: #071c35; }
        
        .action-flex-wrapper { display: flex; align-items: center; gap: 1rem; }

        /* QUANTITY ADJUSTERS (+ / -) */
        .qty-container { display: flex; align-items: center; border: 1px solid #cbd5e1; border-radius: 6px; width: fit-content; overflow: hidden; background-color: #fff; }
        .qty-btn { background-color: #f8fafc; border: none; font-size: 1.2rem; font-weight: bold; color: #475569; width: 35px; height: 35px; cursor: pointer; transition: background-color 0.1s; display: flex; align-items: center; justify-content: center; outline: none; user-select: none; }
        .qty-btn:hover { background-color: #e2e8f0; }
        .qty-btn:active { background-color: #cbd5e1; }
        .qty-val { font-size: 1rem; font-weight: 600; color: #071c35; width: 40px; text-align: center; border: none; background: transparent; }

        /* TOTAL SUMMARY FOOTER BAR */
        .summary-bar { background-color: #f1f5f9; border-top: 2px dashed #cbd5e1; padding: 1.5rem 1rem; margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; border-radius: 8px; }
        .summary-title { font-size: 1.2rem; font-weight: 600; color: #475569; }
        .summary-total { font-size: 1.6rem; font-weight: bold; color: #1ab99a; }
        
        .btn-book-now { width: 100%; margin-top: 1.5rem; padding: 1.2rem; background: linear-gradient(135deg, #0b2240, #0d386c); color: white; border: none; border-radius: 8px; font-size: 1.2rem; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; box-shadow: 0 4px 12px rgba(11, 34, 64, 0.2); transition: all 0.2s; }
        .btn-book-now:hover { background: linear-gradient(135deg, #1ab99a, #15a88a); box-shadow: 0 4px 15px rgba(26, 185, 154, 0.3); }

        @media (max-width: 900px) {
            .booking-container { grid-template-columns: 1fr; gap: 2.5rem; }
            .seat-plan-wrapper img { max-width: 100%; }
            .action-flex-wrapper { flex-direction: column; align-items: flex-start; gap: 0.5rem; }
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
            <div>
                <a href="index.php" class="btn-login"><i class="fas fa-arrow-left"></i> Back to Home</a>
            </div>
        </div>
    </header>

    <section class="details-banner">
        <div class="banner-container">
            <img src="<?php echo htmlspecialchars($current_event['thumb']); ?>" alt="Poster" class="event-poster">
            <div class="banner-info">
                <h1 class="event-main-title"><?php echo htmlspecialchars($current_event['title']); ?></h1>
                <div class="event-main-venue"><?php echo htmlspecialchars($current_event['venue']); ?></div>
                
                <div class="date-badge">
                    <div class="d-lbl"><?php echo htmlspecialchars($current_event['date']); ?></div>
                    <div class="t-lbl"><?php echo htmlspecialchars($current_event['time']); ?></div>
                </div>
            </div>
            <a href="#" class="show-more-btn">SHOW MORE <i class="fas fa-chevron-down"></i></a>
        </div>
    </section>
   
    <section class="about-section">
        <h2 class="about-title">ABOUT</h2>
        <div class="about-layout">
            <img src="<?php echo htmlspecialchars($current_event['about_img']); ?>" alt="Perks Info Graphic" class="about-banner-img">
        </div>
    </section>

    <section class="booking-section">
        <div class="booking-container">
            
            <div class="seat-plan-wrapper">
                <h2 class="section-heading">Seat Plan</h2>
                <img src="<?php echo htmlspecialchars($current_event['about_img']); ?>" alt="Venue Stadium Plan">
            </div>

            <div class="tickets-pricing-wrapper">
                <form id="checkoutForm" action="tickets.php" method="POST">
                    <input type="hidden" name="action_checkout" value="1">
                    <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($current_event['id']); ?>">
                    <input type="hidden" name="event_title" value="<?php echo htmlspecialchars($current_event['title']); ?>">
                    <input type="hidden" name="event_venue" value="<?php echo htmlspecialchars($current_event['venue']); ?>">
                    <input type="hidden" name="event_date" value="<?php echo htmlspecialchars($current_event['date']); ?>">
                    <input type="hidden" name="event_time" value="<?php echo htmlspecialchars($current_event['time']); ?>">

                    <h2 class="section-heading">Tickets</h2>
                    <?php if (!empty($checkout_error)): ?>
                        <div style="background:#fee2e2;color:#b91c1c;padding:0.9rem 1rem;border-radius:8px;margin-bottom:1rem;font-weight:600;">
                            <?php echo htmlspecialchars($checkout_error); ?>
                        </div>
                    <?php endif; ?>
                    <table class="ticket-table">
                        <thead>
                            <tr>
                                <th style="width: 50%;">Location</th>
                                <th style="width: 25%;">Price</th>
                                <th style="width: 25%;">Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Run data selection tracking the registered event ticket bounds.
                            $stmtTiers = $conn->prepare("SELECT tier_name, price, ticket_limit, sold_count FROM event_ticket_tiers WHERE event_id = ?");
                            $stmtTiers->bind_param("s", $current_event['id']);
                            $stmtTiers->execute();
                            $resTiers = $stmtTiers->get_result();

                            $tiers = [];
                            if ($resTiers && $resTiers->num_rows > 0) {
                                while ($row = $resTiers->fetch_assoc()) {
                                    $tiers[] = [
                                        'tier_name' => $row['tier_name'],
                                        'price' => (float)$row['price'],
                                        'limit' => isset($row['ticket_limit']) ? intval($row['ticket_limit']) : 10,
                                        'sold' => isset($row['sold_count']) ? intval($row['sold_count']) : 0,
                                        'sub' => (strpos(strtolower($row['tier_name']), 'standing') !== false) ? 'Standing' : 'Reserved Seating'
                                    ];
                                }
                            } else {
                                // Default static configuration strategy if event details are purely legacy
                                $tiers = [
                                    ['tier_name' => 'SVIP Standing', 'price' => 15400.00, 'limit' => 10, 'sold' => 0, 'sub' => 'Standing'],
                                    ['tier_name' => 'VIP A Premium', 'price' => 13250.00, 'limit' => 10, 'sold' => 0, 'sub' => 'Reserved Seating'],
                                    ['tier_name' => 'VIP A Regular', 'price' => 11700.00, 'limit' => 10, 'sold' => 0, 'sub' => 'Reserved Seating'],
                                    ['tier_name' => 'VIP B Premium', 'price' => 10100.00, 'limit' => 10, 'sold' => 0, 'sub' => 'Reserved Seating']
                                ];
                            }
                            $stmtTiers->close();

         // ... (Your existing $stmtTiers execution and $resTiers fetch logic) ...

foreach ($tiers as $tier):
    $safeName = htmlspecialchars($tier['tier_name']);
    $formIdName = str_replace([' ', '-', '(', ')'], '_', $tier['tier_name']);
    
    // Calculate the actual remaining tickets based on the database
    $sold = isset($tier['sold']) ? (int)$tier['sold'] : 0;
    $maxLimit = (int)$tier['limit'];
    $remaining = max(0, $maxLimit - $sold); 
?>
    <tr class="ticket-row" 
        data-id="<?php echo $safeName; ?>" 
        data-form-id="<?php echo $formIdName; ?>" 
        data-base-price="<?php echo $tier['price']; ?>" 
        data-max-limit="<?php echo $remaining; ?>"> <td>
            <div class="t-loc"><?php echo $safeName; ?></div>
            <div class="t-sec"><?php echo htmlspecialchars($tier['sub']); ?> 
                <?php if ($remaining === 0): ?>
                    <span style="color: red; font-size: 0.8rem;">(Sold Out)</span>
                <?php else: ?>
                    <span style="color: #1ab99a; font-size: 0.8rem;">(<?php echo $remaining; ?> left)</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="t-price">₱ <?php echo number_format($tier['price'], 2); ?></td>
        <td>
            <div class="qty-container">
                <button type="button" class="qty-btn minus-btn">-</button>
                <input type="text" class="qty-val" value="0" readonly>
                <button type="button" class="qty-btn plus-btn" <?php echo ($remaining === 0) ? 'disabled' : ''; ?> >+</button>
            </div>
            <input type="hidden" name="prices[<?php echo $safeName; ?>]" value="<?php echo $tier['price']; ?>">
            <input type="hidden" name="quantities[<?php echo $safeName; ?>]" id="form-qty-<?php echo $formIdName; ?>" value="0">
        </td>
    </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="summary-bar">
                        <div class="summary-title">Grand Total:</div>
                        <div class="summary-total" id="grandTotalDisplay">₱ 0.00</div>
                    </div>

                    <button type="submit" class="btn-book-now" id="submitBookingBtn"><i class="fas fa-check-circle"></i> Confirm and Book Tickets</button>
                </form>
            </div>

        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const rows = document.querySelectorAll('.ticket-row');
            const grandTotalDisplay = document.getElementById('grandTotalDisplay');
            const checkoutForm = document.getElementById('checkoutForm');

            function formatCurrency(amount) {
                return `₱ ${amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            }

            function calculateTotals() {
                let grandTotal = 0;

                rows.forEach(row => {
                    const formIdName = row.getAttribute('data-form-id');
                    const basePrice = parseFloat(row.getAttribute('data-base-price'));
                    const qtyInput = row.querySelector('.qty-val');
                    const qty = parseInt(qtyInput.value) || 0;

                    // Sync count directly to dynamic input fields
                    const hiddenInput = document.getElementById("form-qty-" + formIdName);
                    if (hiddenInput) {
                        hiddenInput.value = qty;
                    }

                    grandTotal += (basePrice * qty);
                });

                grandTotalDisplay.textContent = formatCurrency(grandTotal);
            }

            rows.forEach(row => {
                const minusBtn = row.querySelector('.minus-btn');
                const plusBtn = row.querySelector('.plus-btn');
                const qtyInput = row.querySelector('.qty-val');
                
                // Read the row's dynamic max limit allocated by the admin
                const maxLimit = parseInt(row.getAttribute('data-max-limit')) || 10;

                minusBtn.addEventListener('click', () => {
                    let currentVal = parseInt(qtyInput.value) || 0;
                    if (currentVal > 0) {
                        qtyInput.value = currentVal - 1;
                        calculateTotals();
                    }
                });

                plusBtn.addEventListener('click', () => {
                    let currentVal = parseInt(qtyInput.value) || 0;
                    
                    // Checked against variable admin limit instead of structural hardcode value 10
                    if (currentVal < maxLimit) {
                        qtyInput.value = currentVal + 1;
                        calculateTotals();
                    } else {
                        alert('You have reached the maximum purchase limit of ' + maxLimit + ' tickets for this tier.');
                    }
                });
            });

            // Prevent empty checkout submissions
            checkoutForm.addEventListener('submit', (e) => {
                let totalTickets = 0;
                rows.forEach(row => {
                    totalTickets += parseInt(row.querySelector('.qty-val').value) || 0;
                });

                if (totalTickets === 0) {
                    e.preventDefault();
                    alert('Please select at least 1 ticket before checking out.');
                }
            });

            calculateTotals();
        });
    </script>
</body>
</html>