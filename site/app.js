// Demo of the PHP project. The same pages, but the data lives in the browser.
// Addresses: #home  #student/1  #review/1/2/1 (student/course/teacher)  #teacher/1  #subject/1/2 (teacher/course)
//            #admin  #courses  #course/2  #form/2  #form/new

const SAMPLE = {
    students: [{ id: 1, name: 'Sita Sample' }, { id: 2, name: 'Ram Sample' }, { id: 3, name: 'Gita Sample' }],
    teachers: [{ id: 1, name: 'Hari Sample' }, { id: 2, name: 'Maya Sample' }],
    courses: [
        { id: 1, name: 'Flutter', about: 'Build Android and iOS apps with one code base.', teachers: [1], students: [1, 2, 3] },
        { id: 2, name: 'PHP', about: 'Server side web development with PHP and MySQL.', teachers: [1, 2], students: [1, 2] },
        { id: 3, name: 'Python', about: 'Programming basics, files and simple data analysis.', teachers: [2], students: [1, 3] },
        { id: 4, name: 'Java', about: 'Object oriented programming with Java.', teachers: [2], students: [2] },
    ],
    reviews: [   // oldest first
        { course: 1, teacher: 1, student: 1, rating: 4, text: 'Good examples. More practice projects would help.', month: 'July 2023' },
        { course: 1, teacher: 1, student: 2, rating: 5, text: 'I made my first app in this course.', month: 'July 2023' },
        { course: 1, teacher: 1, student: 3, rating: 3, text: 'Useful, but the last part was too fast.', month: 'July 2023' },
        { course: 2, teacher: 1, student: 2, rating: 4, text: 'The MySQL part was very clear.', month: 'July 2023' },
        { course: 2, teacher: 2, student: 2, rating: 5, text: 'Always answers our questions after class.', month: 'July 2023' },
    ],
};

const KEY = 'course-review-demo';
const fresh = () => JSON.parse(JSON.stringify(SAMPLE));
let data = fresh();
try { data = JSON.parse(localStorage.getItem(KEY)) || data; } catch { /* storage is off: the demo still works */ }
const save = () => { try { localStorage.setItem(KEY, JSON.stringify(data)); } catch { /* not saved */ } };

let note = '';   // message shown once on the next page
const main = document.getElementById('main');
const userBox = document.getElementById('user');

const e = text => String(text).replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
const find = (list, id) => data[list].find(x => x.id === Number(id));
const average = list => list.length ? list.reduce((sum, r) => sum + r.rating, 0) / list.length : null;
const stars = n => n === null ? 'No rating' : `★ ${n.toFixed(1)}`;
const badge = text => `<span class="badge">${text}</span>`;
const count = n => `${n} ${n === 1 ? 'review' : 'reviews'}`;
const card = (color, label, value, link) => link
    ? `<a class="card ${color}" href="${link}">${label} <strong>${value}</strong></a>`
    : `<div class="card ${color}">${label} <strong>${value}</strong></div>`;

// Newest first. No student name is ever written here.
const reviewList = (list, label) => [...list].reverse().map(r => `
    <article class="review">${badge(`★ ${r.rating}`)} ${label(r)} <small>${e(r.month)}</small>
    <p>${e(r.text).replace(/\n/g, '<br>')}</p></article>`).join('') || '<p>No reviews yet.</p>';

const summary = list => `<section class="summary"><p class="average">${stars(average(list))}</p><p>Total reviews: ${list.length}</p>
    ${[5, 4, 3, 2, 1].map(i => {
        const n = list.filter(r => r.rating === i).length;
        return `<div class="bar-row">★ ${i} <div class="bar"><div style="width:${list.length ? 100 * n / list.length : 0}%"></div></div> ${n}</div>`;
    }).join('')}</section>`;

