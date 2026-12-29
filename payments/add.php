
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$store_id = (int) $_SESSION['store_id'];
$error = '';

// Get unpaid credit records for the current store
$sql = "
    SELECT
        c.id,
        c.amount,
        c.description,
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
        cu.full_name
    ORDER BY c.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([$store_id]);
$credits = $stmt->fetchAll();

// Process payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $credit_id = filter_input(INPUT_POST, 'credit_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    if (!$credit_id || $amount === false || $amount === null || $amount <= 0) {

        $error = "Please enter a valid payment.";

    } else {

        try {

            $db->beginTransaction();

            // Lock the selected credit record
            $check = $db->prepare("
                SELECT id, amount
                FROM credits
                WHERE id = ? AND store_id = ?
                FOR UPDATE
            ");

            $check->execute([$credit_id, $store_id]);
            $credit = $check->fetch();

            if (!$credit) {
                throw new Exception("Credit record not found.");
            }

            // Calculate total payments
            $paidQuery = $db->prepare("
                SELECT COALESCE(SUM(amount), 0)
                FROM payments
                WHERE credit_id = ?
            ");

            $paidQuery->execute([$credit_id]);

            $total_paid = (float) $paidQuery->fetchColumn();

            // Calculate remaining balance
            $balance = (float) $credit['amount'] - $total_paid;

            if ($balance <= 0) {
                throw new Exception("This credit is already fully paid.");
            }

            if ($amount > $balance) {
                throw new Exception("Payment cannot exceed the remaining balance.");
            }

            // Insert payment
            $insert = $db->prepare("
                INSERT INTO payments
                    (credit_id, amount, payment_date)
                VALUES (?, ?, CURDATE())
            ");

            $insert->execute([$credit_id, $amount]);

            // Update credit status
            $newBalance = $balance - $amount;

            $status = $newBalance <= 0.001
                ? 'paid'
                : 'partial';

            $update = $db->prepare("
                UPDATE credits
                SET status = ?
                WHERE id = ? AND store_id = ?
            ");

            $update->execute([
                $status,
                $credit_id,
                $store_id
            ]);

            $db->commit();

            header("Location: index.php?added=1");
            exit;

        } catch (Exception $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $error = $e->getMessage();

        } catch (PDOException $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($e->getMessage());

            $error = "Unable to save payment. Please try again.";
        }
    }
}

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SariTrack | Add Payment</title>

    <link rel="stylesheet" href="payments.css">
</head>

<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Add Payment</h1>
            <p>Record a customer's payment.</p>
        </div>

        <a href="index.php" class="back-btn">
            Back to Payments
        </a>
    </header>

    <section class="table-card">

        <?php if ($error !== ''): ?>

            <p style="color:red; margin-bottom:15px;">
                <?= e($error) ?>
            </p>

        <?php endif; ?>

        <?php if (count($credits) > 0): ?>

            <form method="POST" class="customer-form">

                <label for="credit_id">
                    Select Credit Record
                </label>

                <select id="credit_id" name="credit_id" required>

                    <option value="">
                        Choose customer credit
                    </option>

                    <?php foreach ($credits as $credit): ?>

                        <?php
                        $balance = (float) $credit['amount']
                                 - (float) $credit['total_paid'];
                        ?>

                        <?php if ($balance > 0): ?>

                            <option value="<?= (int) $credit['id'] ?>">

                                <?= e($credit['full_name']) ?>

                                — Balance: ₱<?= number_format($balance, 2) ?>

                                <?= $credit['description']
                                    ? ' — ' . e($credit['description'])
                                    : '' ?>

                            </option>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </select>

                <label for="amount">
                    Payment Amount (₱)
                </label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter payment amount"
                    required
                >

                <button type="submit" class="add-btn">
                    Save Payment
                </button>

            </form>

        <?php else: ?>

            <p>No unpaid credit records available.</p>

            <a href="../credits/add.php" class="add-btn">
                Add Credit
            </a>

        <?php endif; ?>

    </section>

</div>

</body>
</html>

