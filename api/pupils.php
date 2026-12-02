<?php
require_once __DIR__ . '/_rules.php';
$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

switch ($method) {
 case 'GET':
    $sql = 'SELECT p.*, s.section_name, s.grade_level FROM pupils p JOIN sections s ON s.id=p.section_id';
    $args = [];
    if ($user['role'] === 'reading_teacher') { $sql .= ' WHERE p.section_id = ?'; $args[] = (int)$user['section_id']; }
    if ($id) { $sql .= ($args ? ' AND' : ' WHERE') . ' p.id = ?'; $args[] = $id; }
    $sql .= ' ORDER BY p.last_name, p.first_name';
    $st = db()->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
    if ($id && !$rows) json_out(['error' => 'Pupil not found or not accessible'], 404);
    json_out($rows);
 case 'POST':
    $user = require_teacher(); $d = json_in();
    $section = (int)($d['section_id'] ?? $user['section_id']);
    require_section_access($user, $section); ensure_section_exists($section);
    $first = required_string($d, 'first_name', 100, 'First name');
    $last = required_string($d, 'last_name', 100, 'Last name');
    $gender = (string)($d['gender'] ?? 'undisclosed');
    if (!in_array($gender, ['female','male','other','undisclosed'], true)) json_out(['error'=>'Invalid gender'],422);
    $birth = trim((string)($d['birth_date'] ?? ''));
    if ($birth !== '' && !valid_date($birth)) json_out(['error'=>'birth_date must be YYYY-MM-DD'],422);
    $st = db()->prepare('INSERT INTO pupils (section_id, first_name, last_name, gender, birth_date) VALUES (?,?,?,?,?)');
    $st->execute([$section,$first,$last,$gender,$birth !== '' ? $birth : null]);
    json_out(['id'=>(int)db()->lastInsertId(),'message'=>'Pupil created'],201);
 case 'PUT':
    $user = require_teacher(); if (!$id) json_out(['error'=>'Missing id'],400);
    $st = db()->prepare('SELECT section_id FROM pupils WHERE id=?'); $st->execute([$id]); $old=$st->fetch();
    if (!$old) json_out(['error'=>'Pupil not found'],404); require_section_access($user,(int)$old['section_id']);
    $d=json_in(); $section=(int)($d['section_id'] ?? $old['section_id']); require_section_access($user,$section); ensure_section_exists($section);
    $first=required_string($d,'first_name',100,'First name'); $last=required_string($d,'last_name',100,'Last name');
    $gender=(string)($d['gender'] ?? 'undisclosed');
    if (!in_array($gender,['female','male','other','undisclosed'],true)) json_out(['error'=>'Invalid gender'],422);
    $birth=trim((string)($d['birth_date'] ?? '')); if($birth!==''&&!valid_date($birth)) json_out(['error'=>'birth_date must be YYYY-MM-DD'],422);
    $st=db()->prepare('UPDATE pupils SET section_id=?,first_name=?,last_name=?,gender=?,birth_date=? WHERE id=?');
    $st->execute([$section,$first,$last,$gender,$birth!==''?$birth:null,$id]); json_out(['message'=>'Pupil updated']);
 case 'DELETE':
    $user=require_teacher(); if(!$id) json_out(['error'=>'Missing id'],400);
    $st=db()->prepare('SELECT section_id FROM pupils WHERE id=?'); $st->execute([$id]); $old=$st->fetch();
    if(!$old) json_out(['error'=>'Pupil not found'],404); require_section_access($user,(int)$old['section_id']);
    db()->prepare('DELETE FROM pupils WHERE id=?')->execute([$id]); json_out(['message'=>'Pupil deleted']);
 default: header('Allow: GET, POST, PUT, DELETE'); json_out(['error'=>'Method not allowed'],405);
}
