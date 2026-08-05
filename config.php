<?php
/**
 * Application bootstrap.
 * Every page should require this file first.
 */

require_once __DIR__ . '/includes/functions.php';

date_default_timezone_set('Africa/Kampala');

// Auto-detect the base URL so the app works in any htdocs subfolder.
$scriptDir  = str_replace('\\', '/', __DIR__);
$documentRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$relativePath = str_replace($documentRoot, '', $scriptDir);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('BASE_URL', $scheme . '://' . $host . $relativePath);

start_session();
