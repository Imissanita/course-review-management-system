-- Course Review Management System
-- Import this file in phpMyAdmin, or run:  mysql -u root < database.sql
-- It deletes and creates the database course_review again.

DROP DATABASE IF EXISTS course_review;
CREATE DATABASE course_review CHARACTER SET utf8mb4;
USE course_review;

CREATE TABLE admin (
    admin_id  INT AUTO_INCREMENT PRIMARY KEY,
    username  VARCHAR(50) NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL
);

CREATE TABLE student (
    s_id      INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    email     VARCHAR(100) NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL
);

CREATE TABLE teacher (
    t_id      INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    email     VARCHAR(100) NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL
);

CREATE TABLE courses (
    c_id                INT AUTO_INCREMENT PRIMARY KEY,
    course_name         VARCHAR(100) NOT NULL UNIQUE,
    course_image        VARCHAR(100) NULL,
    course_description  TEXT NOT NULL,
    post_date           DATE NOT NULL
);

-- which student takes which course
CREATE TABLE course_student (
    c_id  INT NOT NULL,
    s_id  INT NOT NULL,
    PRIMARY KEY (c_id, s_id),
    FOREIGN KEY (c_id) REFERENCES courses (c_id) ON DELETE CASCADE,
    FOREIGN KEY (s_id) REFERENCES student (s_id) ON DELETE CASCADE
);

-- which teacher teaches which course
CREATE TABLE course_teacher (
    c_id  INT NOT NULL,
    t_id  INT NOT NULL,
    PRIMARY KEY (c_id, t_id),
    FOREIGN KEY (c_id) REFERENCES courses (c_id) ON DELETE CASCADE,
    FOREIGN KEY (t_id) REFERENCES teacher (t_id) ON DELETE CASCADE
);

-- A student reviews a subject AND the teacher who taught it: one review for each pair.
-- s_id is only used to stop double reviews and to let students edit their own.
-- No page shows it to teachers, the admin or other students.
CREATE TABLE review (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    c_id    INT NOT NULL,
    t_id    INT NOT NULL,
    s_id    INT NOT NULL,
    rating  TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review  TEXT NOT NULL,
    date    DATE NOT NULL,
    UNIQUE (c_id, t_id, s_id),
    FOREIGN KEY (c_id) REFERENCES courses (c_id) ON DELETE CASCADE,
    FOREIGN KEY (t_id) REFERENCES teacher (t_id) ON DELETE CASCADE,
    FOREIGN KEY (s_id) REFERENCES student (s_id) ON DELETE CASCADE
);

-- Sample data. The people are not real. Every password is demo1234
INSERT INTO admin (username, password) VALUES ('admin', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW');

INSERT INTO student (name, email, password) VALUES
('Sita Sample', 'sita@example.com', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW'),
('Ram Sample', 'ram@example.com', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW'),
('Gita Sample', 'gita@example.com', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW');

INSERT INTO teacher (name, email, password) VALUES
('Hari Sample', 'hari@example.com', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW'),
('Maya Sample', 'maya@example.com', '$2y$10$v2NqpN.0dXhewau/kU.g6Oubem8Tzr5AKce373r/OoEgrr1RXXcSW');

INSERT INTO courses (course_name, course_description, post_date) VALUES
('Flutter', 'Build Android and iOS apps with one code base.', '2023-07-10'),
('PHP', 'Server side web development with PHP and MySQL.', '2023-07-11'),
('Python', 'Programming basics, files and simple data analysis.', '2023-07-12'),
('Java', 'Object oriented programming with Java.', '2023-07-13');

INSERT INTO course_teacher (c_id, t_id) VALUES (1, 1), (2, 1), (2, 2), (3, 2), (4, 2);
INSERT INTO course_student (c_id, s_id) VALUES (1, 1), (2, 1), (3, 1), (1, 2), (2, 2), (4, 2), (1, 3), (3, 3);

INSERT INTO review (c_id, t_id, s_id, rating, review, date) VALUES
(1, 1, 1, 4, 'Good examples. More practice projects would help.', '2023-07-14'),
(1, 1, 2, 5, 'I made my first app in this course.', '2023-07-14'),
(1, 1, 3, 3, 'Useful, but the last part was too fast.', '2023-07-15'),
(2, 1, 2, 4, 'The MySQL part was very clear.', '2023-07-15'),
(2, 2, 2, 5, 'Always answers our questions after class.', '2023-07-15');
