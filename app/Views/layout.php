<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'App') ?></title>
</head>
<body>
    <nav><a href="/">Home</a> | <a href="/users">Users</a></nav>
    <main><?= $content ?></main>
</body>
</html>
