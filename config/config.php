<?php
return [
    'dsn' => getenv('SHOPVULN_DSN') ?: 'mysql:host=127.0.0.1;dbname=shopvuln;charset=utf8mb4',
    'user' => getenv('SHOPVULN_DB_USER') ?: 'shopvuln',
    'password' => getenv('SHOPVULN_DB_PASSWORD') ?: '',
];
