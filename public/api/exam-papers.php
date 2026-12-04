<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/education-library.php';
require_once dirname(__DIR__) . '/includes/exams.php';
require_once dirname(__DIR__) . '/includes/admin-audit.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');

function kb_exam_paper_write(string $path, string $contents): void
{
    $temporary = tempnam(dirname($path), '.exam-paper-');
    if (!$temporary || file_put_contents($temporary, $contents, LOCK_EX) === false) throw new RuntimeException('Could not write the paper file.');
    if (!rename($temporary, $path)) { @unlink($temporary); throw new RuntimeException('Could not publish the paper file.'); }
}

function kb_exam_normalize_parts(mixed $parts, int $depth = 0): array
{
    if (!is_array($parts) || $depth > 4 || count($parts) > 40) throw new InvalidArgumentException('Question subparts must be a list with at most four levels.');
    $normalized = [];
    foreach (array_values($parts) as $part) {
        if (!is_array($part) || !is_string($part['label'] ?? null) || !is_string($part['text'] ?? null)) throw new InvalidArgumentException('Each subpart needs a label and question text.');
        $label = trim($part['label']); $text = trim($part['text']);
        if ($label === '' || strlen($label) > 32 || $text === '' || strlen($text) > 12000) throw new InvalidArgumentException('Each subpart needs a short label and text under 12,000 characters.');
        $item = ['label' => $label, 'text' => $text];
        if (isset($part['parts'])) $item['parts'] = kb_exam_normalize_parts($part['parts'], $depth + 1);
        $normalized[] = $item;
    }
    return $normalized;
}

function kb_exam_normalize_table(mixed $table): array
{
    if (!is_array($table) || !is_array($table['headers'] ?? null) || !is_array($table['rows'] ?? null) || count($table['headers']) < 1 || count($table['headers']) > 20 || count($table['rows']) > 40) throw new InvalidArgumentException('Question tables need up to 20 headings and 40 rows.');
    $headers = [];
    foreach ($table['headers'] as $cell) {
        if (!is_string($cell) || strlen($cell) > 500) throw new InvalidArgumentException('Table headings must be text under 500 characters.');
        $headers[] = $cell;
    }
    $rows = [];
    foreach ($table['rows'] as $row) {
        if (!is_array($row) || count($row) !== count($headers)) throw new InvalidArgumentException('Each table row must match its heading count.');
        foreach ($row as $cell) if (!is_string($cell) || strlen($cell) > 500) throw new InvalidArgumentException('Table cells must be text under 500 characters.');
        $rows[] = array_values($row);
    }
    $result = ['headers' => $headers, 'rows' => $rows];
    if (isset($table['caption'])) {
        if (!is_string($table['caption']) || strlen($table['caption']) > 500) throw new InvalidArgumentException('Table caption must be text under 500 characters.');
        $result['caption'] = $table['caption'];
    }
    return $result;
}

