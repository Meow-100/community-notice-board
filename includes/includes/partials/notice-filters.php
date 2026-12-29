<?php /** Filter bar shared by notices.php and search.php. $advanced adds date range inputs. */ ?>
<form id="filterForm" class="card filter-bar mb-4" role="search" aria-label="Filter notices">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg">
            <label class="form-label" for="q">Search</label>
            <div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input class="form-control" type="search" id="q" name="q" placeholder="Search titles and messages" maxlength="100" autocomplete="off"></div>
        </div>
        <div class="col-6 col-lg-2"><label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id"><option value="">All categories</option></select></div>
        <div class="col-6 col-lg-2"><label class="form-label" for="priority">Priority</label>
            <select class="form-select" id="priority" name="priority"><option value="">Any priority</option><option value="urgent">Urgent</option><option value="important">Important</option><option value="normal">Normal</option></select></div>
        <?php if (!empty($advanced)): ?>
            <div class="col-6 col-lg-2"><label class="form-label" for="from">Published from</label><input class="form-control" type="date" id="from" name="from"></div>
            <div class="col-6 col-lg-2"><label class="form-label" for="to">Published to</label><input class="form-control" type="date" id="to" name="to"></div>
        <?php endif; ?>
        <div class="col-6 col-lg-2"><label class="form-label" for="sort">Sort by</label>
            <select class="form-select" id="sort" name="sort"><option value="newest">Newest first</option><option value="oldest">Oldest first</option><option value="priority">Priority</option><option value="views">Most viewed</option></select></div>
        <div class="col-6 col-lg-auto d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Apply</button><button class="btn btn-outline-secondary" type="button" id="clearFilters">Clear</button></div>
    </div>
</form>
