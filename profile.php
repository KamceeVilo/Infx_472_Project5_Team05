<?php

// Load the database connection.
require_once 'db.php';

// Load the shared session and authentication helpers.
require_once 'common.php';


// --------------------------------------------------
// REQUIRE AUTHENTICATION
// --------------------------------------------------

// Users must be logged in before they can view profiles.
requireLogin();


// --------------------------------------------------
// DETERMINE WHICH PROFILE TO DISPLAY
// --------------------------------------------------

/*
 * If the URL contains an id:
 *
 * profile.php?id=3
 *
 * then display user #3's profile.
 *
 * If no id is provided, display the currently
 * logged-in user's own profile.
 */
$profileUserId = isset($_GET['id'])
    ? (int) $_GET['id']
    : (int) $_SESSION['user_id'];


// --------------------------------------------------
// LOAD THE PROFILE USER
// --------------------------------------------------

$userStmt = $pdo->prepare(
    'SELECT id, name, username, email, profile_pic, created_at
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$userStmt->execute([
    ':id' => $profileUserId
]);

$profileUser = $userStmt->fetch();

// --------------------------------------------------
// HANDLE FRIEND REQUEST
// --------------------------------------------------

$friendMessage = '';

/*
 * Only allow a friend request when:
 *
 * - a user is logged in
 * - they are viewing someone else's profile
 * - the form was submitted using POST
 */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $profileUserId !== (int) $_SESSION['user_id']
) {

    $currentUserId = (int) $_SESSION['user_id'];


    // Check whether a relationship already exists
    // between these two users in either direction.
    $checkFriendStmt = $pdo->prepare(
        'SELECT id, status
         FROM friendships
         WHERE
            (
                requester_id = :req_user1
                AND addressee_id = :addr_user1
            )
            OR
            (
                requester_id = :req_user2
                AND addressee_id = :addr_user2
            )
         LIMIT 1'
    );

    $checkFriendStmt->execute([
        ':req_user1'  => $currentUserId,
        ':addr_user1' => $profileUserId,
        ':req_user2'  => $profileUserId,
        ':addr_user2' => $currentUserId,
    ]);

    $existingFriendship = $checkFriendStmt->fetch();


    if ($existingFriendship) {

        if ($existingFriendship['status'] === 'accepted') {

            $friendMessage =
                'You are already friends with this user.';

        } else {

            $friendMessage =
                'A friend request is already pending.';
        }

    } else {

        // No existing relationship exists,
        // so create a new pending friend request.
        $sendRequestStmt = $pdo->prepare(
            'INSERT INTO friendships
                (requester_id, addressee_id, status)
             VALUES
                (:requester_id, :addressee_id, "pending")'
        );

        $sendRequestStmt->execute([
            ':requester_id' => $currentUserId,
            ':addressee_id' => $profileUserId
        ]);

        $friendMessage =
            'Friend request sent.';
    }
}

// If the requested user does not exist,
// send the visitor back to the newsfeed.
if (!$profileUser) {
    header('Location: index.php');
    exit;
}


// --------------------------------------------------
// COUNT POSTS
// --------------------------------------------------

/*
 * Count the number of posts actually written
 * by this user.
 */
$postCountStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM posts
     WHERE user_id = :user_id'
);

$postCountStmt->execute([
    ':user_id' => $profileUserId
]);

$postCount = (int) $postCountStmt->fetchColumn();


// --------------------------------------------------
// COUNT LIKES RECEIVED
// --------------------------------------------------

/*
 * Count the total number of likes received
 * across all posts written by this user.
 */
$likeCountStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM likes l
     JOIN posts p
        ON l.post_id = p.id
     WHERE p.user_id = :user_id'
);

$likeCountStmt->execute([
    ':user_id' => $profileUserId
]);

$likeCount = (int) $likeCountStmt->fetchColumn();


// --------------------------------------------------
// FRIEND COUNT
// --------------------------------------------------

