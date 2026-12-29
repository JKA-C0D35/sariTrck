
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$store_id = $_SESSION['store_id'];

$sql = "
    SELECT
        p.id,
        p.amount,
        p.payment_date,
        cu.full_name,
        c.description,
        c.amount AS credit_amount
    FROM payments p
    INNER JOIN credits c ON c.id = p.credit_id
    INNER JOIN customers cu
        ON cu.id = c.customer_id
        AND cu.store_id = c.store_id
    WHERE c.store_id = ?
    ORDER BY p.payment_date DESC, p.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([$store_id]);
$payments = $stmt->fetchAll();

$totalPayments = 0;

foreach ($payments as $payment) {
    $totalPayments += (float)$payment['amount'];
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SariTrack | Payments</title>
    <link rel="stylesheet" href="payments.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Payment History</h1>
            <p>Track customer payments and transactions.</p>
        </div>

        <a href="add.php" class="add-btn">+ Add Payment</a>
    </header>

    <div class="toolbar">
        <a href="../home/index.php" class="back-btn">
            Back to Dashboard
        </a>
    </div>

    <section class="summary-card">
        <p>Total Payments Received</p>
        <h2>₱<?= number_format($totalPayments, 2) ?></h2>
    </section>

    <section class="table-card">
        <h2>All Payments</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Description</th>
                        <th>Original Credit</th>
                        <th>Payment Amount</th>
                        <th>Payment Date</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($payments) > 0): ?>

                    <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= e($payment['full_name']) ?></td>
                        <td><?= e($payment['description'] ?: 'No description') ?></td>
                        <td>₱<?= number_format((float)$payment['credit_amount'], 2) ?></td>
                        <td class="payment-amount">
                            ₱<?= number_format((float)$payment['amount'], 2) ?>
                        </td>
                        <td><?= e($payment['payment_date']) ?></td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No payment records found.
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

</body>
</html>
