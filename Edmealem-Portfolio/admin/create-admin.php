
<?php
require_once __DIR__ . '/../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($username) > 100 || strlen($password) < 12) {
        $message = 'Enter a username (maximum 100 characters) and a password of at least 12 characters.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO admins (username, password)
                VALUES (:username, :password)
            ");

            $stmt->execute([
                ':username' => $username,
                ':password' => password_hash($password, PASSWORD_DEFAULT)
            ]);

            $message = 'Administrator account created successfully. You can now log in.';

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'Could not create account. This username may already exist.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create New Admin</title>
</head>
<body>
    <h2>Create New Administrator Account</h2>

    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

    <form method="POST">
        <label>Choose Username</label><br>
        <input type="text" name="username" maxlength="100" required>
        <br><br>

        <label>Choose Password (minimum 12 characters)</label><br>
        <input type="password" name="password" minlength="12" required>
        <br><br>

        <button type="submit">Create Account</button>
    </form>
</body>
</html>
