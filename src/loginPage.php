<?php
require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/../public/Classes/services.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/session.php';

require_once __DIR__ . '/csrf.php';
$csrfToken = csrfToken();


$errors = [];
$helpers = new Services();
$email = '';
$password = '';

$successMessage = $helpers->flash('flash_success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? null;
    if (!isValidCsrfToken($csrf)) {
        $errors[] = ERROR_MSG_CSRF;
    } else {
        try {
            $formData = $helpers->loginUser($_POST);
            $errors = $formData['errors'];

            if (empty($errors)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $formData['id'];
                $_SESSION['user_name'] = $formData['name'];
                $_SESSION['flash_success'] = 'You are now logged in.';
                header('Location: ../index.php');
                exit;
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            $errors[] = ERROR_MSG_UNABLE_LOGIN;
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in - PHP Blog</title>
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
        </div>
    </nav>

    <main class="page-content">
        <?php if ($successMessage !== null) : ?>
            <p class="success-message"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <h2>Log in</h2>
        <p class="page-description">Log in to find your posts.</p>

        <?php if (!empty($errors)): ?>
            <ul class="errors">
                <?php foreach ($errors as $error): ?>
                    <li class="display-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" class="form-box small-form">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" placeholder="example@email.com">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Your password">

            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="ButtonClass" href="index.php">Log in</button>
        </form>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <p>Don't have an account? <a class="log" href="registerPage.php">Sign up here.</a></p>
        <?php endif; ?>
    </main>
    <?php $publicPathPrefix = '../';
include __DIR__ . '/components/footer.php';
echo $footerHTML; ?>
</body>

</html>
