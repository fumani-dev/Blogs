<?php
    session_start();
    header('Content-Type: application/json; charset=UTF-8');

    // 1. Enforce POST requests to match your login API style
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['errors' => ['Method not allowed.']]);
        exit;
    }

    // 2. Clear all session variables
    $_SESSION = [];

    // 3. Delete the PHP session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // 4. Delete the custom 'user' cookie set during login
    if (isset($_COOKIE['user'])) {
        setcookie('user', '', time() - 42000, '/');
    }

    // 5. Destroy the session on the server
    session_destroy();

    // 6. Return JSON redirect response for your frontend JS
    echo json_encode(['redirect' => '/login.html']);
    exit;
