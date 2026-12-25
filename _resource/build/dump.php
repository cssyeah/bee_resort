<?php

/**
 * Bee Resort - writes the demo content of this site as installation/sql/mysql/custom.sql of the quickstart
 * (Joomla's installer runs that file after its own tables).
 *
 *     php _resource/build/dump.php > custom.sql
 */

define('_JEXEC', 1);
require dirname(__DIR__, 2) . '/configuration.php';
$c  = new JConfig();
$db = new mysqli($c->host, $c->user, $c->password, $c->db);
$db->set_charset('utf8mb4');

// Whole tables: their content replaces the one of a fresh site. Never users, sessions, logs or configuration.
$tables = [
    'extensions', 'assets', 'categories', 'fields_groups', 'fields', 'fields_categories', 'fields_values', 'content', 'content_frontpage', 'contact_details',
    'tags', 'contentitem_tag_map', 'ucm_base', 'ucm_content', 'workflow_associations', 'menu_types', 'menu', 'modules', 'modules_menu', 'template_styles',
];
// Values that belong to this site only.
$reset = ['checked_out' => null, 'checked_out_time' => null, 'created_by' => '0', 'modified_by' => '0', 'created_user_id' => '0', 'modified_user_id' => '0', 'hits' => '0', 'core_created_user_id' => '0', 'core_modified_user_id' => '0', 'core_hits' => '0', 'core_checked_out_user_id' => '0', 'core_checked_out_time' => null];

foreach ($tables as $table) {
    $null = [];

    foreach ($db->query("SHOW COLUMNS FROM `{$c->dbprefix}$table`") as $column) {
        $null[$column['Field']] = $column['Null'] === 'YES';
    }

    echo "DELETE FROM `#__$table`;\n";
    $rows = [];
    $cols = '';

    foreach ($db->query("SELECT * FROM `{$c->dbprefix}$table`") as $row) {
        foreach (array_intersect_key($reset, $row) as $name => $value) {
            $row[$name] = $null[$name] ? ($value === '0' ? '0' : null) : (string) ($value ?? '0');
        }

        // The automatic update key of this site.
        if ($table === 'extensions' && $row['element'] === 'com_joomlaupdate') {
            $row['params'] = json_encode(array_diff_key(json_decode($row['params'], true), ['update_token' => 1, 'autoupdate_status' => 1]));
        }

        $cols = '`' . implode('`, `', array_keys($row)) . '`';
        $rows[] = '(' . implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : "'" . $db->real_escape_string((string) $v) . "'", $row)) . ')';
    }

    foreach (array_chunk($rows, 40) as $chunk) {
        echo "INSERT INTO `#__$table` ($cols) VALUES\n", implode(",\n", $chunk), ";\n";
    }
}
