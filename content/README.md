# Write Courses and Lessons Manually

Save your files and refresh the course page. File courses do not need database
records, imports, or admin forms.

## Edit a Lesson

Open `courses/html/01-introduction/lesson.php` and write ordinary HTML:

```html
<h2>What is HTML?</h2>
<p>HTML describes the structure of a web page.</p>
<pre><code>&lt;h1&gt;My first heading&lt;/h1&gt;</code></pre>
```

The page supplies the lesson title. Start with `<h2>` headings. Do not add
`<html>`, `<head>`, or `<body>` wrappers. PHP code is optional.
Inside displayed code, escape `<` as `&lt;`, `>` as `&gt;`, and `&` as `&amp;`.

## Add a Course

1. Copy `templates/course` to `courses/my-course`.
2. Edit the new `course.json`: title, description, category, and other details.
3. Match its `slug` to the folder name exactly, using lowercase letters,
   numbers, and hyphens. For example: `web-accessibility`.
4. Write your lesson in `01-introduction/lesson.php`.
5. Visit `http://127.0.0.1:8002/course.php?course=my-course`.

Active courses appear automatically in the public course menu. Set `is_active`
to `0` to hide a course and disable its public lesson URLs while writing.
Set it back to `1` to publish. The template itself does not appear in the menu.

## Add a Lesson

Copy a lesson folder within your course to, for example, `02-first-steps`.
Write its `lesson.php`, then add an entry to a section's `topics` array:

```json
{
  "title": "First Steps",
  "slug": "first-steps",
  "summary": "A short description of this lesson.",
  "position": 2,
  "lesson": "02-first-steps/lesson.php"
}
```

Use a comma between entries, never after the last entry. Topic slugs must be
unique within the course. Paths are relative to the course folder. `position`
controls the order. Add more section objects to `sections` to group lessons.

Visit `http://127.0.0.1:8002/course.php?course=my-course&topic=first-steps`.
Replace `my-course` with your course slug.

From the project folder, check JSON, duplicate topic slugs, and referenced files:

```powershell
C:\xampp\php\php.exe .tools/check-file-courses.php
```

## Optional Live Examples

Lesson text loads directly on the page. Only live examples use an isolated
iframe. Create example files and add the needed keys to the topic entry:

```json
"html": "02-first-steps/example.html",
"css": "02-first-steps/example.css",
"js": "02-first-steps/example.js"
```

Omit files you do not need. To remove an existing live example, remove its
`example`, `html`, `css`, and `js` entries from the topic.

## Backups

Back up the entire `content` folder, including all manifests and lessons.
Losing the database does not delete these files. Accounts and other database
features still need a database backup. Manual edits do not create the backups
made by the admin editor; keep your own copies or use Git.

The admin File Lessons editor reads and writes these same files. Avoid saving
an older admin editor tab over your manual changes. Older database course forms
manage separate records.
