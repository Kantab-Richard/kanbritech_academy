<?php $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= $escape($adminTitles[$adminView]); ?> | Kanbritech Studio</title>
    <link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>">
    <link rel="stylesheet" href="/assets/css/admin-workspace.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/admin-workspace.css'); ?>">
    <?php if ($adminView === 'footer'): ?><link rel="stylesheet" href="/assets/css/academy-footer.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/academy-footer.css'); ?>"><?php endif; ?>
    <?php if ($adminView === 'homepage'): ?><link rel="stylesheet" href="/assets/css/homepage-slides-admin.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/homepage-slides-admin.css'); ?>"><?php endif; ?>
    <?php if ($adminView === 'school'): ?><link rel="stylesheet" href="/assets/css/math-diagrams.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/math-diagrams.css'); ?>"><?php endif; ?>
    <script src="/assets/js/navigation.js" defer></script>
    <?php if ($adminView === 'library'): ?><link rel="stylesheet" href="/assets/css/library-manager.css"><link rel="stylesheet" href="/assets/css/library-reports.css"><?php endif; ?>
    <script type="application/json" id="studio-config"><?= json_encode($adminConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <?php $adminScript = ['education' => 'education-library', 'school' => 'school-lessons', 'library' => 'library-manager', 'homepage' => 'homepage-slides-admin', 'footer' => 'admin-footer', 'activity' => 'admin-activity', 'backups' => 'admin-backups'][$adminView] ?? 'admin-workspace'; ?>
    <script src="/assets/js/<?= $escape($adminScript); ?>.js?v=<?= (int) filemtime(__DIR__ . '/../assets/js/' . $adminScript . '.js'); ?>" defer></script>
</head>
<body>
<div class="studio">
    <aside class="studio-sidebar">
        <a class="studio-brand" href="/admin/"><img src="<?= $escape(kb_brand_icon_url()); ?>" width="36" height="36" alt=""><span>Kanbritech<strong>Studio</strong></span></a>
        <nav aria-label="Administration">
            <?php foreach (['courses' => '/admin/', 'lessons' => '/admin/lessons', 'school' => '/admin/school-lessons', 'education' => '/admin/education', 'library' => '/admin/library', 'homepage' => '/admin/homepage', 'footer' => '/admin/footer', 'users' => '/admin/users', 'enrollments' => '/admin/enrollments', 'activity' => '/admin/activity', 'backups' => '/admin/backups', 'account' => '/admin/account'] as $view => $url): ?>
                <a href="<?= $url; ?>"<?= $view === $adminView ? ' aria-current="page"' : ''; ?>><?= $escape($adminTitles[$view]); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="studio-sidebar-bottom"><a href="/" target="_blank" rel="noopener">View academy &nearr;</a><div class="studio-identity"><?= $escape($adminUser['name']); ?><small><?= $escape($adminUser['email']); ?></small></div><a href="<?= $escape(kb_logout_url()); ?>">Sign out</a></div>
    </aside>
    <main class="studio-main">
        <header class="studio-header"><span>Academy / <?= $escape($adminTitles[$adminView]); ?></span><div class="studio-header-actions"><button class="studio-theme-toggle" type="button" data-theme-toggle aria-label="Toggle light and dark theme">◐ Theme</button><span class="studio-admin-label">Administrator</span></div></header>
        <div id="studio-message" role="status" aria-live="polite" hidden></div>
        <?php if ($adminView === 'courses'): ?>
        <section class="studio-content">
            <div class="studio-heading"><div><p class="eyebrow">CONTENT LIBRARY</p><h1>Courses</h1></div><button type="button" class="primary" data-open="new-course">New course</button></div>
            <div class="studio-stats"><div><span>Courses</span><strong id="count-courses">&ndash;</strong></div><div><span>Lessons</span><strong id="count-lessons">&ndash;</strong></div><div><span>Published</span><strong id="count-published">&ndash;</strong></div></div>
            <div class="studio-filters"><label class="search-label">Search courses<input type="search" id="course-search" placeholder="Search by title or category"></label><label>Status<select id="course-status"><option value="">All courses</option value="1">Published</option><option value="0">Draft</option></select></label><button type="button" id="reload-courses" title="Refresh course list" aria-label="Refresh course list">&#8635;</button></div>
            <div class="table-scroll"><table><thead><tr><th>Course</th><th>Category</th><th>Lessons</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody id="courses-body"><tr><td colspan="6">Loading courses...</td></tr></tbody></table></div>
        </section>
        <?php elseif ($adminView === 'lessons'): ?>
        <div class="lesson-toolbar"><label>Course<select id="lesson-course" aria-label="Course"><option>Loading courses...</option></select></label><button type="button" id="optimize-course-images" disabled>Optimize course images</button><button type="button" id="course-settings">Course settings</button><button type="button" data-open="new-lesson">New lesson</button><div class="course-image-progress" id="course-image-progress" role="status" aria-live="polite" hidden><span id="course-image-progress-label"></span><progress id="course-image-progress-bar" max="1" value="0"></progress></div></div>
        <div class="lesson-workspace">
            <aside class="lesson-outline"><label>Find a lesson<input type="search" id="lesson-search" placeholder="Search lessons"></label><div id="outline" aria-label="Course outline">Loading outline...</div></aside>
            <section class="lesson-editor" aria-label="Lesson editor">
                <div id="lesson-empty" class="empty-state"><h2>Select a lesson</h2><p>Choose a lesson from the outline, or create the first lesson in this course.</p></div>
                <form id="lesson-form" hidden>
                    <div class="editor-heading"><div><p id="lesson-section" class="eyebrow"></p><h1 id="lesson-heading">Lesson</h1></div><div class="editor-commands"><a id="public-preview" class="button" target="_blank" rel="noopener">View lesson &nearr;</a><button type="submit" class="primary" id="save-lesson" disabled>Save changes</button></div></div>
                    <details class="lesson-details" open><summary>Lesson details</summary><div class="form-grid"><label>Title<input name="title" required></label><label>URL name<input name="slug" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></label><label class="span-two">Summary<textarea name="summary" rows="2"></textarea></label><label>Position<input name="position" type="number" min="1" required></label><div class="lesson-options"><label class="check"><input name="has_example" type="checkbox"> Live example and Try Coding</label><label class="check"><input name="example_allow_forms" type="checkbox"> Allow form examples</label></div></div></details>
                    <div class="source-tabs" role="tablist" aria-label="Lesson source">
                        <?php foreach (['lesson_content' => 'Lesson', 'example_html' => 'Example HTML', 'example_css' => 'CSS', 'example_js' => 'JavaScript', 'result' => 'Result', 'upload' => 'Upload'] as $key => $label): ?><button type="button" role="tab" data-source-tab="<?= $key; ?>" id="tab-<?= $key; ?>" aria-controls="panel-<?= $key; ?>" aria-selected="<?= $key === 'lesson_content' ? 'true' : 'false'; ?>"><?= $label; ?></button><?php endforeach; ?>
                    </div>
                    <?php foreach (['lesson_content' => 'Lesson content', 'example_html' => 'Example HTML', 'example_css' => 'Example CSS', 'example_js' => 'Example JavaScript'] as $key => $label): ?><div class="source-panel" id="panel-<?= $key; ?>" role="tabpanel" aria-labelledby="tab-<?= $key; ?>"<?= $key === 'lesson_content' ? '' : ' hidden'; ?>><textarea class="code-input" name="<?= $key; ?>" aria-label="<?= $label; ?>" spellcheck="false" autocapitalize="off" wrap="off"></textarea></div><?php endforeach; ?>
                    <div class="source-panel result-panel" id="panel-result" role="tabpanel" aria-labelledby="tab-result" hidden><iframe id="draft-result" title="Draft example result" sandbox="allow-scripts allow-forms"></iframe></div>
                    <div class="source-panel upload-panel" id="panel-upload" role="tabpanel" aria-labelledby="tab-upload" hidden>
                        <div class="lesson-image-tools">
                            <div class="lesson-image-heading"><div><h2>Lesson image gallery</h2><p>Upload images for this lesson. Preview them here, then copy a path or insert an image into the lesson.</p></div><div class="lesson-image-heading-actions"><button type="button" id="optimize-existing-images" hidden>Optimize existing images</button><label class="button lesson-image-upload">Upload image<input id="lesson-image-upload" type="file" accept="image/jpeg,image/png,image/webp"></label></div></div>
                            <p class="lesson-image-note">JPG, PNG or WebP up to 25 MB. Images are resized to 1920px and optimized before upload; small previews are created for this gallery.</p>
                            <p class="lesson-image-optimize-status" id="lesson-image-optimize-status" role="status" hidden></p>
                            <div class="lesson-image-filters"><label>Search images<input id="lesson-image-search" type="search" placeholder="Search by name, path or description"></label><label>Show<select id="lesson-image-filter"><option value="all">All images</option><option value="used">Used in this lesson</option><option value="unused">Not yet used</option></select></label><span id="lesson-image-count" aria-live="polite"></span></div>
                            <div id="lesson-image-gallery" class="lesson-image-gallery" role="list" aria-live="polite"><p class="lesson-image-empty">Loading this lesson’s images…</p></div>
                        </div>
                    </div>
                    <div class="editor-footer"><code id="lesson-file"></code><span id="save-state">Saved</span><button type="button" class="danger-text" id="remove-lesson">Remove lesson</button></div>
                </form>
            </section>
        </div>
        <?php elseif ($adminView === 'activity'): ?>
        <?php require __DIR__ . '/admin-activity.php'; ?>
        <?php elseif ($adminView === 'backups'): ?>
        <?php require __DIR__ . '/admin-backups.php'; ?>
        <?php elseif ($adminView === 'school'): ?>
        <?php require __DIR__ . '/school-editor.php'; ?>
        <?php elseif ($adminView === 'education'): ?>
        <section class="studio-content">
            <div class="studio-heading"><h1>School &amp; Exams</h1><a class="button" href="/tutorials" target="_blank" rel="noopener">View school syllabuses &nearr;</a><a class="button" href="/past-questions" target="_blank" rel="noopener">View past questions &nearr;</a></div>
            <details class="new-paper-panel" open>
                <summary>New past paper</summary>
                <form id="new-paper-form" novalidate>
                    <label class="new-paper-existing-label">Edit existing paper<select id="new-paper-existing"><option value="">Create a new paper</option></select></label>
                    <input type="hidden" name="edit_file" value="">
                    <div class="form-grid new-paper-fields">
                        <label>Exam<select name="exam" id="new-paper-exam" required><option value="">Choose an exam</option></select></label>
                        <label>Subject<select name="subject" id="new-paper-subject" required disabled><option value="">Choose a subject</option></select></label>
                        <label>Year<input name="year" type="number" min="1900" max="2100" step="1" placeholder="2027" required></label>
                        <label>Paper version<select name="version" id="new-paper-version" required><option value="">Choose School or Private</option><option value="school">School</option><option value="private">Private</option></select><small>Choose School or Private. Both versions can have papers for the same subject and year.</small></label>
                        <label>Paper type<select name="type" id="new-paper-type" required><option value="objectives">Objectives</option><option value="theory">Theory</option></select></label>
                        <label>Publication status<select name="status"><option value="draft">Save as draft</option><option value="published">Publish for learners</option></select></label>
                        <label class="span-two">Instructions<textarea name="instructions" rows="2" placeholder="e.g. Answer all questions. Choose one answer, A–D."></textarea></label>
                    </div>
                    <div class="new-paper-question-heading"><h3>Questions</h3><button type="button" id="add-paper-question">Add question</button></div>
                    <div id="new-paper-questions" class="new-paper-questions" aria-live="polite"></div>
                    <div class="new-paper-actions"><button type="button" id="preview-paper">Preview as learner</button><button type="submit" class="primary" id="create-paper-submit">Create past paper</button></div>
                    <div id="paper-validation" class="new-paper-validation" role="status" aria-live="polite" hidden></div>
                    <p class="new-paper-hint">The paper will appear in the selected subject and year. You can add questions now and edit the saved JSON file later.</p>
                </form>
            </details>
            <dialog id="paper-preview-dialog" class="paper-preview-dialog" aria-labelledby="paper-preview-title">
                <div class="dialog-heading"><h2 id="paper-preview-title">Learner preview</h2><button type="button" id="close-paper-preview" aria-label="Close preview">&times;</button></div>
                <div id="paper-preview-content" class="paper-preview-content"></div>
                <div class="dialog-actions"><button type="button" id="close-paper-preview-footer">Close preview</button></div>
            </dialog>
            <form id="education-form"><div class="studio-filters"><label class="search-label">Content file<select id="education-file" required><option value="">Choose a file</option></select></label><button type="button" id="education-reload" title="Reload selected file" aria-label="Reload selected file">&#8635;</button><button type="submit" class="primary" id="education-save" disabled>Save changes</button></div>
            <label>Content<textarea class="code-input" id="education-content" rows="28" spellcheck="false" autocapitalize="off" disabled></textarea></label></form>
        </section>
        <?php elseif ($adminView === 'library'): ?>
        <section class="studio-content">
            <div class="studio-heading"><div><p class="eyebrow">PUBLISHED FILE RESOURCES</p><h1>Learning Library</h1></div><a class="button" href="/documents" target="_blank" rel="noopener">View library &nearr;</a></div>
            <p class="library-admin-note">Upload PDFs, office documents, ebooks, presentations or audiobooks. Draft resources stay private. Resource files are limited to 32 MB.</p>
            <form id="library-form" enctype="multipart/form-data">
                <input type="hidden" name="original_slug">
                <div class="form-grid library-form-grid">
                    <label>Title<input name="title" maxlength="180" required></label>
                    <label>Section<select name="category" required><option value="documents">Documents</option><option value="presentations">Presentations</option><option value="ebooks">Ebooks</option><option value="audiobooks">Audiobooks</option></select></label>
                    <label>Author or source<input name="author" maxlength="180"></label>
                    <label>Subject or class<input name="subject" maxlength="120" placeholder="e.g. Mathematics, JHS"></label>
                    <label class="span-two">Search tags<input name="tags" maxlength="360" placeholder="e.g. algebra, BECE, revision"></label>
                    <label class="span-two">Description<textarea name="description" rows="3" maxlength="2000"></textarea></label>
                    <label>PDF page count<input name="page_count" type="number" min="1" max="10000" step="1" placeholder="Optional"></label>
                    <label>PDF thumbnail page<input name="thumbnail_page" type="number" min="1" max="10000" step="1" value="1"><small>Used when no cover image is uploaded. Defaults to page 1.</small></label>
                    <label class="span-two">Table of contents<textarea name="contents" rows="6" maxlength="6000" placeholder="Break of structure | 3&#10;Volume at the order block | 4"></textarea><small>For PDFs, add one entry per line as Section title | PDF page number. Leave blank to hide the contents list.</small></label>
                    <label class="span-two">Resource file<input name="resource" type="file" accept=".pdf,.docx,.odt,.txt,.pptx,.odp,.epub,.mp3,.m4a,.ogg,.wav"><small id="library-file-help">Choose a file. Supported formats depend on the selected section.</small></label>
                    <label class="span-two">Cover image (optional)<input name="cover" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP, up to 3 MB.</small></label>
                    <label>Publication status<select name="status"><option value="draft">Draft</option><option value="published">Published</option></select></label>
                    <div class="library-form-actions"><button type="submit" class="primary" id="library-save">Save resource</button><button type="button" id="library-cancel" hidden>Cancel editing</button></div>
                </div>
            </form>
            <div class="studio-filters library-filters"><label class="search-label">Search resources<input type="search" id="library-search" placeholder="Search title, subject or author"></label><label>Section<select id="library-category"><option value="">All sections</option><option value="documents">Documents</option><option value="presentations">Presentations</option><option value="ebooks">Ebooks</option><option value="audiobooks">Audiobooks</option></select></label><label>Status<select id="library-status"><option value="">All statuses</option><option value="published">Published</option><option value="draft">Draft</option></select></label><button type="button" id="library-reload" aria-label="Refresh library" title="Refresh library">&#8635;</button></div>
            <div class="table-scroll"><table><thead><tr><th>Resource</th><th>Section</th><th>File</th><th>Status</th><th>Updated</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody id="library-body"><tr><td colspan="6">Loading resources...</td></tr></tbody></table></div>
            <section class="library-reports"><div class="studio-heading"><h2>Reader reports</h2><button type="button" id="library-reports-reload" aria-label="Refresh reader reports" title="Refresh reader reports">&#8635;</button></div><div class="table-scroll"><table><thead><tr><th>Document</th><th>Reason</th><th>Details</th><th>Reported</th><th>Status</th><th>Action</th></tr></thead><tbody id="library-reports-body"><tr><td colspan="6">Loading reports...</td></tr></tbody></table></div></section>
        </section>
        <?php elseif ($adminView === 'homepage'): ?>
        <?php require __DIR__ . '/admin-homepage.php'; ?>
        <?php elseif ($adminView === 'footer'): ?>
        <section class="studio-content footer-manager">
            <div class="studio-heading"><div><p class="eyebrow">SITE NAVIGATION</p><h1>Footer links</h1><p>Manage the links shown across the academy home, coding lessons, school syllabuses, past questions and library.</p></div><button type="button" id="footer-add-link">Add link</button></div>
            <div class="footer-manager-help">Choose a page from the destination list or enter a custom address. Each link has a section heading and label. Use the arrows to control order; hidden links will not appear to learners.</div>
            <div id="footer-links-list" class="footer-links-list" aria-live="polite"><p>Loading footer links...</p></div>
            <section class="footer-preview-section" aria-labelledby="footer-preview-title"><div class="footer-preview-heading"><div><p class="eyebrow">LIVE PREVIEW</p><h2 id="footer-preview-title">Footer preview</h2></div><div class="footer-preview-themes" role="group" aria-label="Preview theme"><button type="button" data-preview-theme="light" aria-pressed="true">Light</button><button type="button" data-preview-theme="dark" aria-pressed="false">Dark</button></div></div><div id="footer-preview" class="footer-preview" data-preview-theme="light" data-brand-icon="<?= $escape(kb_brand_icon_url()); ?>" aria-live="polite"></div></section>
            <div class="footer-manager-actions"><span id="footer-save-state" role="status">Loading...</span><button type="button" class="primary" id="footer-save" disabled>Save footer</button></div>
        </section>
        <?php elseif ($adminView === 'users'): ?>
        <section class="studio-content"><div class="studio-heading"><div><p class="eyebrow">ACADEMY ACCOUNTS</p><h1>People</h1></div><span id="people-count"></span></div><div class="studio-filters"><label class="search-label">Search people<input type="search" id="people-search" placeholder="Search name or email"></label></div><div class="table-scroll"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Account status</th><th>Joined</th><th>Actions</th></tr></thead><tbody id="people-body"><tr><td colspan="6">Loading accounts...</td></tr></tbody></table></div></section>
        <?php elseif ($adminView === 'enrollments'): ?>
        <section class="studio-content">
            <div class="studio-heading"><h1>Enrollments</h1></div>
            <form id="enrollment-form" class="form-grid">
                <label>Student email<input name="email" type="email" required list="enrollment-people"><datalist id="enrollment-people"></datalist></label>
                <label>Paid course<select name="course" id="enrollment-course" required></select></label>
                <label class="check"><input type="checkbox" required> Payment confirmed / access approved</label>
                <button type="submit" class="primary">Grant enrollment</button>
            </form>
            <div class="table-scroll"><table><thead><tr><th>Student</th><th>Course</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead><tbody id="enrollments-body"><tr><td colspan="5">Loading enrollments...</td></tr></tbody></table></div>
        </section>
        <?php else: ?>
        <section class="studio-content account-content"><div class="studio-heading"><div><p class="eyebrow">YOUR PROFILE</p><h1>Account</h1></div></div><form id="account-form" class="account-form"><label>Full name<input name="name" value="<?= $escape($adminUser['name']); ?>" minlength="2" autocomplete="name" required></label><label>Email<input name="email" type="email" value="<?= $escape($adminUser['email']); ?>" autocomplete="email" required></label><h2>Change password</h2><label>Current password<input name="current_password" type="password" autocomplete="current-password"></label><label>New password<input name="new_password" type="password" minlength="8" autocomplete="new-password"></label><label>Confirm new password<input name="confirm_password" type="password" minlength="8" autocomplete="new-password"></label><button class="primary" type="submit">Save account</button></form></section>
        <?php endif; ?>
    </main>
</div>
<?php if (!in_array($adminView, ['school', 'education', 'library', 'homepage', 'activity', 'backups'], true)): ?>
<dialog id="new-course"><form data-action="create_course"><div class="dialog-heading"><h2>New course</h2><button type="button" data-close aria-label="Close">&times;</button></div><label>Title<input name="title" required data-title></label><label>URL name<input name="slug" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required data-slug></label><label>Category<input name="category" value="Frontend" required></label><label>Description<textarea name="description" rows="3"></textarea></label><div class="dialog-actions"><button type="button" data-close>Cancel</button><button type="submit" class="primary">Create draft</button></div></form></dialog>
<dialog id="new-lesson"><form data-action="create_topic"><div class="dialog-heading"><h2>New lesson</h2><button type="button" data-close aria-label="Close">&times;</button></div><label>Title<input name="title" required data-title></label><label>URL name<input name="slug" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required data-slug></label><label>Section<select name="section_slug" id="new-lesson-section"></select></label><label id="new-section-label">New section title<input name="section_title"></label><label>Parent lesson<select name="parent_slug" id="new-lesson-parent"><option value="">None</option></select></label><div class="dialog-actions"><button type="button" data-close>Cancel</button><button type="submit" class="primary">Create lesson</button></div></form></dialog>
<dialog id="settings"><form data-action="save_course"><div class="dialog-heading"><h2>Course settings</h2><button type="button" data-close aria-label="Close">&times;</button></div><label>Title<input name="title" required></label><label>Category<input name="category" required></label><label>Description<textarea name="description" rows="3"></textarea></label><div class="form-grid"><label>Difficulty<select name="difficulty"><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select></label><label>Estimated hours<input name="estimated_hours" type="number" min="0"></label></div><label class="check"><input name="is_active" type="checkbox"> Published</label><div class="dialog-actions"><button type="button" data-close>Cancel</button><button type="submit" class="primary">Save settings</button></div></form></dialog>
<dialog id="remove-confirm"><form data-action="delete_topic"><div class="dialog-heading"><h2>Remove lesson?</h2><button type="button" data-close aria-label="Close">&times;</button></div><p id="remove-description"></p><p>It will leave the course outline. Its files will be retained.</p><div class="dialog-actions"><button type="button" data-close>Cancel</button><button type="submit" class="danger">Remove lesson</button></div></form></dialog>
<?php endif; ?>
</body>
</html>