function kb_exam_diagram_upload(array $upload): array
{
    if (in_array($upload['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('The diagram exceeds the upload limit. Choose an image smaller than 4 MB.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) throw new InvalidArgumentException('Choose a diagram image to upload.');
    if (filesize($upload['tmp_name']) > 4 * 1024 * 1024) throw new InvalidArgumentException('Choose an image smaller than 4 MB.');
    $image = @getimagesize($upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$image || !isset($extensions[$mime]) || ($image['mime'] ?? '') !== $mime || $image[0] > 8000 || $image[1] > 8000 || $image[0] * $image[1] > 25000000) throw new InvalidArgumentException('Upload a valid JPG, PNG or WebP image up to 8000 pixels per side and 25 megapixels.');
    $relative = '/assets/images/past-questions/diagrams/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $directory = dirname(__DIR__) . '/assets/images/past-questions/diagrams';
    kb_ensure_directory($directory);
    $assetRoot = realpath(dirname(__DIR__) . '/assets/images/past-questions');
    $realDirectory = realpath($directory);
    if (!$assetRoot || !$realDirectory || !str_starts_with($realDirectory . DIRECTORY_SEPARATOR, $assetRoot . DIRECTORY_SEPARATOR)) throw new RuntimeException('Diagram storage is outside the public exam image directory.');
    $destination = dirname(__DIR__) . $relative;
    kb_audit_watch('files', 'education.upload_exam_diagram', $relative, static fn (): ?array => kb_audit_file_snapshot($destination));
    if (!move_uploaded_file($upload['tmp_name'], $destination)) throw new RuntimeException('Unable to store the diagram image.');
    if (!chmod($destination, 0644)) { @unlink($destination); throw new RuntimeException('Unable to set public image permissions.'); }
    kb_audit_finish(true);
    return ['src' => $relative];
}

function kb_exam_admin_papers(array $catalogue): array
{
    $papers = [];
    $root = realpath(kb_content_path('past-questions'));
    if (!$root) return [];
    foreach ($catalogue['exams'] ?? [] as $examSlug => $exam) {
        foreach ($exam['subjects'] ?? [] as $subjectSlug => $subject) {
            foreach ($subject['years'] ?? [] as $year => $yearPapers) {
                $versionGroups = [];
                foreach (['school', 'private'] as $version) if (is_array($yearPapers[$version] ?? null)) $versionGroups[$version] = $yearPapers[$version];
                if (isset($yearPapers['objectives']) || isset($yearPapers['theory'])) $versionGroups['school'] = array_replace($versionGroups['school'] ?? [], array_intersect_key($yearPapers, ['objectives' => true, 'theory' => true]));
                if (is_array($yearPapers['unspecified'] ?? null)) $versionGroups['school'] = array_replace($versionGroups['school'] ?? [], $yearPapers['unspecified']);
                foreach ($versionGroups as $version => $versionPapers) foreach (['objectives', 'theory'] as $type) {
                    $entry = $versionPapers[$type] ?? null;
                    $relative = is_array($entry) ? ($entry['questions_file'] ?? '') : '';
                    if (!is_string($relative) || $relative === '' || str_contains($relative, '..') || str_contains($relative, '\\')) continue;
                    $path = realpath($root . DIRECTORY_SEPARATOR . $relative);
                    if (!$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || is_link($root . DIRECTORY_SEPARATOR . $relative)) continue;
                    $paper = json_decode((string) file_get_contents($path), true);
                    if (!is_array($paper) || !is_array($paper['questions'] ?? null)) continue;
                    $papers[] = ['exam' => (string) $examSlug, 'subject' => (string) $subjectSlug, 'year' => (string) $year, 'version' => (string) $version, 'type' => $type, 'file' => 'past-questions/' . $relative, 'title' => (string) ($paper['title'] ?? strtoupper((string) $examSlug) . ' ' . $year . ' ' . ($subject['title'] ?? $subjectSlug) . ' ' . ucfirst($type)), 'status' => !array_key_exists('is_active', $entry) || $entry['is_active'] ? 'published' : 'draft', 'instructions' => (string) ($paper['instructions'] ?? ''), 'questions' => $paper['questions']];
                }
            }
        }
    }
    usort($papers, static function (array $a, array $b): int {
        foreach (['exam', 'subject'] as $key) { $order = strcmp($a[$key], $b[$key]); if ($order !== 0) return $order; }
        $yearOrder = (int) $b['year'] <=> (int) $a['year'];
        if ($yearOrder !== 0) return $yearOrder;
        $versionOrder = strcmp($a['version'], $b['version']);
        return $versionOrder !== 0 ? $versionOrder : strcmp($a['type'], $b['type']);
    });
    return $papers;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $cataloguePath = kb_content_path('past-questions/catalogue.json');
    $raw = json_decode((string) file_get_contents($cataloguePath), true);
    kb_json_response(['success' => true, 'exams' => kb_exam_catalogue(), 'files' => kb_education_files(), 'papers' => is_array($raw) ? kb_exam_admin_papers($raw) : []]);
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }

if (($_POST['action'] ?? '') === 'upload_diagram') {
    kb_require_csrf(is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null, true);
    try { kb_json_response(['success' => true, 'image' => kb_exam_diagram_upload($_FILES['image'] ?? [])]); }
    catch (InvalidArgumentException $error) { kb_json_response(['success' => false, 'message' => $error->getMessage()], 422); }
    catch (Throwable $error) { error_log('Past question diagram upload failed: ' . $error->getMessage()); kb_json_response(['success' => false, 'message' => 'The diagram could not be uploaded. Check that image storage is writable, then try again.'], 500); }
}

$input = kb_request_input();
kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);
$lock = null;
$paperPath = null;
$paperWritten = false;
$originalPaperText = null;
$auditStarted = false;
try {
    $examSlug = $input['exam'] ?? null;
    $subjectSlug = $input['subject'] ?? null;
    $year = $input['year'] ?? null;
    $version = $input['version'] ?? 'school';
    $type = $input['type'] ?? null;
    $questions = $input['questions'] ?? null;
    $editFile = $input['edit_file'] ?? '';
    $status = $input['status'] ?? 'draft';
    if (!is_string($examSlug) || !preg_match('/^[a-z0-9-]+$/D', $examSlug) || !is_string($subjectSlug) || !preg_match('/^[a-z0-9-]+$/D', $subjectSlug)) throw new InvalidArgumentException('Choose an exam and subject.');
    if (!is_string($year) || !preg_match('/^\d{4}$/D', $year)) throw new InvalidArgumentException('Enter a four-digit paper year.');
    if (!is_string($version) || !in_array($version, ['school', 'private'], true)) throw new InvalidArgumentException('Choose School or Private.');
    if (!is_string($type) || !in_array($type, ['objectives', 'theory'], true)) throw new InvalidArgumentException('Choose Objectives or Theory.');
    if (!is_string($status) || !in_array($status, ['draft', 'published'], true)) throw new InvalidArgumentException('Choose Draft or Published.');
    if (!is_string($editFile)) throw new InvalidArgumentException('Invalid paper selection.');
    if (!is_array($questions) || !$questions || count($questions) > 200) throw new InvalidArgumentException('Add between 1 and 200 questions.');

    $normalizedQuestions = [];
    $usedNumbers = [];
    foreach (array_values($questions) as $index => $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Each question needs a prompt.');
        $prompt = $item['prompt'] ?? null;
        if (!is_string($prompt)) throw new InvalidArgumentException('Every question needs a text prompt.');
        $prompt = trim($prompt);
        if ($prompt === '' || strlen($prompt) > 12000) throw new InvalidArgumentException('Every question needs a prompt under 12,000 characters.');
        $number = $item['number'] ?? ($index + 1);
        if (!is_int($number) || $number < 1 || isset($usedNumbers[$number])) throw new InvalidArgumentException('Question numbers must be unique positive whole numbers.');
        $usedNumbers[$number] = true;
        $question = ['number' => $number, 'prompt' => $prompt];
        if (isset($item['display_number'])) {
            if (!is_int($item['display_number']) || $item['display_number'] < 1) throw new InvalidArgumentException('Printed question numbers must be positive whole numbers.');
            $question['display_number'] = $item['display_number'];
        }
        foreach (['section', 'context', 'note', 'marking_unavailable'] as $textField) if (isset($item[$textField])) {
            if (!is_string($item[$textField]) || strlen($item[$textField]) > 4000) throw new InvalidArgumentException('Question notes and labels must be text under 4,000 characters.');
            $question[$textField] = $item[$textField];
        }
        if (isset($item['parts'])) $question['parts'] = kb_exam_normalize_parts($item['parts']);
        if (isset($item['table'])) $question['table'] = kb_exam_normalize_table($item['table']);
        $options = [];
        if (isset($item['options']) && !is_array($item['options'])) throw new InvalidArgumentException('Question choices must be a list.');
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $option = $item['options'][$letter] ?? '';
            if (!is_string($option)) throw new InvalidArgumentException('Answer choices must be text.');
            $option = trim($option);
            if ($option !== '') $options[$letter] = $option;
        }
        if ($type === 'objectives') {
            if (count($options) < 2) throw new InvalidArgumentException('Objective questions need at least two answer choices.');
            $question['options'] = $options;
            $answer = $item['answer'] ?? '';
            if (!is_string($answer) || ($answer !== '' && !isset($options[$answer]))) throw new InvalidArgumentException('Choose a correct answer that exists in the options.');
            if ($answer !== '') $question['answer'] = $answer;
        } else {
            $answer = $item['answer'] ?? '';
            if (!is_string($answer)) throw new InvalidArgumentException('Suggested answers must be text.');
            if (trim($answer) !== '') $question['answer'] = trim($answer);
        }
        if (isset($item['diagram']) && $item['diagram'] !== null) {
            if (!is_array($item['diagram']) || !is_string($item['diagram']['src'] ?? null) || !kb_exam_diagram_url($item['diagram']['src'])) throw new InvalidArgumentException('Question ' . ($index + 1) . ' has an invalid diagram. Upload the image again.');
            $alt = $item['diagram']['alt'] ?? '';
            if (!is_string($alt) || trim($alt) === '' || strlen($alt) > 300) throw new InvalidArgumentException('Add alternative text for question ' . ($index + 1) . ' diagram (up to 300 characters).');
            $question['diagram'] = ['src' => $item['diagram']['src'], 'alt' => trim($alt)];
        }
        $solution = $item['solution'] ?? '';
        if (!is_string($solution) || strlen($solution) > 12000) throw new InvalidArgumentException('Explanations must be text under 12,000 characters.');
        if (trim($solution) !== '') $question['solution'] = trim($solution);
        $normalizedQuestions[] = $question;
    }

    $instructions = $input['instructions'] ?? '';
    if (!is_string($instructions) || strlen($instructions) > 4000) throw new InvalidArgumentException('Instructions must be text under 4,000 characters.');
    $cataloguePath = kb_content_path('past-questions/catalogue.json');
    $catalogueRoot = realpath(kb_content_path('past-questions'));
    if (!$catalogueRoot || !is_file($cataloguePath) || is_link($cataloguePath)) throw new RuntimeException('Past-question catalogue is unavailable.');
    $lockPath = kb_storage_path('cache/education-write.lock');
    kb_ensure_directory(dirname($lockPath));
    $lock = fopen($lockPath, 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Unable to lock educational content. Try again.');

    $catalogueText = file_get_contents($cataloguePath);
    $catalogueData = is_string($catalogueText) ? json_decode($catalogueText, true, 64, JSON_THROW_ON_ERROR) : null;
    if (!is_array($catalogueData) || !isset($catalogueData['exams'][$examSlug]['subjects'][$subjectSlug])) throw new InvalidArgumentException('That exam subject is not in the catalogue.');
    $subject =& $catalogueData['exams'][$examSlug]['subjects'][$subjectSlug];
    $subject['years'] ??= [];
    if (!is_array($subject['years'])) throw new InvalidArgumentException('The selected subject has an invalid year list.');
    $subject['years'][$year] ??= [];
    if (!is_array($subject['years'][$year])) throw new InvalidArgumentException('The selected year has invalid paper data.');
    $yearPapers =& $subject['years'][$year];
    $isEdit = $editFile !== '';
    $sourceVersion = null;
    $sourceLegacyEntry = false;
    if ($isEdit) {
        $existingEntry = null;
        if (is_array($yearPapers[$type] ?? null) && ($yearPapers[$type]['questions_file'] ?? null) === $editFile) {
            $existingEntry = $yearPapers[$type]; $sourceVersion = 'school'; $sourceLegacyEntry = true;
        }
        foreach (['school', 'private'] as $storedVersion) {
            $storedEntry = $yearPapers[$storedVersion][$type] ?? null;
            if (is_array($storedEntry) && ($storedEntry['questions_file'] ?? null) === $editFile) {
                $existingEntry = $storedEntry; $sourceVersion = $storedVersion; $sourceLegacyEntry = false; break;
            }
        }
        if (!is_array($existingEntry)) throw new InvalidArgumentException('That paper is no longer available for editing. Reload the page and try again.');
        if ($sourceVersion !== $version) {
            $destinationEntry = $yearPapers[$version][$type] ?? null;
            if ($version === 'school' && is_array($yearPapers[$type] ?? null)) $destinationEntry = $yearPapers[$type];
            if (is_array($destinationEntry)) throw new InvalidArgumentException('A paper of this type already exists for that version.');
        }
        $relativePaper = $editFile;
        if (str_contains($relativePaper, '..') || str_contains($relativePaper, '\\') || !str_starts_with($relativePaper, $examSlug . '/' . $subjectSlug . '/' . $year . '/')) throw new InvalidArgumentException('The selected paper path is invalid.');
    } else {
        $legacySchoolEntry = $version === 'school' && !isset($yearPapers['school'][$type]) && is_array($yearPapers[$type] ?? null);
        $existingEntry = $legacySchoolEntry ? $yearPapers[$type] : ($yearPapers[$version][$type] ?? null);
        if ($existingEntry !== null) throw new InvalidArgumentException('That year and paper type already exist. Choose it from Edit existing paper.');
        $relativePaper = $examSlug . '/' . $subjectSlug . '/' . $year . '/' . $version . '/' . $type . '.json';
    }
    $paperPath = $catalogueRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePaper);
    $existingPath = realpath($paperPath);
    if ($isEdit && (!$existingPath || !str_starts_with($existingPath, $catalogueRoot . DIRECTORY_SEPARATOR) || !is_file($existingPath) || is_link($paperPath))) throw new InvalidArgumentException('The paper file cannot be edited.');
    if (!$isEdit && (file_exists($paperPath) || is_link($paperPath))) throw new InvalidArgumentException('A file already exists for this paper.');
    $paperMetadata = [];
    if ($isEdit) {
        $previousPaper = json_decode((string) file_get_contents($existingPath), true);
        if (is_array($previousPaper)) foreach (['source_note', 'overview', 'attribution', 'sections', 'contexts'] as $field) if (array_key_exists($field, $previousPaper)) $paperMetadata[$field] = $previousPaper[$field];
    }
    $paper = array_replace($paperMetadata, ['title' => strtoupper($examSlug) . ' ' . $subject['title'] . ' ' . kb_exam_version_label($version, $year) . ' ' . ucfirst($type), 'instructions' => trim($instructions), 'questions' => $normalizedQuestions]);
    $paperText = json_encode($paper, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    $updatedEntry = array_replace(is_array($existingEntry) ? $existingEntry : [], ['questions_file' => $relativePaper, 'is_active' => $status === 'published']);
    if ($isEdit && $sourceVersion !== $version) {
        if ($sourceLegacyEntry) unset($yearPapers[$type]);
        else {
            unset($yearPapers[$sourceVersion][$type]);
            if (empty($yearPapers[$sourceVersion])) unset($yearPapers[$sourceVersion]);
        }
    }
    if ($isEdit && $sourceLegacyEntry && $version === 'school') $yearPapers[$type] = $updatedEntry;
    else { $yearPapers[$version] ??= []; $yearPapers[$version][$type] = $updatedEntry; }
    $newCatalogueText = json_encode($catalogueData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;

    $auditStarted = true;
    kb_audit_watch('files', $isEdit ? 'education.update_exam_paper' : 'education.create_exam_paper', 'content/past-questions/' . $relativePaper, static fn (): array => ['catalogue' => kb_audit_file_snapshot($cataloguePath), 'paper' => kb_audit_file_snapshot($paperPath)]);
    kb_ensure_directory(dirname($paperPath));
    $paperDirectory = realpath(dirname($paperPath));
    if (!$paperDirectory || !str_starts_with($paperDirectory . DIRECTORY_SEPARATOR, $catalogueRoot . DIRECTORY_SEPARATOR)) throw new RuntimeException('The paper folder is outside the content directory.');
    if ($isEdit) $originalPaperText = file_get_contents($paperPath);
    kb_exam_paper_write($paperPath, $paperText);
    $paperWritten = true;
    kb_education_validate('past-questions/catalogue.json', $newCatalogueText);
    kb_ensure_directory(kb_storage_path('backups/education'));
    $backupFolder = kb_storage_path('backups/education');
    $stamp = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6));
    if (file_put_contents($backupFolder . DIRECTORY_SEPARATOR . $stamp . '-catalogue.json', $catalogueText, LOCK_EX) === false) throw new RuntimeException('Could not back up the catalogue.');
    if (is_string($originalPaperText) && file_put_contents($backupFolder . DIRECTORY_SEPARATOR . $stamp . '-paper.json', $originalPaperText, LOCK_EX) === false) throw new RuntimeException('Could not back up the previous paper.');
    try { kb_exam_paper_write($cataloguePath, $newCatalogueText); }
    catch (Throwable $error) {
        if ($isEdit && is_string($originalPaperText)) kb_exam_paper_write($paperPath, $originalPaperText); else @unlink($paperPath);
        $paperWritten = false;
        throw $error;
    }
    kb_audit_finish(true);
    $auditStarted = false;
    kb_json_response(['success' => true, 'file' => 'past-questions/' . $relativePaper, 'url' => kb_exam_url($examSlug, $subjectSlug, $year, $type, $version), 'status' => $status, 'message' => ($isEdit ? 'Past paper updated' : 'Past paper created') . ($status === 'published' ? ' and published.' : ' as a draft. It is hidden from learners until published.')]);
} catch (UnexpectedValueException $error) {
    if ($paperWritten && is_string($paperPath)) { if (is_string($originalPaperText)) kb_exam_paper_write($paperPath, $originalPaperText); else @unlink($paperPath); }
    if ($auditStarted) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $error) {
    if ($paperWritten && is_string($paperPath)) { if (is_string($originalPaperText)) kb_exam_paper_write($paperPath, $originalPaperText); else @unlink($paperPath); }
    if ($auditStarted) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    if ($paperWritten && is_string($paperPath)) { try { if (is_string($originalPaperText)) kb_exam_paper_write($paperPath, $originalPaperText); else @unlink($paperPath); } catch (Throwable) {} }
    if ($auditStarted) { try { kb_audit_finish(false); } catch (Throwable) {} }
    error_log('Past paper save failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'The paper could not be saved. Check that content and storage folders are writable, then try again.'], 500);
} finally {
    if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); }
}
