<?php
// Teacher dashboard: ratings and reviews of this teacher only, without student names
require 'functions.php';
allow('teacher');

$subjects = query('SELECT c.c_id, c.course_name, COUNT(r.id) AS total, AVG(r.rating) AS rating
                   FROM course_teacher ct
                   JOIN courses c ON c.c_id = ct.c_id
                   LEFT JOIN review r ON r.c_id = ct.c_id AND r.t_id = ct.t_id
                   WHERE ct.t_id = ? GROUP BY c.c_id, c.course_name ORDER BY c.course_name', [user_id()])->fetchAll();
$latest = query('SELECT r.rating, r.review, r.date, c.course_name
                 FROM review r
                 JOIN courses c ON c.c_id = r.c_id
                 JOIN course_teacher ct ON ct.c_id = r.c_id AND ct.t_id = r.t_id
                 WHERE r.t_id = ? ORDER BY r.date DESC, r.id DESC LIMIT 5', [user_id()])->fetchAll();
$total = array_sum(array_column($subjects, 'total'));
$points = array_sum(array_map(fn($s) => $s['total'] * $s['rating'], $subjects));

$title = 'Teacher dashboard';
require 'header.php';
?>
<h1>Welcome <?= e($_SESSION['name']) ?></h1>
<div class="cards">
    <div class="card blue">Your subjects <strong><?= count($subjects) ?></strong></div>
    <div class="card green">Total reviews <strong><?= $total ?></strong></div>
    <div class="card amber">Average rating <strong><?= stars($total ? $points / $total : null) ?></strong></div>
</div>

<h2>Your subjects</h2>
<?php if (!$subjects): ?><p>You have no subjects yet. Ask the admin to assign you.</p><?php else: ?>
    <div class="scroll">
        <table>
            <tr><th>Subject</th><th>Rating</th><th>Reviews</th><th></th></tr>
            <?php foreach ($subjects as $s): ?>
                <tr>
                    <td><?= e($s['course_name']) ?></td>
                    <td><span class="badge"><?= stars($s['rating']) ?></span></td>
                    <td><?= $s['total'] ?></td>
                    <td><a href="course.php?id=<?= $s['c_id'] ?>">See reviews<span class="hidden"> for <?= e($s['course_name']) ?></span></a></td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
<?php endif ?>

<h2>Latest reviews</h2>
<?php if (!$latest): ?><p>No reviews yet.</p><?php endif ?>
<?php foreach ($latest as $r): ?>
    <article class="review">
        <span class="badge">★ <?= $r['rating'] ?></span>
        <strong><?= e($r['course_name']) ?></strong>
        <small><?= month($r['date']) ?></small>
        <p><?= nl2br(e($r['review'])) ?></p>
    </article>
<?php endforeach ?>
<?php require 'footer.php' ?>
