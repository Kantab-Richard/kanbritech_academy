<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
require dirname(__DIR__, 2) . '/public/includes/exams.php';
$check = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$catalogue = kb_exam_catalogue()['waec']['subjects'];
$expected = [
    'mathematics' => ['objectives' => 50],
    'physics' => ['objectives' => 50, 'theory' => 12],
    'chemistry' => ['objectives' => 50, 'theory' => 5],
    'social-studies' => ['objectives' => 50],
    'english' => ['objectives' => 110],
];
foreach ($expected as $subject => $papers) {
    foreach ($papers as $type => $count) {
        $paper = $catalogue[$subject]['years']['2026'][$type]['question_paper'];
        $check(count($paper['questions']) === $count, "$subject $type: complete question count");
        $numbers = array_column($paper['questions'], 'number');
        $check(count(array_unique($numbers)) === $count, "$subject: unique question and radio identifiers");
        foreach ($paper['questions'] as $q) {
            if ($type === 'objectives') {
                $check(array_keys($q['options']) === ['A', 'B', 'C', 'D'], "$subject {$q['number']}: four choices");
                $check(!empty($q['solution']), "$subject {$q['number']}: explanation or review reason");
                $check(!empty($q['marking_unavailable']) || isset($q['options'][$q['answer'] ?? '']), "$subject {$q['number']}: valid answer or explicit marking exclusion");
            }
            if (isset($q['diagram'])) $check(kb_exam_diagram_url($q['diagram']['src']) !== null, "$subject {$q['number']}: local figure exists");
            if (isset($q['context'])) $check(isset($paper['contexts'][$q['context']]), "$subject {$q['number']}: reading extract exists");
            if (isset($q['table'])) {
                foreach ($q['table']['rows'] as $row) $check(count($row) === count($q['table']['headers']), "$subject {$q['number']}: complete table rows");
            }
            $check(!str_contains(kb_exam_inline($q['prompt']), '\\u{'), "$subject: underline tokens rendered");
        }
    }
}
$math = $catalogue['mathematics']['years']['2026']['objectives']['question_paper']['questions'];
$check($math[16]['answer'] === 'B' && $math[17]['answer'] === 'D', 'Restored geometry supports the answers 4 cm and 17.3 cm.');
$check($math[35]['answer'] === 'C' && !isset($math[35]['marking_unavailable']), 'Scanned pie chart resolves the earlier conflicting data.');
$check(kb_exam_question_file('waec/mathematics/2026/objectives-previous-import.json') !== null, 'Earlier Mathematics import is preserved.');
$english = $catalogue['english']['years']['2026']['objectives']['question_paper'];
$alternatives = array_values(array_filter($english['questions'], static fn(array $q): bool => isset($q['display_number'])));
$check(count($alternatives) === 30 && array_column($alternatives, 'display_number') === range(51, 80), 'All African Literature alternatives retain their printed numbers.');
$check(count($english['contexts']) === 22, 'All shared extracts and prescribed works are represented.');
$check(str_contains(kb_exam_inline('\\u{<script>unsafe</script>}'), '<u>&lt;script&gt;'), 'Underlined content is escaped.');
$check(!str_contains(json_encode($catalogue), '0060904317'), 'Candidate index number is excluded from imported content.');
echo "PASS: 310 objective questions, 17 theory questions, alternative numbering, extracts, tables, local diagrams, review exclusions and preserved earlier content.\n";
