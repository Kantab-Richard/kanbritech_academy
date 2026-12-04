<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
require dirname(__DIR__, 2) . '/public/includes/exams.php';
$check = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
foreach (['objectives' => 23, 'theory' => 8] as $type => $count) {
    $paper = kb_exam_catalogue()['waec']['subjects']['mathematics']['years']['2025'][$type];
    $questions = $paper['question_paper']['questions'];
    $check(count($questions) === $count, 'All supplied questions must be imported.');
    $check(array_column($questions, 'number') === range(1, $count), 'Question numbers must be complete and ordered.');
    $check($paper['source_url'] === '', 'Imported papers must not redirect to an external source.');
    foreach ($questions as $question) {
        if ($type === 'objectives') $check(array_keys($question['options']) === ['A', 'B', 'C', 'D'], 'Preserve all four answer choices.');
        if ($type === 'objectives') $check(isset($question['options'][$question['answer']]) && !empty($question['solution']), 'Each practice question needs a checked answer and worked explanation.');
        if (isset($question['diagram'])) $check(kb_exam_diagram_url($question['diagram']['src']) !== null, 'Every diagram must exist locally.');
        $check(!str_contains(kb_exam_inline($question['prompt']), '\\frac'), 'Fractions must render without raw tokens.');
    }
}
$objectivePaper = kb_exam_question_file('waec/mathematics/2025/objectives.json');
$check($objectivePaper['questions'][11]['options']['A'] === $objectivePaper['questions'][11]['options']['C'], 'Preserve the duplicated source choices instead of inventing a correction.');
$check(!empty($objectivePaper['questions'][11]['note']), 'Explain duplicated source choices.');
$check(!empty($objectivePaper['questions'][16]['marking_unavailable']), 'Do not automatically mark the ambiguous source question.');
$theoryPaper = kb_exam_question_file('waec/mathematics/2025/theory.json');
$check(count(array_filter($theoryPaper['questions'], static fn (array $question): bool => $question['section'] === 'A')) === 5, 'Theory Section A has five supplied questions.');
$check(count(array_filter($theoryPaper['questions'], static fn (array $question): bool => $question['section'] === 'B')) === 3, 'Do not invent missing Section B questions.');
$check(count($theoryPaper['questions'][7]['parts'][0]['parts']) === 2, 'Preserve Question 8 nested subparts.');
$check(kb_exam_question_file('../school-subjects.json') === null, 'Reject question files outside the archive.');
$check(kb_exam_diagram_url('https://example.com/diagram.png') === null, 'Only serve local imported diagrams.');
$html = kb_exam_inline('<script>alert(1)</script> \\frac{<img src=x>}{9} 2120\\sub{3} x\\sup{2}');
$check(!str_contains($html, '<script>') && !str_contains($html, '<img '), 'Question text and math tokens must be escaped.');
$check(str_contains($html, '<mfrac>') && str_contains($html, '<sub>3</sub>') && str_contains($html, '<sup>2</sup>'), 'Render fractions, subscripts and superscripts.');
echo "PASS: 23 objective questions, 8 theory questions, local diagrams, source fidelity, nested subparts and safe mathematics rendering.\n";
