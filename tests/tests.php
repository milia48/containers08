<?php

require_once __DIR__ . '/testframework.php';

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../modules/database.php';
require_once __DIR__ . '/../modules/page.php';

$tests = new TestFramework();

// Тесты работают с базой из config.php, в которой уже есть таблица page.
// Каждый тест удаляет созданные им записи.

/**
 * Создаёт временный шаблон, отображает его с данными и возвращает результат.
 */
function renderTemplate($template, $data) {
    $path = tempnam(sys_get_temp_dir(), 'tpl');
    file_put_contents($path, $template);

    try {
        $page = new Page($path);
        return $page->Render($data);
    } finally {
        unlink($path);
    }
}

// ---------- Database ----------

// __construct: подключение к базе данных
function testDbConnection() {
    global $config;
    $db = new Database($config['db']['path']);

    return assertExpression(
        $db->Fetch('SELECT 1 AS value') == [['value' => 1]],
        'Database is connected',
        'Database is not connected'
    );
}

// Execute: запрос действительно меняет данные
function testDbExecute() {
    global $config;
    $db = new Database($config['db']['path']);
    $id = $db->Create('page', ['title' => 'Before', 'content' => 'Text']);

    $db->Execute("UPDATE page SET title = 'After' WHERE id = $id");
    $row = $db->Read('page', $id);
    $db->Delete('page', $id);

    return assertExpression(
        $row['title'] === 'After',
        'Execute runs the query',
        'Execute does not run the query'
    );
}

// Fetch: возвращает список ассоциативных массивов
function testDbFetch() {
    global $config;
    $db = new Database($config['db']['path']);
    $first = $db->Create('page', ['title' => 'First', 'content' => 'A']);
    $second = $db->Create('page', ['title' => 'Second', 'content' => 'B']);

    $rows = $db->Fetch("SELECT title, content FROM page WHERE id IN ($first, $second) ORDER BY id");
    $empty = $db->Fetch('SELECT * FROM page WHERE id = -1');
    $db->Delete('page', $first);
    $db->Delete('page', $second);

    return assertExpression(
        $rows === [
            ['title' => 'First', 'content' => 'A'],
            ['title' => 'Second', 'content' => 'B'],
        ] && $empty === [],
        'Fetch returns all rows',
        'Fetch returns wrong rows'
    );
}

// Count: количество растёт после создания и уменьшается после удаления
function testDbCount() {
    global $config;
    $db = new Database($config['db']['path']);

    $before = $db->Count('page');
    $id = $db->Create('page', ['title' => 'Count', 'content' => 'Text']);
    $afterCreate = $db->Count('page');
    $db->Delete('page', $id);
    $afterDelete = $db->Count('page');

    return assertExpression(
        $afterCreate === $before + 1 && $afterDelete === $before,
        'Count returns the number of rows',
        'Count returns a wrong number of rows'
    );
}

// Create: возвращает идентификатор, данные сохраняются без искажений
function testDbCreate() {
    global $config;
    $db = new Database($config['db']['path']);
    $data = ['title' => "O'Neil", 'content' => "'); DROP TABLE page; --"];

    $id = $db->Create('page', $data);
    $row = $db->Read('page', $id);
    $db->Delete('page', $id);

    return assertExpression(
        $id > 0 && $row === ['id' => $id] + $data,
        'Create saves the record',
        'Create does not save the record'
    );
}

// Read: возвращает нужную запись или null, если её нет
function testDbRead() {
    global $config;
    $db = new Database($config['db']['path']);
    $id = $db->Create('page', ['title' => 'Read', 'content' => 'Text']);
    $other = $db->Create('page', ['title' => 'Other', 'content' => 'Other']);

    $row = $db->Read('page', $id);
    $missing = $db->Read('page', -1);
    $db->Delete('page', $id);
    $db->Delete('page', $other);

    return assertExpression(
        $row === ['id' => $id, 'title' => 'Read', 'content' => 'Text'] && $missing === null,
        'Read returns the record',
        'Read returns a wrong record'
    );
}

