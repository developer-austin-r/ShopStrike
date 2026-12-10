<?php
declare(strict_types=1);

define('SHOPVULN_LAB_ENTRY', true);
$_GET['page'] = isset($_GET['topic']) ? 'lab-topic' : 'lab';
require dirname(__DIR__) . '/index.php';
