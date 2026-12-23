<?php
require_once __DIR__ . '/server/common.php';

$id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$blog = null;
$notFound = false;

if ($id === '' || !ctype_digit($id)) {
    $notFound = true;
} else {
    $db = connectDB();
    $stmt = $db->prepare('SELECT blogs.*, users.username AS blogs_author
        FROM blogs
        JOIN users ON users.id = blogs.author_id
        WHERE blogs.id = ?
        LIMIT 1');
    $stmt->execute([$id]);
    $blog = $stmt->fetch();
    if (!$blog) $notFound = true;
}

function format_date(array $blog): string {
    if (!empty($blog['published_at'])) {
        $ts = strtotime($blog['published_at'] . ' UTC');
        if ($ts !== false) return date('M j, Y, g:i A', $ts);
    }
    return (string) ($blog['date'] ?? '');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?= asset_css() ?>" />
    <title><?= $notFound ? "Blog not found" : h($blog['title']) ?></title>
</head>
<body class="min-h-lvh bg-slate-50 text-slate-900">
<main class="mx-auto max-w-3xl px-5 py-12 sm:px-10">
    <a href="/index.php" class="font-medium text-green-700 underline underline-offset-4 hover:text-green-800">Back to all posts</a>
    <?php if ($notFound): ?>
        <p class="mt-6 text-slate-600" role="status">The requested blog was not found.</p>
    <?php else: ?>
        <?php
            $tags = json_decode($blog['tags'], true);
            if (!is_array($tags)) $tags = [];
            $cover = $blog['cover_image'] ?: '';
            $author = (string) $blog['blogs_author'];
            $authorLabel = $author !== '' ? strtoupper($author[0]) . substr($author, 1) : '';
        ?>
        <article class="mt-8">
            <h1 class="text-4xl font-semibold"><?= h($blog['title']) ?></h1>
            <div class="flex justify-between text-sm">
                <time class="mt-2 block text-sm"><?= h(format_date($blog)) ?></time>
                <p>Author - <?= h($authorLabel) ?></p>
            </div>
            <?php if ($cover !== ''): ?>
                <img class="mt-6 aspect-video w-full object-cover" src="<?= h(asset_url($cover)) ?>" alt="" decoding="async" />
            <?php endif; ?>
            <p class="my-8 whitespace-pre-wrap leading-relaxed"><?= h($blog['body']) ?></p>
            <div class="flex gap-x-3.5 text-black">
                <?php foreach ($tags as $tag): ?>
                    <div class="text-sm rounded-full bg-slate-200 py-1 px-2"><?= h((string) $tag) ?></div>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endif; ?>
</main>
</body>
</html>
