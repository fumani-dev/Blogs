<?php
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=UTF-8');

function signupError(int $status, array $errors): never {
    http_response_code($status);
    echo json_encode(['errors' => $errors]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    signupError(405, ['Use the signup form to create an account.']);
}

$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$errors = [];

if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address.';
}

if (!preg_match('/\A.{1,64}\z/us', $username) || str_contains($username, "\0")) {
    $errors[] = 'Enter a username of 1 to 64 characters.';
}

if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
    $errors[] = 'Enter a password between 1 and 72 bytes with no null characters.';
}

if ($errors !== []) {
    signupError(422, $errors);
}

try {
    $db = connectDB();
    $statement = $db->prepare('INSERT INTO users (email, username, password) VALUES (?, ?, ?)');
    $statement->execute([$email, $username, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $exception) {
    if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
        signupError(409, ['An account already uses that email address or username.']);
    }

    error_log('Signup database error: ' . $exception->getMessage());
    signupError(503, ['Signup is temporarily unavailable. Please try again.']);
}

http_response_code(201);
echo json_encode(['redirect' => '/login.html']);
