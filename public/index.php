<?php
require_once __DIR__ . '/../src/database/Database.php';
require_once __DIR__ . '/../src/constants.php';
require_once __DIR__ . '/../src/session.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/Classes/services.php';

$pdo = Database::connect();
$helpers = new Services();

$currentUser = $helpers->currentUser($pdo);

$csrfToken = csrfToken();
$successMessage = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$errors = [];

try {
    $pdo = Database::connect();
    $stmt = $pdo->query('SELECT posts. *, users.name AS author FROM posts JOIN users ON posts.user_id = users.id ORDER BY posts.created_at DESC');
    $posts = $stmt->fetchAll();
} catch (Exception $e) {
    error_log($e->getMessage());
    $errors[] = ERROR_MSG_GET_DATA;
    $posts = [];
}

$imageClasses = ['first-image', 'second-image', 'third-image'];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Blog - Home</title>
    <link rel="stylesheet" href="./styles.css">
</head>

<body>
    <nav class="nav-bar">
        <h1><a href="index.php">PHP Blog</a></h1>
        <div class="nav-components">
            <a class="navButtonClass" href="index.php">Home</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a class="navButtonClass" href="routes/loginPage.php">Log in</a>
                <a class="ButtonClass" href="routes/registerPage.php">Create account</a>
            <?php elseif (isset($_SESSION['user_id'])): ?>
                <div id="logout-components">
                    <form method="POST" action="routes/logout.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="ButtonClass logout-button"><svg width="1.2rem" height="1.2rem" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M18 8L22 12M22 12L18 16M22 12H9M15 4.20404C13.7252 3.43827 12.2452 3 10.6667 3C5.8802 3 2 7.02944 2 12C2 16.9706 5.8802 21 10.6667 21C12.2452 21 13.7252 20.5617 15 19.796" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg> Logout</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <div class="HomePageDescription pagePadding">
        <span>
            <h2>Welcome to PHP Blog</h2>
            <p class="secondary-text">Ideas to read and share.</p>
        </span>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="routes/creationPage.php" class="ButtonClass">Write a post</a>
        <?php endif; ?>
    </div>

    <main class="home-content">
        <?php if (is_string($successMessage)): ?>
            <p class="success-message" role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <h2>Latest posts</h2>
        <p class="secondary-text">Discover ideas shared by our community.</p>

        <div class="post-list">
            <?php foreach ($posts as $index => $post): ?>
                <?php
                $contentCharLess = mb_substr($post['content'], 0, 180);
                $hasMore = mb_strlen($post['content']) > 180;

                $imageClass = $imageClasses[$index % 3];
                ?>

                <article class="post-card">
                    <div class="post-image <?= $imageClass ?>">

                        <?php if (!empty($post['image'])): ?>
                            <img src="<?= htmlspecialchars($post['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else : ?>
                            <?= $index + 1 ?>
                        <?php endif; ?>

                    </div>

                    <p class="article-info">
                        <?= htmlspecialchars($post['created_at']) ?> -
                        <?= htmlspecialchars($post['author']) ?>
                    </p>

                    <h3><?= htmlspecialchars($post['title']) ?></h3>
                    <p>
                        <?= nl2br(htmlspecialchars($contentCharLess)); ?>
                        <?= $hasMore ? '...' : '' ?>
                    </p>
                    <div class="post-buttons-container">
                        <div>
                            <a href="routes/detailPage.php?id=<?= urlencode((string) $post['id']); ?>">Read post →</a>
                            <?php if ($helpers->canEditPost($post, $currentUser)): ?>
                                <a href="routes/editionPage.php?id=<?= urlencode((string) $post['id']); ?>">Edit post →
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php if ($helpers->canDeletePost($post, $currentUser)): ?>
                            <form class="deleteForm" action="routes/deletePage.php" method="POST">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= $post['id'] ?>">
                                <button type="submit" class="ButtonClass delete-button">Delete post</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
    <?php
    include __DIR__ . '/../src/components/footer.php';
    ?>
</body>

</html>