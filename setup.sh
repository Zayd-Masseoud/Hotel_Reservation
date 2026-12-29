#!/usr/bin/env bash
# Linux / macOS :  ./setup.sh          installe et lance le site
#                  ./setup.sh --reset  remet les données de démo à zéro
set -euo pipefail
cd "$(dirname "$0")"
SUDO=""; [ "$(id -u)" -ne 0 ] && SUDO="sudo"
ok() { command -v php >/dev/null && php -r 'exit(PHP_VERSION_ID >= 80200 && !array_diff(["pdo_sqlite","dom","mbstring","fileinfo","simplexml"], array_map("strtolower", get_loaded_extensions())) ? 0 : 1);'; }
if ! ok; then
  echo "==> Installation de PHP"
  if command -v brew >/dev/null; then brew install php git
  elif command -v apt-get >/dev/null; then $SUDO apt-get update && $SUDO apt-get install -y php-cli php-sqlite3 php-xml php-mbstring php-intl php-curl php-zip unzip git
  elif command -v dnf >/dev/null; then $SUDO dnf install -y php-cli php-pdo php-xml php-mbstring php-intl git unzip
  else echo "Installez PHP 8.2+ puis relancez."; exit 1; fi
  ok || { echo "La version de PHP installée est trop ancienne ou incomplète (8.2+ requis)."; exit 1; }
fi
php bin/setup.php "$@"
PORT="${PORT:-8000}"
echo; echo "Site : http://127.0.0.1:$PORT   (Ctrl+C pour arrêter)"
exec php -S "127.0.0.1:$PORT" -t public
