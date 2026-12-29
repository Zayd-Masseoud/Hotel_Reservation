<?php
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';
(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
// Base de test neuve, séparée de la base de démonstration
@mkdir(dirname(__DIR__).'/var/data', 0775, true);
@unlink(dirname(__DIR__).'/var/data/test.db');
foreach (['doctrine:migrations:migrate --no-interaction', 'app:seed'] as $c) {
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console')." $c --env=test 2>&1", $o, $code);
    if ($code) { exit(implode("\n", $o)); }
}
