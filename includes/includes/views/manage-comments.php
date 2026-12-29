<?php
$isAdmin = $user['role'] === 'admin';
dash_start(['title' => 'Comments', 'page' => 'manage-comments', 'active' => 'comments']);
page_header('Comment moderation', $isAdmin ? 'Comments on every notice.' : 'Comments on your notices. Hidden comments stay saved but residents cannot see them.');
?>
<form id="filterForm" class="mb-3" role="search" aria-label="Filter comments">
    <input type="hidden" name="status" value="">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div class="btn-group btn-group-responsive" role="group" aria-label="Filter by status">
            <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'hidden' => 'Hidden'] as $k => $l): ?>
                <button type="button" class="btn btn-outline-secondary" data-status="<?= e($k) ?>" aria-pressed="false"><?= e($l) ?> <span class="badge text-bg-light count">0</span></button>
            <?php endforeach; ?>
        </div>
        <div class="input-group" style="max-width:22rem"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input class="form-control" type="search" id="q" name="q" placeholder="Search comments" maxlength="100" aria-label="Search comments"></div>
    </div>
</form>
<p class="text-muted small" id="resultCount" aria-live="polite"></p>
<div class="card"><div class="table-responsive"><table class="table table-hover table-stack align-middle">
    <thead><tr><th>Comment</th><th>Author</th><th>Status</th><th>Posted</th><th class="text-end">Actions</th></tr></thead><tbody id="tableBody"></tbody></table></div></div>
<div class="mt-4" id="pager"></div>
<?php dash_end(); ?>
