
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login/login.html");
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: ../login/login.html?error=1");
    exit;
}

$database = new Database();
$db = $database->connect();

try {

    $stmt = $db->prepare(
        "SELECT id, full_name, email, password
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        header("Location: ../login/login.html?error=1");
        exit;
    }

    $stmt = $db->prepare(
        "SELECT store_id, role
         FROM store_users
         WHERE user_id = ?
         LIMIT 1"
    );

    $stmt->execute([$user['id']]);

    $store = $stmt->fetch();

    if (!$store) {
        header("Location: ../login/login.html?error=1");
        exit;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['store_id'] = $store['store_id'];
    $_SESSION['role'] = $store['role'];

    header("Location: ../home/index.php");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    echo "Login failed. Please try again.";

}
