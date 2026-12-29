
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
$error = '';

$stmt = $db->prepare(
    "SELECT id, full_name
     FROM customers
     WHERE store_id = ?
     ORDER BY full_name ASC"
);
$stmt->execute([$store_id]);
$customers = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'] ?? '';

    if (!$customer_id || !$amount || $amount <= 0 || $due_date === '') {
        $error = "Please complete all required fields correctly.";
    } else {
        $check = $db->prepare(
            "SELECT id FROM customers
             WHERE id = ? AND store_id = ?"
        );
        $check->execute([$customer_id, $store_id]);

        if (!$check->fetch()) {
            $error = "Invalid customer selected.";
        } else {
            $insert = $db->prepare(
                "INSERT INTO credits
                (store_id, customer_id, amount, description, credit_date, due_date, status)
                VALUES (?, ?, ?, ?, CURDATE(), ?, 'unpaid')"
            );

            $insert->execute([
                $store_id,
                $customer_id,
                $amount,
                $description,
                $due_date
            ]);

            header("Location: index.php?added=1");
            exit;
        }
    }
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
    <title>SariTrack | Add Credit</title>
    <link rel="stylesheet" href="credits.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Add Credit</h1>
            <p>Record a customer's new credit.</p>
        </div>

        <a href="index.php" class="back-btn">Back to Credit Records</a>
    </header>

    <section class="table-card">

        <?php if ($error !== ''): ?>
            <p style="color:red; margin-bottom:15px;">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <?php if (count($customers) > 0): ?>

        <form method="POST" class="customer-form">

            <label for="customer_id">Select Customer</label>
            <select id="customer_id" name="customer_id" required>
                <option value="">Choose customer</option>

                <?php foreach ($customers as $customer): ?>
                    <option value="<?= (int)$customer['id'] ?>">
                        <?= e($customer['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="amount">Credit Amount (₱)</label>
            <input
                type="number"
                id="amount"
                name="amount"
                min="0.01"
                step="0.01"
                placeholder="Enter amount"
                required
            >

            <label for="description">Description</label>
            <input
                type="text"
                id="description"
                name="description"
                maxlength="255"
                placeholder="Example: Grocery items"
            >

            <label for="due_date">Due Date</label>
            <input
                type="date"
                id="due_date"
                name="due_date"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <button type="submit" class="add-btn">
                Save Credit
            </button>

        </form>

        <?php else: ?>

            <p>No customers available. Please add a customer first.</p>
            <a href="../customers/add.php" class="add-btn">
                Add Customer
            </a>

        <?php endif; ?>

    </section>

</div>

</body>
</html>
