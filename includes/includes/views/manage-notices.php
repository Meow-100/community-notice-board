<?php
$isAdmin = $user['role'] === 'admin';
dash_start(['title' => $isAdmin ? 'All notices' : 'My notices', 'page' => 'manage-notices', 'active' => 'notices']);
page_header($isAdmin ? 'All notices' : 'My notices', $isAdmin ? 'Every notice from every manager.' : 'Create, edit, archive and delete your notices.', '<a class="btn btn-primary" href="' . e(url('manager/create-notice.php')) . '"><i class="bi bi-plus-lg"></i> New notice</a>');
?>
<form id="filterForm" class="card filter-bar mb-3" role="search" aria-label="Filter notices"><div class="row g-3 align-items-end">
    <div class="col-12 col-lg"><label class="form-label" for="q">Search</label><input class="form-control" type="search" id="q" name="q" placeholder="Search titles and messages" maxlength="100"></div>
    <div class="col-6 col-lg-2"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All</option><option value="published">Published</option><option value="draft">Draft</option><option value="archived">Archived</option></select></div>
    <div class="col-6 col-lg-2"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id"><option value="">All</option></select></div>
    <div class="col-6 col-lg-2"><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="">Any</option><option value="urgent">Urgent</option><option value="important">Important</option><option value="normal">Normal</option></select></div>
    <div class="col-6 col-lg-auto"><button class="btn btn-outline-secondary w-100" type="button" id="clearFilters">Clear</button></div>
</div></form>
<p class="text-muted small" id="resultCount" aria-live="polite"></p>
<div class="card"><div class="table-responsive"><table class="table table-hover table-stack align-middle">
    <thead><tr><th>Notice</th><?php if ($isAdmin): ?><th>Author</th><?php endif; ?><th>Priority</th><th>Status</th><th>Published</th><th>Activity</th><th class="text-end">Actions</th></tr></thead>
    <tbody id="tableBody"></tbody></table></div></div>
<div class="mt-4" id="pager"></div>
<?php dash_end(); ?>
