
<?php

require_once __DIR__ . '/../config/database.php';

session_start();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $storeName = trim($_POST['store_name'] ?? '');

    if (!$fullName || !$email || !$password || !$storeName) {
        $message = "Please complete all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        $database = new Database();
        $db = $database->connect();

        try {
            $db->beginTransaction();

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $db->prepare(
                "INSERT INTO users (full_name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $fullName,
                $email,
                $hashedPassword
            ]);

            $userId = $db->lastInsertId();

            $stmt = $db->prepare(
                "INSERT INTO stores (store_name)
                 VALUES (?)"
            );

            $stmt->execute([$storeName]);

            $storeId = $db->lastInsertId();

            $stmt = $db->prepare(
                "INSERT INTO store_users (user_id, store_id, role)
                 VALUES (?, ?, 'owner')"
            );

            $stmt->execute([$userId, $storeId]);

            $db->commit();

            $message = "Registration successful! You can now login.";

        } catch (PDOException $e) {

            $db->rollBack();

            if ($e->getCode() === '23000') {
                $message = "Email is already registered.";
            } else {
                error_log($e->getMessage());
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SariTrack | Register</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f4f6f7;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 430px;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
        }

        h1 {
            color: #12505c;
            margin-bottom: 8px;
        }

        p {
            color: #53656c;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ccd5d8;
            border-radius: 7px;
            outline: none;
        }

        input:focus {
            border-color: #12505c;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #12505c;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #0c3c45;
        }

        .message {
            margin-bottom: 18px;
            color: #12505c;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>SariTrack</h1>

        <p>Create your store owner account.</p>

        <?php if ($message): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name</label>
            <input
                type="text"
                name="full_name"
                placeholder="Enter your full name"
                required
            >

            <label>Email Address</label>
            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                required
            >

            <label>Store Name</label>
            <input
                type="text"
                name="store_name"
                placeholder="Enter your sari-sari store name"
                required
            >

            <button type="submit">Create Account</button>

        </form>

    </div>

</body>
</html>
