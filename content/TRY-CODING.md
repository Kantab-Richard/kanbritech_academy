# Lesson Example Editor

Every lesson with a Live Example now includes Try Coding. It opens the example
in a temporary popup with HTML, CSS, and JavaScript fields and a result pane.
Run evaluates the current fields. Reset restores the original example.
Closing with the back arrow, close control, or Escape discards the experiment
and returns to the reading position. Reopening starts from the original files.

The source comes from the topic's example.html, example.css, and example.js
files, or from a complete example document where one is configured. Scripts
already written inline in HTML stay in the HTML field. The JavaScript field
can hold additional scripts. Database-backed examples also use the shared
lesson renderer.

The browser runs the code in a sandboxed iframe without same-origin access.
The editor has no save endpoint and writes neither course files nor browser
storage. It is a browser playground for HTML, CSS, and JavaScript, not a PHP,
Python, Node.js, or SQL runtime. Lessons without runnable previews retain
their existing source examples and exercises.

Implementation:

- public/Views/components/course-lesson.php supplies the original source.
- public/Views/components/try-coding.php contains the reusable dialog.
- public/assets/js/try-coding.js manages the temporary editor state.
- public/assets/css/try-coding.css controls desktop and phone layouts.