const pages = {
    home: () => `
        <h1>Course Review Management System</h1>
        <p>Students review the subjects they study and the teachers who teach them. Reviews never show a name.</p>
        <div class="cards">
            <a class="card blue" href="#student/1"><strong>Student</strong>Review your subjects and teachers</a>
            <a class="card green" href="#teacher/1"><strong>Teacher</strong>See your ratings and reviews</a>
            <a class="card amber" href="#admin"><strong>Admin</strong>Manage courses</a>
        </div>
        <h2>Try this</h2>
        <ol>
            <li>Open <a href="#student/1">Sita's student dashboard</a> and review PHP with Maya.</li>
            <li>Open <a href="#teacher/2">Maya's teacher dashboard</a>. Your review is there, without a name.</li>
            <li>Open <a href="#teacher/1">Hari's teacher dashboard</a>. He teaches PHP too, but he does not see it.</li>
        </ol>`,

    student(id) {
        const me = find('students', id);
        if (!me) return null;
        const list = data.courses.filter(c => c.students.includes(me.id)).flatMap(c => c.teachers.map(t => ({
            c, t: find('teachers', t), mine: data.reviews.find(r => r.course === c.id && r.teacher === t && r.student === me.id),
        })));
        const done = list.filter(x => x.mine).length;
        list.sort((a, b) => Boolean(a.mine) - Boolean(b.mine) || a.c.name.localeCompare(b.c.name));
        return `<h1>Welcome ${e(me.name)}</h1>
            <div class="cards">${card('blue', 'Subjects', new Set(list.map(x => x.c.id)).size)}
                ${card('green', 'Reviews given', done)}${card('amber', 'Waiting for your review', list.length - done)}</div>
            <p>Your reviews are anonymous. Teachers and the admin see the rating and the text, but not your name.</p>
            <h2>Your subjects and teachers</h2>
            <div class="courses">${list.map(({ c, t, mine }) => `<article class="course">
                <div class="no-image" aria-hidden="true">${e(c.name)}</div><h2>${e(c.name)}</h2><p>Teacher: ${e(t.name)}</p>
                <p>${mine ? `You gave ${badge(`★ ${mine.rating}`)}` : 'Not reviewed yet'}</p>
                <a class="button" href="#review/${me.id}/${c.id}/${t.id}">${mine ? 'Edit' : 'Add'} review</a></article>`).join('')
                || '<p>You have no subjects yet.</p>'}</div>`;
    },

    review(s, c, t) {
        const me = find('students', s), course = find('courses', c), teacher = find('teachers', t);
        if (!me || !course || !teacher || !course.students.includes(me.id) || !course.teachers.includes(teacher.id)) return null;
        const all = data.reviews.filter(r => r.course === course.id && r.teacher === teacher.id);
        const mine = all.find(r => r.student === me.id);
        return `<a href="#student/${me.id}">Back</a><h1>${e(course.name)}</h1>
            <p>Teacher: <strong>${e(teacher.name)}</strong></p><p>${e(course.about)}</p>
            <form class="box wide" data-form="review"><h2>${mine ? 'Edit your review' : 'Add a review'}</h2>
                <fieldset><legend>Rating</legend>${[1, 2, 3, 4, 5].map(i =>
                    `<label class="star"><input type="radio" name="rating" value="${i}" required ${mine?.rating === i ? 'checked' : ''}> ★ ${i}</label>`).join(' ')}</fieldset>
                <label>Review <textarea name="text" rows="4" maxlength="1000" required>${e(mine?.text ?? '')}</textarea></label>
                <p>Your name is not shown. Do not write anything in the text that tells who you are.</p>
                <button>Save review</button></form>
            ${summary(all)}<h2>Student reviews</h2>${reviewList(all, () => '')}`;
    },

    teacher(id) {
        const me = find('teachers', id);
        if (!me) return null;
        const mine = data.courses.filter(c => c.teachers.includes(me.id)).sort((a, b) => a.name.localeCompare(b.name));
        const all = data.reviews.filter(r => r.teacher === me.id && mine.some(c => c.id === r.course));
        return `<h1>Welcome ${e(me.name)}</h1>
            <div class="cards">${card('blue', 'Your subjects', mine.length)}${card('green', 'Total reviews', all.length)}
                ${card('amber', 'Average rating', stars(average(all)))}</div>
            <h2>Your subjects</h2><div class="scroll"><table><tr><th>Subject</th><th>Rating</th><th>Reviews</th><th></th></tr>
            ${mine.map(c => { const r = all.filter(x => x.course === c.id); return `<tr><td>${e(c.name)}</td>
                <td>${badge(stars(average(r)))}</td><td>${r.length}</td>
                <td><a href="#subject/${me.id}/${c.id}">See reviews<span class="hidden"> for ${e(c.name)}</span></a></td></tr>`; }).join('')}</table></div>
            <h2>Latest reviews</h2>${reviewList(all.slice(-5), r => `<strong>${e(find('courses', r.course).name)}</strong>`)}`;
    },

    subject(t, c) {
        const me = find('teachers', t), course = find('courses', c);
        if (!me || !course || !course.teachers.includes(me.id)) return null;
        const all = data.reviews.filter(r => r.course === course.id && r.teacher === me.id);
        return `<a href="#teacher/${me.id}">Back</a><h1>${e(course.name)}</h1><p>${e(course.about)}</p>
            ${summary(all)}<h2>Student reviews</h2>${reviewList(all, () => '')}`;
    },

    admin: () => `<h1>Welcome ADMIN</h1>
        <div class="cards">${card('blue', 'No. of courses', data.courses.length, '#courses')}${card('green', 'No. of students', data.students.length)}
            ${card('amber', 'No. of teachers', data.teachers.length)}${card('red', 'No. of reviews', data.reviews.length)}</div>
        <h2>Latest reviews</h2>${reviewList(data.reviews.slice(-5), r =>
            `<strong><a href="#course/${r.course}">${e(find('courses', r.course).name)}</a></strong> <small>Teacher: ${e(find('teachers', r.teacher).name)},</small>`)}`,

    courses: () => `<div class="heading"><h1>Courses</h1><a class="button" href="#form/new">Add course</a></div>
        <div class="courses">${[...data.courses].reverse().map(c => {
            const r = data.reviews.filter(x => x.course === c.id);
            return `<article class="course"><div class="no-image" aria-hidden="true">${e(c.name)}</div>
                <h2><a href="#course/${c.id}">${e(c.name)}</a></h2><p>${badge(stars(average(r)))} ${count(r.length)}</p><p>${e(c.about)}</p>
                <div class="actions"><a href="#form/${c.id}">Edit and assign</a>
                <button class="link" data-delete="${c.id}">Delete<span class="hidden"> ${e(c.name)}</span></button></div></article>`;
        }).join('') || '<p>No courses yet. Add the first one.</p>'}</div>`,

    course(id) {
        const c = find('courses', id);
        if (!c) return null;
        const all = data.reviews.filter(r => r.course === c.id);
        return `<a href="#courses">Back</a><h1>${e(c.name)}</h1><p>${e(c.about)}</p>${summary(all)}<h2>Student reviews</h2>
            ${reviewList(all, r => `<strong>Teacher: ${e(find('teachers', r.teacher).name)}</strong>`)}`;
    },

    form(id) {
        const c = id === 'new' ? { name: '', about: '', teachers: [], students: [] } : find('courses', id);
        if (!c) return null;
        const choices = (type, title) => `<fieldset><legend>${title} in this course</legend>${data[type].map(p =>
            `<label class="check"><input type="checkbox" name="${type}" value="${p.id}" ${c[type].includes(p.id) ? 'checked' : ''}> ${e(p.name)}</label>`).join('')}</fieldset>`;
        return `<form class="box wide" data-form="course"><h1>${id === 'new' ? 'Add' : 'Edit'} course</h1>
            <label>Course name <input name="name" maxlength="100" value="${e(c.name)}" required></label>
            <label>Description <textarea name="about" rows="4" maxlength="1000" required>${e(c.about)}</textarea></label>
            ${choices('teachers', 'Teachers')}${choices('students', 'Students')}
            <button>Save course</button><a href="#courses">Cancel</a></form>`;
    },
};

