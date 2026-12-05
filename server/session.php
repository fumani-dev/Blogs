<?php
    session_start();
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    $loggedIn = $_SESSION['isLogged'] ?? false === true;
    echo json_encode([
        'loggedIn' => $loggedIn,
        'username' => $loggedIn ? ($_SESSION['username'] ?? null) : null,
    ]);
