<?php
// Makes one request fail and prints everything a customer could see. install.sh looks for the key in it.
// Usage: php key-leak.php METHOD KEY BASE_URL, in a project with the package installed
// As the router script of PHP's built-in web server, it answers every request with 401.
if (PHP_SAPI === 'cli-server') {
    http_response_code(401);
    return;
}
require 'vendor/autoload.php';

class LocalCarsxe extends CarsxeDeveloper\Carsxe\Carsxe
{
    public function getApiBaseUrl(): string
    {
        return $GLOBALS['argv'][3];
    }
}

// Returning false lets PHP also display the warning, log it and keep it for error_get_last().
set_error_handler(function ($level, $message) {
    echo "Error handler: $message\n";
    return false;
});

try {
    $method = $argv[1];
    (new LocalCarsxe($argv[2]))->$method(['batchId' => 'test', 'upload_url' => 'https://example.test/car.jpg']);
} catch (Throwable $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n\n$e\n";
    for (; $e; $e = $e->getPrevious()) {
        print_r($e->getTrace());
    }
}
print_r(error_get_last());
