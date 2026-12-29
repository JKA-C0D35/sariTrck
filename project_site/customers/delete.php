
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: ../login/login.html");
    exit;
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$database = new Database();
$db = $database->connect();

$stmt = $db->prepare(
    "DELETE FROM customers
     WHERE id = ? AND store_id = ?"
);

$stmt->execute([
    $id,
    $_SESSION['store_id']
]);

header("Location: index.php?deleted=1");
exit;
