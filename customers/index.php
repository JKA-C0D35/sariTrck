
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
$search = trim($_GET['search'] ?? '');

$sql = "SELECT id, full_name, phone, sms_consent, created_at
        FROM customers
        WHERE store_id = ?";

$params = [$store_id];

if ($search !== '') {
    $sql .= " AND (full_name LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SariTrack | Customers</title>
    <link rel="stylesheet" href="customers.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Customers</h1>
            <p>Manage your sari-sari store customers.</p>
        </div>

        <a href="add.php" class="add-btn">+ Add Customer</a>
    </header>

    <div class="toolbar">
        <form method="GET" class="search-form">
            <input
                type="text"
                name="search"
                placeholder="Search name or phone..."
                value="<?= e($search) ?>"
            >
            <button type="submit">Search</button>
        </form>

        <a href="../home/index.php" class="back-btn">Back to Dashboard</a>
    </div>

    <section class="table-card">
        <h2>Customer List</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>SMS Consent</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($customers) > 0): ?>

                    <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= e($customer['full_name']) ?></td>
                        <td><?= e($customer['phone']) ?></td>
                        <td>
                            <?= $customer['sms_consent'] ? 'Allowed' : 'Not Allowed' ?>
                        </td>
                        <td><?= e($customer['created_at']) ?></td>
                        <td>
                            <a class="edit-btn"
                                href="edit.php?id=<?= (int)$customer['id'] ?>">
                                    Edit
                                </a>

                                <form action="delete.php" method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this customer?');">

                                    <input type="hidden" name="id"
                                        value="<?= (int)$customer['id'] ?>">

                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>
                                </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty">
                            No customers found.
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