// Update: меняет только указанную запись и только указанные поля
function testDbUpdate() {
    global $config;
    $db = new Database($config['db']['path']);
    $id = $db->Create('page', ['title' => 'Old', 'content' => 'Text']);
    $other = $db->Create('page', ['title' => 'Other', 'content' => 'Other']);

    $updated = $db->Update('page', $id, ['title' => 'New']);
    $updatedMissing = $db->Update('page', -1, ['title' => 'New']);
    $row = $db->Read('page', $id);
    $otherRow = $db->Read('page', $other);
    $db->Delete('page', $id);
    $db->Delete('page', $other);

    return assertExpression(
        $updated === true
            && $updatedMissing === false
            && $row === ['id' => $id, 'title' => 'New', 'content' => 'Text']
            && $otherRow['title'] === 'Other',
        'Update changes the record',
        'Update works incorrectly'
    );
}

// Delete: удаляет только указанную запись
function testDbDelete() {
    global $config;
    $db = new Database($config['db']['path']);
    $id = $db->Create('page', ['title' => 'Delete', 'content' => 'Text']);
    $other = $db->Create('page', ['title' => 'Other', 'content' => 'Other']);

    $deleted = $db->Delete('page', $id);
    $deletedAgain = $db->Delete('page', $id);
    $row = $db->Read('page', $id);
    $otherRow = $db->Read('page', $other);
    $db->Delete('page', $other);

    return assertExpression(
        $deleted === true && $deletedAgain === false && $row === null && $otherRow !== null,
        'Delete removes the record',
        'Delete works incorrectly'
    );
}

// ---------- Page ----------

// __construct: открывает существующий шаблон и сообщает об отсутствующем
function testPageConstruct() {
    $page = new Page(__DIR__ . '/../templates/index.tpl');
    $thrown = false;

    try {
        new Page(__DIR__ . '/no-such-template.tpl');
    } catch (RuntimeException $e) {
        $thrown = true;
    }

    return assertExpression(
        $page instanceof Page && $thrown,
        'Page checks the template',
        'Page does not check the template'
    );
}

// Render: подставляет данные, метки без данных заменяет пустой строкой
function testPageRender() {
    $html = renderTemplate(
        '<h1>{{title}}</h1><p>{{ content }}</p><i>{{missing}}</i>',
        ['title' => 'Title', 'content' => 'Content']
    );

    return assertExpression(
        $html === '<h1>Title</h1><p>Content</p><i></i>',
        'Render substitutes the data',
        'Render substitutes the data incorrectly'
    );
}

// Render: {{ключ}} экранирует HTML, {{{ключ}}} выводит как есть
function testPageRenderEscape() {
    $html = renderTemplate('{{text}}|{{{text}}}', ['text' => '<b>1</b>']);

    return assertExpression(
        $html === '&lt;b&gt;1&lt;/b&gt;|<b>1</b>',
        'Render escapes HTML',
        'Render escapes HTML incorrectly'
    );
}

// Render: настоящий шаблон сайта выводит заголовок и текст страницы
function testPageRenderIndex() {
    $page = new Page(__DIR__ . '/../templates/index.tpl');
    $html = $page->Render(['title' => 'Test title', 'content' => 'Test content']);

    return assertExpression(
        str_contains($html, 'Test title')
            && str_contains($html, 'Test content')
            && !str_contains($html, '{{'),
        'Site template is rendered',
        'Site template is rendered incorrectly'
    );
}

// add tests
$tests->add('Database connection', 'testDbConnection');
$tests->add('Database execute', 'testDbExecute');
$tests->add('Database fetch', 'testDbFetch');
$tests->add('table count', 'testDbCount');
$tests->add('data create', 'testDbCreate');
$tests->add('data read', 'testDbRead');
$tests->add('data update', 'testDbUpdate');
$tests->add('data delete', 'testDbDelete');
$tests->add('Page construct', 'testPageConstruct');
$tests->add('Page render', 'testPageRender');
$tests->add('Page render escape', 'testPageRenderEscape');
$tests->add('Page render index', 'testPageRenderIndex');

// run tests
$tests->run();

$result = $tests->getResult();
echo $result . PHP_EOL;

// Ненулевой код завершения нужен, чтобы Github Actions отметил сборку как неудачную
[$passed, $total] = explode(' / ', $result);
exit($passed === $total ? 0 : 1);