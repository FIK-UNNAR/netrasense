<?php
session_start();
if (!isset($_SESSION['token'])) { http_response_code(401); echo json_encode(['success'=>false]); exit; }

$module   = preg_replace('/[^a-z0-9_]/', '', $_GET['module']   ?? '');
$esp_id   = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['esp_id'] ?? '');
$hours    = (int)($_GET['hours'] ?? 24);
$token    = $_SESSION['token'];
$api_base = 'http://localhost:8000/api/v1';

$url = "$api_base/sensor/{$module}/data?esp_id={$esp_id}&hours={$hours}&limit=500";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["Authorization: Bearer $token"],
]);
echo curl_exec($ch);
curl_close($ch);