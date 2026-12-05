<?php
    function connectDB(): PDO {
        $host = getenv('DB_HOST') ?: 'db';
        $database = getenv('DB_NAME') ?: 'fumanide_blogs';
        $username = getenv('DB_USER') ?: 'blog';
        $password = getenv('DB_PASSWORD');
        $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

        return new PDO(
            $dsn, $username, $password === false ? '' : $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    }
