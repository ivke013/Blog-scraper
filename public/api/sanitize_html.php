<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$html = isset($input['html']) ? (string) $input['html'] : '';

$cleaned = \BlogScraper\HtmlSanitizer::sanitize($html);
echo json_encode(['html' => $cleaned], JSON_UNESCAPED_UNICODE);
