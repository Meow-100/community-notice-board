<?php
/** Small reusable helpers shared by every page. */

/** Escape text for HTML output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute URL path to a project page, e.g. url('notices.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Menu definitions per role. Key = used to highlight the active item. */
function sidebar_items(string $role): array
{
    $common = ['profile' => ['Profile', 'bi-person-circle', 'profile.php']];
    if ($role === 'admin') {
        return [
            'dashboard'     => ['Dashboard', 'bi-speedometer2', 'admin/dashboard.php'],
            'users'         => ['Users', 'bi-people', 'admin/manage-users.php'],
            'notices'       => ['Notices', 'bi-megaphone', 'admin/manage-notices.php'],
            'create-notice' => ['New notice', 'bi-plus-circle', 'manager/create-notice.php'],
            'categories'    => ['Categories', 'bi-tags', 'admin/manage-categories.php'],
            'comments'      => ['Comments', 'bi-chat-dots', 'admin/manage-comments.php'],
            'settings'      => ['Settings', 'bi-gear', 'admin/settings.php'],
            'audit'         => ['Audit logs', 'bi-clipboard-data', 'admin/audit-logs.php'],
            'backup'        => ['Backup', 'bi-database-down', 'admin/backup.php'],
        ] + $common;
    }
    if ($role === 'manager') {
        return [
            'dashboard'     => ['Dashboard', 'bi-speedometer2', 'manager/dashboard.php'],
            'notices'       => ['My notices', 'bi-megaphone', 'manager/manage-notices.php'],
            'create-notice' => ['New notice', 'bi-plus-circle', 'manager/create-notice.php'],
            'categories'    => ['Categories', 'bi-tags', 'manager/manage-categories.php'],
            'comments'      => ['Comments', 'bi-chat-dots', 'manager/manage-comments.php'],
        ] + $common;
    }
    return [
        'dashboard'     => ['Dashboard', 'bi-speedometer2', 'user/dashboard.php'],
        'bookmarks'     => ['Bookmarks', 'bi-bookmark-heart', 'user/bookmarks.php'],
        'notifications' => ['Notifications', 'bi-bell', 'user/notifications.php'],
    ] + $common;
}

/** Heading block used at the top of dashboard pages. $actions is trusted HTML built by the page. */
function page_header(string $title, string $subtitle = '', string $actions = ''): void
{
    echo '<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4"><div>'
        . '<h1 class="h3 mb-1">' . e($title) . '</h1>'
        . ($subtitle !== '' ? '<p class="text-muted mb-0">' . e($subtitle) . '</p>' : '')
        . '</div>' . ($actions !== '' ? '<div class="d-flex gap-2 flex-wrap">' . $actions . '</div>' : '') . '</div>';
}

/**
 * Renders one labelled form control. Field names are the API parameter names (see docs/api.md).
 * Options: type, id, required, placeholder, help, value, autocomplete, maxlength, minlength, pattern, min, max, rows,
 *          readonly, feedback (validation message), toggle (show/hide button for passwords), col (wrapper class).
 */
function form_field(string $name, string $label, array $o = []): void
{
    $type = $o['type'] ?? 'text';
    $id   = $o['id'] ?? $name;
    $attr = '';
    foreach (['placeholder', 'autocomplete', 'maxlength', 'minlength', 'pattern', 'min', 'max', 'rows', 'step'] as $k) {
        if (isset($o[$k])) {
            $attr .= ' ' . $k . '="' . e($o[$k]) . '"';
        }
    }
    if (!empty($o['required'])) { $attr .= ' required'; }
    if (!empty($o['readonly'])) { $attr .= ' readonly'; }
    $value    = isset($o['value']) ? e($o['value']) : '';
    $feedback = e($o['feedback'] ?? 'Please check this field.');
    echo '<div class="' . e($o['col'] ?? 'mb-3') . '"><label class="form-label" for="' . e($id) . '">' . e($label)
        . (!empty($o['required']) ? ' <span class="text-danger" aria-hidden="true">*</span>' : '') . '</label>';
    if ($type === 'textarea') {
        echo '<textarea class="form-control" id="' . e($id) . '" name="' . e($name) . '"' . $attr . '>' . $value . '</textarea>';
    } elseif (!empty($o['toggle'])) {
        echo '<div class="input-group"><input class="form-control" type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . $value . '"' . $attr . '>'
            . '<button class="btn btn-outline-secondary" type="button" data-toggle-password="#' . e($id) . '" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>'
            . '<div class="invalid-feedback">' . $feedback . '</div></div>';
        echo (isset($o['help']) ? '<div class="form-text">' . e($o['help']) . '</div>' : '') . '</div>';
        return;
    } else {
        echo '<input class="form-control" type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . $value . '"' . $attr . '>';
    }
    echo '<div class="invalid-feedback">' . $feedback . '</div>';
    if (isset($o['help'])) { echo '<div class="form-text">' . e($o['help']) . '</div>'; }
    echo '</div>';
}
