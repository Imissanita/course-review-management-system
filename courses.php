<?php
// Admin sees every course. Students and teachers see only their own.
require 'functions.php';
allow('admin', 'teacher', 'student');

if (role() === 'admin' && form_sent()) {
    $image = query('SELECT course_image FROM courses WHERE c_id = ?', [post('delete')])->fetchColumn();
    if (query('DELETE FROM courses WHERE c_id = ?', [post('delete')])->rowCount()) {
        if ($image) {
            @unlink(__DIR__ . '/uploads/' . basename($image));
        }
        message('The course was deleted.');
    }
    go('courses.php');
}

$search = is_string($_GET['search'] ?? '') ? trim($_GET['search'] ?? '') : '';
$sorts = ['newest' => 'c.post_date DESC, c.c_id DESC', 'rating' => 'rating DESC, c.course_name',
          'reviews' => 'total DESC, c.course_name', 'name' => 'c.course_name'];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'newest';

$where = '(c.course_name LIKE ? OR c.course_description LIKE ?)';
$values = ["%$search%", "%$search%"];
if (role() === 'student') {
    $where .= ' AND c.c_id IN (SELECT c_id FROM course_student WHERE s_id = ?)';
    $values[] = user_id();
} elseif (role() === 'teacher') {
    $where .= ' AND c.c_id IN (SELECT c_id FROM course_teacher WHERE t_id = ?)';
    $values[] = user_id();
}
$courses = query("SELECT c.*, COUNT(r.id) AS total, AVG(r.rating) AS rating
                  FROM courses c LEFT JOIN review r ON r.c_id = c.c_id
                  WHERE $where GROUP BY c.c_id ORDER BY {$sorts[$sort]}", $values)->fetchAll();

$title = role() === 'admin' ? 'Courses' : 'Your courses';
require 'header.php';
?>
<div class="heading">
    <h1><?= e($title) ?></h1>
    <?php if (role() === 'admin'): ?><a class="button" href="course_form.php">Add course</a><?php endif ?>
</div>
<form class="filter">
    <label>Search <input type="search" name="search" value="<?= e($search) ?>"></label>
    <label>Sort by
        <select name="sort">
            <?php foreach (['newest' => 'Newest', 'rating' => 'Best rating', 'reviews' => 'Most reviews', 'name' => 'Name'] as $key => $text): ?>
                <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $text ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button>Show</button>
</form>

<?php if (!$courses): ?>
    <p><?= $search !== '' ? 'No course matches your search.' : (role() === 'admin' ? 'No courses yet. Add the first one.' : 'You have no courses yet. Ask the admin to add you.') ?></p>
<?php endif ?>
<div class="courses">
    <?php foreach ($courses as $c): ?>
        <article class="course">
            <?php if ($c['course_image']): ?>
                <img src="uploads/<?= e($c['course_image']) ?>" alt="">
            <?php else: ?>
                <div class="no-image" aria-hidden="true"><?= e($c['course_name']) ?></div>
            <?php endif ?>
            <h2><a href="course.php?id=<?= $c['c_id'] ?>"><?= e($c['course_name']) ?></a></h2>
            <p><span class="badge"><?= stars($c['rating']) ?></span> <?= $c['total'] ?> <?= $c['total'] == 1 ? 'review' : 'reviews' ?></p>
            <p><?= e(mb_strimwidth($c['course_description'], 0, 90, '...')) ?></p>
            <?php if (role() === 'admin'): ?>
                <div class="actions">
                    <a href="course_form.php?id=<?= $c['c_id'] ?>">Edit and assign</a>
                    <form method="post" onsubmit="return confirm('Delete this course and all its reviews?')">
                        <?= form_token() ?>
                        <button class="link" name="delete" value="<?= $c['c_id'] ?>">Delete</button>
                    </form>
                </div>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</div>
<?php require 'footer.php' ?>
