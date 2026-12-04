<section class="studio-content activity-content">
    <div class="studio-heading"><h1>Activity Log</h1><button type="button" id="activity-refresh" title="Refresh activity" aria-label="Refresh activity">&#8635;</button></div>
    <form id="activity-filters" class="activity-filters">
        <label>Search<input type="search" name="q" maxlength="100" placeholder="Admin, action or record"></label>
        <label>Storage<select name="source" aria-label="Storage"><option value="">All storage</option><option value="database">Database</option><option value="files">Content files</option></select></label>
        <label>Result<select name="outcome" aria-label="Result"><option value="">All results</option><option value="success">Changed</option><option value="unchanged">Unchanged</option><option value="failed">Failed</option><option value="partial">Partial change</option><option value="pending">Pending review</option></select></label>
        <label>From (UTC)<input type="date" name="from"></label><label>To (UTC)<input type="date" name="to"></label>
        <button type="submit">Apply filters</button><button type="reset">Reset</button>
    </form>
    <div class="table-scroll"><table class="activity-table"><thead><tr><th>When (UTC)</th><th>Administrator</th><th>Action / Record</th><th>Storage</th><th>Result</th><th>Details</th></tr></thead><tbody id="activity-rows"><tr><td colspan="6">Loading activity...</td></tr></tbody></table></div>
    <div class="activity-pagination"><span id="activity-count" role="status"></span><div><button type="button" id="activity-previous" title="Previous page" aria-label="Previous page" disabled>&larr;</button><span id="activity-page"></span><button type="button" id="activity-next" title="Next page" aria-label="Next page" disabled>&rarr;</button></div></div>
</section>
<dialog id="activity-details" class="activity-dialog" aria-labelledby="activity-title"><div class="dialog-heading"><h2 id="activity-title">Activity details</h2><button type="button" id="activity-close" title="Close details" aria-label="Close details">&times;</button></div><div id="activity-detail-body"></div></dialog>
