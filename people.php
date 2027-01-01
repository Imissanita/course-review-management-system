<?php
// Admin adds, searches and deletes students or teachers.
require 'functions.php';
allow('admin');

$type = $_GET['type'] ?? '';
if (!in_array($type, ['student', 'teacher'], true)) {
    go('dashboard.php');
}
$id = ROLES[$type][1];
$page = "people.php?type=$type";
$error = '';

if (form_sent()) {
    if (post('delete') !== '') {
        if (query("DELETE FROM $type WHERE $id = ?", [post('delete')])->rowCount()) {
            message("The $type was deleted.");
        }
        go($page);
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (post('name') === '' || mb_strlen(post('name')) > 100) {
        $error = 'Write a name of up to 100 letters.';
    } elseif (!filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 100) {
        $error = 'The email is not correct.';
    } elseif (strlen($password) < 8) {
        $error = 'The password needs at least 8 letters or numbers.';
    } elseif (query("SELECT 1 FROM $type WHERE email = ?", [post('email')])->fetch()) {
        $error = "A $type with this email already exists.";
    } else {
        query("INSERT INTO $type (name, email, password) VALUES (?, ?, ?)",
              [post('name'), post('email'), password_hash($password, PASSWORD_DEFAULT)]);
        message("The $type was added.");
        go($page);
    }
}

$search = is_string($_GET['search'] ?? '') ? trim($_GET['search'] ?? '') : '';
$people = query("SELECT p.$id AS id, p.name, p.email, COUNT(x.c_id) AS courses
                 FROM $type p LEFT JOIN course_$type x ON x.$id = p.$id
                 WHERE p.name LIKE ? OR p.email LIKE ?
                 GROUP BY p.$id, p.name, p.email ORDER BY p.name", ["%$search%", "%$search%"])->fetchAll();

$title = ucfirst($type) . 's';
require 'header.php';
?>
<h1><?= $title ?></h1>
<form class="filter">
    <input type="hidden" name="type" value="<?= $type ?>">
    <label>Search by name or email <input type="search" name="search" value="<?= e($search) ?>"></label>
    <button>Search</button>
</form>
<div class="scroll">
    <table>
        <tr><th>Name</th><th>Email</th><th>Courses</th><th></th></tr>
        <?php foreach ($people as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td><td><?= e($p['email']) ?></td><td><?= $p['courses'] ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Delete this <?= $type ?><?= $type === 'student' ? ' and their reviews' : '' ?>?')">
                        <?= form_token() ?>
                        <button class="link" name="delete" value="<?= $p['id'] ?>" aria-label="Delete <?= e($p['name']) ?>">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
    </table>
</div>
<?php if (!$people): ?><p>Nobody found.</p><?php endif ?>

<form class="box wide" method="post">
    <h2>Add <?= $type ?></h2>
    <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= form_token() ?>
    <label>Name <input name="name" maxlength="100" value="<?= e(post('name')) ?>" required></label>
    <label>Email <input type="email" name="email" maxlength="100" value="<?= e(post('email')) ?>" required></label>
    <label>First password <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <button>Add <?= $type ?></button>
</form>
<?php require 'footer.php' ?>
