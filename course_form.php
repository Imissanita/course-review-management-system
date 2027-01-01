<?php
// Admin adds or edits a course, and chooses its teachers and students.
require 'functions.php';
allow('admin');

$c_id = (int) ($_GET['id'] ?? 0);
$course = $c_id ? query('SELECT * FROM courses WHERE c_id = ?', [$c_id])->fetch() : false;
if ($c_id && !$course) {
    message('This course does not exist.', 'error');
    go('courses.php');
}
$course = $course ?: ['course_name' => '', 'course_description' => '', 'course_image' => null];
$chosen = [
    'teacher' => query('SELECT t_id FROM course_teacher WHERE c_id = ?', [$c_id])->fetchAll(PDO::FETCH_COLUMN),
    'student' => query('SELECT s_id FROM course_student WHERE c_id = ?', [$c_id])->fetchAll(PDO::FETCH_COLUMN),
];
$error = '';

// Check the picture and save it under a new name. Returns [file name, error].
function save_image($file)
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
    if (!$info || !isset($types[$info[2]]) || $file['size'] > 2 * 1024 * 1024) {
        return [null, 'The picture must be a JPG, PNG or WEBP file under 2 MB.'];
    }
    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $name)) {
        return [null, 'The picture could not be saved.'];
    }
    return [$name, ''];
}

if (form_sent()) {
    $course['course_name'] = post('name');
    $course['course_description'] = post('description');
    foreach (['teacher', 'student'] as $type) {
        $chosen[$type] = array_map('intval', is_array($_POST[$type] ?? null) ? $_POST[$type] : []);
    }
    if ($course['course_name'] === '' || mb_strlen($course['course_name']) > 100) {
        $error = 'Write a course name of up to 100 letters.';
    } elseif ($course['course_description'] === '') {
        $error = 'The description is empty.';
    } elseif (query('SELECT 1 FROM courses WHERE course_name = ? AND c_id <> ?', [$course['course_name'], $c_id])->fetch()) {
        $error = 'A course with this name already exists.';
    } else {
        [$image, $error] = save_image($_FILES['image'] ?? null);
    }
    if (!$error) {
        if ($image && $course['course_image']) {
            @unlink(__DIR__ . '/uploads/' . basename($course['course_image']));
        }
        $image = $image ?: $course['course_image'];
        if ($c_id) {
            query('UPDATE courses SET course_name = ?, course_description = ?, course_image = ? WHERE c_id = ?',
                  [$course['course_name'], $course['course_description'], $image, $c_id]);
        } else {
            query('INSERT INTO courses (course_name, course_description, course_image, post_date) VALUES (?, ?, ?, CURDATE())',
                  [$course['course_name'], $course['course_description'], $image]);
            $c_id = (int) query('SELECT LAST_INSERT_ID()')->fetchColumn();
        }
        foreach (['teacher' => 't_id', 'student' => 's_id'] as $type => $column) {
            query("DELETE FROM course_$type WHERE c_id = ?", [$c_id]);   // reviews are kept
            foreach (array_unique($chosen[$type]) as $id) {
                // SELECT makes sure the person still exists
                query("INSERT INTO course_$type (c_id, $column) SELECT ?, $column FROM $type WHERE $column = ?", [$c_id, $id]);
            }
        }
        message('The course was saved.');
        go('courses.php');
    }
}

$title = $c_id ? 'Edit course' : 'Add course';
require 'header.php';
?>
<form class="box wide" method="post" enctype="multipart/form-data">
    <h1><?= e($title) ?></h1>
    <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= form_token() ?>
    <label>Course name <input name="name" maxlength="100" value="<?= e($course['course_name']) ?>" required></label>
    <label>Description <textarea name="description" rows="4" required><?= e($course['course_description']) ?></textarea></label>
    <label>Picture (not required) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
    <?php foreach (['teacher' => 't_id', 'student' => 's_id'] as $type => $column): ?>
        <fieldset>
            <legend><?= ucfirst($type) ?>s in this course</legend>
            <?php foreach (query("SELECT $column AS id, name, email FROM $type ORDER BY name")->fetchAll() as $p): ?>
                <label class="check">
                    <input type="checkbox" name="<?= $type ?>[]" value="<?= $p['id'] ?>" <?= in_array($p['id'], $chosen[$type]) ? 'checked' : '' ?>>
                    <?= e($p['name']) ?> <small><?= e($p['email']) ?></small>
                </label>
            <?php endforeach ?>
        </fieldset>
    <?php endforeach ?>
    <button>Save course</button>
    <a href="courses.php">Cancel</a>
</form>
<?php require 'footer.php' ?>
