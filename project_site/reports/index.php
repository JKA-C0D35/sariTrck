<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$storeId = (int) $_SESSION['store_id'];
$fullName = $_SESSION['full_name'] ?? 'Store Owner';

date_default_timezone_set('Asia/Manila');

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value)
{
    return '₱' . number_format((float) $value, 2);
}

// Date filter
$period = $_GET['period'] ?? 'monthly';

$today = new DateTimeImmutable('today');

switch ($period) {
    case 'daily':
        $startDate = $today;
        $endDate = $today;
        $periodLabel = 'Today';
        break;

    case 'weekly':
        $startDate = $today->modify('monday this week');
        $endDate = $startDate->modify('+6 days');
        $periodLabel = 'This Week';
        break;

    case 'all':
        $startDate = new DateTimeImmutable('2000-01-01');
        $endDate = $today;
        $periodLabel = 'All Time';
        break;

    case 'monthly':
    default:
        $period = 'monthly';
        $startDate = $today->modify('first day of this month');
        $endDate = $today->modify('last day of this month');
        $periodLabel = 'This Month';
        break;
}

$start = $startDate->format('Y-m-d');
$end = $endDate->format('Y-m-d');

// Default report values
$totalCredits = 0;
$totalCollections = 0;
$outstandingBalance = 0;
$customerBalances = [];
$totalCustomersWithBalance = 0;

try {
    // Total credits within selected period
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount), 0)
        FROM credits
        WHERE store_id = ?
        AND credit_date BETWEEN ? AND ?
    ");

    $stmt->execute([$storeId, $start, $end]);
    $totalCredits = (float) $stmt->fetchColumn();

    // Total payments collected within selected period
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.amount), 0)
        FROM payments p
        INNER JOIN credits c ON c.id = p.credit_id
        WHERE c.store_id = ?
        AND p.payment_date BETWEEN ? AND ?
    ");

    $stmt->execute([$storeId, $start, $end]);
    $totalCollections = (float) $stmt->fetchColumn();

    // Customer balances for credits created within selected period
    $stmt = $db->prepare("
        SELECT
            cu.id,
            cu.full_name,
            cu.phone,
            SUM(c.amount) AS total_credit,
            SUM(COALESCE(p.total_paid, 0)) AS total_paid,
            SUM(
                GREATEST(c.amount - COALESCE(p.total_paid, 0), 0)
            ) AS balance
        FROM credits c
        INNER JOIN customers cu
            ON cu.id = c.customer_id
            AND cu.store_id = c.store_id
        LEFT JOIN (
            SELECT
                credit_id,
                SUM(amount) AS total_paid
            FROM payments
            GROUP BY credit_id
        ) p ON p.credit_id = c.id
        WHERE c.store_id = ?
        AND c.credit_date BETWEEN ? AND ?
        GROUP BY cu.id, cu.full_name, cu.phone
        HAVING balance > 0
        ORDER BY balance DESC
    ");

    $stmt->execute([$storeId, $start, $end]);
    $customerBalances = $stmt->fetchAll();

    // Total outstanding balance
    $stmt = $db->prepare("
        SELECT COALESCE(
            SUM(GREATEST(c.amount - COALESCE(p.total_paid, 0), 0)),
            0
        )
        FROM credits c
        LEFT JOIN (
            SELECT
                credit_id,
                SUM(amount) AS total_paid
            FROM payments
            GROUP BY credit_id
        ) p ON p.credit_id = c.id
        WHERE c.store_id = ?
        AND c.credit_date BETWEEN ? AND ?
    ");

    $stmt->execute([$storeId, $start, $end]);
    $outstandingBalance = (float) $stmt->fetchColumn();

    $totalCustomersWithBalance = count($customerBalances);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to load reports. Please try again.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | SariTrack</title>
    <link rel="stylesheet" href="reports.css">
</head>

<body>

<div class="report-container">

    <header class="report-header">
        <div>
            <p class="eyebrow">SARITRACK MANAGEMENT</p>
            <h1>Reports</h1>
            <p class="welcome-text">
                Welcome, <?= e($fullName) ?>.
                Here is your store's financial summary.
            </p>
        </div>

        <a href="../home/index.php" class="back-button">
            Back to Dashboard
        </a>
    </header>

    <section class="filter-section">
        <form method="GET" action="index.php">
            <label for="period">Report Period</label>

            <select name="period" id="period" onchange="this.form.submit()">
                <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>
                    Daily
                </option>

                <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>
                    Weekly
                </option>

                <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>
                    Monthly
                </option>

                <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>
                    All Time
                </option>
            </select>
        </form>

        <p class="date-range">
            <?= e($periodLabel) ?>:
            <?= e($startDate->format('M d, Y')) ?>
            –
            <?= e($endDate->format('M d, Y')) ?>
        </p>

        <button type="button" class="print-button" onclick="window.print()">
            Print / Save as PDF
        </button>
    </section>

    <section class="summary-grid">

        <div class="summary-card">
            <span class="card-label">Total Credits</span>
            <h2><?= money($totalCredits) ?></h2>
            <p>Credits recorded during this period</p>
        </div>

        <div class="summary-card">
            <span class="card-label">Total Collections</span>
            <h2><?= money($totalCollections) ?></h2>
            <p>Payments received during this period</p>
        </div>

        <div class="summary-card">
            <span class="card-label">Outstanding Balance</span>
            <h2><?= money($outstandingBalance) ?></h2>
            <p>Remaining balance of credits in this period</p>
        </div>

    </section>

    <section class="table-section">

        <div class="table-header">
            <div>
                <h2>Customer Balances</h2>
                <p>Customers with remaining balances</p>
            </div>

            <span class="customer-count">
                <?= $totalCustomersWithBalance ?>
                customer(s)
            </span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total Credit</th>
                        <th>Total Paid</th>
                        <th>Remaining Balance</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($customerBalances)): ?>

                        <tr>
                            <td colspan="5" class="empty-message">
                                No outstanding customer balances for this period.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($customerBalances as $customer): ?>
                            <tr>
                                <td><?= e($customer['full_name']) ?></td>

                                <td><?= e($customer['phone'] ?: 'N/A') ?></td>

                                <td><?= money($customer['total_credit']) ?></td>

                                <td><?= money($customer['total_paid']) ?></td>

                                <td class="balance">
                                    <?= money($customer['balance']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <footer class="report-footer">
        <p>SariTrack &copy; <?= date('Y') ?> | Credit Management System</p>
    </footer>

</div>

</body>
</html>