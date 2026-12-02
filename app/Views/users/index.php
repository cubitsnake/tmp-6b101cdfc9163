<h1><?= e($title) ?></h1>
<ul>
<?php foreach ($users as $user): ?>
    <li><a href="/users/<?= e((string) $user['id']) ?>"><?= e($user['name']) ?></a> (<?= e($user['email']) ?>)</li>
<?php endforeach; ?>
</ul>
