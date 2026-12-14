<?php
require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/../public/Classes/services.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/session.php';

require_once __DIR__ . '/csrf.php';
$csrfToken = csrfToken();

$helpers = new Services();
$errors = [];
$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$post = null;
$successMessage = $helpers->flash('flash_success');

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] === '') {
    header('Location: loginPage.php');
    exit;
}

if ($postId === false || $postId === null) {
    http_response_code(400);
    exit('Invalid ID');
}

$post = $helpers->editId($postId);

if ($post === null) {
    http_response_code(404);
    exit("Couldn't find Post");
}

if ($post['user_id'] !== $_SESSION['user_id']) {
    http_response_code(403);
    exit('You are not allowed to edit this post');
}

$post = $helpers->editId($postId);

if ($post === null) {
    http_response_code(404);
    exit("Couldn't find Post");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $post !== null) {
    $formData = $helpers->postInfo($_POST);
    $errors = array_merge($errors, $formData['errors']);
    $imageUp = $post['image'];

    $csrf = $_POST['csrf'] ?? null;
    if (!isValidCsrfToken($csrf)) {
        $errors[] = ERROR_MSG_CSRF;
    } else {
        if (empty($errors)) {
            $hasUpload = $helpers->fileAdder($_FILES['image'] ?? null);
            $errors = array_merge($errors, $hasUpload['errors']);

            if ($hasUpload['image'] !== null) {
                $imageUp = $hasUpload['image'];
            }
        }

        if (empty($errors)) {
            try {
                $pdo = Database::connect();
                $stmt = $pdo->prepare('UPDATE posts SET title = :title, content = :content, image = :image WHERE id = :id');

                $stmt->execute([
                    ':title' => $formData['title'],
                    ':image' => $imageUp,
                    ':content' => $formData['content'],
                    ':id' => $postId
                ]);

                if (!empty($post['image']) && $imageUp !== $post['image']) {
                    $helpers->removeFile($post['image']);
                }
                $_SESSION['flash_success'] = 'Post edited successfully!';
                header('Location: ../index.php');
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
    <title>Edit a post - PHP Blog</title>
    <link rel="stylesheet" href="../styles.css">
</head>

<body>
    <nav class="nav-bar">
        <h1><a href="../index.php">PHP Blog</a></h1>
        <div class="nav-components">
            <a class="navButtonClass" href="../index.php">Home</a>
            <a class="navButtonClass" href="detailPage.php?id=<?= urlencode((string) $postId) ?>">My post</a>
            <a class="ButtonClass" href="creationPage.php">Write a post</a>
            <div id="logout-components">
                <form method="POST" action="routes/logout.php">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="ButtonClass logout-button"><svg width="1.2rem" height="1.2rem" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M18 8L22 12M22 12L18 16M22 12H9M15 4.20404C13.7252 3.43827 12.2452 3 10.6667 3C5.8802 3 2 7.02944 2 12C2 16.9706 5.8802 21 10.6667 21C12.2452 21 13.7252 20.5617 15 19.796" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg> Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="page-content">
        <?php if ($successMessage !== null) : ?>
            <p class="success-message"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <a href="detailPage.php?id=<?= urlencode((string) $postId) ?>">← Back to the post</a>
        <h2>Edit a post</h2>
        <p class="page-description">Example: you can edit the title and content of your post.</p>

        <form class="form-box" method="POST" enctype="multipart/form-data">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" value="<?= htmlspecialchars($post['title']) ?>">

            <label for="image">Image (optional)</label>
            <input id="image" name="image" type="file" placeholder="Image address">

            <label for="content">Content</label>
            <textarea id="content" name="content"><?= htmlspecialchars($post['content']) ?></textarea>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <button class="ButtonClass" type="submit">Save changes</button>
        </form>
    </main>

    <?php $publicPathPrefix = '../';
    include __DIR__ . '/components/footer.php'; ?>
</body>

</html>