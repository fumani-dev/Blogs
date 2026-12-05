<?php

    header('Content-Type: application/json; charset=UTF-8');
    require_once __DIR__ . '/../../database.php';
    try {
        $db = connectDB();

        $sql = 'SELECT * FROM blogs ORDER BY `date` DESC';
        $statement = $db->prepare($sql);
        $statement->execute();
        $blogs = $statement->fetchAll();

        foreach ($blogs as $index => $blog) {
            $blogs[$index]['tags'] = json_decode($blog['tags'], true, 512, JSON_THROW_ON_ERROR);
        }

        echo json_encode($blogs, JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Could not load blog posts.']);
    }