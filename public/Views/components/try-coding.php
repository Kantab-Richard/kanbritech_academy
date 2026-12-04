<dialog class="kb-coding-dialog" id="kb-coding-dialog" aria-labelledby="kb-coding-title">
    <div class="kb-coding-shell">
        <header class="kb-coding-header">
            <button type="button" class="kb-coding-icon" data-coding-close title="Back to lesson" aria-label="Back to lesson">&larr;</button>
            <h2 id="kb-coding-title">Try Coding</h2>
            <button type="button" class="kb-coding-icon" data-coding-close title="Close editor" aria-label="Close editor">&times;</button>
        </header>
        <div class="kb-coding-actions">
            <div role="tablist" aria-label="Code language" class="kb-coding-tabs">
                <button type="button" role="tab" id="kb-code-html-tab" aria-selected="true" aria-controls="kb-code-html-panel" data-code-tab="html">HTML</button>
                <button type="button" role="tab" id="kb-code-css-tab" aria-selected="false" aria-controls="kb-code-css-panel" tabindex="-1" data-code-tab="css">CSS</button>
                <button type="button" role="tab" id="kb-code-js-tab" aria-selected="false" aria-controls="kb-code-js-panel" tabindex="-1" data-code-tab="js">JavaScript</button>
            </div>
            <div class="kb-coding-commands">
                <button type="button" class="kb-coding-reset" data-coding-reset>Reset</button>
                <button type="button" class="kb-try-button" data-coding-run>Run</button>
            </div>
        </div>
        <div class="kb-coding-workspace">
            <div class="kb-coding-editors">
                <?php foreach (['html' => 'HTML', 'css' => 'CSS', 'js' => 'JavaScript'] as $language => $label): ?>
                    <div class="kb-coding-panel" id="kb-code-<?= $language; ?>-panel" role="tabpanel" aria-labelledby="kb-code-<?= $language; ?>-tab"<?= $language === 'html' ? '' : ' hidden'; ?>>
                        <textarea aria-label="<?= $label; ?> code" data-code-editor="<?= $language; ?>" spellcheck="false" autocapitalize="off" autocomplete="off" wrap="off"></textarea>
                    </div>
                <?php endforeach; ?>
            </div>
            <section class="kb-coding-result" aria-label="Code result">
                <h3>Result</h3>
                <iframe title="Your code result" data-coding-preview sandbox="allow-scripts allow-forms" referrerpolicy="no-referrer"></iframe>
            </section>
        </div>
        <p class="kb-coding-status" data-coding-status role="status" aria-live="polite"></p>
    </div>
</dialog>
