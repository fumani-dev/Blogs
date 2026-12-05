CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(254) NOT NULL,
    username VARCHAR(64) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    UNIQUE KEY users_username_unique (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS blogs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    `date` DATE NOT NULL,
    tags JSON NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY blogs_author_title_unique (author_id, title),
    CONSTRAINT blogs_author_fk FOREIGN KEY (author_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Add usernames to existing Docker volumes without requiring changes to existing accounts.
SET @username_column_ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'username'
    ),
    'SET @username_column_ddl = NULL',
    'ALTER TABLE users ADD COLUMN username VARCHAR(64) DEFAULT NULL, ADD UNIQUE KEY users_username_unique (username)'
);
PREPARE username_column_statement FROM @username_column_ddl;
EXECUTE username_column_statement;
DEALLOCATE PREPARE username_column_statement;

-- Older Docker volumes already have the blogs table.
SET @cover_column_ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'blogs' AND column_name = 'cover_image'
    ),
    'SET @cover_column_ddl = NULL',
    'ALTER TABLE blogs ADD COLUMN cover_image VARCHAR(255) DEFAULT NULL'
);
PREPARE cover_column_statement FROM @cover_column_ddl;
EXECUTE cover_column_statement;
DEALLOCATE PREPARE cover_column_statement;

START TRANSACTION;

-- Update accounts that still use the previous seed hashes.
UPDATE users
SET password = '$2y$12$otOO4ucTb3Mq4c6jiK2SMuBuEVLY/91myJNSSDK/6qe1T92.j/UZm'
WHERE email = 'alex@example.test'
  AND BINARY password = '$2y$12$z2pl4ZsyWDvsgjOGV1S0OOx/XQ9SX2R4HjQ0I8/Sem0opFuqpXbX.';

UPDATE users
SET password = '$2y$12$tNjCrQSrJhQVF0Y9/54sKu9EXSGiQ7RqhB1wiGgpXRR7qt0C9IjnS'
WHERE email = 'sam@example.test'
  AND BINARY password = '$2y$12$NmG00uOcZMKVOyfyy7vkHuIRZMW4yS8tYXpbmQ/9FbJAcPTanjnPO';

INSERT INTO users (email, password) VALUES
    ('alex@example.test', '$2y$12$otOO4ucTb3Mq4c6jiK2SMuBuEVLY/91myJNSSDK/6qe1T92.j/UZm'),
    ('sam@example.test', '$2y$12$tNjCrQSrJhQVF0Y9/54sKu9EXSGiQ7RqhB1wiGgpXRR7qt0C9IjnS')
ON DUPLICATE KEY UPDATE id = users.id;

UPDATE users SET username = 'alex' WHERE email = 'alex@example.test' AND username IS NULL;
UPDATE users SET username = 'sam' WHERE email = 'sam@example.test' AND username IS NULL;

SET @seed_author_1 = (SELECT id FROM users WHERE email = 'alex@example.test');
SET @seed_author_2 = (SELECT id FROM users WHERE email = 'sam@example.test');

UPDATE blogs SET `date` = '2026-09-24'
WHERE author_id = @seed_author_1 AND title = 'Learning JavaScript' AND `date` = '2026-11-30';

UPDATE blogs SET `date` = '2026-09-25'
WHERE author_id = @seed_author_2 AND title = 'Learning PHP' AND `date` = '2026-11-29';

