<?php
    session_start();
    require_once 'database.php';
    header('Content-Type: application/json; charset=UTF-8');

    function verifyUser(string $email, string $password, PDO $db, array &$error_message) {
        if ($email === '') {
            $error_message[] = 'Please enter your email';
            return;
        } elseif ($password === '') {
            $error_message[] = 'Please enter a password';
            return;
        } 

        $user = getUser($email, $db);

        if (!($user)) {
            $error_message[] = 'Wrong password or email';
            return;
        }

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['isLogged'] = true;
            $_SESSION['username'] = $user['username'];

            setcookie('user', $user['username'], time()+60*60*24*30, '/');
            echo json_encode(['redirect' => '/index.html']);
            exit();
        } else {
            $error_message[] = 'Wrong password or email';
            return;
        }
    }

    function getUser(string $email, PDO $db) {
        $stmt = $db->prepare('SELECT email, username, password FROM users WHERE email = ?');
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            return $user;
        }

        return false;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['errors' => ['Use the login form to sign in.']]);
        exit;
    }

    $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $error_message = [];

    try {
        verifyUser($email, $password, connectDB(), $error_message);
    } catch (PDOException $exception) {
        error_log('Login database error: ' . $exception->getMessage());
        http_response_code(503);
        echo json_encode(['errors' => ['Login is temporarily unavailable. Please try again.']]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['errors' => $error_message]);
