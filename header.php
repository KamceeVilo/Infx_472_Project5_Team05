<?php
// header.php - Shared site header

// Load session and authentication helpers if not already loaded
require_once 'common.php';

// Block direct access to this file when not logged in.
requireLogin();

// Determine the first name of the logged-in user
$headerUserFirstName = '';

if (!empty($_SESSION['name'])) {
    $nameParts = explode(' ', trim($_SESSION['name']));
    $headerUserFirstName = $nameParts[0];
} elseif (!empty($_SESSION['user_id'])) {
    if (isset($pdo)) {
        $stmt = $pdo->prepare('SELECT name, username FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        if ($userRow = $stmt->fetch()) {
            if (!empty($userRow['name'])) {
                $_SESSION['name'] = $userRow['name'];
                $nameParts = explode(' ', trim($userRow['name']));
                $headerUserFirstName = $nameParts[0];
            } else {
                $headerUserFirstName = $userRow['username'];
            }
        }
    }
}

if ($headerUserFirstName === '' && !empty($_SESSION['username'])) {
    $headerUserFirstName = $_SESSION['username'];
}
?>
<header class="terminal-nav site-header">
    <div class="nav-brand">
        <a href="index.php" class="site-logo" title="BIT_NET Home">
            <h2>&gt; BIT_NET</h2>
        </a>
    </div>

    <div class="nav-right">
        <?php if (!empty($headerUserFirstName)): ?>
            <span class="user-badge">
                User: <strong><a href="profile.php" class="user-name-link" title="View Profile"><?= e($headerUserFirstName) ?></a></strong>
            </span>
        <?php endif; ?>

        <nav class="nav-links">
            <a href="index.php" class="nav-link">[ Home ]</a>
            <a href="people.php" class="nav-link">[ Find Users ]</a>
            <a href="#" class="nav-link">[ Messages ]</a>
            <a href="#" class="nav-link">[ Notification ]</a>
            <a href="requests.php" class="nav-link">[ Friend Requests ]</a>
            <a href="#" class="nav-link">[ Settings ]</a>
            <a href="logout.php" class="nav-link">[ Signout ]</a>
        </nav>
    </div>
</header>
