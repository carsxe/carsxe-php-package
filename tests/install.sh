#!/usr/bin/env bash
# Tests the package like a customer: installs its zip archive with Composer in an
# empty project, runs the README example without changing it and loads the classes
# with the autoloader and by file path.
# A local HTTPS stub answers as api.carsxe.com, so there is no real API call or key.
#
# Run it from the mono root. git archive also makes the zip that GitHub serves to
# Packagist customers. It takes the last commit, so commit your changes first.
#   git archive --format=zip --prefix=package/ -o /tmp/package.zip HEAD:integrations/php
#   docker build --build-arg PHP=8.6 -t carsxe-php-test integrations/php/tests
#   docker run --rm --network none --add-host api.carsxe.com:127.0.0.1 \
#     -v /tmp/package.zip:/package.zip:ro carsxe-php-test
set -euo pipefail
zip=/package.zip
work=$(mktemp -d)
mkdir "$work/project"
failed=0
export COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME="$work/composer"
php -r 'echo "PHP ", PHP_VERSION, PHP_EOL;'

composer --version --no-ansi
unzip -p "$zip" package/composer.json > "$work/package.json"
cd "$work/project"

# Offer the archive to Composer as a stable version, in place of Packagist.
php -r '
$package = json_decode(file_get_contents($argv[1]));
$package->version = "99.0.0";
$package->dist = ["type" => "zip", "url" => $argv[2]];
$repositories = [["type" => "package", "package" => $package], ["packagist.org" => false]];
file_put_contents("composer.json", json_encode(["repositories" => $repositories]));
' "$work/package.json" "$zip"
composer require carsxe/carsxe --no-interaction --no-progress
test -f vendor/carsxe/carsxe/composer.json
test ! -L vendor/carsxe/carsxe

# The README example is its first two PHP blocks: set up, then call specs.
awk '/^```php$/ { n++; on = n <= 2; next } /^```$/ { on = 0 } on' vendor/carsxe/carsxe/README.md > example.php
grep -q -- '->specs(' example.php

openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=api.carsxe.com \
  -addext subjectAltName=DNS:api.carsxe.com -keyout "$work/key.pem" -out "$work/cert.pem" 2>/dev/null
cat "$work/cert.pem" "$work/key.pem" > "$work/server.pem"
php "$(dirname "$0")/stub.php" "$work/server.pem" > "$work/stub.log" 2>&1 &
trap 'kill %1 2>/dev/null || true; rm -rf "$work"' EXIT
for _ in {1..50}; do grep -qs ready "$work/stub.log" && break; sleep 0.1; done
grep -q ready "$work/stub.log" || { cat "$work/stub.log"; exit 1; }

# Any PHP warning or deprecation also lands in the output and fails the comparison.
php -d error_reporting=-1 -d display_errors=1 -d openssl.cafile="$work/cert.pem" example.php > output || true
cat output
if diff - output <<'TEXT'
Array
(
    [stub] => 1
    [request] => GET /specs?key=YOUR_API_KEY&source=php&vin=WBAFR7C57CC811956
)
TEXT
then echo "PASS README example"; else echo "FAIL README example"; failed=1; fi

# Runs PHP code in the project. It must print exactly "ok", without warnings.
check() {
  local out
  out=$(php -d error_reporting=-1 -d display_errors=1 -r "$2" 2>&1) || true
  if [ "$out" = ok ]; then echo "PASS $1"; else echo "FAIL $1: $out"; failed=1; fi
}
use='$c = new CarsxeDeveloper\Carsxe\Carsxe("test"); $t = CarsxeDeveloper\Carsxe\Types::VinInput; echo "ok";'
autoload='require "vendor/autoload.php";'
src=vendor/carsxe/carsxe/src

check "Carsxe through the autoloader" "$autoload"' new CarsxeDeveloper\Carsxe\Carsxe("test"); echo "ok";'
check "Types through the autoloader" "$autoload"' CarsxeDeveloper\Carsxe\Types::VinInput; echo "ok";'

# Before 2.0.1 the autoloader failed on Linux, so customers load these files by path.
# Do not rename them. Plain require works too, but only before the class is first used.
once="require_once '$src/carsxe.php'; require_once '$src/types.php';"
check "require_once without the autoloader" "$once $use"
check "require without the autoloader" "require '$src/carsxe.php'; require '$src/types.php'; $use"
check "autoloader, then require_once" "$autoload $once $use"
check "require_once, then autoloader" "$once $autoload $use"
check "autoloader, then require before first use" "$autoload require '$src/carsxe.php'; require '$src/types.php'; $use"
check "require_once after the autoloader loaded the classes" "$autoload ${use/echo/$once echo}"
exit "$failed"
