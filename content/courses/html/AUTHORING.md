# Editing This HTML Course

The course is original teaching material organized around the topic outline in
`content/html-table-of-contents.md`. It does not copy W3Schools lesson text.

Edit `course.json` to change titles, sections, lesson order, or published topics.
Edit each topic folder's `lesson.php` for its explanation, example, practice
task, suggested answer, and common mistake. These files contain ordinary HTML
fragments and do not depend on a generation script at runtime.

Topics with previews also have `example.html` and `example.css`. Edit the code
block in the lesson and the preview together when changing an example. Some
examples include JavaScript directly in `example.html`; they run only in the
isolated example iframe. Each lesson's suggested answer uses native details
markup and works on initial load and after sidebar navigation.

Duplicate submenu labels in the source outline are not duplicate lessons.
Exercises and code challenges are integrated into each lesson. Unique
subtopics such as RGB, HEX, image maps, and table styling have their own files.
Dedicated practice, quiz, editor, and website-project pages appear near the end.

The completion assessment is a self-review checklist, not an issued certificate.
Quiz scores, editor changes, and checklist ticks are local to the example and
are not saved as student progress. Media examples describe the real files you
must supply. Worker and SSE examples require separate files or server routes;
they are source lessons, not claims that those services have been deployed.
Permission-sensitive APIs are not enabled in the preview sandbox.
The four form-based demos opt into `example_allow_forms` in `course.json`.
Their handlers prevent navigation and process values locally. Other previews
retain the default sandbox without form submission permission.

The three earlier overview URLs remain available in Additional Overviews.
The original HTML course was copied to a timestamped folder under
`storage/backups/content/html-before-full-course-*` before expansion.

Check your edits from the project root:

```powershell
C:\xampp\php\php.exe .tools/check-file-courses.php
C:\xampp\php\php.exe tests/Integration/html-course.php
```

The files in `.tools/html-course/` are the initial authoring source, not the
runtime course. Do not rerun the builder after manually editing lessons unless
you intend to replace them. It requires `--write` and backs up the existing
course before rebuilding. The older generic generator skips this course.

Further documentation:

- HTML elements: https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements
- Form inputs: https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input
- Popover API: https://developer.mozilla.org/en-US/docs/Web/API/Popover_API
- Geolocation: https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API
- HTML standard: https://html.spec.whatwg.org/multipage/
