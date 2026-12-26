<?php

require_once __DIR__ . '/modules/database.php';
require_once __DIR__ . '/modules/page.php';

require_once __DIR__ . '/config.php';

$db = new Database($config['db']['path']);

$page = new Page(__DIR__ . '/templates/index.tpl');

// page id from the URL, the main page (id 1) by default
$id = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

$data = $id === false ? null : $db->Read('page', $id);

if ($data === null) {
    http_response_code(404);
    $data = ['title' => 'Page not found', 'content' => 'The requested page does not exist.'];
}

$data['site-name'] = $config['site']['name'];

echo $page->Render($data);
