<?php

require dirname(__DIR__).'/vendor/autoload.php';

// RefreshDatabase is destructive. This suite may only run with the isolated test role.
$environment = dirname(__DIR__).'/.env.testing';
if (! is_file($environment)) {
    throw new RuntimeException('CMS tests require the isolated test application with its own .env.testing.');
}
$settings = Dotenv\Dotenv::parse(file_get_contents($environment));
if (($settings['DB_DATABASE'] ?? null) !== 'webarchitect_test' || ($settings['DB_USERNAME'] ?? null) !== 'webarchitect_test_app') {
    throw new RuntimeException('The test application must use the isolated webarchitect_test database and role.');
}
if (getenv('DB_DATABASE') !== 'webarchitect_test' || getenv('DB_USERNAME') !== 'webarchitect_test_app') {
    throw new RuntimeException('CMS tests require the isolated webarchitect_test database and role.');
}
