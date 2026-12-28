
<?php

require_once __DIR__ . '/../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($password) < 12) {
        $message = 'Enter your username and a password of at least 12 characters.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM admins
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([':username' => $username]);
            $admin = $stmt->fetch();

            if (!$admin) {
                $message = 'Administrator username not found.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $update = $pdo->prepare("
                    UPDATE admins
                    SET password = :password
                    WHERE id = :id
                ");

                $update->execute([
                    ':password' => $hash,
                    ':id' => $admin['id']
                ]);

                $message = 'Password updated successfully. You can now log in.';
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'Unable to reset password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Admin Password</title>
</head>
<body>

<h2>Reset Administrator Password</h2>

<p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

<form method="POST">
    <label>Admin Username</label><br>
    <input type="text" name="username" required><br><br>

    <label>New Password</label><br>
    <input type="password" name="password" minlength="12" required><br><br>

    <button type="submit">Reset Password</button>
</form>

</body>
</html>
