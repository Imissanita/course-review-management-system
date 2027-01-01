<?php
// Reviews of one subject. No student name is ever shown.
//   student: reviews one teacher of the subject  (course.php?id=1&teacher=1)
//   teacher: sees only the reviews about them
//   admin:   sees the reviews of every teacher
require 'functions.php';
allow('admin', 'teacher', 'student');

$c_id = (int) ($_GET['id'] ?? 0);
$t_id = role() === 'teacher' ? user_id() : (int) ($_GET['teacher'] ?? 0);
$home = ROLES[role()][3];
$course = query('SELECT * FROM courses WHERE c_id = ?', [$c_id])->fetch();
$teacher = query('SELECT t.* FROM teacher t JOIN course_teacher ct ON ct.t_id = t.t_id
                  WHERE ct.c_id = ? AND t.t_id = ?', [$c_id, $t_id])->fetch();
if (!$course || !can_open_course($c_id) || (role() === 'student' && !$teacher)) {
    message('This subject was not found in your list.', 'error');
    go($home);
}

$error = '';
$mine = role() === 'student'
    ? query('SELECT rating, review FROM review WHERE c_id = ? AND t_id = ? AND s_id = ?', [$c_id, $t_id, user_id()])->fetch()
    : false;

if (role() === 'student' && form_sent()) {
    $rating = (int) post('rating');
    $text = post('review');
    if ($rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5.';
    } elseif ($text === '' || mb_strlen($text) > 1000) {
        $error = 'Write a review of up to 1000 letters.';
    } else {
        query('INSERT INTO review (c_id, t_id, s_id, rating, review, date) VALUES (?, ?, ?, ?, ?, CURDATE())
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), date = CURDATE()',
              [$c_id, $t_id, user_id(), $rating, $text]);
        message($mine ? 'Your review was updated.' : 'Your review was added.');
        go($home);
    }
    $mine = ['rating' => $rating, 'review' => $text];
}

$where = 'r.c_id = ?';
$values = [$c_id];
if (role() !== 'admin') {
    $where .= ' AND r.t_id = ?';
    $values[] = $t_id;
}
$reviews = query("SELECT r.rating, r.review, r.date, t.name AS teacher
                  FROM review r JOIN teacher t ON t.t_id = r.t_id
                  WHERE $where ORDER BY r.date DESC, r.id DESC", $values)->fetchAll();
$total = count($reviews);
$average = $total ? array_sum(array_column($reviews, 'rating')) / $total : null;
$by_rating = array_count_values(array_column($reviews, 'rating'));

$title = $course['course_name'];
require 'header.php';
?>
<a href="<?= role() === 'admin' ? 'courses.php' : $home ?>">Back</a>
<h1><?= e($course['course_name']) ?></h1>
<?php if (role() === 'student'): ?><p>Teacher: <strong><?= e($teacher['name']) ?></strong></p><?php endif ?>
<p><?= nl2br(e($course['course_description'])) ?></p>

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
        <p>Your name is not shown. Do not write anything in the text that tells who you are.</p>
        <button>Save review</button>
    </form>
<?php endif ?>

<section class="summary">
    <p class="average"><?= stars($average) ?></p>
    <p>Total reviews: <?= $total ?></p>
    <?php for ($i = 5; $i >= 1; $i--): ?>
        <?php $n = $by_rating[$i] ?? 0 ?>
        <div class="bar-row">★ <?= $i ?> <div class="bar"><div style="width: <?= $total ? round(100 * $n / $total) : 0 ?>%"></div></div> <?= $n ?></div>
    <?php endfor ?>
</section>

<h2>Student reviews</h2>
<?php if (!$reviews): ?><p>No reviews yet.</p><?php endif ?>
<?php foreach ($reviews as $r): ?>
    <article class="review">
        <span class="badge">★ <?= $r['rating'] ?></span>
        <?php if (role() === 'admin'): ?><strong>Teacher: <?= e($r['teacher']) ?></strong><?php endif ?>
        <small><?= month($r['date']) ?></small>
        <p><?= nl2br(e($r['review'])) ?></p>
    </article>
<?php endforeach ?>
<?php require 'footer.php' ?>