const address = () => location.hash.slice(1).split('/');
const go = where => { if (location.hash === where) show(); else location.hash = where; };

function show() {
    let [page, ...ids] = address();
    let html = Object.hasOwn(pages, page) ? pages[page](...ids) : null;
    if (html === null) {
        if (page) note = note || 'This page was not found.';
        page = 'home';
        html = pages.home();
    }
    const role = { student: 'student', review: 'student', teacher: 'teacher', subject: 'teacher', home: '' }[page] ?? 'admin';
    const user = role === 'admin' ? '#admin' : role ? `#${role}/${ids[0]}` : '#home';
    const links = role === 'admin' ? [['#admin', 'Dashboard'], ['#courses', 'Courses']] : role ? [[user, 'Dashboard']] : [];
    document.getElementById('nav').innerHTML = links.map(([url, text]) =>
        `<a href="${url}" ${location.hash === url ? 'aria-current="page"' : ''}>${text}</a>`).join('');
    const option = (value, text) => `<option value="${value}" ${value === user ? 'selected' : ''}>${e(text)}</option>`;
    userBox.innerHTML = option('#home', 'Choose')
        + `<optgroup label="Students">${data.students.map(p => option(`#student/${p.id}`, p.name)).join('')}</optgroup>`
        + `<optgroup label="Teachers">${data.teachers.map(p => option(`#teacher/${p.id}`, p.name)).join('')}</optgroup>`
        + `<optgroup label="Admin">${option('#admin', 'Admin')}</optgroup>`;
    main.innerHTML = (note ? `<p class="message" role="status">${e(note)}</p>` : '') + html;
    note = '';
    const heading = main.querySelector('h1');
    document.title = `${heading.textContent} | Course Review (demo)`;
    scrollTo(0, 0);
}

