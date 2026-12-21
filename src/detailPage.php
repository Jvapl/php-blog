<?php
require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../public/Classes/services.php';

$csrfToken = csrfToken();

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$postId) {
    http_response_code(400);
    exit('Invalid ID');
}

$pdo = Database::connect();
$helpers = new Services();
$currentUser = $helpers->currentUser($pdo);
$stmt = $pdo->prepare('SELECT posts.id,posts.user_id, posts.title, posts.image, posts.content, posts.created_at, users.name AS author FROM posts JOIN users ON posts.user_id = users.id WHERE posts.id = :id');
$stmt->execute([':id' => $postId]);
$post = $stmt->fetch();
$successMessage = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($post === false) {
    http_response_code(404);
    exit("Couldn't find Post");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?> - PHP Blog</title>
    <link rel="stylesheet" href="../styles.css">
</head>

<body>
    <nav class="nav-bar">
        <h1><a href="../index.php">PHP Blog</a></h1>
        <div class="nav-components">
            <a class="navButtonClass" href="../index.php">Home</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a class="navButtonClass" href="loginPage.php">Log in</a>
                <a class="ButtonClass" href="registerPage.php">Create account</a>
            <?php endif; ?>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div id="logout-components">
                    <form method="POST" action="./logout.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="ButtonClass logout-button"><svg width="1.2rem" height="1.2rem" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M18 8L22 12M22 12L18 16M22 12H9M15 4.20404C13.7252 3.43827 12.2452 3 10.6667 3C5.8802 3 2 7.02944 2 12C2 16.9706 5.8802 21 10.6667 21C12.2452 21 13.7252 20.5617 15 19.796" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg> Logout</button>
                    </form>
                </div>
                <a class="ButtonClass" href="creationPage.php">Write a post</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="page-content">
        <?php if (is_string($successMessage)): ?>
            <p class="success-message"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <a href=" ../index.php">← Back to home</a>
        <article class="article-box">
            <?php if (!empty($post['image'])): ?>
                <div class="article-cover"><img src="../uploads/<?= urlencode(basename($post['image'])) ?>" alt="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"></div>
            <?php else: ?>
                <div class="article-cover">PHP Blog</div>
            <?php endif; ?>
            <p class="article-info">Published on <?= htmlspecialchars($post['created_at'], ENT_QUOTES, 'UTF-8') ?> by <?= htmlspecialchars($post['author'], ENT_QUOTES, 'UTF-8') ?></p>
            <h2><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="article-text">
                <p><?= nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')) ?></p>
            </div>
            <div class="post-buttons-container">
                <?php if ($helpers->canEditPost($post, $currentUser)): ?>
                    <a class="ButtonClass" href="editionPage.php?id=<?= urlencode((string) $postId) ?>">Edit this post</a>
                <?php endif; ?>
                <?php if ($helpers->canDeletePost($post, $currentUser)): ?>
                    <form method="POST" action="deletePage.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" value="<?= $postId ?>">
                        <button type="submit" class="ButtonClass delete-button">Delete this post</button>
                    </form>
                <?php endif; ?>

            </div>
        </article>
    </main>

    <?php $publicPathPrefix = '../';
    include __DIR__ . '/components/footer.php'; ?>
</body>


</html>