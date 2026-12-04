# Kanbritech Studio

Sign in as an administrator and open `/admin/`.

- Courses lists the actual course folders, lesson counts, and publication status.
- New course creates a draft `content/courses/<slug>/course.json`.
- Edit lessons opens the searchable section and topic outline.
- Lesson details controls the title, URL name, summary, and position within its siblings.
- The Lesson tab edits the lesson HTML/PHP fragment. Example HTML, CSS, and
  JavaScript edit the source used by Live Example and the student's Try Coding popup.
- Result previews the draft example without saving. View lesson opens the saved public page.
- Course settings controls description, category, difficulty, hours, and publication.
- New lesson can create a section or add a nested topic under an existing lesson.
- Removing a lesson removes its outline entry and descendants; their files remain on disk.
- People lists accounts and allows role changes for other accounts. Account edits your own profile/password.

Students' Try Coding experiments remain temporary. Admin Save changes updates the
actual lesson files and creates content backups. A stale lesson save is rejected
when the content or manifest changed after the lesson was loaded. Reload before
saving after manual file edits. Direct file editing remains supported.

The previous active admin pages and theme assets were backed up under
`storage/backups/admin-ui-*` and removed from `public/admin`. Old page URLs
redirect to the new workspace. Database course APIs remain available for existing
integrations, but Studio manages the file courses used by the learning pages.

The new interface uses `public/Views/admin-workspace.php`,
`public/assets/css/admin-workspace.css`, and `public/assets/js/admin-workspace.js`.
Admin routes remain protected by the existing server-side administrator check.
