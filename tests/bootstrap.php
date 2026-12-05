<?php

// define project root which will be used throughout the bootstrapping process
define('CATLYN_PROJECT_ROOT', dirname(__DIR__));

const PROJECT_ROOT = CATLYN_PROJECT_ROOT;

// set the used catlyn/symfony environment
foreach (['APP_ENV' => 'test', 'CATLYN_SKIP_DOTENV_FILE' => true] as $name => $value) {
    putenv("{$name}={$value}");
    $_ENV[$name] = $_SERVER[$name] = $value;
}
require_once CATLYN_PROJECT_ROOT . '/vendor/autoload.php';

\Catlyn\Bootstrap::setProjectRoot();
\Catlyn\Bootstrap::bootstrap();
