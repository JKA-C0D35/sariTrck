
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$stmt = $db->prepare(
    "SELECT id, full_name, phone, sms_consent
     FROM customers
     WHERE id = ? AND store_id = ?"
);
$stmt->execute([$id, $_SESSION['store_id']]);
$customer = $stmt->fetch();

if (!$customer) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $sms_consent = isset($_POST['sms_consent']) ? 1 : 0;

    if ($full_name === '' || $phone === '') {
        $error = "Name and phone number are required.";
    } else {
        $update = $db->prepare(
            "UPDATE customers
             SET full_name = ?, phone = ?, sms_consent = ?
             WHERE id = ? AND store_id = ?"
        );

        $update->execute([
            $full_name,
            $phone,
            $sms_consent,
            $id,
            $_SESSION['store_id']
        ]);

        header("Location: index.php?updated=1");
        exit;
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
    <title>SariTrack | Edit Customer</title>
    <link rel="stylesheet" href="customers.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Edit Customer</h1>
            <p>Update customer information.</p>
        </div>

        <a href="index.php" class="back-btn">Back to Customers</a>
    </header>

    <section class="table-card">

        <?php if ($error !== ''): ?>
            <p style="color:red; margin-bottom:15px;">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="customer-form">

            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="150"
                value="<?= e($customer['full_name']) ?>"
                required
            >

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                maxlength="30"
                value="<?= e($customer['phone']) ?>"
                required
            >

            <label class="consent">
                <input
                    type="checkbox"
                    name="sms_consent"
                    value="1"
                    <?= $customer['sms_consent'] ? 'checked' : '' ?>
                >
                Customer agrees to receive SMS reminders.
            </label>

            <button type="submit" class="add-btn">
                Update Customer
            </button>

        </form>

    </section>

</div>

</body>
</html>
