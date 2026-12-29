<?php
dash_start(['title' => 'Categories', 'page' => 'manage-categories', 'active' => 'categories']);
page_header('Categories', 'Group notices so residents can find them. A category in use cannot be deleted; deactivate it instead.', '<button class="btn btn-primary" type="button" id="addCategory"><i class="bi bi-plus-lg"></i> New category</button>');
?>
<div class="card"><div class="table-responsive"><table class="table table-hover table-stack align-middle">
    <thead><tr><th>Category</th><th>Slug</th><th>Description</th><th>Notices</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody id="catBody"></tbody></table></div></div>

<div class="modal fade" id="catModal" tabindex="-1" aria-labelledby="catModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="catForm" data-ajax data-api="categories/save.php" novalidate>
    <div class="modal-header"><h2 class="modal-title h5" id="catModalTitle">New category</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <div data-form-alert class="d-none"></div>
        <input type="hidden" name="id" value="">
        <?php form_field('name', 'Name', ['required' => true, 'maxlength' => 60, 'minlength' => 2, 'id' => 'cat_name']); ?>
        <?php form_field('description', 'Description', ['type' => 'textarea', 'rows' => 2, 'maxlength' => 255, 'id' => 'cat_description']); ?>
        <div class="mb-3"><label class="form-label" for="cat_colour">Colour</label><input class="form-control form-control-color" type="color" id="cat_colour" name="colour" value="#0d6efd" required></div>
        <input type="hidden" name="is_active" value="1">
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="is_active_box" checked><label class="form-check-label" for="is_active_box">Active (visible to residents)</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save category</button></div>
</form></div></div>
<?php dash_end(); ?>
