<?php
// Handle ?lang= switch (redirect back without the param so bookmarks stay clean)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'rw'])) {
    $_SESSION['lang'] = $_GET['lang'];
    $params = $_GET;
    unset($params['lang']);
    $qs = $params ? '?' . http_build_query($params) : '';
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . $qs);
    exit;
}

$_lang         = $_SESSION['lang'] ?? 'en';
$_translations = require __DIR__ . '/../lang/' . $_lang . '.php';

function t(string $key, array $vars = []): string {
    global $_translations;
    $str = $_translations[$key] ?? $key;
    foreach ($vars as $k => $v) {
        $str = str_replace('{' . $k . '}', $v, $str);
    }
    return $str;
}

function current_lang(): string {
    return $_SESSION['lang'] ?? 'en';
}

function lang_switcher_url(string $lang): string {
    $params      = $_GET;
    $params['lang'] = $lang;
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($params);
}
