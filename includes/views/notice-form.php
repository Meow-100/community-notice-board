<?php
dash_start(['title' => $editing ? 'Edit notice' : 'New notice', 'page' => 'notice-form', 'active' => $editing ? 'notices' : 'create-notice']);
page_header($editing ? 'Edit notice' : 'Create a notice', 'Residents see published notices between the publish and expiry dates.', '<a class="btn btn-outline-secondary" href="' . e(url($user['role'] === 'admin' ? 'admin/manage-notices.php' : 'manager/manage-notices.php')) . '"><i class="bi bi-arrow-left"></i> Back to list</a>');
?>
<form id="noticeForm" data-ajax data-api="notices/save.php" enctype="multipart/form-data" novalidate>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="card mb-4"><div class="card-body">
            <div data-form-alert class="d-none"></div>
            <input type="hidden" name="id" value="">
            <?php form_field('title', 'Title', ['required' => true, 'maxlength' => 150, 'minlength' => 3, 'placeholder' => 'e.g. Water supply interruption in Block A', 'feedback' => 'Enter a title of 3 to 150 characters.']); ?>
            <div class="mb-3"><label class="form-label" for="body">Message <span class="text-danger" aria-hidden="true">*</span></label>
                <textarea class="form-control" id="body" name="body" rows="9" required minlength="10" maxlength="5000" placeholder="Write the full notice. Line breaks are kept."></textarea>
                <div class="invalid-feedback">Write at least 10 characters.</div><div class="d-flex justify-content-end char-count mt-1"><span id="bodyCount">0</span>/5000</div></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label" for="category_id">Category <span class="text-danger" aria-hidden="true">*</span></label><select class="form-select" id="category_id" name="category_id" required></select><div class="invalid-feedback">Choose a category.</div></div>
                <div class="col-md-6 mb-3"><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="normal">Normal</option><option value="important">Important</option><option value="urgent">Urgent</option></select></div>
            </div>
        </div></div>
        <div class="card"><div class="card-header">Attachments</div><div class="card-body">
            <div id="existingAttachments"></div>
            <label class="form-label" for="attachmentInput">Add files</label>
            <input class="form-control" type="file" id="attachmentInput" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            <div class="form-text" id="uploadHelp"></div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-4"><div class="card-header">Publishing</div><div class="card-body">
            <div class="mb-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="draft">Draft (hidden)</option><option value="published">Published</option><option value="archived">Archived (hidden)</option></select></div>
            <?php form_field('publish_at', 'Publish at', ['type' => 'datetime-local', 'help' => 'Leave empty to publish immediately.']); ?>
            <?php form_field('expires_at', 'Expires at', ['type' => 'datetime-local', 'help' => 'Optional. The notice disappears after this time.']); ?>
            <input type="hidden" name="comments_enabled" value="1">
            <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" role="switch" id="comments_enabled_box" checked><label class="form-check-label" for="comments_enabled_box">Allow comments</label></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-circle"></i> Save notice</button>
        </div></div>
        <div class="sticky-preview"><div class="small text-muted mb-2 fw-semibold text-uppercase">Live preview</div>
            <article class="card notice-card" id="previewCard" aria-label="Preview of the notice"><div class="card-body"></div></article></div>
    </div>
</div>
</form>
<?php dash_end(); ?>