// --------------------------------------------------
// COUNT FRIENDS
// --------------------------------------------------

/*
 * A friendship counts when its status is accepted
 * and the profile user appears on either side
 * of the relationship.
 */
$friendCountStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM friendships
     WHERE status = "accepted"
     AND (
        requester_id = :requester_id
        OR addressee_id = :addressee_id
     )'
);

$friendCountStmt->execute([
    ':requester_id' => $profileUserId,
    ':addressee_id' => $profileUserId
]);
$friendCount = (int) $friendCountStmt->fetchColumn();


// --------------------------------------------------
// LOAD THIS USER'S POSTS
// --------------------------------------------------

/*
 * Retrieve every post written by this user.
 *
 * Newest posts appear first.
 */
$postsStmt = $pdo->prepare(
    'SELECT id, content, created_at
     FROM posts
     WHERE user_id = :user_id
     ORDER BY created_at DESC'
);

$postsStmt->execute([
    ':user_id' => $profileUserId
]);

$userPosts = $postsStmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= e($profileUser['name']) ?> - Profile
    </title>

    <!-- Use the same stylesheet as the current newsfeed -->
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <script src="matrix.js" defer></script>

</head>

<body>

    <!-- Existing visual effect used by index.php -->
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
                        <div class="ascii-avatar-placeholder">
                            <pre class="avatar-art">
 [o_o]
/[|_|]\
 d   b
                            </pre>
                        </div>
                    </div>

                    <div class="profile-header-info">
                        <h2 class="profile-name">
                            <?= e($profileUser['name']) ?>
                        </h2>
                        <p class="profile-username">@<?= e($profileUser['username']) ?></p>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-box">
                            <span class="stat-label">Posts</span>
                            <span class="stat-value"><?= $postCount ?></span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">Likes</span>
                            <span class="stat-value"><?= $likeCount ?></span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">Friends</span>
                            <span class="stat-value"><?= $friendCount ?></span>
                        </div>
                    </div>

                    <div class="profile-details">
                        <p><strong>Email:</strong> <?= e($profileUser['email']) ?></p>
                        <p><strong>Member Since:</strong> <?= e(date('F j, Y', strtotime($profileUser['created_at']))) ?></p>
                    </div>

                    <?php if ($profileUserId !== (int) $_SESSION['user_id']): ?>
                        <div class="profile-actions">
                            <form method="POST">
                                <button type="submit" class="btn btn-block">
                                    + Add Friend
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if ($friendMessage !== ''): ?>
                        <div class="alert alert-success" style="margin-top: 15px;">
                            <p>&gt; <?= e($friendMessage) ?></p>
                        </div>
                    <?php endif; ?>
                </section>
            </aside>

            <!-- Right Column: User Posts -->
            <section class="feed-col">
                <section class="card posts-feed-card">
                    <h3>
                        [ <?= e($profileUser['name']) ?>'s Posts ]
                    </h3>


                <?php if (empty($userPosts)): ?>

                    <!-- Display when the user has no posts -->

                    <div class="no-posts">

                        <p>
                            &gt; This user has not posted anything yet.
                        </p>

                    </div>


                <?php else: ?>

                    <div class="posts-list">


                        <?php foreach ($userPosts as $post): ?>

                            <article class="post-item">

                                <!-- Post information -->
                                <div class="post-header">

                                    <span class="post-author">

                                        <?= e($profileUser['name']) ?>

                                        (@<?= e($profileUser['username']) ?>)

                                    </span>


                                    <time class="post-date">

                                        <?= e(
                                            date(
                                                'M j, Y \a\t g:i A',
                                                strtotime(
                                                    $post['created_at']
                                                )
                                            )
                                        ) ?>

                                    </time>

                                </div>


                                <!-- Actual post text -->
                                <div class="post-content">

                                    <?= nl2br(
                                        e($post['content'])
                                    ) ?>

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