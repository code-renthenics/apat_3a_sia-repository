<?php
require_once __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);
$data = json_in();
$username = trim((string)($data['username'] ?? ''));
$password = (string)($data['password'] ?? '');
if ($username === '' || $password === '') json_out(['error' => 'Username and password are required'], 422);
$stmt = db()->prepare('SELECT id, full_name, username, password_hash, role, section_id FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$row = $stmt->fetch();
if (!$row || !password_verify($password, $row['password_hash'])) json_out(['error' => 'Invalid username or password'], 401);
session_regenerate_id(true);
unset($row['password_hash']);
$_SESSION['user'] = $row;
json_out(['message' => 'Login successful', 'user' => $row]);
