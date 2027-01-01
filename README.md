# Course Review Management System

A web application where students rate and review the courses they have taken, and teachers read the feedback.

This was first made in 2023 as a summer project for the Bachelor of Information Management (Tribhuvan University), for the
College of Business Management. The original code was lost, so this version was rebuilt in 2027 from the project report.

Made with PHP, MySQL, HTML and CSS.

![Admin dashboard](screenshots/dashboard.png)

![Course reviews](screenshots/reviews.png)

## What each person can do

| Admin | Teacher | Student |
|---|---|---|
| Add, edit and delete courses | See the courses they teach | See the courses they take |
| Add, search and delete students and teachers | See the rating and number of reviews | Give a rating from 1 to 5 |
| Choose who teaches and takes a course | Read the reviews | Write or edit a review |
| See all reviews | | |

Everyone can search and sort courses, and change their password.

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
- A student has one review per course and can edit it
- Only the admin sees who wrote a review, so students can be honest
- The course page shows how many students gave each rating

## Tables

`admin`, `student`, `teacher`, `courses`, `review`, and two linking tables: `course_student` and `course_teacher`
