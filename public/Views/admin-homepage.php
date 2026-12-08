<section class="studio-content home-banner-manager">
    <div class="studio-heading"><div><p class="eyebrow">LANDING PAGE</p><h1>Hero banner slides</h1><p>Manage the rotating banner at the top of the academy home page. Existing learning sections stay in place.</p></div><a class="button" href="/" target="_blank" rel="noopener">View home page &nearr;</a></div>
    <p class="home-banner-note">Use a transparent foreground PNG (recommended 900 × 1,200 px) for the learner or subject, plus a separate landscape background. Each image can be up to 8 MB.</p>
    <div class="home-slide-list" id="home-slide-list" aria-live="polite"><p>Loading banner slides…</p></div>
    <details class="home-slide-editor" id="home-slide-editor" open>
        <summary><span id="home-slide-form-title">Add a banner slide</span></summary>
        <form id="home-slide-form" enctype="multipart/form-data">
            <input type="hidden" name="id" value="">
            <div class="form-grid">
                <label>Category label<input name="eyebrow" maxlength="80" placeholder="CODING COURSES" required></label>
                <label>Title<input name="title" maxlength="100" placeholder="Learn to build for the web" required></label>
                <label class="span-two">Description<textarea name="description" rows="3" maxlength="360" placeholder="A short invitation to learn at Kanbritech Academy." required></textarea></label>
                <label>Button text<input name="button_label" maxlength="40" placeholder="Explore coding" required></label>
                <label>Button destination<input name="button_url" maxlength="260" placeholder="/coding" required></label>
                <label>Slide background<input name="image" type="file" accept="image/jpeg,image/png,image/webp"><small>Optional. Leave blank to keep the current background.</small></label>
                <label>Foreground cutout (transparent PNG)<input name="subject_image" type="file" accept="image/png"><small>Recommended 900 × 1,200 px. Leave blank to keep the current cutout.</small></label>
                <label class="home-slide-visible"><span>Visibility</span><span><input name="active" type="checkbox" checked> Show this slide on the home page</span></label>
            </div>
            <div class="home-slide-form-actions"><button type="submit" class="primary" id="home-slide-save">Add slide</button><button type="button" id="home-slide-cancel" hidden>Cancel editing</button><span id="home-slide-form-status" role="status" aria-live="polite"></span></div>
        </form>
    </details>
</section>
