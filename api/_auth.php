<?php
declare(strict_types=1);
require_once __DIR__ . '/_db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('BASALUMINA_SESSION');
    session_start();
}

function current_user(): ?array {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}
function require_login(): array {
    $u = current_user();
    if (!$u) json_out(['error' => 'Authentication required'], 401);
    return $u;
}
function require_teacher(): array {
    $u = require_login();
    if ($u['role'] !== 'reading_teacher') json_out(['error' => 'Reading teacher role required'], 403);
    return $u;
}
function require_school_head(): array {
    $u = require_login();
    if ($u['role'] !== 'school_head') json_out(['error' => 'School head role required'], 403);
    return $u;
}
function require_section_access(array $user, int $sectionId): void {
    if ($user['role'] === 'school_head') return;
    if ((int)($user['section_id'] ?? 0) !== $sectionId) json_out(['error' => 'You may only access your assigned section'], 403);
}
function pupil_section_id(int $pupilId): ?int {
    $s = db()->prepare('SELECT section_id FROM pupils WHERE id = ?');
    $s->execute([$pupilId]);
    $v = $s->fetchColumn();
    return $v === false ? null : (int)$v;
}
