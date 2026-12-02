<?php
require_once __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error' => 'Method not allowed'], 405);
$user = require_login();
if ($user['role'] === 'school_head') {
    json_out(db()->query('SELECT id, section_name, grade_level, created_at FROM sections ORDER BY grade_level, section_name')->fetchAll());
}
$s = db()->prepare('SELECT id, section_name, grade_level, created_at FROM sections WHERE id = ?');
$s->execute([(int)$user['section_id']]);
json_out($s->fetchAll());
