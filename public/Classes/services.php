<?php

class Services
{
    public function postInfo(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));
        $errors = [];

        if ($title === '' | mb_strlen($title) >= 60) {
            $errors[] = ERROR_MSG_TITLE;
        }

        if ($content === '' | mb_strlen($content) >= 1000) {
            $errors[] = ERROR_MSG_CONTENT;
        }
        return [
            'title' => $title,
            'content' => $content,
            'errors' => $errors
        ];
    }

    public function fileAdder(?array $file): array
    {
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [
                'image' => null,
                'errors' => [],
            ];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['image' => null, 'errors' => [ERROR_MSG_UPLOAD]];
        }

        if ($file['size'] > 200 * 1024 * 1024) {
            return ['image' => null, 'errors' => [ERROR_MSG_IMG]];
        }

        $uploadDir = __DIR__ . '/../uploads/';
        $mediaType = mime_content_type($file['tmp_name']);
        // Detect the file's MIME type using its temporary path.

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
        ];

        if (!isset($allowedTypes[$mediaType])) {
            return ['image' => null, 'errors' => [ERROR_MSG_IMG_TYPE]];
        }

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            return ['image' => null, 'errors' => [ERROR_MSG_UPLOAD_DIR]];
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mediaType];
        // Generate a random filename: 16 random bytes converted to hexadecimal

        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['image' => null, 'errors' => [ERROR_MSG_UPLOAD_IMG]];
        }

        return ['image' => 'uploads/' . $fileName, 'errors' => []];
    }

    public function editId(int $postId): array | null
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id, title, image, content, user_id FROM posts WHERE id = ?');
        $stmt->execute([$postId]);
        $post = $stmt->fetch();
        return $post === false ? null : $post;
    }

    public function removeFile(string $imagePath): bool
    {
        $filePath = __DIR__ . '/../' . $imagePath;
        return is_file($filePath) && unlink($filePath);
    }

    public function registerUser(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $password = trim((string) ($data['password'] ?? ''));
        $confirmationPass = trim((string) ($data['confirmationPass'] ?? ''));
        $rawEmail = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $emailExists = $stmt->fetchColumn() !== false;
        } catch (Exception $e) {
            error_log($e->getMessage());
            $errors[] = ERROR_MSG_GET_DATA;
        }

        $errors = [];

        if ($email === false) {
            $errors[] = "Invalid email format";
        }

        if ($name === '' || mb_strlen($name) > 35) {
            $errors[] = ERROR_MSG_REGISTER_NAME;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = ERROR_MSG_REGISTER_EMAIL;
        }

        if (mb_strlen($password) < 9 || mb_strlen($password) > 72) {
            $errors[] = ERROR_MSG_REGISTER_PASSWORD;
        }

        if ($password !== $confirmationPass) {
            $errors[] = ERROR_MSG_REGISTER_PASSWORD_MATCH;
        }

        if ($emailExists) {
            $errors[] = ERROR_MSG_REGISTER_EMAIL_EXITS;
        }

        return [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'errors' => $errors
        ];
    }

    public function loginUser(array $data): array
    {
        $email = trim((string) ($data['email'] ?? ''));
        $password = trim((string) ($data['password'] ?? ''));
        $errors = [];

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare('SELECT id, name, password FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            error_log($e->getMessage());
            $errors[] = ERROR_MSG_GET_DATA;
        }

        $hash = $user !== false ? $user['password'] : DUMMY_PASSWORD_HASH;
        $passwordIsValid = password_verify($password, $hash);

        if ($user === false || !$passwordIsValid) {
            $errors[] = ERROR_MSG_PASSWORD_EMAIL_INCORRECT;
        }

        return [
            'id' => $user['id'] ?? null,
            'name' => $user['name'] ?? '',
            'errors' => $errors,
        ];
    }

    public function flash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return is_string($message) ? $message : null;
    }

    public function currentUser(PDO $pdo): ?array
    {
        $user = false;
        if ($user === false) {
            if (empty($_SESSION['user_id'])) {
                $user = null;
            } else {
                $stmt = $pdo->prepare('SELECT id, name, role FROM users WHERE id = ?');
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch() ?: null;
            }
        }
        return $user;
    }

    public function canEditPost(array $post, ?array $user): bool
    {
        if (!$user) return false;
        return $user['role'] === 'admin' || (int)$post['user_id'] === (int)$user['id'];
    }

    public function canDeletePost(array $post, ?array $user): bool
    {
        return $this->canEditPost($post, $user);
    }

    public function deletePost(PDO $pdo, int $postId): void
    {
        $stmt = $pdo->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $postId]);
    }
}
