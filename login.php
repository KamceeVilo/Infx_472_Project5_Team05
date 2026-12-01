<?php

require_once 'common.php';
require_once 'db.php';

redirectIfLoggedIn();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {
        $stmt = $pdo->prepare('
            SELECT id, name, username, email, password_hash, profile_pic
            FROM users
            WHERE email = :email
            LIMIT 1
        ');
        $stmt->execute([
            ':email' => $email,
        ]);
        $user = $stmt->fetch();

        if ($user && $user['password_hash'] === md5($password)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['profile_pic'] = $user['profile_pic'] ?? 'assets/avatars/avatar1.svg';

            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BIT_NET</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <script src="matrix.js" defer></script>
</head>
<body class="auth-page">
    <div class="scanlines"></div>

    <div class="container auth-container">
        <header class="terminal-nav">
            <div class="nav-brand">
                <h2>&gt; BIT_NET::LOGIN</h2>
            </div>
            <nav class="nav-links">
                <a href="register.php" class="nav-link">[ Register ]</a>
            </nav>
        </header>

        <main>
            <section class="card auth-card">
                <img src="assets/logo.svg" alt="BIT_NET logo" class="auth-logo">
                <h1>Authenticate</h1>

                <?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
                    <div class="alert alert-success">
                        <p>&gt; Account created successfully! Please log in.</p>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error">
                        <p>&gt; Error: <?= e($error) ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn">[ Log In ]</button>
                </form>

                <p class="auth-switch">
                    Need an account? <a href="register.php">Register here</a>
                </p>
            </section>
        </main>
    </div>
</body>
</html>

