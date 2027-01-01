<?php
// Each page sets $title before it includes this file.
$here = basename($_SERVER['SCRIPT_NAME']);
$links = [
    'admin'   => ['dashboard.php' => 'Dashboard', 'courses.php' => 'Courses', 'people.php?type=student' => 'Students',
                  'people.php?type=teacher' => 'Teachers', 'password.php' => 'Change password'],
    'teacher' => ['courses.php' => 'Your courses', 'password.php' => 'Change password'],
    'student' => ['courses.php' => 'Your courses', 'password.php' => 'Change password'],
][role()] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Course Review</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a class="college" href="index.php"><?= e(COLLEGE) ?></a>
    <?php if (role()): ?>
        <nav>
            <?php foreach ($links as $url => $text): ?>
                <?php $current = $here . (isset($_GET['type']) ? '?type=' . $_GET['type'] : '') === $url; ?>
                <a href="<?= e($url) ?>" <?= $current ? 'aria-current="page"' : '' ?>><?= e($text) ?></a>
            <?php endforeach ?>
        </nav>
        <form method="post" action="logout.php"><?= form_token() ?><button class="logout">Logout</button></form>
    <?php endif ?>
</header>
<main>
<?php if (isset($_SESSION['message'])): ?>
    <p class="message <?= e($_SESSION['message'][1]) ?>" role="status"><?= e($_SESSION['message'][0]) ?></p>
    <?php unset($_SESSION['message']) ?>
<?php endif ?>
