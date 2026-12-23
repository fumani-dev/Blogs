<?php
require_once __DIR__ . '/server/common.php';
$user = require_login();
$db = connectDB();

$stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
$stmt->execute([$user['username']]);
$authorId = $stmt->fetchColumn();
if ($authorId === false) {
    header('Location: /login.php');
    exit;
}

$message = '';
$error = '';
$editing = null;

function load_posts(PDO $db, $authorId): array {
    $stmt = $db->prepare('SELECT CAST(id AS CHAR) AS id, title, summary, body, tags, cover_image
        FROM blogs WHERE author_id = ? ORDER BY `date` DESC, published_at DESC, id DESC');
    $stmt->execute([$authorId]);
    $posts = $stmt->fetchAll();
    foreach ($posts as $i => $post) {
        $decoded = json_decode($post['tags'], true);
        $posts[$i]['tags_array'] = is_array($decoded) ? $decoded : [];
    }
    return $posts;
}

function save_cover(?array $file, string $coverUrl, ?string $currentCover, ?string &$uploadedPath): ?string {
    $uploadedPath = null;
    $fileError = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($file && $fileError !== UPLOAD_ERR_NO_FILE) {
        if ($fileError !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return 'Choose an image up to 2 MB.';
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $imageInfo = @getimagesize($file['tmp_name']);
        $ext = $types[$imageInfo['mime'] ?? ''] ?? null;
        if ($ext === null) {
            return 'Choose a JPEG, PNG, WebP, or GIF image.';
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = is_dir('/var/www/blog/uploads/blog-covers') ? '/var/www/blog/uploads/blog-covers' : (__DIR__ . '/uploads/blog-covers');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return 'Could not save the uploaded image.';
        }
        $uploadedPath = $dest;
        $_POST['_saved_cover'] = 'uploads/blog-covers/' . $filename;
        return null;
    }

    $coverUrl = trim($coverUrl);
    if ($coverUrl === '' || $coverUrl === $currentCover) {
        $_POST['_saved_cover'] = $coverUrl === '' ? null : $coverUrl;
        return null;
    }

    $isWeb = str_starts_with($coverUrl, 'https://') && filter_var($coverUrl, FILTER_VALIDATE_URL);
    $isBundled = $coverUrl === 'blog-covers/' . basename($coverUrl) && str_ends_with($coverUrl, '.webp');
    if (strlen($coverUrl) > 255 || (!$isWeb && !$isBundled)) {
        return 'Enter an HTTPS image URL or leave the cover blank.';
    }
    $_POST['_saved_cover'] = $coverUrl;
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_value('action');
    $id = post_value('id');

    if ($action === 'delete') {
        if (!ctype_digit($id) || $id === '0') {
            $error = 'Choose a valid post.';
        } else {
            $stmt = $db->prepare('DELETE FROM blogs WHERE id = ? AND author_id = ?');
            $stmt->execute([$id, $authorId]);
            $message = $stmt->rowCount() > 0 ? 'Post deleted.' : 'Post not found.';
        }
    } elseif ($action === 'create' || $action === 'update') {
        $title = post_value('title');
        $summary = post_value('summary');
        $body = post_value('body');
        $tagText = post_value('tags');
        $coverUrl = post_value('cover_image');

        if ($action === 'update' && (!ctype_digit($id) || $id === '0')) {
            $error = 'Choose a valid post.';
        } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 255 || $summary === '' || $body === '') {
            $error = 'Enter a title, summary, and full post.';
        } elseif (strlen($summary) > 65535 || strlen($body) > 65535 || strlen($tagText) > 65535) {
            $error = 'The summary, full post, or tags are too long.';
        } else {
            $tags = [];
            foreach (explode(',', $tagText) as $tag) {
                $tag = trim($tag);
                if ($tag !== '') $tags[] = $tag;
            }
            $tagsJson = json_encode($tags, JSON_THROW_ON_ERROR);

            $currentCover = null;
            if ($action === 'update') {
                $stmt = $db->prepare('SELECT cover_image FROM blogs WHERE id = ? AND author_id = ?');
                $stmt->execute([$id, $authorId]);
                $currentCover = $stmt->fetchColumn();
                if ($currentCover === false) {
                    $error = 'Post not found.';
                }
            }

            $uploadedPath = null;
            if ($error === '') {
                $coverError = save_cover($_FILES['cover_file'] ?? null, $coverUrl, $currentCover !== false ? $currentCover : null, $uploadedPath);
                if ($coverError !== null) {
                    $error = $coverError;
                }
            }

            if ($error === '') {
                $coverImage = $_POST['_saved_cover'] ?? null;
                try {
                    if ($action === 'create') {
                        $stmt = $db->prepare('INSERT INTO blogs (author_id, title, summary, body, tags, cover_image, `date`, published_at)
                            VALUES (?, ?, ?, ?, ?, ?, UTC_DATE(), UTC_TIMESTAMP())');
                        $stmt->execute([$authorId, $title, $summary, $body, $tagsJson, $coverImage]);
                        $message = 'Post saved.';
                    } else {
                        $stmt = $db->prepare('UPDATE blogs SET title = ?, summary = ?, body = ?, tags = ?, cover_image = ?
                            WHERE id = ? AND author_id = ?');
                        $stmt->execute([$title, $summary, $body, $tagsJson, $coverImage, $id, $authorId]);
                        $message = $stmt->rowCount() > 0 ? 'Post saved.' : 'No changes saved.';
                    }
                } catch (PDOException $e) {
                    if ($uploadedPath && file_exists($uploadedPath)) unlink($uploadedPath);
                    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                        $error = 'You already have a post with that title.';
                    } else {
                        throw $e;
                    }
                }
            }

            if ($error !== '' && $action === 'update') {
                $editing = ['id' => $id, 'title' => $title, 'summary' => $summary, 'body' => $body, 'tags_array' => $tags, 'cover_image' => $coverUrl];
            } elseif ($error !== '' && $action === 'create') {
                $editing = ['id' => '', 'title' => $title, 'summary' => $summary, 'body' => $body, 'tags_array' => $tags, 'cover_image' => $coverUrl];
            }
        }
    } else {
        $error = 'Choose a valid action.';
    }
}

$posts = load_posts($db, $authorId);

$editId = isset($_GET['edit']) && is_string($_GET['edit']) ? trim($_GET['edit']) : '';
if ($editing === null && $editId !== '' && ctype_digit($editId)) {
    foreach ($posts as $post) {
        if ((string) $post['id'] === $editId) {
            $editing = $post;
            break;
        }
    }
    if ($editing === null) {
        $error = $error ?: 'Post not found.';
    }
}

$formTitle = $editing['title'] ?? '';
$formSummary = $editing['summary'] ?? '';
$formBody = $editing['body'] ?? '';
$formTags = isset($editing['tags_array']) ? implode(', ', $editing['tags_array']) : '';
$formCover = $editing['cover_image'] ?? '';
$formId = $editing['id'] ?? '';
$isEditing = $formId !== '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?= asset_css() ?>" />
    <title>Manage posts | Blogs</title>
</head>
<body class="min-h-lvh bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
            <a href="/index.php" class="text-2xl font-extrabold tracking-tight text-slate-900">Blogs<span class="font-serif text-green-700">.</span></a>
            <div class="flex items-center gap-4 text-sm font-medium">
                <a href="/index.php#latest-posts" class="text-slate-700 hover:text-slate-950">View site</a>
                <form method="post" action="/logout.php" class="inline">
                    <button type="submit" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8">
        <div class="mb-8">
            <p class="text-sm font-medium text-green-700">Dashboard</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Manage posts</h1>
            <p class="mt-2 text-sm text-slate-600">Signed in as <span class="font-medium text-slate-800"><?= h($user['username']) ?></span>.</p>
        </div>

        <?php if ($message !== ''): ?>
            <p class="mb-6 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"><?= h($message) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert"><?= h($error) ?></p>
        <?php endif; ?>

        <div class="grid items-start gap-6 lg:grid-cols-[300px_1fr]">
            <aside class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 id="myPostsHeading" class="text-base font-semibold text-slate-900">Your posts</h2>
                        <p class="mt-0.5 text-sm text-slate-500"><?= count($posts) ?> total</p>
                    </div>
                    <a href="/manage.php" class="rounded-md bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">New post</a>
                </div>
                <?php if (count($posts) === 0): ?>
                    <p class="px-5 py-6 text-sm text-slate-600">You haven’t published any posts yet.</p>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100">
                        <?php foreach ($posts as $post): ?>
                            <?php $active = ((string)$post['id'] === (string)$formId); ?>
                            <li>
                                <a class="block px-5 py-3 text-sm font-medium <?= $active ? 'bg-green-50 text-green-800' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-950' ?>" href="/manage.php?edit=<?= urlencode((string)$post['id']) ?>">
                                    <?= h($post['title']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>

            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900"><?= $isEditing ? 'Edit post' : 'Create a new post' ?></h2>
                            <p class="mt-1 text-sm text-slate-600"><?= $isEditing ? 'Update the details below and save your changes.' : 'Fill in the details below to publish a post.' ?></p>
                        </div>
                        <?php if ($isEditing): ?>
                            <a href="/manage.php" class="text-sm font-medium text-slate-600 underline underline-offset-4 hover:text-slate-900">Cancel edit</a>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="post" action="/manage.php<?= $isEditing ? '?edit=' . urlencode((string)$formId) : '' ?>" enctype="multipart/form-data" class="px-5 py-5 sm:px-6 sm:py-6">
                    <input type="hidden" name="id" value="<?= h((string)$formId) ?>" />

                    <div class="space-y-5">
                        <div>
                            <label for="title" class="mb-1.5 block text-sm font-medium text-slate-800">Title</label>
                            <input id="title" name="title" required maxlength="255" value="<?= h($formTitle) ?>" placeholder="Post title" class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                        </div>

                        <div>
                            <label for="summary" class="mb-1.5 block text-sm font-medium text-slate-800">Summary</label>
                            <textarea id="summary" name="summary" required rows="3" placeholder="A short description of the post" class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100"><?= h($formSummary) ?></textarea>
                            <p class="mt-1.5 text-xs text-slate-500">Shown on the homepage post card.</p>
                        </div>

                        <div>
                            <label for="body" class="mb-1.5 block text-sm font-medium text-slate-800">Content</label>
                            <textarea id="body" name="body" required rows="14" placeholder="Write the full post here..." class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 leading-relaxed text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100"><?= h($formBody) ?></textarea>
                        </div>

                        <div>
                            <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-800">Tags</label>
                            <input id="tags" name="tags" value="<?= h($formTags) ?>" placeholder="php, web, tips" class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                            <p class="mt-1.5 text-xs text-slate-500">Separate tags with commas.</p>
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-sm font-medium text-slate-800">Cover image</p>
                            <p class="mt-1 text-xs text-slate-500">Optional. Upload an image or paste a URL. Leave blank to use the default cover.</p>

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="cover_file" class="mb-1.5 block text-sm font-medium text-slate-700">Upload image</label>
                                    <input id="cover_file" name="cover_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-50" />
                                </div>
                                <div>
                                    <label for="cover_image" class="mb-1.5 block text-sm font-medium text-slate-700">Image URL</label>
                                    <input id="cover_image" name="cover_image" maxlength="255" value="<?= h($formCover) ?>" placeholder="https://example.com/cover.jpg" class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                                </div>
                            </div>

                            <?php if ($formCover !== ''): ?>
                                <div class="mt-4">
                                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-slate-500">Current cover</p>
                                    <img class="aspect-video w-full max-w-sm rounded-md border border-slate-200 bg-white object-cover" src="<?= h(asset_url($formCover)) ?>" alt="Current cover" />
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5">
                        <button type="submit" name="action" value="<?= $isEditing ? 'update' : 'create' ?>" class="rounded-md bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800"><?= $isEditing ? 'Save changes' : 'Publish post' ?></button>
                        <?php if ($isEditing): ?>
                            <a href="/manage.php" class="rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                            <button type="submit" name="action" value="delete" class="ml-auto rounded-md px-3 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50" onclick="return confirm('Delete this post permanently?')">Delete post</button>
                        <?php else: ?>
                            <p class="text-sm text-slate-500">Your post will appear on the homepage after saving.</p>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
