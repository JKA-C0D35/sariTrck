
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
        c.id,
        c.amount,
        c.description,
        c.credit_date,
        c.due_date,
        c.status,
        cu.full_name,
        COALESCE(SUM(p.amount), 0) AS total_paid
    FROM credits c
    INNER JOIN customers cu
        ON cu.id = c.customer_id
        AND cu.store_id = c.store_id
    LEFT JOIN payments p
        ON p.credit_id = c.id
    WHERE c.store_id = ?
    GROUP BY
        c.id,
        c.amount,
        c.description,
        c.credit_date,
        c.due_date,
        c.status,
        cu.full_name
    ORDER BY c.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([$store_id]);
$credits = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SariTrack | Credit Records</title>
    <link rel="stylesheet" href="credits.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Credit Records</h1>
            <p>Manage customer credit and outstanding balances.</p>
        </div>

        <a href="add.php" class="add-btn">+ Add Credit</a>
    </header>

    <div class="toolbar">
        <a href="../home/index.php" class="back-btn">
            Back to Dashboard
        </a>
    </div>

    <section class="table-card">
        <h2>All Credit Records</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Credit Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($credits) > 0): ?>

                    <?php foreach ($credits as $credit): ?>

                        <?php
                        $balance = max(
                            0,
                            (float)$credit['amount'] - (float)$credit['total_paid']
                        );

                        if ($balance <= 0) {
                            $status = 'Paid';
                        } elseif ((float)$credit['total_paid'] > 0) {
                            $status = 'Partial';
                        } else {
                            $status = 'Unpaid';
                        }
                        ?>

                        <tr>
                            <td><?= e($credit['full_name']) ?></td>

                            <td>₱<?= number_format((float)$credit['amount'], 2) ?></td>

                            <td>₱<?= number_format((float)$credit['total_paid'], 2) ?></td>

                            <td>
                                <strong>
                                    ₱<?= number_format($balance, 2) ?>
                                </strong>
                            </td>

                            <td><?= e($credit['credit_date']) ?></td>

                            <td><?= e($credit['due_date']) ?></td>

                            <td>
                                <span class="status <?= strtolower($status) ?>">
                                    <?= e($status) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No credit records found.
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