main.addEventListener('submit', event => {
    event.preventDefault();
    const form = new FormData(event.target);
    const [, ...ids] = address();
    const empty = [...event.target.querySelectorAll('textarea, input[name="name"]')].find(x => !x.value.trim());
    if (empty) {
        empty.setCustomValidity('Write something here.');
        empty.reportValidity();
        empty.addEventListener('input', () => empty.setCustomValidity(''), { once: true });
        return;
    }
    if (event.target.dataset.form === 'review') {
        const [student, course, teacher] = ids.map(Number);
        const before = data.reviews.length;
        data.reviews = data.reviews.filter(r => !(r.student === student && r.course === course && r.teacher === teacher));
        note = before > data.reviews.length ? 'Your review was updated.' : 'Your review was added.';
        data.reviews.push({ student, course, teacher, rating: Number(form.get('rating')), text: form.get('text').trim(),
            month: new Date().toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }) });
        save();
        go(`#student/${student}`);
        return;
    }
    const name = form.get('name').trim();
    const id = ids[0] === 'new' ? Math.max(0, ...data.courses.map(c => c.id)) + 1 : Number(ids[0]);
    const same = data.courses.find(c => c.id !== id && c.name.toLowerCase() === name.toLowerCase());
    if (same) {
        const box = event.target.elements.name;
        box.setCustomValidity('A course with this name already exists.');
        box.reportValidity();
        box.addEventListener('input', () => box.setCustomValidity(''), { once: true });
        return;
    }
    const course = { id, name, about: form.get('about').trim(),
        teachers: form.getAll('teachers').map(Number), students: form.getAll('students').map(Number) };
    const old = data.courses.findIndex(c => c.id === id);
    if (old < 0) data.courses.push(course); else data.courses[old] = course;
    save();
    note = 'The course was saved.';
    go('#courses');
});

main.addEventListener('click', event => {
    const button = event.target.closest('[data-delete]');
    if (!button || !confirm('Delete this course and its reviews?')) return;
    const id = Number(button.dataset.delete);
    data.courses = data.courses.filter(c => c.id !== id);
    data.reviews = data.reviews.filter(r => r.course !== id);
    save();
    note = 'The course was deleted.';
    show();
});

userBox.addEventListener('change', () => go(userBox.value));
document.getElementById('reset').addEventListener('click', () => {
    data = fresh();
    save();
    note = 'The demo is back to the sample data.';
    go('#home');
});
addEventListener('hashchange', show);
show();
