<?php
require 'functions.php';
$role = $_GET['role'] ?? '';
if (!is_string($role) || !isset(ROLES[$role])) {
    go('index.php');
}
if (role()) {
    go(ROLES[role()][3]);
}
[$table, $id, $login, $first_page] = ROLES[$role];
$error = '';

if (form_sent()) {
    $user = query("SELECT * FROM $table WHERE $login = ?", [post('login')])->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = $role;
        $_SESSION['user_id'] = $user[$id];
        $_SESSION['name'] = $user['name'] ?? $user['username'];
        message('You are logged in.');
        go($first_page);
    }
    $error = 'Login failed. Check your ' . $login . ' and password.';
}

$title = ucfirst($role) . ' login';
require 'header.php';
?>
<form class="box" method="post">
    <h1><?= e($title) ?></h1>
    <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= form_token() ?>
    <label><?= e(ucfirst($login)) ?>
        <input type="<?= $login === 'email' ? 'email' : 'text' ?>" name="login" value="<?= e(post('login')) ?>" autocomplete="username" required autofocus>
    </label>
    <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
    <button>Login now</button>
    <a href="index.php">Back</a>
</form>
<?php require 'footer.php' ?>
