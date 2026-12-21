<?php

require_once __DIR__ . '/database/Database.php';
require_once __DIR__ . '/../public/Classes/services.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}


if (!isset($_SESSION['user_id'])) {
    header('Location: loginPage.php');
    exit;
}

if (!isValidCsrfToken($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit(ERROR_MSG_CSRF);
}

$postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$postId) {
    http_response_code(403);
    exit('Invalid ID');
}

$helpers = new Services();
$pdo = Database::connect();

$post = $helpers->editId($postId);

if ($post === null) {
    http_response_code(404);
    exit("Couldn't find Post");
}

$currentUser = $helpers->currentUser($pdo);

if (!$helpers->canDeletePost($post, $currentUser)) {
    http_response_code(403);
    exit("Couldn't find Post");
}

try {
    $helpers->deletePost($pdo, $postId);
    if (!empty($post['image'])) {
        $helpers->removeFile($post['image']);
    }
    $_SESSION['flash_success'] = "Post deleted successfully";
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Couln't delete this post");
}

header('Location: ../index.php');
exit;
