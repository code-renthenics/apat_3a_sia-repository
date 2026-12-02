<?php
require_once __DIR__ . '/_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error' => 'Method not allowed'], 405);
json_out(['user' => require_login()]);
