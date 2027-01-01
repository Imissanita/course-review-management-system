<?php
require 'functions.php';
allow('admin');

$counts = query('SELECT (SELECT COUNT(*) FROM courses) AS courses, (SELECT COUNT(*) FROM student) AS students,
                        (SELECT COUNT(*) FROM teacher) AS teachers, (SELECT COUNT(*) FROM review) AS reviews')->fetch();
$latest = query('SELECT r.c_id, r.rating, r.review, r.date, c.course_name, t.name AS teacher FROM review r
                 JOIN courses c ON c.c_id = r.c_id
                 JOIN teacher t ON t.t_id = r.t_id
                 ORDER BY r.date DESC, r.id DESC LIMIT 5')->fetchAll();

$title = 'Dashboard';
require 'header.php';
?>
<h1>Welcome <?= e(strtoupper($_SESSION['name'])) ?></h1>
<div class="cards">
    <a class="card blue" href="courses.php">No. of courses <strong><?= $counts['courses'] ?></strong></a>
    <a class="card green" href="people.php?type=student">No. of students <strong><?= $counts['students'] ?></strong></a>
    <a class="card amber" href="people.php?type=teacher">No. of teachers <strong><?= $counts['teachers'] ?></strong></a>
    <div class="card red">No. of reviews <strong><?= $counts['reviews'] ?></strong></div>
</div>

<h2>Latest reviews</h2>
<?php if (!$latest): ?><p>No reviews yet.</p><?php endif ?>
<?php foreach ($latest as $r): ?>
    <article class="review">
        <span class="badge">★ <?= $r['rating'] ?></span>
        <strong><a href="course.php?id=<?= $r['c_id'] ?>"><?= e($r['course_name']) ?></a></strong>
        <small>Teacher: <?= e($r['teacher']) ?>, <?= month($r['date']) ?></small>
        <p><?= nl2br(e($r['review'])) ?></p>
    </article>
<?php endforeach ?>
<?php require 'footer.php' ?>
