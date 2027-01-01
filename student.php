<?php
// Student dashboard: every subject with each teacher who teaches it
require 'functions.php';
allow('student');

$search = is_string($_GET['search'] ?? '') ? trim($_GET['search'] ?? '') : '';
$all = query('SELECT c.c_id, c.course_name, c.course_image, t.t_id, t.name AS teacher, r.rating
              FROM course_student cs
              JOIN courses c ON c.c_id = cs.c_id
              JOIN course_teacher ct ON ct.c_id = c.c_id
              JOIN teacher t ON t.t_id = ct.t_id
              LEFT JOIN review r ON r.c_id = c.c_id AND r.t_id = t.t_id AND r.s_id = cs.s_id
              WHERE cs.s_id = ? ORDER BY r.rating IS NOT NULL, c.course_name, t.name', [user_id()])->fetchAll();
$done = count(array_filter($all, fn($x) => $x['rating'] !== null));
$shown = array_filter($all, fn($x) => $search === '' || mb_stripos($x['course_name'] . ' ' . $x['teacher'], $search) !== false);

$title = 'Student dashboard';
require 'header.php';
?>
<h1>Welcome <?= e($_SESSION['name']) ?></h1>
<div class="cards">
    <div class="card blue">Subjects <strong><?= count(array_unique(array_column($all, 'c_id'))) ?></strong></div>
    <div class="card green">Reviews given <strong><?= $done ?></strong></div>
    <div class="card amber">Waiting for your review <strong><?= count($all) - $done ?></strong></div>
</div>
<p>Your reviews are anonymous. Teachers and the admin see the rating and the text, but not your name.</p>

<h2>Your subjects and teachers</h2>
<form class="filter">
    <label>Search by subject or teacher <input type="search" name="search" value="<?= e($search) ?>"></label>
    <button>Search</button>
</form>
<?php if (!$shown): ?>
    <p><?= $search !== '' ? 'Nothing matches your search.' : 'You have no subjects yet. Ask the admin to add you.' ?></p>
<?php endif ?>
<div class="courses">
    <?php foreach ($shown as $x): ?>
        <article class="course">
            <?php if ($x['course_image']): ?>
                <img src="uploads/<?= e($x['course_image']) ?>" alt="">
            <?php else: ?>
                <div class="no-image" aria-hidden="true"><?= e($x['course_name']) ?></div>
            <?php endif ?>
            <h2><?= e($x['course_name']) ?></h2>
            <p>Teacher: <?= e($x['teacher']) ?></p>
            <p><?= $x['rating'] === null ? 'Not reviewed yet' : 'You gave <span class="badge">★ ' . $x['rating'] . '</span>' ?></p>
            <a class="button" href="course.php?id=<?= $x['c_id'] ?>&amp;teacher=<?= $x['t_id'] ?>"><?= $x['rating'] === null ? 'Add review' : 'Edit review' ?></a>
        </article>
    <?php endforeach ?>
</div>
<?php require 'footer.php' ?>
