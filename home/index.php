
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
$fullName = $_SESSION['full_name'] ?? 'User';
$storeName = 'My Store';

$totalCustomers = 0;
$totalOutstanding = 0;
$unpaidCount = 0;
$totalPayments = 0;
$recentCredits = [];
$error = false;

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

try {

    // Get store information
    $stmt = $db->prepare("
        SELECT store_name
        FROM stores
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$storeId]);
    $store = $stmt->fetch();

    $storeName = $store['store_name'] ?? 'My Store';

    // Count customers
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM customers
        WHERE store_id = ?
    ");

    $stmt->execute([$storeId]);
    $totalCustomers = (int) $stmt->fetchColumn();

    // Get outstanding balance and unpaid records
    $stmt = $db->prepare("
        SELECT
            COALESCE(SUM(balance), 0) AS outstanding,
            COALESCE(
                SUM(CASE WHEN balance > 0 THEN 1 ELSE 0 END),
                0
            ) AS unpaid_count
        FROM (
            SELECT
                c.id,
                GREATEST(
                    c.amount - COALESCE(SUM(p.amount), 0),
                    0
                ) AS balance
            FROM credits c
            LEFT JOIN payments p
                ON p.credit_id = c.id
            WHERE c.store_id = ?
            GROUP BY c.id, c.amount
        ) AS credit_balances
    ");

    $stmt->execute([$storeId]);
    $creditStats = $stmt->fetch();

    $totalOutstanding = (float) $creditStats['outstanding'];
    $unpaidCount = (int) $creditStats['unpaid_count'];

    // Get total payments
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.amount), 0)
        FROM payments p
        INNER JOIN credits c
            ON c.id = p.credit_id
        WHERE c.store_id = ?
    ");

    $stmt->execute([$storeId]);
    $totalPayments = (float) $stmt->fetchColumn();

    // Get recent credit records
    $stmt = $db->prepare("
        SELECT
            c.id,
            cu.full_name,
            c.amount,
            c.credit_date,
            c.due_date,
            CASE
                WHEN COALESCE(SUM(p.amount), 0) >= c.amount
                    THEN 'paid'
                WHEN COALESCE(SUM(p.amount), 0) > 0
                    THEN 'partial'
                ELSE 'unpaid'
            END AS status,
            GREATEST(
                c.amount - COALESCE(SUM(p.amount), 0),
                0
            ) AS balance
        FROM credits c
        INNER JOIN customers cu
            ON cu.id = c.customer_id
            AND cu.store_id = c.store_id
        LEFT JOIN payments p
            ON p.credit_id = c.id
        WHERE c.store_id = ?
        GROUP BY
            c.id,
            cu.full_name,
            c.amount,
            c.credit_date,
            c.due_date,
            c.created_at
        ORDER BY c.created_at DESC
        LIMIT 5
    ");

    $stmt->execute([$storeId]);
    $recentCredits = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());
    $error = true;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SariTrack | Dashboard</title>

    <link rel="stylesheet" href="home.css">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a href="index.php" class="brand">
            <span class="brand-icon">S</span>
            <span>SariTrack</span>
        </a>

        <p class="menu-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            <a href="index.php" class="nav-link active">
                <span>▦</span> Dashboard
            </a>

            <a href="../customers/index.php" class="nav-link">
                <span>♙</span> Customers
            </a>

            <a href="../credits/index.php" class="nav-link">
                <span>▤</span> Credit Records
            </a>

            <a href="../payments/index.php" class="nav-link">
                <span>₱</span> Payments
            </a>

            <a href="../reports/index.php" class="nav-link">
                <span>Reports</span>
            </a>

            <a href="#" class="nav-link">
                <span>✉</span> SMS Reminders
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="#" class="nav-link">
                <span>⚙</span> Settings
            </a>

            <a href="../auth/logout.php" class="nav-link logout">
                <span>↪</span> Logout
            </a>

        </div>

    </aside>

    <!-- MAIN AREA -->
    <main class="main-content">

        <header class="topbar">

            <div>
                <p class="topbar-label">STORE MANAGEMENT</p>
                <h2>Dashboard</h2>
            </div>

            <div class="profile">

                <div class="avatar">
                    <?= e(strtoupper(substr($fullName, 0, 1))) ?>
                </div>

                <div>
                    <strong><?= e($fullName) ?></strong>
                    <small>Store Owner</small>
                </div>

            </div>

        </header>

        <section class="welcome">

            <div>
                <p class="welcome-label">WELCOME BACK!</p>

                <h1><?= e($storeName) ?></h1>

                <p>Here is your store's credit overview.</p>
            </div>

            <div class="date-display">
                <?= date('F d, Y') ?>
            </div>

        </section>

        <?php if ($error): ?>

            <div class="error-message">
                Unable to load dashboard information.
                Please check your database.
            </div>

        <?php else: ?>

            <!-- SUMMARY CARDS -->
            <section class="stats-grid">

                <article class="stat-card">

                    <div class="stat-icon customers-icon">♙</div>

                    <p>Total Customers</p>

                    <h2>
                        <?= number_format($totalCustomers) ?>
                    </h2>

                    <small>Registered customers</small>

                </article>

                <article class="stat-card">

                    <div class="stat-icon credit-icon">₱</div>

                    <p>Outstanding Credits</p>

                    <h2>
                        ₱<?= number_format($totalOutstanding, 2) ?>
                    </h2>

                    <small>Remaining customer balances</small>

                </article>

                <article class="stat-card">

                    <div class="stat-icon unpaid-icon">◷</div>

                    <p>Unpaid Records</p>

                    <h2>
                        <?= number_format($unpaidCount) ?>
                    </h2>

                    <small>Credits with remaining balances</small>

                </article>

                <article class="stat-card">

                    <div class="stat-icon payment-icon">✓</div>

                    <p>Payments Received</p>

                    <h2>
                        ₱<?= number_format($totalPayments, 2) ?>
                    </h2>

                    <small>Total recorded payments</small>

                </article>

            </section>

            <!-- RECENT TRANSACTIONS -->
            <section class="content-card">

                <div class="section-header">

                    <div>
                        <p class="section-label">ACTIVITY</p>
                        <h2>Recent Credit Records</h2>
                    </div>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Credit Amount</th>
                                <th>Balance</th>
                                <th>Credit Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($recentCredits) > 0): ?>

                            <?php foreach ($recentCredits as $credit): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= e($credit['full_name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        ₱<?= number_format(
                                            (float) $credit['amount'],
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        ₱<?= number_format(
                                            (float) $credit['balance'],
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e($credit['credit_date']) ?>
                                    </td>

                                    <td>
                                        <?= e($credit['due_date'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <span class="status <?= e($credit['status']) ?>">
                                            <?= e(ucfirst($credit['status'])) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    No credit records yet.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <!-- SMS REMINDER -->
            <section class="sms-card">

                <div>

                    <p class="section-label">AUTOMATION</p>

                    <h2>Weekly SMS Reminders</h2>

                    <p>
                        SMS reminders will be available after
                        connecting an SMS service provider.
                    </p>

                </div>

                <span class="coming-soon">
                    Not Connected
                </span>

            </section>

        <?php endif; ?>

        <footer class="footer">

            &copy; <?= date('Y') ?> SariTrack.
            All rights reserved.

        </footer>

    </main>

</div>

</body>
</html>
