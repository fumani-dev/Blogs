<?php
require_once __DIR__ . '/server/common.php';
start_session();
$user = current_user();

$db = connectDB();
$stmt = $db->prepare('SELECT blogs.id, blogs.title, blogs.summary, blogs.cover_image, blogs.tags, blogs.published_at, blogs.`date`, users.username AS blogs_author
    FROM blogs
    JOIN users ON users.id = blogs.author_id
    ORDER BY blogs.`date` DESC, blogs.published_at DESC, blogs.id DESC');
$stmt->execute();
$blogs = $stmt->fetchAll();

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$author = isset($_GET['author']) && is_string($_GET['author']) ? trim($_GET['author']) : '';

$filtered = array_values(array_filter($blogs, function ($blog) use ($search, $author) {
    $matchesAuthor = $author === '' || $blog['blogs_author'] === $author;
    $matchesSearch = $search === '' || stripos($blog['title'], $search) !== false;
    return $matchesAuthor && $matchesSearch;
}));

// Show 6 posts at a time and add another batch with "Load more".
$pageSize = 6;
$show = isset($_GET['show']) && is_string($_GET['show']) && ctype_digit($_GET['show']) ? (int) $_GET['show'] : $pageSize;
$visible = max($pageSize, min($show, count($filtered)));
$shown = array_slice($filtered, 0, $visible);

function format_date(array $blog): string {
    if (!empty($blog['published_at'])) {
        $ts = strtotime($blog['published_at'] . ' UTC');
        if ($ts !== false) return date('M j, Y, g:i A', $ts);
    }
    return (string) $blog['date'];
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <link rel="stylesheet" href="<?= asset_css() ?>" />
        <title>Fumani's Blog</title>
    </head>
    <body class="min-h-lvh bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-5 sm:px-10">
                <a href="/index.php" class="text-2xl font-extrabold tracking-tight text-slate-900">Blogs<span class="font-serif text-green-700">.</span></a>
                <nav aria-label="Main navigation" class="flex flex-wrap items-center gap-4 text-sm font-medium text-slate-700">
                    <a href="/index.php#latest-posts" class="underline underline-offset-4 hover:text-slate-950">Latest posts</a>
                    <?php if ($user): ?>
                        <a href="/index.php?author=<?= urlencode($user['username']) ?>#latest-posts" class="underline underline-offset-4 hover:text-slate-950">My blogs</a>
                        <a href="/manage.php" class="underline underline-offset-4 hover:text-slate-950">Manage posts</a>
                        <span class="text-slate-600">Hi, <?= h(ucfirst($user['username'])) ?></span>
                        <form method="post" action="/logout.php" class="inline">
                            <button type="submit" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">Log out</button>
                        </form>
                    <?php else: ?>
                        <a href="/login.php" class="rounded-md bg-slate-900 px-4 py-2 text-white hover:bg-slate-800">Log in</a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>

        <main id="latest-posts" class="mx-auto max-w-6xl px-5 py-10 sm:px-10">
            <section class="mb-10 max-w-2xl">
                <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-green-700">Fumani's Blog</p>
                <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Your daily tech stack.</h1>
                <p class="mt-4 text-lg text-slate-600">Short reads on code, developer tools, and building for the web.</p>
            </section>

            <section class="mb-10">
                <form method="get" action="/index.php" class="max-w-xl">
                    <label for="q" class="mb-2 block text-sm font-medium text-slate-800">Search blogs</label>
                    <div class="flex gap-2">
                        <input id="q" name="q" type="search" value="<?= h($search) ?>" placeholder="Search by blog title" class="min-w-0 flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                        <?php if ($author !== ''): ?>
                            <input type="hidden" name="author" value="<?= h($author) ?>" />
                        <?php endif; ?>
                        <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Search</button>
                        <?php if ($search !== '' || $author !== ''): ?>
                            <a href="/index.php#latest-posts" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Clear</a>
                        <?php endif; ?>
                    </div>
                    <?php if ($author !== ''): ?>
                        <p class="mt-2 text-sm text-slate-600">Showing posts by <strong><?= h($author) ?></strong>.</p>
                    <?php endif; ?>
                </form>
            </section>

            <section class="pb-10">
                <?php if (count($shown) === 0): ?>
                    <p class="rounded-lg border border-slate-200 bg-white p-6 text-slate-600">No blogs found.</p>
                <?php else: ?>
                    <div id="blogsArea" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($shown as $blog): ?>
                            <?php
                                $tags = json_decode($blog['tags'], true);
                                if (!is_array($tags)) $tags = [];
                                $cover = $blog['cover_image'] ?: 'blog-covers/default.webp';
                            ?>
                            <article class="flex h-full flex-col rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                                <img class="mb-4 aspect-video w-full rounded-md object-cover" src="<?= h(asset_url($cover)) ?>" alt="" loading="lazy" decoding="async" />
                                <h2 class="text-xl font-semibold"><?= h($blog['title']) ?></h2>
                                <time class="mt-1 block text-sm text-slate-500"><?= h(format_date($blog)) ?></time>
                                <p class="mt-4 flex-1 text-slate-600"><?= h($blog['summary']) ?></p>
                                <div class="mt-5 flex items-end justify-between gap-4">
                                    <div class="flex flex-wrap gap-2 text-sm">
                                        <?php foreach ($tags as $tag): ?>
                                            <span class="rounded bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700"><?= h((string) $tag) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <a class="shrink-0 font-semibold text-green-700 underline underline-offset-4 hover:text-green-800" href="/blog.php?id=<?= urlencode((string) $blog['id']) ?>">Read</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($visible < count($filtered)): ?>
                        <div id="loadMoreContainer" class="mt-8 flex justify-center">
                            <form method="get" action="/index.php#latest-posts">
                                <?php if ($search !== ''): ?>
                                    <input type="hidden" name="q" value="<?= h($search) ?>" />
                                <?php endif; ?>
                                <?php if ($author !== ''): ?>
                                    <input type="hidden" name="author" value="<?= h($author) ?>" />
                                <?php endif; ?>
                                <input type="hidden" name="show" value="<?= $visible + $pageSize ?>" />
                                <button type="submit" class="rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-100">Load more</button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </main>
        <script>
            // Load more appends the next batch without reloading; the GET form works without JS.
            const loadMoreContainer = document.getElementById('loadMoreContainer');
            if (loadMoreContainer) {
                loadMoreContainer.addEventListener('submit', async event => {
                    event.preventDefault();
                    const form = event.target;
                    const button = form.querySelector('button');
                    const nextShow = form.elements.show.value;
                    button.disabled = true;

                    try {
                        const response = await fetch(form.getAttribute('action').split('#')[0] + '?' + new URLSearchParams(new FormData(form)));
                        if (!response.ok) throw new Error('Could not load more posts');
                        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const articles = doc.querySelectorAll('#blogsArea > article');
                        document.getElementById('blogsArea').append(...articles);

                        const nextForm = doc.querySelector('#loadMoreContainer form');
                        if (nextForm) {
                            form.elements.show.value = nextForm.elements.show.value;
                            history.replaceState(null, '', '?' + new URLSearchParams(new FormData(form)) + '#latest-posts');
                        } else {
                            loadMoreContainer.remove();
                            history.replaceState(null, '', '?' + new URLSearchParams(new FormData(form)) + '#latest-posts');
                        }
                    } catch {
                        form.submit();
                    } finally {
                        button.disabled = false;
                    }
                });
            }
        </script>
    </body>
</html>
