<?php
/**
 * Installation multiplateforme (appelée par setup.sh et setup.ps1).
 *   php bin/setup.php          installe (garde les données existantes)
 *   php bin/setup.php --reset  repart d'une base de démonstration neuve
 */
$root = dirname(__DIR__);
chdir($root);
$step = fn (string $m) => print("\n==> $m\n");
$fail = function (string $m): never { fwrite(STDERR, "\nERREUR : $m\n"); exit(1); };
$run = function (array $args) use ($fail): void {
    passthru(implode(' ', array_map('escapeshellarg', array_merge([PHP_BINARY], $args))), $code);
    if (0 !== $code) { $fail('commande échouée : '.implode(' ', $args)); }
};
$rmdir = function (string $d) use (&$rmdir): void {
    if (!is_dir($d)) { return; }
    foreach (array_diff(scandir($d), ['.', '..']) as $f) { is_dir("$d/$f") && !is_link("$d/$f") ? $rmdir("$d/$f") : unlink("$d/$f"); }
    rmdir($d);
};
// Le script doit gagner sur d'éventuelles variables déjà définies sur le PC
foreach (['APP_ENV', 'APP_DEBUG', 'APP_SECRET', 'DATABASE_URL'] as $v) { putenv($v); }

$step('Vérification de PHP');
if (PHP_VERSION_ID < 80200) { $fail('PHP 8.2 minimum requis (version actuelle : '.PHP_VERSION.')'); }
$missing = array_filter(['pdo_sqlite', 'ctype', 'tokenizer', 'fileinfo', 'iconv', 'dom', 'simplexml'], fn ($e) => !extension_loaded($e));
if ($missing) { $fail('extensions PHP manquantes : '.implode(', ', $missing)); }
echo 'PHP '.PHP_VERSION." OK\n";

if (!is_file('vendor/autoload.php')) {
    $step('Installation des dépendances (composer)');
    if (!is_file('composer.phar')) {
        copy('https://getcomposer.org/download/latest-stable/composer.phar', 'composer.phar') || $fail('téléchargement de Composer impossible (connexion internet / extension openssl ?)');
    }
    $run(['composer.phar', 'install', '--no-interaction', '--prefer-dist']);
}

if (!is_file('.env.local')) {
    $step("Création des variables d'environnement (.env.local)");
    file_put_contents('.env.local', "APP_ENV=prod\nAPP_DEBUG=0\nAPP_SECRET=".bin2hex(random_bytes(16))."\n");
}

$rmdir('var/cache');
if (in_array('--reset', $argv, true)) {
    $step('Réinitialisation de la base');
    if (is_file('var/data/hotel.db') && !unlink('var/data/hotel.db')) { $fail("arrêtez d'abord le serveur (Ctrl+C)"); }
}
foreach (['var/data', 'public/uploads/rooms'] as $d) { is_dir($d) || mkdir($d, 0775, true); }

$step('Base de données : migrations puis données de démonstration');
$run(['bin/console', 'doctrine:migrations:migrate', '--no-interaction', '--allow-no-migration']);
$run(['bin/console', 'app:seed']);
$step('Préparation du cache de production');
$run(['bin/console', 'cache:warmup']);

echo "\nInstallation terminée.\n  Admin  : admin@hotel.test  / Admin1234!\n  Client : client@hotel.test / Client1234!\n";
