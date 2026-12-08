<?php
require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/../public/Classes/services.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/session.php';

$errors = [];
$helpers = new Services();
$name = '';
$email = '';
$password = '';

$csrfToken = csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = $helpers->registerUser($_POST);
    $name = $formData['name'];
    $email = $formData['email'];


    $errors = $formData['errors'];
    $csrf = $_POST['csrf'] ?? null;
    if (!isValidCsrfToken($csrf)) {
        $errors[] = ERROR_MSG_CSRF;
    } else {
        if (empty($errors)) {
            try {
                $hashPassword = password_hash($formData['password'], PASSWORD_DEFAULT);

                $pdo = Database::connect();
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (:name ,:email, :password)');

                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashPassword,
                ]);
                $_SESSION['flash_success'] = 'Account was successfully created.';
                header('Location: loginPage.php');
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
    <title>Sign up - PHP Blog</title>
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
        <h2>Create an account</h2>
        <p class="page-description">Join the blog and share your ideas.</p>

        <?php if (!empty($errors)): ?>
            <ul class="errors">
                <?php foreach ($errors as $error): ?>
                    <li class="display-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" class="form-box small-form">
            <label for="name">Username</label>
            <input id="name" name="name" maxlength="35" type="text" placeholder="Your name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">

            <label for="email">Email address</label>
            <input id="email" name="email" type="email" placeholder="example@email.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Your password">

            <label for="confirmationPass">Confirm Password</label>
            <input id="confirmationPass" name="confirmationPass" type="password" placeholder="Your password">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="ButtonClass" href="index.php">Create my account</button>
        </form>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <p>Already have an account? <a class="log" href="loginPage.php">Log in here.</a></p>
        <?php endif; ?>
    </main>

    <?php $publicPathPrefix = '../';
    include __DIR__ . '/components/footer.php';
    echo $footerHTML; ?>
</body>

</html>