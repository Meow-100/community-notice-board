<?php
/** Notice categories (table `categories`). */

function slugify(string $s): string
{
    $s = strtolower(str_replace('&', 'and', $s));
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return $s === '' ? 'category' : substr($s, 0, 60);
}

function categories_list(bool $manage): array
{
    $count = $manage
        ? '(SELECT COUNT(*) FROM notices n WHERE n.category_id = c.id)'
        : '(SELECT COUNT(*) FROM notices n WHERE n.category_id = c.id AND ' . NOTICE_VISIBLE . ')';
    $rows = db_all("SELECT c.id, c.name, c.slug, c.description, c.colour, c.is_active, $count AS notice_count FROM categories c"
        . ($manage ? '' : ' WHERE c.is_active = 1') . ' ORDER BY c.name');
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['is_active'] = (int)$r['is_active'];
        $r['notice_count'] = (int)$r['notice_count'];
    }
    return $rows;
}

/** Creates (no id) or updates (id). Returns true when created. */
function categories_save(array $user, array $in): bool
{
    $id = in_int($in, 'id');
    $existing = null;
    if (in_str($in, 'id') !== '' && $id === null) {
        api_fail(404, 'Category not found.');
    }
    if ($id !== null) {
        $existing = db_one('SELECT id FROM categories WHERE id = :id', ['id' => $id]);
        if ($existing === null) {
            api_fail(404, 'Category not found.');
        }
    }
    $name = in_str($in, 'name');
    $desc = in_str($in, 'description');
    $colour = in_str($in, 'colour');
    $active = in_flag($in, 'is_active');
    $errors = [];
    if (text_len($name) < 2 || text_len($name) > 60) { $errors['name'] = 'Enter a name of 2 to 60 characters.'; }
    elseif (db_val('SELECT 1 FROM categories WHERE name = :n AND id <> :id', ['n' => $name, 'id' => $id ?? 0])) { $errors['name'] = 'A category with this name already exists.'; }
    if (text_len($desc) > 255) { $errors['description'] = 'Keep the description under 255 characters.'; }
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colour)) { $errors['colour'] = 'Choose a colour.'; }
    if ($errors) {
        validation_fail($errors);
    }
    if ($existing !== null) {
        db_exec('UPDATE categories SET name = :n, description = :d, colour = :c, is_active = :a WHERE id = :id',
            ['n' => $name, 'd' => $desc === '' ? null : $desc, 'c' => strtolower($colour), 'a' => $active, 'id' => $id]);
        audit_log((int)$user['id'], 'category.update', 'category', $id, 'Updated ' . $name);
        return false;
    }
    $base = slugify($name);
    $slug = $base;
    for ($i = 2; db_val('SELECT 1 FROM categories WHERE slug = :s', ['s' => $slug]); $i++) {
        $slug = substr($base, 0, 60) . '-' . $i;
    }
    $newId = db_insert('INSERT INTO categories (name, slug, description, colour, is_active, created_by) VALUES (:n, :s, :d, :c, :a, :u)',
        ['n' => $name, 's' => $slug, 'd' => $desc === '' ? null : $desc, 'c' => strtolower($colour), 'a' => $active, 'u' => (int)$user['id']]);
    audit_log((int)$user['id'], 'category.create', 'category', $newId, 'Created ' . $name);
    return true;
}

function categories_delete(array $user, array $in): void
{
    $id = in_int($in, 'id');
    $c = $id === null ? null : db_one('SELECT id, name FROM categories WHERE id = :id', ['id' => $id]);
    if ($c === null) {
        api_fail(404, 'Category not found.');
    }
    $used = (int)db_val('SELECT COUNT(*) FROM notices WHERE category_id = :id', ['id' => $id]);
    if ($used > 0) {
        api_fail(409, '"' . $c['name'] . '" is used by ' . $used . ' notice' . ($used > 1 ? 's' : '') . '. Deactivate it instead, or move those notices first.');
    }
    try {
        db_exec('DELETE FROM categories WHERE id = :id', ['id' => $id]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // a notice was added at the same moment
            api_fail(409, '"' . $c['name'] . '" is now in use and cannot be deleted.');
        }
        throw $e;
    }
    audit_log((int)$user['id'], 'category.delete', 'category', $id, 'Deleted ' . $c['name']);
}
