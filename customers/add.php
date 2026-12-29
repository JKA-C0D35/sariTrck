
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $sms_consent = isset($_POST['sms_consent']) ? 1 : 0;

    if ($full_name === '') {
        $error = "Customer name is required.";
    } elseif ($phone === '') {
        $error = "Phone number is required.";
    } else {
        try {
            $stmt = $db->prepare(
                "INSERT INTO customers
                (store_id, full_name, phone, sms_consent)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $_SESSION['store_id'],
                $full_name,
                $phone,
                $sms_consent
            ]);

            header("Location: index.php?added=1");
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "Unable to save customer. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SariTrack | Add Customer</title>
    <link rel="stylesheet" href="customers.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Add Customer</h1>
            <p>Register a new customer to your store.</p>
        </div>

        <a href="index.php" class="back-btn">Back to Customers</a>
    </header>

    <section class="table-card">

        <?php if ($error !== ''): ?>
            <p style="color: red; margin-bottom: 15px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="customer-form">

            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter customer name"
                maxlength="150"
                required
            >

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="Enter phone number"
                maxlength="30"
                required
            >

            <label class="consent">
                <input type="checkbox" name="sms_consent" value="1">
                Customer agrees to receive SMS reminders.
            </label>

            <button type="submit" class="add-btn">
                Save Customer
            </button>

        </form>

    </section>

</div>

</body>
</html>
