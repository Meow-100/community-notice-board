<?php
/** System settings (table `settings`). */

function settings_all(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = [];
        foreach (db_all('SELECT setting_key, setting_value, value_type, description FROM settings ORDER BY id') as $r) {
            $cache[$r['setting_key']] = $r;
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) ? $all[$key]['setting_value'] : $default;
}

function setting_flag(string $key): bool
{
    return setting($key) === '1';
}

/** File extensions residents/managers may upload: the setting, limited to the formats the server can verify. */
function allowed_upload_types(): array
{
    $configured = array_filter(array_map('trim', explode(',', strtolower(setting('allowed_file_types', 'pdf,jpg,jpeg,png')))));
    return array_values(array_intersect($configured, ['pdf', 'jpg', 'jpeg', 'png']));
}

function settings_public(): array
{
    return [
        'site_name' => setting('site_name', APP_NAME), 'contact_email' => setting('contact_email'), 'contact_phone' => setting('contact_phone'),
        'notices_per_page' => (int)setting('notices_per_page', '9'), 'allow_registration' => setting_flag('allow_registration'),
        'comment_moderation' => setting_flag('comment_moderation'), 'max_upload_mb' => (int)setting('max_upload_mb', '5'),
        'allowed_file_types' => allowed_upload_types(),
    ];
}

function settings_list(): array
{
    return array_values(settings_all(true));
}

/** $values = $_POST['settings'] (key => value). Unknown keys are ignored. */
function settings_save(array $admin, $values): void
{
    if (!is_array($values)) {
        validation_fail(['settings' => 'No settings were sent.']);
    }
    $errors = [];
    $clean = [];
    $ranges = ['notices_per_page' => [3, 50], 'max_upload_mb' => [1, 20]];
    foreach (settings_all(true) as $key => $s) {
        if (!array_key_exists($key, $values) || !is_string($values[$key])) {
            continue;
        }
        $v = trim($values[$key]);
        $field = "settings[$key]";
        if ($s['value_type'] === 'bool') {
            if ($v !== '0' && $v !== '1') { $errors[$field] = 'Invalid value.'; }
        } elseif ($s['value_type'] === 'int') {
            [$lo, $hi] = $ranges[$key] ?? [1, 1000];
            if (!preg_match('/^\d{1,6}$/', $v) || (int)$v < $lo || (int)$v > $hi) { $errors[$field] = "Enter a whole number from $lo to $hi."; }
        } elseif ($v === '' || text_len($v) > 500) {
            $errors[$field] = 'This value is required (up to 500 characters).';
        } elseif ($key === 'contact_email' && !valid_email($v)) {
            $errors[$field] = 'Enter a valid email address.';
        } elseif ($key === 'allowed_file_types') {
            $v = strtolower(preg_replace('/\s+/', '', $v));
            foreach (explode(',', $v) as $ext) {
                if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) { $errors[$field] = 'Allowed types: pdf, jpg, jpeg, png.'; break; }
            }
        }
        $clean[$key] = $v;
    }
    if ($errors) {
        validation_fail($errors);
    }
    foreach ($clean as $key => $v) {
        db_exec('UPDATE settings SET setting_value = :v, updated_by = :u WHERE setting_key = :k AND setting_value <> :v2',
            ['v' => $v, 'u' => (int)$admin['id'], 'k' => $key, 'v2' => $v]);
    }
    settings_all(true);
    audit_log((int)$admin['id'], 'settings.update', 'setting', null, 'Updated system settings');
}
