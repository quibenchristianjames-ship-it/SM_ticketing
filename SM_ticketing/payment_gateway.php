<!-- payment_gateway.php -->
<form action="verify_payment.php" method="POST">
    <h3>Complete Your Payment</h3>
    <p>Total to pay: ₱<?php echo $_SESSION['total_calculated']; ?></p>
    <input type="text" name="card_number" placeholder="Card Number" required>
    <!-- Add other payment fields -->
    <button type="submit">Pay Now</button>
</form>