<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';

function required_string(array $data, string $key, int $max, string $label): string {
    $value = trim((string)($data[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $max) json_out(['error' => "$label is required (max $max characters)"], 422);
    return $value;
}
function valid_date(string $date): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
function ensure_teacher_for_pupil(array $user, int $pupilId): void {
    $sectionId = pupil_section_id($pupilId);
    if ($sectionId === null) json_out(['error' => 'Pupil not found'], 404);
    require_section_access($user, $sectionId);
}
function ensure_assessment_teacher(int $teacherId): void {
    $s = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'reading_teacher'");
    $s->execute([$teacherId]);
    if (!$s->fetch()) json_out(['error' => 'Assessment teacher must be an existing reading teacher'], 422);
}
function duplicate_assessment(int $pupilId, string $type, ?int $excludeId = null): bool {
    $sql = 'SELECT id FROM assessments WHERE pupil_id = ? AND assessment_type = ?';
    $args = [$pupilId, $type];
    if ($excludeId !== null) { $sql .= ' AND id <> ?'; $args[] = $excludeId; }
    $s = db()->prepare($sql . ' LIMIT 1');
    $s->execute($args);
    return (bool)$s->fetch();
}

function ensure_section_exists(int $sectionId): void {
    $st = db()->prepare('SELECT id FROM sections WHERE id = ?');
    $st->execute([$sectionId]);
    if (!$st->fetch()) json_out(['error' => 'Section not found'], 422);
}
