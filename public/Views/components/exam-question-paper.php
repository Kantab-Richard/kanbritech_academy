<?php $questionPaper = $paper['question_paper']; $isObjectivePaper = $paperType === 'objectives'; ?>
<article class="exam-structured-paper" aria-label="<?= $escape($year . ' ' . $paperTitle . ' questions'); ?>">
    <?php if ($isObjectivePaper): ?><h2 class="exam-paper-format-title">OBJECTIVE TEST</h2><?php else: ?>
    <div class="exam-paper-introduction">
        <p><strong><?= count($questionPaper['questions']); ?> questions</strong></p>
        <?php if (!empty($questionPaper['instructions'])): ?><p><?= kb_exam_inline($questionPaper['instructions']); ?></p><?php endif; ?>
        <?php if (!empty($questionPaper['source_note'])): ?><p class="exam-import-note"><?= $escape($questionPaper['source_note']); ?></p><?php endif; ?>
    </div>
    <nav class="exam-question-index" aria-label="Jump to question">
        <?php foreach ($questionPaper['questions'] as $question): ?><a href="#question-<?= $question['number']; ?>" aria-label="Question <?= $question['number']; ?>"><?= $question['number']; ?></a><?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if (!empty($questionPaper['overview'])): ?><p class="exam-paper-overview"><?= $escape($questionPaper['overview']); ?></p><?php endif; ?>
    <section class="exam-view-controls" data-exam-view-controls aria-label="Question display options" data-question-count="<?= count($questionPaper['questions']); ?>">
        <div class="exam-view-toggle" role="group" aria-label="Question view">
            <button type="button" data-exam-mode="all" aria-pressed="true">All questions</button>
            <button type="button" data-exam-mode="step" aria-pressed="false">One at a time</button>
        </div>
    </section>
    <?php $previousSection = null; $previousContext = null; ?>
    <?php foreach ($questionPaper['questions'] as $question): ?>
        <div class="exam-question-step" data-exam-step>
        <?php $showSectionHeading = !empty($question['section']) && $question['section'] !== $previousSection; ?>
        <?php if (!empty($question['section'])): ?>
            <?php $previousSection = $question['section']; $paperSection = $questionPaper['sections'][$previousSection] ?? []; ?>
            <header class="exam-theory-section exam-step-section" data-repeat="<?= $showSectionHeading ? 'false' : 'true'; ?>"<?= $showSectionHeading ? '' : ' hidden'; ?>><h3><?= $escape($paperSection['title'] ?? 'Section ' . $previousSection); ?><?= isset($paperSection['marks']) ? ' · ' . (int) $paperSection['marks'] . ' marks' : ''; ?></h3><?php if (!empty($paperSection['instructions'])): ?><p><?= $escape($paperSection['instructions']); ?></p><?php endif; ?></header>
        <?php endif; ?>
        <?php $showReadingContext = !empty($question['context']) && $question['context'] !== $previousContext && isset($questionPaper['contexts'][$question['context']]); ?>
        <?php if (!empty($question['context']) && isset($questionPaper['contexts'][$question['context']])): ?>
            <?php $previousContext = $question['context']; $readingContext = $questionPaper['contexts'][$previousContext]; ?>
            <section class="exam-reading-context exam-step-context" data-repeat="<?= $showReadingContext ? 'false' : 'true'; ?>" aria-label="<?= $escape($readingContext['title']); ?>"<?= $showReadingContext ? '' : ' hidden'; ?>><h3><?= $escape($readingContext['title']); ?></h3><p><?= kb_exam_inline($readingContext['text']); ?></p></section>
        <?php endif; ?>
        <section class="exam-question" id="question-<?= $question['number']; ?>" data-exam-question="<?= $question['number']; ?>">
            <h3 class="exam-question-number"><span class="sr-only">Question </span><?= (int) ($question['display_number'] ?? $question['number']); ?>.</h3>
            <div class="exam-question-card">
            <?php if ($question['prompt'] !== ''): ?><p class="exam-question-prompt"><?= kb_exam_inline($question['prompt']); ?></p><?php endif; ?>
            <?php if (!empty($question['table']['headers']) && !empty($question['table']['rows'])): ?>
                <div class="exam-question-table-wrap"><table class="exam-question-table"><thead><tr><?php foreach ($question['table']['headers'] as $heading): ?><th scope="col"><?= kb_exam_inline((string) $heading); ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($question['table']['rows'] as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= kb_exam_inline((string) $cell); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
            <?php endif; ?>
            <?php if (!empty($question['diagram'])): ?>
                <?php $diagramUrl = kb_exam_diagram_url($question['diagram']['src'] ?? null); ?>
                <?php if ($diagramUrl): ?><figure class="exam-question-diagram"><img src="<?= $escape($diagramUrl); ?>" alt="<?= $escape((string) ($question['diagram']['alt'] ?? 'Diagram for question ' . $question['number'])); ?>" loading="lazy"></figure><?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($question['options'])): ?>
                <fieldset class="exam-answer-choices"><legend class="sr-only">Answer choices for question <?= (int) ($question['display_number'] ?? $question['number']); ?></legend>
                    <?php foreach ($question['options'] as $letter => $option): ?>
                        <label class="exam-answer-choice"><span class="exam-option-letter"><?= $escape($letter); ?>.</span><input type="radio" name="exam-<?= $escape($exam['slug'] . '-' . $subject['slug'] . '-' . $year . '-' . $question['number']); ?>" value="<?= $escape($letter); ?>"><span><?= kb_exam_inline($option); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <?php $canMark = isset($question['answer'], $question['options'][$question['answer']]) && empty($question['marking_unavailable']); ?>
                <div class="exam-question-actions">
                    <button type="button" class="exam-mark-button" data-exam-mark<?= $canMark ? ' data-answer="' . $escape($question['answer']) . '"' : ' disabled'; ?>>Mark</button>
                    <button type="button" class="exam-solution-button" data-exam-solution aria-expanded="false" aria-controls="solution-<?= $question['number']; ?>"<?= empty($question['solution']) ? ' disabled' : ''; ?>>Solution</button>
                </div>
                <?php if (!$canMark): ?><p class="exam-question-note"><?= $escape($question['marking_unavailable'] ?? 'An answer key has not been added for this question.'); ?></p><?php endif; ?>
                <p class="exam-mark-feedback" data-exam-feedback role="status" aria-live="polite" hidden></p>
                <div class="exam-solution-panel" id="solution-<?= $question['number']; ?>" hidden>
                    <?php if ($canMark): ?><p><strong>Correct answer: <?= $escape($question['answer']); ?>.</strong> <?= kb_exam_inline($question['options'][$question['answer']]); ?></p><?php endif; ?>
                    <p><?= kb_exam_inline((string) ($question['solution'] ?? '')); ?></p>
                </div>
            <?php endif; ?>
            <?php if (empty($question['options']) && (!empty($question['answer']) || !empty($question['solution']))): ?>
                <details class="exam-solution-panel exam-theory-guidance"><summary>Suggested answer and marking guidance</summary>
                    <?php if (!empty($question['answer'])): ?><p><strong>Suggested answer:</strong> <?= kb_exam_inline((string) $question['answer']); ?></p><?php endif; ?>
                    <?php if (!empty($question['solution'])): ?><p><?= kb_exam_inline((string) $question['solution']); ?></p><?php endif; ?>
                </details>
            <?php endif; ?>
            <?php if (!empty($question['parts'])): ?><?= kb_exam_parts($question['parts']); ?><?php endif; ?>
            <?php if (!empty($question['note'])): ?><p class="exam-question-note"><?= $escape($question['note']); ?></p><?php endif; ?>
            </div>
        </section>
        </div>
    <?php endforeach; ?>
    <div class="exam-paper-footer">
        <?php if ($isObjectivePaper && (!empty($questionPaper['instructions']) || !empty($questionPaper['source_note']))): ?><details class="exam-paper-information"><summary>Paper information · <?= count($questionPaper['questions']); ?> questions</summary><?php if (!empty($questionPaper['instructions'])): ?><p><?= kb_exam_inline((string) $questionPaper['instructions']); ?></p><?php endif; ?><?php if (!empty($questionPaper['source_note'])): ?><p><?= $escape((string) $questionPaper['source_note']); ?></p><?php endif; ?></details><?php endif; ?>
        <nav class="exam-step-navigation" data-exam-step-navigation aria-label="Question navigation" hidden>
            <p data-exam-progress aria-live="polite">Question 1 of <?= count($questionPaper['questions']); ?></p>
            <div>
                <button type="button" data-exam-previous disabled>Previous</button>
                <button type="button" data-exam-next>Next</button>
            </div>
        </nav>
        <p class="exam-step-result" data-exam-step-result role="status" aria-live="polite" hidden></p>
    </div>
    <?php if (!empty($questionPaper['attribution'])): ?><p class="exam-paper-attribution"><?= $escape($questionPaper['attribution']); ?></p><?php endif; ?>
</article>
