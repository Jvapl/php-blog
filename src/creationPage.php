<?php
require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/../public/Classes/services.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';

$csrfToken = csrfToken();

$errors = [];
$helpers = new Services();
$title = '';
$content = '';
$successMessage = $helpers->flash('flash_success');

if (!isset($_SESSION['user_id'])) {
    header("Location: loginPage.php");
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';

    if (!isValidCsrfToken($csrf)) {
        $errors[] = ERROR_MSG_CSRF;
        exit;
    } else {
        $formData = $helpers->postInfo($_POST);
        $title = $formData['title'];
        $content = $formData['content'];
        $errors = $formData['errors'];
        $imageUp = null;

        if (empty($errors)) {
            $result = $helpers->fileAdder($_FILES['image'] ?? null);
            $errors = array_merge($errors, $result['errors']);
            $imageUp = $result['image'];
        }

        if (empty($errors)) {
            $createdAt = new DateTime('now', new DateTimeZone('UTC'));
            $dateCreated = $createdAt->format('Y-m-d H:i:s');
            try {
                $pdo = Database::connect();
                $stmt = $pdo->prepare('INSERT INTO posts (user_id, title, image, content, created_at) VALUES (:user_id ,:title, :image, :content, :created_at)');

                $stmt->execute([
                    ':user_id' => $userId,
                    ':title' => $title,
                    ':image' => $imageUp,
                    ':content' => $content,
                    ':created_at' => $dateCreated,
                ]);

                $_SESSION['flash_success'] = 'Post created successfully!';
                header('Location: detailPage.php?id=' . urlencode((string) $pdo->lastInsertId()));
                exit;
            } catch (Exception $e) {
                error_log($e->getMessage());
                $errors[] = ERROR_MSG_SAVING_POST;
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
    <title>Create a post - PHP Blog</title>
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
            <?php elseif (isset($_SESSION['user_id'])): ?>
                <div id="logout-components">
                    <form method="POST" action="./logout.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="ButtonClass logout-button"><svg width="1.2rem" height="1.2rem" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M18 8L22 12M22 12L18 16M22 12H9M15 4.20404C13.7252 3.43827 12.2452 3 10.6667 3C5.8802 3 2 7.02944 2 12C2 16.9706 5.8802 21 10.6667 21C12.2452 21 13.7252 20.5617 15 19.796" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg> Logout</button>
                    </form>
                </div>
            <?php endif; ?>
            <a class="ButtonClass" href="creationPage.php">Write a post</a>
        </div>
    </nav>

    <main class="page-content">
        <?php if ($successMessage !== null) : ?>
            <p class="success-message"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <a href="../index.php">← Back to home</a>
        <h2>Create a post</h2>
        <p class="page-description">Write down your idea and share it with readers.</p>

        <?php if (!empty($errors)): ?>
            <ul class="errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <li class="display-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="form-box" method="POST" action="creationPage.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" placeholder="Post title" maxlength="60" value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="image">Image (optional)</label>
            <input id="image" name="image" type="file" accept="image/*">

            <label for="content">Content</label>
            <textarea id="content" name="content" placeholder="Write your post here..." maxlength="1000" required><?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?></textarea>

            <button class="ButtonClass" type="submit">Publish post</button>
        </form>
    </main>

    <?php $publicPathPrefix = '../';
    include __DIR__ . '/components/footer.php'; ?>
</body>

</html>