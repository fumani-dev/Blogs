<?php
require_once __DIR__ . '/server/common.php';
start_session();

if (current_user()) {
    header('Location: /index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post_value('email');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $db = connectDB();
        $stmt = $db->prepare('SELECT email, username, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['isLogged'] = true;
            $_SESSION['username'] = $user['username'];
            header('Location: /index.php');
            exit;
        }
        $error = 'Wrong email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <link rel="stylesheet" href="<?= asset_css() ?>" />
        <title>Log in | Fumani's Blog</title>
    </head>
    <body class="min-h-svh bg-slate-50 text-slate-900">
        <div class="mx-auto flex min-h-svh max-w-md flex-col px-5 py-8 sm:px-0">
            <header class="mb-10 flex items-center justify-between">
                <a href="/index.php" class="text-2xl font-extrabold tracking-tight text-slate-900">Blogs<span class="font-serif text-green-700">.</span></a>
                <a href="/index.php" class="text-sm font-medium text-slate-600 underline underline-offset-4 hover:text-slate-900">Back to blogs</a>
            </header>

            <main class="flex flex-1 items-start">
                <section aria-labelledby="account-heading" class="w-full rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <p class="mb-6 text-sm text-slate-500">
                        <a href="/login.php" aria-current="page" class="font-semibold text-green-700 underline underline-offset-4">Log in</a>
                        <span class="mx-2 text-slate-300">/</span>
                        <a href="/signup.php" class="font-medium hover:text-slate-900 hover:underline underline-offset-4">Sign up</a>
                    </p>

                    <h1 id="account-heading" class="text-3xl font-bold tracking-tight text-slate-900">Log in</h1>
                    <p class="mt-2 text-sm text-slate-600">Sign in to manage your posts.</p>

                    <form method="post" action="/login.php" class="mt-6 space-y-4">
                        <div>
                            <label for="email" class="mb-1 block text-sm font-medium text-slate-800">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email" required value="<?= h($email) ?>" placeholder="you@example.com" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                        </div>
                        <div>
                            <label for="password" class="mb-1 block text-sm font-medium text-slate-800">Password</label>
                            <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Your password" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-100" />
                        </div>
                        <?php if ($error !== ''): ?>
                            <p role="alert" class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?= h($error) ?></p>
                        <?php endif; ?>
                        <button type="submit" class="w-full rounded-md bg-green-700 px-4 py-2.5 font-semibold text-white hover:bg-green-800">Log in</button>
                    </form>
                </section>
            </main>
        </div>
    </body>
</html>
