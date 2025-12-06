<?php
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        $stmt = $conn->prepare('SELECT id, username, password, full_name FROM owners WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($owner_id, $db_username, $db_password, $full_name);

        if ($stmt->fetch() && $password === $db_password) {   // plain text compare
            $_SESSION['owner_id'] = $owner_id;
            $_SESSION['owner_username'] = $db_username;
            $_SESSION['owner_name'] = $full_name;
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    } else {
        $error = 'Username and password are required';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Login - MyProperty Manager</title>
    <link rel="stylesheet" href="login.css">
</head>
<body class="login-body">
<div class="login-wrapper">
    <h2>Owner Login</h2>
    <?php if ($error): ?>
        <p class="login-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" class="login-form">
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
    </form>
</div>
</body>
</html>
