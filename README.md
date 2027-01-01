# Course Review Management System

A web application where students give anonymous reviews of their subjects and teachers, and teachers read the feedback about them.

This was first made in 2023 as a summer project for the Bachelor of Information Management (Tribhuvan University), for the
College of Business Management. The original code was lost, so this version was rebuilt in 2027 from the project report.

Made with PHP, MySQL, HTML and CSS.

## Live demo

**https://course-review-management-system-sit.vercel.app**

This is only a demo with sample data, hosted on Vercel. Vercel does not run PHP and MySQL by default, so the demo is a
JavaScript version of the same pages (in the `site` folder). It has no login: choose a student, a teacher or the admin from
the "Open as" list. Anything you add stays only in your own browser.

The full project, with login and a database, is the PHP and MySQL code in this repository. See
[Run it with XAMPP](#run-it-with-xampp).

## Screenshots

![Student dashboard](screenshots/student.png)

![Teacher dashboard](screenshots/teacher.png)

## What each person can do

**Student dashboard:** shows each subject with the teacher who teaches it. The student gives a rating from 1 to 5 and a review
for that subject and teacher, and can edit it later.

**Teacher dashboard:** shows the teacher's own subjects, average rating and reviews. Teachers do not see reviews about other
teachers.

**Admin:** adds courses, students and teachers, and decides who teaches and who studies each course.

Reviews are anonymous. No page shows a student's name, not even to the admin, and only the month is shown.

## Run it with XAMPP

1. Copy this folder to `C:\xampp\htdocs\course-review-system`
2. Start Apache and MySQL in XAMPP
3. Open http://localhost/phpmyadmin, click Import and choose `database.sql`
4. Open http://localhost/course-review-system

If your MySQL has a password, write it in `config.php`.

Sample logins (the people are not real, and every password is `demo1234`):

| Role | Login |
|---|---|
| Admin | admin |
| Teacher | hari@example.com |
| Student | sita@example.com |

Change these passwords before you put the site online.

## Choices in this version

- Passwords are saved as hashes
- A student has one review for each subject and teacher
- The database still keeps the student's id with each review. It is needed to stop double reviews and to let students edit.
  So a person with direct access to the database could find out who wrote a review.

## Tables

`admin`, `student`, `teacher`, `courses`, `review`, and two linking tables: `course_student` and `course_teacher`