INSERT INTO blogs (author_id, title, content, `date`, tags, cover_image) VALUES
    (@seed_author_1, 'Learning JavaScript', 'Today I learned about template elements.', '2026-09-24', JSON_ARRAY('JS', 'HTML'), 'blog-covers/post-01.webp'),
    (@seed_author_2, 'Learning PHP', 'PHP allows me to create backend APIs.', '2026-09-25', JSON_ARRAY('PHP'), 'blog-covers/post-02.webp'),
    (@seed_author_1, 'Using Docker for development', 'Containers give me the same runtime across different machines.', '2026-09-26', JSON_ARRAY('Docker', 'Containers'), 'blog-covers/post-03.webp'),
    (@seed_author_2, 'A first MySQL table', 'I added a primary key and made the email column unique.', '2026-09-27', JSON_ARRAY('MySQL', 'SQL'), 'blog-covers/post-04.webp'),
    (@seed_author_1, 'Building a search form', 'My search form filters posts by title as I type a query and submit.', '2026-09-28', JSON_ARRAY('JS', 'HTML'), 'blog-covers/post-05.webp'),
    (@seed_author_2, 'Understanding PDO', 'I used PDO to run a prepared statement with one parameter.', '2026-09-29', JSON_ARRAY('PHP', 'MySQL'), 'blog-covers/post-06.webp'),
    (@seed_author_1, 'My first Tailwind layout', 'I used flexbox utilities to arrange the navigation and main content.', '2026-09-30', JSON_ARRAY('CSS', 'Tailwind'), 'blog-covers/post-07.webp'),
    (@seed_author_2, 'Saving data in Docker volumes', 'A named volume kept my database data after I recreated the container.', '2026-10-01', JSON_ARRAY('Docker', 'MySQL'), 'blog-covers/post-08.webp'),
    (@seed_author_1, 'Rendering posts with templates', 'Cloning an HTML template gave every blog post the same structure.', '2026-10-02', JSON_ARRAY('HTML', 'JS'), 'blog-covers/post-09.webp'),
    (@seed_author_2, 'Handling a database outage', 'I logged the database exception and returned a 503 page.', '2026-10-03', JSON_ARRAY('PHP', 'HTTP'), 'blog-covers/post-10.webp'),
    (@seed_author_1, 'Adding tags to a blog', 'Tags help readers see which topics a post covers at a glance.', '2026-10-04', JSON_ARRAY('HTML', 'CSS'), 'blog-covers/post-11.webp'),
    (@seed_author_2, 'Reading environment variables', 'Environment variables let me configure the database connection for each environment.', '2026-10-05', JSON_ARRAY('PHP', 'Docker'), 'blog-covers/post-12.webp'),
    (@seed_author_1, 'Using JavaScript modules', 'I split the blog data and rendering logic into separate modules.', '2026-10-06', JSON_ARRAY('JS', 'Vite'), 'blog-covers/post-13.webp'),
    (@seed_author_2, 'Waiting for MySQL in Compose', 'A health check confirms the users table is ready before the web service starts.', '2026-10-07', JSON_ARRAY('Docker', 'MySQL'), 'blog-covers/post-14.webp'),
    (@seed_author_1, 'Making forms easier to use', 'I paired the form inputs with labels and checked the keyboard tab order.', '2026-10-08', JSON_ARRAY('HTML', 'Accessibility'), 'blog-covers/post-15.webp'),
    (@seed_author_2, 'Verifying a password hash', 'PHP can verify a submitted password against the hash stored in the database.', '2026-10-09', JSON_ARRAY('PHP', 'Authentication'), 'blog-covers/post-16.webp'),
    (@seed_author_1, 'Formatting dates for readers', 'I keep a consistent date format in the data and format it when rendering.', '2026-10-10', JSON_ARRAY('JS', 'Dates'), 'blog-covers/post-17.webp'),
    (@seed_author_2, 'Serving PHP with Apache', 'Apache serves the frontend and routes the login form request to PHP.', '2026-10-11', JSON_ARRAY('Apache', 'PHP'), 'blog-covers/post-18.webp'),
    (@seed_author_1, 'Building multiple HTML pages', 'Vite builds the home page and login page from separate HTML entry points.', '2026-10-12', JSON_ARRAY('Vite', 'HTML'), 'blog-covers/post-19.webp'),
    (@seed_author_2, 'Importing sample data', 'I prepared seed records to exercise the blog with a fuller database.', '2026-10-13', JSON_ARRAY('MySQL', 'SQL'), 'blog-covers/post-20.webp')
AS seed
ON DUPLICATE KEY UPDATE cover_image = COALESCE(blogs.cover_image, seed.cover_image);

COMMIT;
