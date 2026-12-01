<?php

// Load shared session, authentication helpers, and database connection.
require_once 'common.php';
require_once 'db.php';

// Ensure the user is authenticated. If not, redirect to login.php.
requireLogin();

$userId = (int) $_SESSION['user_id'];

// Fetch the authenticated user's profile details.
$userStmt = $pdo->prepare('SELECT id, name, username, email, profile_pic, created_at FROM users WHERE id = :id LIMIT 1');
$userStmt->execute([':id' => $userId]);
$currentUser = $userStmt->fetch();

// If user does not exist in the database (e.g., account deleted), clear session and redirect.
if (!$currentUser) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$errorMessage = '';
$successMessage = '';

// Handle POST actions: create post, like, unlike.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_post') {
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            $errorMessage = 'Post content cannot be empty.';
        } else {
            $insertStmt = $pdo->prepare('INSERT INTO posts (user_id, page_id, content) VALUES (:user_id, :page_id, :content)');
            $insertStmt->execute([':user_id' => $userId, ':page_id' => $userId, ':content' => $content]);
            header('Location: index.php?posted=1');
            exit;
        }
    } elseif ($_POST['action'] === 'like_post') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        if ($postId > 0) {
            $likeStmt = $pdo->prepare('INSERT IGNORE INTO likes (user_id, post_id) VALUES (:user_id, :post_id)');
            $likeStmt->execute([':user_id' => $userId, ':post_id' => $postId]);
        }
        header('Location: index.php');
        exit;
    } elseif ($_POST['action'] === 'unlike_post') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        if ($postId > 0) {
            $unlikeStmt = $pdo->prepare('DELETE FROM likes WHERE user_id = :user_id AND post_id = :post_id');
            $unlikeStmt->execute([':user_id' => $userId, ':post_id' => $postId]);
        }
        header('Location: index.php');
        exit;
    }
}

if (isset($_GET['posted']) && $_GET['posted'] === '1') {
    $successMessage = 'Post published successfully!';
}

