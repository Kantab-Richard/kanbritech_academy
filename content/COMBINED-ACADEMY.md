# Combined Kanbritech Academy

The working combined project is `C:/xampp/htdocs/kanbritech Academy`.
`C:/xampp/htdocs/kaesm` is retained unchanged as a source copy. It is not a second deployment or a second live database.

## Public sections

- `/`: academy directory
- `/coding`: published coding courses; existing `/course?course=...&topic=...` links remain valid
- `/tutorials`: school classes, subjects and lessons
- `/past-questions`: BECE and WAEC/WASSCE subjects and published papers
- `/tuition`: published paid file courses, using the existing manual enrollment system

All sections use the original academy's account system and `.env`. No source database, credentials, users or enrollments were imported or overwritten. No live-class booking, payment gateway or video-class service is implied by Tuition. Progress remains restricted to enrolled paid courses.

## Authoring

Coding: existing `content/courses/<course>/course.json` and lesson/example files, or Studio Courses/Lessons.

School/exams: Studio **School & Exams** (`/admin/education`) edits existing educational JSON/text files. Saves require admin authentication, CSRF and the current file revision; previous versions are retained in `storage/backups/education`. New paper files and image assets can be added manually and then referenced from the catalogue. JSON files are data, never executable lesson code.

School lesson authoring: Studio **School Lessons** (`/admin/school-lessons`) selects class and subject, creates lessons and sections, edits titles, summaries and plain-text content, orders lessons, uploads JPG/PNG/WebP images with alternative text and captions, previews unsaved work, and saves as Draft or Published. No JSON editing is needed. Existing lesson URL names are kept stable. Drafts (and children of draft parents) are excluded from public outlines, direct public lesson URLs and the sitemap. Existing lessons without a status remain published for backwards compatibility. Preview is admin-only and does not save. Image uploads are limited to 4 MB, 8000 pixels per side and 25 megapixels; SVG/HTML/script files are not accepted. Images use random filenames under `public/assets/images/school`, which must be writable on the host. Uploaded images are public media, not private attachments. Removing an image from a lesson retains the file for backups/other lessons; unused uploads can be reviewed manually. A lesson with children cannot be removed until the children are moved or removed. Every save/removal uses the same revision checks, atomic file replacement and backups as the educational file editor.

School subjects: `content/school-subjects.json`. School lessons: `content/school-outlines.json`. The imported school outline is empty; do not advertise a complete curriculum until lessons are authored and reviewed. Example outline:

```json
{
  "classes": {
    "basic-9": {
      "mathematics": [
        {
          "title": "Number",
          "topics": [
            {
              "slug": "place-value",
              "title": "Place Value",
              "summary": "Read the value of digits.",
              "content": "Write your lesson here.",
              "children": []
            }
          ]
        }
      ]
    }
  }
}
```

Past questions: `content/past-questions/catalogue.json` and referenced question files. See `content/past-questions/README.md` for question/answer formatting. Imported answers are study aids, not verified official marking schemes. Verify paper attribution, accuracy and publication rights before hosting.

## Hosting

## Admin Activity Log

Studio **Activity Log** (`/admin/activity`) is a read-only history of changes made through the admin APIs from this upgrade onward. It records UTC time, the administrator's ID/name/email at the time, action, affected record/path, storage type, result and before/after field summaries. Search by administrator/action/record, filter by database/content files, result and date, and open View changes. Passwords, password hashes, session values and tokens are never logged. Password updates record only a security-change indicator. Lesson bodies and source code use byte counts and SHA-256 fingerprints rather than full copies; full content history remains in content backups. Summaries are limited to 200 field changes with an omitted count.

Coverage includes account/profile/password/role changes and account removal, enrollment grants/revocations, database course/category APIs, coding course/lesson APIs, school lessons and image uploads, and the educational file editor. Public/student progress events, previews, direct SQL/phpMyAdmin operations, manual filesystem edits and actions from before this upgrade are not audited. No delete/edit log endpoint is provided. This is an application audit trail, not tamper-proof storage; database/server administrators can alter it. Include the database in restricted-access off-server backups. Audit rows retain administrator name/email even if that account is later removed; apply your organization's retention/privacy policy at the database level.

Database mutations and their activity entries share a transaction; failure to write the entry rolls the database change back. File changes reserve a Pending entry before writing and finalize it afterward. Failed/Partial/Pending entries distinguish rejected, partially persisted, or interrupted/unconfirmed operations. Investigate Pending entries against the record and private PHP error log; they do not prove a successful change. Missing audit storage blocks new watched changes before mutation.

On an existing production installation, run `php deployment/setup.php` after uploading this release to create `admin_activity`. It preserves existing accounts/content and does not reset passwords. Local development creates the table automatically. Until the production table exists, activity views and watched writes cannot complete. No historical events are fabricated.

## Admin Backups

Admin **Backups** (`/admin/backups`) creates a private ZIP containing the configured academy database, all `content/` files, school lesson and exam diagram images, and content revision copies. Admins can download archives for private off-server storage and restore from a server archive or an uploaded archive. Restore validates file paths and fingerprints, creates a safety archive of the current state, requires the administrator to type `RESTORE`, then replaces the database and backed-up content. PHP ZIP support is required. Archives contain personal account information and password hashes; store them securely. Archives are not encrypted by the app and do not include application code, `.env`, sessions or logs.

## Hosting Package

Use the updated `deployment/build-release.php`, not an earlier ZIP. It now includes educational entry pages, school JSON, question data and diagrams, along with existing coding content. Back up the hosted database and content first. Preserve the host's production `.env`; do not upload the local `.env` or copy source credentials. The production root is `https://kanbritech.com`; follow the current Hostinger guide.

The sitemap includes class directories, school lessons with actual content, and published exam papers. Empty subject pages and missing papers are not indexed. Local previews remain noindex.
