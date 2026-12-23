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
    summary TEXT NOT NULL,
    body TEXT DEFAULT NULL,
    `date` DATE NOT NULL,
    published_at DATETIME DEFAULT NULL,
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

-- Preserve existing post text as the summary and leave full articles available to fill in.
SET @summary_column_ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'blogs' AND column_name = 'summary'
    ),
    'SET @summary_column_ddl = NULL',
    'ALTER TABLE blogs RENAME COLUMN content TO summary, ADD COLUMN body TEXT DEFAULT NULL AFTER title'
);
PREPARE summary_column_statement FROM @summary_column_ddl;
EXECUTE summary_column_statement;
DEALLOCATE PREPARE summary_column_statement;

-- Older posts keep their original date because their publication time is unknown.
SET @published_at_ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'blogs' AND column_name = 'published_at'
    ),
    'SET @published_at_ddl = NULL',
    'ALTER TABLE blogs ADD COLUMN published_at DATETIME DEFAULT NULL'
);
PREPARE published_at_statement FROM @published_at_ddl;
EXECUTE published_at_statement;
DEALLOCATE PREPARE published_at_statement;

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

INSERT INTO blogs (author_id, title, summary, `date`, tags, cover_image, body) VALUES
    (@seed_author_1, 'Learning JavaScript', 'Today I learned about template elements.', '2026-09-24', JSON_ARRAY('JS', 'HTML'), 'blog-covers/post-01.webp', 'I built a post card with an HTML template. The browser kept the markup out of the visible page until I cloned it, so I could start with a complete card and fill in its title and date from JavaScript.

The mistake I made at first was appending the template itself. Once I cloned its content and appended the clone, each post appeared as its own card and the original template stayed available for the next one.'),
    (@seed_author_2, 'Learning PHP', 'PHP allows me to create backend APIs.', '2026-09-25', JSON_ARRAY('PHP'), 'blog-covers/post-02.webp', 'I wrote a small PHP endpoint that reads posts from the database and returns JSON. The page fetches that JSON and decides how to display it, which means I can adjust the card layout without changing the query.

I tested the endpoint directly before wiring up the page. That made it easier to tell whether a problem came from the PHP response or from the JavaScript that rendered it.'),
    (@seed_author_1, 'Using Docker for development', 'Containers give me the same runtime across different machines.', '2026-09-26', JSON_ARRAY('Docker', 'Containers'), 'blog-covers/post-03.webp', 'I put Apache and PHP in one container and MySQL in another. Compose gives each service a name, so the PHP container can reach MySQL at the database service name without relying on an IP address.

The useful test was rebuilding the web image and opening the blog again. It used the same PHP extensions as before, and the posts were still in MySQL because the database files lived in a named volume.'),
    (@seed_author_2, 'A first MySQL table', 'I added a primary key and made the email column unique.', '2026-09-27', JSON_ARRAY('MySQL', 'SQL'), 'blog-covers/post-04.webp', 'I wanted each user record to have a stable identifier even if the email address changed, so I used an auto-incrementing primary key. I also added a unique constraint on email to keep two accounts from claiming the same address.

Testing a duplicate insert showed why that constraint belongs in the database. A signup form can warn someone about an existing account, but the database still has the final say when two requests arrive close together.'),
    (@seed_author_1, 'Building a search form', 'My search form filters posts by title as I type a query and submit.', '2026-09-28', JSON_ARRAY('JS', 'HTML'), 'blog-covers/post-05.webp', 'I started with a form that filters the list when I submit a title. Lowercasing the query and the titles lets a search for Docker find a post even if I typed docker.

I also reset the visible post count for each search. Without that reset, clicking Load more before a search could affect how many matches appeared afterward. Clearing the search and submitting brings back the full listing.'),
    (@seed_author_2, 'Understanding PDO', 'I used PDO to run a prepared statement with one parameter.', '2026-09-29', JSON_ARRAY('PHP', 'MySQL'), 'blog-covers/post-06.webp', 'I used PDO to fetch a post by ID. The query contains a named placeholder, and I pass the ID to execute separately. That gives me one query I can reuse for every post.

I tried both a real ID and an ID that returned no rows. The second case needed its own response, since a query can run successfully even when there is no matching post.'),
    (@seed_author_1, 'My first Tailwind layout', 'I used flexbox utilities to arrange the navigation and main content.', '2026-09-30', JSON_ARRAY('CSS', 'Tailwind'), 'blog-covers/post-07.webp', 'I used Tailwind to stack the navigation on narrow screens and lay it out horizontally when there was room. Adding a gap between the links gave them consistent spacing in both arrangements.

I checked a narrow viewport before polishing the desktop layout. That caught a title wrapping sooner than I expected and helped me choose spacing that left enough room for the links.'),
    (@seed_author_2, 'Saving data in Docker volumes', 'A named volume kept my database data after I recreated the container.', '2026-10-01', JSON_ARRAY('Docker', 'MySQL'), 'blog-covers/post-08.webp', 'I recreated the MySQL container to see what would happen to the posts I had already loaded. They survived because Compose mounts a named volume at the directory where MySQL writes its data.

I also learned that changing the seed SQL does not rerun it on an initialized volume. For an existing database, I need to apply the intended schema or seed changes separately and preserve the records already there.'),
    (@seed_author_1, 'Rendering posts with templates', 'Cloning an HTML template gave every blog post the same structure.', '2026-10-02', JSON_ARRAY('HTML', 'JS'), 'blog-covers/post-09.webp', 'I moved the card markup into an HTML template so I could edit its structure in one place. For each post, I clone the template, fill its fields, then append the completed card to the grid.

I set the text fields with textContent so a title containing angle brackets displays as text. The same card works for a long title, a missing cover image, or a post with several tags.'),
    (@seed_author_2, 'Handling a database outage', 'I logged the database exception and returned a 503 page.', '2026-10-03', JSON_ARRAY('PHP', 'HTTP'), 'blog-covers/post-10.webp', 'I stopped MySQL while testing the web app and checked what the browser showed. The useful details were in the server log, while the browser only needed to know that the service could not load the page.

For a temporary database outage, I used a 503 response and showed a page that invites the reader to try again. I restarted MySQL afterward and checked that the next request could load normally.'),
    (@seed_author_1, 'Adding tags to a blog', 'Tags help readers see which topics a post covers at a glance.', '2026-10-04', JSON_ARRAY('HTML', 'CSS'), 'blog-covers/post-11.webp', 'I added tags to the cards so readers could spot subjects such as Docker or JavaScript while scanning the list. Each post already had its tags in an array, so rendering them meant creating one text label per entry.

Some posts have several tags, and those labels need room to wrap on a narrow screen. I checked the longest set of labels alongside a post with just one to see whether both cards still read comfortably.'),
    (@seed_author_2, 'Reading environment variables', 'Environment variables let me configure the database connection for each environment.', '2026-10-05', JSON_ARRAY('PHP', 'Docker'), 'blog-covers/post-12.webp', 'I moved connection settings into environment variables so the same PHP code could connect to different databases. Compose passes the database host and credentials into the web container, and PHP reads them when it opens the connection.

When a connection failed, I checked the service name and the assigned database user first. I kept the password out of the browser response and used the server log to diagnose the failure.'),
    (@seed_author_1, 'Using JavaScript modules', 'I split the blog data and rendering logic into separate modules.', '2026-10-06', JSON_ARRAY('JS', 'Vite'), 'blog-covers/post-13.webp', 'I moved the post request into a JavaScript module and imported it on the listing page. With the fetch code in one place, the page could focus on search, pagination, and rendering cards.

I kept the response check in the request function so callers receive failures consistently. That made it easier to reuse the same request code when I added a page for an individual post.'),
    (@seed_author_2, 'Waiting for MySQL in Compose', 'A health check confirms the users table is ready before the web service starts.', '2026-10-07', JSON_ARRAY('Docker', 'MySQL'), 'blog-covers/post-14.webp', 'My web container used to start before MySQL had finished initializing. The first request could fail even though both containers had started successfully.

I added a database health check that runs a small query against the users table. Compose waits for that check before starting the web service, so it can distinguish a running MySQL process from a database that is ready for the app.'),
    (@seed_author_1, 'Making forms easier to use', 'I paired the form inputs with labels and checked the keyboard tab order.', '2026-10-08', JSON_ARRAY('HTML', 'Accessibility'), 'blog-covers/post-15.webp', 'I went through the form using only the keyboard and noticed how much the visible focus indicator mattered. I paired each input with a label so its purpose stayed clear even after I started typing.

I also moved through the controls in their normal tab order and submitted with Enter. That exposed a few places where the markup and the visual layout had drifted apart.'),
    (@seed_author_2, 'Verifying a password hash', 'PHP can verify a submitted password against the hash stored in the database.', '2026-10-09', JSON_ARRAY('PHP', 'Authentication'), 'blog-covers/post-16.webp', 'I stored the value returned by password_hash when creating an account. At login, I passed the submitted password and the stored hash to password_verify, which checks whether they match.

I tested a correct password and one with a single character changed. Only the correct password could start a session, and neither password had to appear in application logs.'),
    (@seed_author_1, 'Formatting dates for readers', 'I keep a consistent date format in the data and format it when rendering.', '2026-10-10', JSON_ARRAY('JS', 'Dates'), 'blog-covers/post-17.webp', 'I kept publication dates in a consistent year-month-day format so the database could sort them and the browser could format them for readers. The value stored for a post represents a calendar day.

That distinction mattered during testing. Treating a date-only value as midnight UTC can show the previous day in some time zones, so I checked that the displayed day still matched the day I stored.'),
    (@seed_author_2, 'Serving PHP with Apache', 'Apache serves the frontend and routes the login form request to PHP.', '2026-10-11', JSON_ARRAY('Apache', 'PHP'), 'blog-covers/post-18.webp', 'Apache serves the HTML that Vite builds and runs the PHP scripts that handle requests such as login. Keeping both behind the same server lets the browser use relative URLs when it calls PHP.

I checked that the login form reached the intended script and that the public site could only access the PHP routes I had configured. The database connection file stayed outside the public document root.'),
    (@seed_author_1, 'Building multiple HTML pages', 'Vite builds the home page and login page from separate HTML entry points.', '2026-10-12', JSON_ARRAY('Vite', 'HTML'), 'blog-covers/post-19.webp', 'I listed each HTML page as a Vite build entry so the production build generated separate pages for the blog listing and login. Each page can load its own JavaScript while sharing styles with the others.

After adding an entry, I checked the output directory and opened the built page directly. That caught path mistakes that were easy to miss when the development server was serving the source files.'),
    (@seed_author_2, 'Importing sample data', 'I prepared seed records to exercise the blog with a fuller database.', '2026-10-13', JSON_ARRAY('MySQL', 'SQL'), 'blog-covers/post-20.webp', 'I added sample posts with different dates, tags, and cover images to exercise the blog with more than a couple of cards. That let me test where the first page ends and whether Load more appends the right posts.

The seed also needed to work when run again. I matched posts on author and title so I could fill missing seed values without adding duplicates or replacing an article that someone had already edited.')
AS seed
ON DUPLICATE KEY UPDATE
    cover_image = COALESCE(blogs.cover_image, seed.cover_image),
    body = COALESCE(blogs.body, seed.body);

COMMIT;
