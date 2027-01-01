<?php
require 'functions.php';
allow('admin', 'teacher', 'student');
[$table, $id, , $first_page] = ROLES[role()];
$error = '';

if (form_sent()) {
    $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
    $saved = query("SELECT password FROM $table WHERE $id = ?", [user_id()])->fetchColumn();
    if (!$saved || !password_verify($_POST['old'] ?? '', $saved)) {
        $error = 'The old password is not correct.';
    } elseif (strlen($new) < 8) {
        $error = 'The new password needs at least 8 letters or numbers.';
    } else {
        query("UPDATE $table SET password = ? WHERE $id = ?", [password_hash($new, PASSWORD_DEFAULT), user_id()]);
        message('Your password was changed.');
        go($first_page);
    }
}
$title = 'Change password';
require 'header.php';
?>
<form class="box" method="post">
    <h1><?= $title ?></h1>
    <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= form_token() ?>
    <label>Old password <input type="password" name="old" autocomplete="current-password" required></label>
    <label>New password <input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
    <button>Save password</button>
</form>
<?php require 'footer.php' ?>
