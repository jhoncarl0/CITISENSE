<?php
/*
 * CitiSense admin — "Download Summary" dialog (export_reports.php), shared by
 * Reports, Dashboard and Analytics. Open it with data-modal-open="downloadReportModal".
 *
 * $downloadAnalytics (optional): the Analytics filters on screen
 *   ["start_date" => …, "end_date" => …, "categoryID" => …, "statusID" => …, "label" => …]
 *   When set, the file has exactly the numbers of that view (no period choice).
 * $downloadDefaultPeriod (optional): the period chosen at first, e.g. "all" on the Dashboard.
 */
$downloadAnalytics = $downloadAnalytics ?? null;
$downloadDefaultPeriod = $downloadDefaultPeriod ?? "";
?>
<!-- DOWNLOAD SUMMARY -->
<div class="cs-modal" id="downloadReportModal" role="dialog" aria-modal="true" aria-labelledby="downloadTitle">
    <div class="cs-modal-dialog">
        <form id="downloadReportForm" action="export_reports.php" method="GET">
            <div class="cs-modal-header">
                <div>
                    <h2 id="downloadTitle">Download a summary</h2>
                    <p><?= $downloadAnalytics ? "Same numbers as the Analytics view on screen." : "Choose the time period and file type." ?></p>
                </div>
                <button type="button" class="cs-icon-btn" data-modal-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="cs-modal-body">
                <?php if ($downloadAnalytics): ?>
                    <input type="hidden" name="source" value="analytics">
                    <?php foreach (["start_date", "end_date", "categoryID", "statusID"] as $key): ?>
                        <input type="hidden" name="<?= $key ?>" value="<?= csEscape($downloadAnalytics[$key] ?? "") ?>">
                    <?php endforeach; ?>
                    <p class="cs-download-view"><i class="bi bi-funnel" aria-hidden="true"></i> <?= csEscape($downloadAnalytics["label"] ?? "") ?></p>
                <?php else: ?>
                    <div class="cs-field">
                        <label class="cs-label" for="reportPeriod">Time period</label>
                        <select id="reportPeriod" name="period" class="cs-select" required>
                            <option value="">Choose a period…</option>
                            <?php foreach ([
                                "all" => "All time (same as the Dashboard)",
                                "day" => "Today",
                                "3months" => "Last 3 months",
                                "6months" => "Last 6 months",
                                "year" => "Last 12 months",
                            ] as $value => $text): ?>
                                <option value="<?= $value ?>"<?= $downloadDefaultPeriod === $value ? " selected" : "" ?>><?= csEscape($text) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="cs-field">
                    <label class="cs-label" for="reportFormat">File type</label>
                    <select id="reportFormat" name="format" class="cs-select">
                        <option value="pdf">PDF (best for printing)</option>
                        <option value="docx">Word (can be edited)</option>
                        <option value="csv">CSV (for Excel)</option>
                    </select>
                </div>
            </div>
            <div class="cs-modal-footer">
                <button type="button" class="cs-btn cs-btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="cs-btn cs-btn-primary"><i class="bi bi-download" aria-hidden="true"></i> Download</button>
            </div>
        </form>
    </div>
</div>
<script>
/* Close the dialog once the download starts (the page stays where it is). */
(function () {
    const form = document.getElementById("downloadReportForm");
    if (!form || form.dataset.bound) return;
    form.dataset.bound = "1";
    form.addEventListener("submit", () => {
        setTimeout(() => {
            if (window.CitiSense) {
                window.CitiSense.closeModal("downloadReportModal");
                window.CitiSense.toast("Your file is being prepared. It will download shortly.", "info");
            }
        }, 150);
    });
})();
</script>