// Fetch the user's own posts plus posts from accepted friends, with like count and whether the current user liked each post.
$postsStmt = $pdo->prepare('
    SELECT p.id,
           p.user_id,
           p.content,
           p.created_at,
           u.name,
           u.username,
           u.profile_pic,
           COUNT(l.post_id) AS like_count,
           MAX(CASE WHEN l.user_id = :current_user THEN 1 ELSE 0 END) AS user_liked
    FROM posts p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN likes l ON p.id = l.post_id
    WHERE p.page_id = :page_uid
       OR p.user_id = :author_uid
       OR p.user_id IN (
            SELECT CASE WHEN f.requester_id = :friend_a THEN f.addressee_id
                        ELSE f.requester_id END
            FROM friendships f
            WHERE f.status = \'accepted\'
              AND (f.requester_id = :friend_b OR f.addressee_id = :friend_c)
       )
    GROUP BY p.id, p.user_id, p.content, p.created_at, u.name, u.username, u.profile_pic
    ORDER BY p.created_at DESC
');
$postsStmt->execute([
    ':page_uid' => $userId,
    ':author_uid' => $userId,
    ':current_user' => $userId,
    ':friend_a' => $userId,
    ':friend_b' => $userId,
    ':friend_c' => $userId,
]);
$userPosts = $postsStmt->fetchAll();

// Count total posts written by the user
$postCountStmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE user_id = :id');
$postCountStmt->execute([':id' => $userId]);
$totalUserPosts = (int) $postCountStmt->fetchColumn();

// Count total likes received across all posts written by this user
$likesStmt = $pdo->prepare('
    SELECT COUNT(*)
    FROM likes l
    JOIN posts p ON l.post_id = p.id
    WHERE p.user_id = :id
');
$likesStmt->execute([':id' => $userId]);
$totalUserLikes = (int) $likesStmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($currentUser['name']) ?> - BIT_NET Feed</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <script src="matrix.js" defer></script>
</head>

<body>
    <div class="scanlines"></div>

    <div class="container">
        <!-- Shared Header -->
        <?php require_once 'header.php'; ?>

        <main class="layout-2col">
            <!-- Left Column: User Profile Card -->
            <aside class="sidebar-col">
                <section class="card profile-card">
                    <!-- Avatar / Picture Box -->
                    <div class="profile-avatar-frame">
                        <img src="<?= e($currentUser['profile_pic'] ?? 'assets/avatars/avatar1.svg') ?>"
                            alt="Profile Picture" class="profile-avatar-img">
                    </div>

                    <div class="profile-header-info">
                        <h2 class="profile-name">
                            <a href="profile.php" class="profile-name-link" title="View Profile">
                                <?= e($currentUser['name']) ?>
                            </a>
                        </h2>
                        <p class="profile-username">@<?= e($currentUser['username']) ?></p>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-box">
                            <span class="stat-label">Posts</span>
                            <span class="stat-value"><?= $totalUserPosts ?></span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">Likes</span>
                            <span class="stat-value"><?= $totalUserLikes ?></span>
                        </div>
                    </div>

                    <div class="profile-details">
                        <p><strong>Email:</strong> <?= e($currentUser['email']) ?></p>
                        <p><strong>Member Since:</strong> <?= e(date('M j, Y', strtotime($currentUser['created_at']))) ?></p>
                    </div>

                    <div class="profile-actions">
                        <a href="profile.php" class="btn btn-block">[ My Profile ]</a>
                    </div>
                </section>
            </aside>

            <!-- Right Column: Create Post & Feed -->
            <section class="feed-col">
                <!-- Create Post Form -->
                <section class="card create-post-card">
                    <h3>[ Create a New Post ]</h3>

                    <?php if ($errorMessage !== ''): ?>
                        <div class="alert alert-error">
                            <p>&gt; Error: <?= e($errorMessage) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($successMessage !== ''): ?>
                        <div class="alert alert-success">
                            <p>&gt; Success: <?= e($successMessage) ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="create_post">
                        <div class="form-group">
                            <label for="content">What would you like to share?</label>
                            <textarea id="content" name="content" rows="4" placeholder="Type your post here..."
                                required></textarea>
                        </div>
                        <button type="submit" class="btn">[ Publish Post ]</button>
                    </form>
                </section>

                <!-- User's Posts Feed -->
                <section class="card posts-feed-card">
                    <h3>[ Your Feed ]</h3>

                    <?php if (empty($userPosts)): ?>
                        <div class="no-posts">
                            <p>&gt; No posts in your feed yet.</p>
                            <p>Write something above to create your first post!</p>
                        </div>
                    <?php else: ?>
                        <div class="posts-list">
                            <?php foreach ($userPosts as $post): ?>
                                <article class="post-item">
                                    <div class="post-header">
                                        <div class="post-author-box">
                                            <img src="<?= e($post['profile_pic'] ?? 'assets/avatars/avatar1.svg') ?>" alt=""
                                                class="post-avatar-img">
                                            <span class="post-author"><a href="profile.php?id=<?= (int) $post['user_id'] ?>"
                                                    class="post-author-link"><?= e($post['name']) ?></a>
                                                (@<?= e($post['username']) ?>)</span>
                                        </div>
                                        <time class="post-date" datetime="<?= e($post['created_at']) ?>"
                                            title="<?= e(date('M j, Y \a\t g:i A', strtotime($post['created_at']))) ?>">
                                            <?= e(timeAgo($post['created_at'])) ?>
                                        </time>
                                    </div>
                                    <div class="post-content">
                                        <?= nl2br(e($post['content'])) ?>
                                    </div>
                                    <!-- Like Button -->
                                    <div class="post-actions">
                                        <form method="POST" action="index.php" class="like-form">
                                            <input type="hidden" name="action"
                                                value="<?= $post['user_liked'] ? 'unlike_post' : 'like_post' ?>">
                                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                            <button type="submit"
                                                class="btn-like <?= $post['user_liked'] ? 'liked' : '' ?>">
                                                <?= $post['user_liked'] ? '♥' : '♡' ?>
                                                <span class="like-count"><?= (int) $post['like_count'] ?></span>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
        </main>
    </div>
</body>

</html>
