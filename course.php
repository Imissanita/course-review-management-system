<?php
// One course with its reviews. Students add or edit their own review here.
require 'functions.php';
allow('admin', 'teacher', 'student');

$c_id = (int) ($_GET['id'] ?? 0);
$course = query('SELECT * FROM courses WHERE c_id = ?', [$c_id])->fetch();
if (!$course || !can_open_course($c_id)) {
    message('This course was not found in your courses.', 'error');
    go('courses.php');
}

$error = '';
$mine = role() === 'student' ? query('SELECT * FROM review WHERE c_id = ? AND s_id = ?', [$c_id, user_id()])->fetch() : false;

if (role() === 'student' && form_sent()) {
    $rating = (int) post('rating');
    $text = post('review');
    if ($rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5.';
    } elseif ($text === '' || mb_strlen($text) > 1000) {
        $error = 'Write a review of up to 1000 letters.';
    } else {
        query('INSERT INTO review (c_id, s_id, rating, review, date) VALUES (?, ?, ?, ?, CURDATE())
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), date = CURDATE()',
              [$c_id, user_id(), $rating, $text]);
        message($mine ? 'Your review was updated.' : 'Your review was added.');
        go("course.php?id=$c_id");
    }
    $mine = ['rating' => $rating, 'review' => $text];
}

$reviews = query('SELECT r.*, s.name FROM review r JOIN student s ON s.s_id = r.s_id
                  WHERE r.c_id = ? ORDER BY r.date DESC, r.id DESC', [$c_id])->fetchAll();
$teachers = query('SELECT t.name FROM teacher t JOIN course_teacher ct ON ct.t_id = t.t_id
                   WHERE ct.c_id = ? ORDER BY t.name', [$c_id])->fetchAll(PDO::FETCH_COLUMN);
$total = count($reviews);
$average = $total ? array_sum(array_column($reviews, 'rating')) / $total : null;
$by_rating = array_count_values(array_column($reviews, 'rating'));

$title = $course['course_name'];
require 'header.php';
?>
<a href="courses.php">Back to courses</a>
<h1><?= e($course['course_name']) ?></h1>
<p><?= nl2br(e($course['course_description'])) ?></p>
<p>Teacher: <?= $teachers ? e(implode(', ', $teachers)) : 'not assigned yet' ?></p>

<section class="summary">
    <p class="average"><?= stars($average) ?></p>
    <p>Total reviews: <?= $total ?></p>
    <?php for ($i = 5; $i >= 1; $i--): ?>
        <?php $n = $by_rating[$i] ?? 0 ?>
        <div class="bar-row">★ <?= $i ?> <div class="bar"><div style="width: <?= $total ? round(100 * $n / $total) : 0 ?>%"></div></div> <?= $n ?></div>
    <?php endfor ?>
</section>

<?php if (role() === 'student'): ?>
    <form class="box wide" method="post">
        <h2><?= $mine && !$error ? 'Edit your review' : 'Add a review' ?></h2>
        <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif ?>
        <?= form_token() ?>
        <fieldset>
            <legend>Rating</legend>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <label class="star"><input type="radio" name="rating" value="<?= $i ?>" required <?= ($mine['rating'] ?? 0) == $i ? 'checked' : '' ?>> ★ <?= $i ?></label>
            <?php endfor ?>
        </fieldset>
        <label>Review <textarea name="review" rows="4" maxlength="1000" required><?= e($mine['review'] ?? '') ?></textarea></label>
        <button>Save review</button>
    </form>
<?php endif ?>

<h2>Student reviews</h2>
<?php if (!$reviews): ?><p>No reviews yet.</p><?php endif ?>
<?php foreach ($reviews as $r): ?>
    <?php $own = role() === 'student' && $r['s_id'] == user_id() ?>
    <article class="review">
        <span class="badge">★ <?= $r['rating'] ?></span>
        <!-- Only the admin sees names, so students can be honest -->
        <strong><?= role() === 'admin' ? e($r['name']) : ($own ? 'You' : 'A student') ?></strong>
        <small><?= e($r['date']) ?></small>
        <p><?= nl2br(e($r['review'])) ?></p>
    </article>
<?php endforeach ?>
<?php require 'footer.php' ?>
