<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/education.php';
require_once dirname(__DIR__) . '/includes/education-library.php';

kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = kb_education_file('school-subjects.json');
$raw = file_get_contents($path);
if ($raw === false) kb_json_response(['success' => false, 'message' => 'Unable to read the school catalogue.'], 500);
$current = json_decode($raw, true);
if (!is_array($current)) kb_json_response(['success' => false, 'message' => 'The school catalogue is invalid JSON.'], 500);

if ($method === 'GET') {
    kb_json_response([
        'success' => true,
        'revision' => hash('sha256', $raw),
        'groups' => kb_school_groups(),
        'subjects' => $current['subjects'] ?? [],
        'classes' => $current['classes'] ?? [],
    ]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = kb_request_input();
kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);

$hasLessons = static fn (mixed $sections): bool => is_array($sections) && $sections !== [];

try {
    if (($input['action'] ?? '') !== 'save') throw new InvalidArgumentException('Unknown school catalogue action.');
    if (!is_string($input['revision'] ?? null) || !hash_equals(hash('sha256', $raw), $input['revision'])) {
        kb_json_response(['success' => false, 'message' => 'The school catalogue changed. Reload it before saving.'], 409);
    }
    $submittedGroups = $input['groups'] ?? null;
    $submittedSubjects = $input['subjects'] ?? null;
    $submittedClasses = $input['classes'] ?? null;
    if (!is_array($submittedGroups) || !array_is_list($submittedGroups) || !is_array($submittedSubjects) || !$submittedSubjects || !is_array($submittedClasses)) {
        throw new InvalidArgumentException('Add at least one subject and check the class details.');
    }

    $groups = [];
    $classSlugs = [];
    $groupTitles = [];
    foreach ($submittedGroups as $submittedGroup) {
        if (!is_array($submittedGroup)) throw new InvalidArgumentException('Check the school level details.');
        $groupTitle = trim((string) ($submittedGroup['title'] ?? ''));
        if ($groupTitle === '' || mb_strlen($groupTitle) > 80) throw new InvalidArgumentException('School level names must be 1 to 80 characters.');
        $groupKey = mb_strtolower($groupTitle);
        if (isset($groupTitles[$groupKey])) throw new InvalidArgumentException('School level names must be unique.');
        $groupTitles[$groupKey] = true;
        if (!is_array($submittedGroup['classes'] ?? null) || !array_is_list($submittedGroup['classes'])) throw new InvalidArgumentException('Check the classes in each school level.');
        $classes = [];
        foreach ($submittedGroup['classes'] as $submittedClass) {
            if (!is_array($submittedClass)) throw new InvalidArgumentException('Check the class details.');
            $slug = trim((string) ($submittedClass['slug'] ?? ''));
            $title = trim((string) ($submittedClass['title'] ?? ''));
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || $title === '' || mb_strlen($title) > 80) throw new InvalidArgumentException('Class names must be 1 to 80 characters and have a valid URL key.');
            if (isset($classSlugs[$slug])) throw new InvalidArgumentException('Each class must have a unique URL key.');
            $classSlugs[$slug] = true;
            $classes[] = ['slug' => $slug, 'title' => $title];
        }
        if ($classes) $groups[] = ['title' => $groupTitle, 'classes' => $classes];
    }
    if (!$groups || !$classSlugs) throw new InvalidArgumentException('Keep at least one class in the school catalogue.');

    $subjects = [];
    foreach ($submittedSubjects as $slug => $subject) {
        if (!is_string($slug) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || !is_array($subject)) throw new InvalidArgumentException('Check the subject URL keys.');
        $title = trim((string) ($subject['title'] ?? ''));
        $icon = trim((string) ($subject['icon'] ?? ''));
        $color = trim((string) ($subject['color'] ?? '#2563eb'));
        if ($title === '' || mb_strlen($title) > 100 || $icon === '' || mb_strlen($icon) > 4 || !preg_match('/^#[a-f0-9]{6}$/iD', $color)) throw new InvalidArgumentException('Subjects need a name, a short icon and a valid color.');
        $subjects[$slug] = ['title' => $title, 'icon' => $icon, 'color' => strtoupper($color)];
    }
    if (!$subjects) throw new InvalidArgumentException('Keep at least one subject in the catalogue.');

    $classes = [];
    foreach (array_keys($classSlugs) as $classSlug) {
        $assigned = $submittedClasses[$classSlug] ?? [];
        if (!is_array($assigned) || !array_is_list($assigned)) throw new InvalidArgumentException('Check each class subject list.');
        $classes[$classSlug] = [];
        foreach (array_unique($assigned) as $subjectSlug) {
            if (!is_string($subjectSlug) || !isset($subjects[$subjectSlug])) throw new InvalidArgumentException('A class refers to a subject that does not exist.');
            $classes[$classSlug][] = $subjectSlug;
        }
    }

    $outlinePath = kb_education_file('school-outlines.json');
    $outline = json_decode((string) file_get_contents($outlinePath), true);
    if (!is_array($outline) || !is_array($outline['classes'] ?? null)) throw new RuntimeException('The school syllabus file could not be checked.');
    foreach ($outline['classes'] as $classSlug => $subjectData) {
        if (!isset($classSlugs[$classSlug]) && is_array($subjectData) && $hasLessons($subjectData)) {
            throw new InvalidArgumentException('This class still has syllabus lessons. Remove or move its lessons before deleting the class.');
        }
        if (!isset($classSlugs[$classSlug]) || !is_array($subjectData)) continue;
        foreach ($subjectData as $subjectSlug => $sections) {
            $assigned = in_array($subjectSlug, $classes[$classSlug] ?? [], true);
            if ((!isset($subjects[$subjectSlug]) || !$assigned) && $hasLessons($sections)) {
                throw new InvalidArgumentException('This class and subject still have syllabus lessons. Keep the assignment or move/remove those lessons first.');
            }
        }
    }
    foreach (array_keys($current['subjects'] ?? []) as $oldSubject) {
        if (isset($subjects[$oldSubject])) continue;
        foreach ($outline['classes'] as $subjectData) {
            if (is_array($subjectData) && $hasLessons($subjectData[$oldSubject] ?? [])) throw new InvalidArgumentException('This subject still has syllabus lessons. Keep it until those lessons are moved or removed.');
        }
    }
    $catalogue = $current;
    $catalogue['groups'] = $groups;
    $catalogue['subjects'] = $subjects;
    $catalogue['classes'] = $classes;
    $text = json_encode($catalogue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    kb_audit_watch('files', 'school.structure.update', 'content/school-subjects.json', static fn (): ?array => kb_audit_file_snapshot($path));
    $revision = kb_education_save('school-subjects.json', $text, $input['revision']);
    kb_json_response(['success' => true, 'revision' => $revision, 'message' => 'Classes and subjects saved. Existing syllabus content is preserved.']);
} catch (UnexpectedValueException $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 500);
}
