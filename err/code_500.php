<?php
require_once __DIR__ . '/../server/common.php';
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <link rel="stylesheet" href="<?= asset_css() ?>" />
        <title><?= h('500 · Something went wrong') ?></title>
    </head>
    <body class="grid min-h-svh place-items-center bg-slate-50 px-6 py-12 text-slate-900">
        <main class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-semibold text-green-700">Error 500</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Something went wrong</h1>
            <p class="mt-3 text-slate-600">The server couldn’t complete your request. Please try again in a moment.</p>
            <a href="/index.php" class="mt-6 inline-block font-semibold text-green-700 underline underline-offset-4 hover:text-green-800">Return to homepage</a>
        </main>
    </body>
</html>
