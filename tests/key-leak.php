<?php
// Makes one request fail and prints everything a customer could see. install.sh looks for the key in it.
// Usage: php key-leak.php METHOD KEY BASE_URL, in a project with the package installed
// As the router script of PHP's built-in web server, it fails in the way that the first part of the path says.
// Each answer repeats the key, as a bad server or proxy could.
if (PHP_SAPI === 'cli-server') {
    $key = $_GET['key'] ?? '';
    $case = explode('/', $_SERVER['REQUEST_URI'])[1];
    $locations = [
        'redirect-404' => '/not-found/' . rawurlencode($key),
        'redirect-refused' => 'http://127.0.0.1:1/' . rawurlencode($key),
        'redirect-bad-host' => 'http://' . urlencode($key) . '.invalid/',
        'redirect-bad-url' => 'http://[bad/' . rawurlencode($key),
        'redirect-not-http' => 'nothing://' . rawurlencode($key),
        'redirect-invalid-json' => '/invalid-json/?key=' . rawurlencode($key),
        'redirect-loop' => $_SERVER['REQUEST_URI'],
    ];
    if (isset($locations[$case])) {
        header('Location: ' . $locations[$case], true, 302);
    } elseif ($case === 'invalid-json') {
        echo '{' . $key;
    } elseif ($case === 'json-string') {
        echo json_encode($key);
    } elseif ($case === 'empty') {
        // Send no body.
    } elseif ($case === 'not-found') {
        header("HTTP/1.1 404 $key");
    } else {
        header("HTTP/1.1 401 Unauthorized $key");
    }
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
    (new LocalCarsxe($argv[2]))->$method(['vin' => 'test', 'batchId' => 'test', 'upload_url' => 'https://example.test/car.jpg', 'vins' => ['test']]);
} catch (Throwable $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n\n$e\n";
    for (; $e; $e = $e->getPrevious()) {
        print_r($e->getTrace());
    }
}
print_r(error_get_last());
