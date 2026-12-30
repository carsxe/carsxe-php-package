<?php
// Checks the request that each method sends, using a local HTTP server. No real API call or key.
// Usage: php endpoints.php BASE_URL, in a project with the package installed
// As the router script of PHP's built-in web server, it answers with the request that it got.
if (PHP_SAPI === 'cli-server') {
    if (strpos($_SERVER['REQUEST_URI'], '/slow/') === 0) {
        sleep(3);
    }
    header('Content-Type: application/json');
    echo json_encode([
        'method' => $_SERVER['REQUEST_METHOD'],
        'path' => explode('?', $_SERVER['REQUEST_URI'])[0],
        'query' => $_SERVER['QUERY_STRING'],
        'type' => $_SERVER['CONTENT_TYPE'] ?? '',
        'body' => file_get_contents('php://input'),
    ]);
    return;
}
require 'vendor/autoload.php';

class LocalCarsxe extends CarsxeDeveloper\Carsxe\Carsxe
{
    public $path = '';

    public function getApiBaseUrl(): string
    {
        return $GLOBALS['argv'][1] . $this->path;
    }
}

$failed = 0;
function check(string $name, $expected, $actual): void
{
    if ($expected === $actual) {
        echo "PASS $name\n";
        return;
    }
    $GLOBALS['failed'] = 1;
    echo "FAIL $name\n  expected: ", json_encode($expected), "\n  actual:   ", json_encode($actual), "\n";
}

// Returns the class and message of the error, or null.
function errorOf(callable $call): ?string
{
    try {
        $call();
    } catch (Throwable $e) {
        return get_class($e) . ': ' . $e->getMessage();
    }
    return null;
}

$key = 'test/key+1&2=3 #%41';
$auth = 'key=test%2Fkey%2B1%262%3D3+%23%2541&source=php';
$client = new LocalCarsxe($key);

$loan = ['vin' => 'VIN', 'mileage' => 42000, 'zip' => '01234', 'loan_term_months' => 48];
$loanJson = '{"vin":"VIN","mileage":42000,"zip":"01234","loan_term_months":48}';
$hook = 'https://example.com/hook';
$hookJson = '"https:\/\/example.com\/hook"';

// PHP method, HTTP method, path, params, and the exact query string (GET) or JSON body (POST, DELETE)
$cases = [
    ['marketValue', 'GET', '/v2/marketvalue', ['vin' => 'VIN', 'state' => 'CA'], 'vin=VIN&state=CA'],
    ['marketValueV1', 'GET', '/marketvalue', ['vin' => 'VIN'], 'vin=VIN'],
    ['marketValueV1', 'GET', '/marketvalue', ['vin' => 'VIN', 'format' => 'json'], 'vin=VIN&format=json'],
    // The API can answer with JSON when XML was requested. It ignores the case of format.
    ['marketValueV1', 'GET', '/marketvalue', ['vin' => 'VIN', 'format' => 'xml'], 'vin=VIN&format=xml'],
    ['marketValueV1', 'GET', '/marketvalue', ['vin' => 'VIN', 'format' => 'XML'], 'vin=VIN&format=XML'],
    ['recallsCampaigns', 'GET', '/v1/recalls-campaigns', ['make' => 'land rover', 'code' => '37M2'], 'make=land+rover&code=37M2'],
    ['recallsCampaignsBulk', 'POST', '/v1/recalls-campaigns/bulk', ['make' => 'volkswagen', 'codes' => ['37M2', '24TT']], '{"make":"volkswagen","codes":["37M2","24TT"]}'],
    ['vehicleDimensions', 'GET', '/v1/vehicle/dimensions', ['vin' => 'VIN'], 'vin=VIN'],
    ['vehicleDimensions', 'GET', '/v1/vehicle/dimensions', ['plate' => '7XER187', 'state' => 'CA'], 'plate=7XER187&state=CA'],
    ['vehicleDimensions', 'GET', '/v1/vehicle/dimensions', ['year' => '2023', 'make' => 'Toyota', 'model' => 'Camry', 'trim' => 'LE'], 'year=2023&make=Toyota&model=Camry&trim=LE'],
    ['vehicleClassify', 'POST', '/v1/vehicle/classify', ['upload_url' => $hook], '{"upload_url":' . $hookJson . '}'],
    ['vehicleTco', 'GET', '/v1/vehicle/tco', ['vin' => 'VIN', 'zip' => '01234', 'annual_miles' => 0], 'vin=VIN&zip=01234&annual_miles=0'],
    ['vehicleTco', 'GET', '/v1/vehicle/tco', ['vin' => 'VIN', 'zip' => '01234', 'annual_miles' => 12000, 'years' => 3], 'vin=VIN&zip=01234&annual_miles=12000&years=3'],
    ['collateralScore', 'POST', '/v1/vehicle/collateral-score', $loan, $loanJson],
    ['submitCollateralScoreBatch', 'POST', '/v1/vehicle/collateral-score/batch', ['vehicles' => [$loan], 'webhook_url' => $hook], '{"vehicles":[' . $loanJson . '],"webhook_url":' . $hookJson . '}'],
    ['getCollateralScoreBatchStatus', 'GET', '/v1/vehicle/collateral-score/batch', ['batch_id' => 'b1'], 'batch_id=b1'],
    ['watchlist', 'GET', '/v1/watchlist', ['limit' => 25, 'cursor' => 'c1'], 'limit=25&cursor=c1'],
    [
        'watchlistRegister', 'POST', '/v1/watchlist/register',
        ['vins' => ['VIN'], 'events' => ['recall_new', 'value_shift'], 'webhook_url' => $hook, 'metadata' => ['fleet_id' => 'f1'], 'value_alert' => ['interval_days' => 7]],
        '{"vins":["VIN"],"events":["recall_new","value_shift"],"webhook_url":' . $hookJson . ',"metadata":{"fleet_id":"f1"},"value_alert":{"interval_days":7}}',
    ],
    [
        'watchlistRegister', 'POST', '/v1/watchlist/register',
        ['vins' => ['VIN'], 'events' => ['value_shift'], 'webhook_url' => $hook, 'metadata' => [], 'value_alert' => []],
        '{"vins":["VIN"],"events":["value_shift"],"webhook_url":' . $hookJson . ',"metadata":{},"value_alert":{}}',
    ],
    ['watchlistUnregister', 'DELETE', '/v1/watchlist/unregister', ['vins' => ['VIN']], '{"vins":["VIN"]}'],
    ['watchlistDashboard', 'GET', '/v1/watchlist/dashboard', null, ''],
    ['watchlistTest', 'POST', '/v1/watchlist/test', ['vin' => 'VIN'], '{"vin":"VIN"}'],
    ['watchlistEvents', 'GET', '/v1/watchlist/events', ['limit' => 25, 'cursor' => 'c1'], 'limit=25&cursor=c1'],
    ['watchlist', 'GET', '/v1/watchlist', null, ''],
    ['watchlistEvents', 'GET', '/v1/watchlist/events', null, ''],
    // Older methods that send a body
    ['submitBulkRecallBatch', 'POST', '/v1/recalls-batch/submit', ['vins' => ['VIN']], '{"vins":["VIN"]}'],
    ['plateImageRecognition', 'POST', '/platerecognition', ['upload_url' => $hook], '{"upload_url":' . $hookJson . '}'],
    ['vinOcr', 'POST', '/v1/vinocr', ['upload_url' => $hook], '{"upload_url":' . $hookJson . '}'],
];

// The separator must not change the URL.
ini_set('arg_separator.output', '&amp;');
foreach ($cases as [$method, $http, $path, $params, $sent]) {
    $isGet = $http === 'GET';
    $expected = [
        'method' => $http,
        'path' => $path,
        'query' => $auth . ($isGet && $sent !== '' ? "&$sent" : ''),
        'type' => $isGet ? '' : 'application/json',
        'body' => $isGet ? '' : $sent,
    ];
    // The caller must not be able to replace the key or the source, in the query string or in the body.
    $args = $params === null ? [] : [['key' => 'other', 'source' => 'other'] + $params];
    check("$method sends $http $path" . ($sent === '' ? '' : " with $sent"), $expected, $client->$method(...$args));
}
ini_restore('arg_separator.output');

check('null params are left out', '{"vehicles":[]}', $client->submitCollateralScoreBatch(['vehicles' => [], 'webhook_url' => null])['body']);
check(
    'the download URL has the real key and source',
    $argv[1] . "/v1/recalls-batch/download?$auth&batchId=b1",
    $client->getBulkRecallBatchDownloadUrl(['key' => 'other', 'source' => 'other', 'batchId' => 'b1'])
);

$required = [
    'marketValueV1' => ['vin'],
    'recallsCampaigns' => ['make', 'code'],
    'recallsCampaignsBulk' => ['make', 'codes'],
    'vehicleClassify' => ['upload_url'],
    'vehicleTco' => ['vin', 'zip', 'annual_miles'],
    'collateralScore' => ['vin', 'mileage', 'zip'],
    'submitCollateralScoreBatch' => ['vehicles'],
    'getCollateralScoreBatchStatus' => ['batch_id'],
    'watchlistRegister' => ['vins', 'events', 'webhook_url'],
    'watchlistUnregister' => ['vins'],
    'watchlistTest' => ['vin'],
];
foreach ($required as $method => $names) {
    foreach ($names as $name) {
        $params = array_diff_key(array_fill_keys($names, 'x'), [$name => true]);
        check("$method needs $name", "InvalidArgumentException: Missing required parameter: $name", errorOf(function () use ($client, $method, $params) {
            $client->$method($params);
        }));
    }
}

// Timeouts. The server waits 3 seconds.
$slow = new LocalCarsxe($key);
$slow->path = '/slow';
$isTimeout = static function () use ($slow): bool {
    return strpos((string) errorOf(function () use ($slow) {
        $slow->watchlist();
    }), 'Exception: Failed to fetch API response for v1/watchlist: ') === 0;
};
check('a slow call works with the default timeout', false, $isTimeout());
ini_set('default_socket_timeout', '1');
check('default_socket_timeout from the app is used', true, $isTimeout());
check('setTimeout returns the client', $slow, $slow->setTimeout(30));
check('setTimeout wins over default_socket_timeout', false, $isTimeout());
ini_restore('default_socket_timeout');
$slow->setTimeout(0.5);
check('setTimeout can make the timeout shorter', true, $isTimeout());
foreach ([0, -1, INF, NAN] as $seconds) {
    check("setTimeout refuses $seconds", 'InvalidArgumentException: The timeout must be a number of seconds greater than 0.', errorOf(function () use ($slow, $seconds) {
        $slow->setTimeout($seconds);
    }));
}

// Last, because it changes the default stream context.
// The server is also the proxy, which gets the full URL in the request line.
stream_context_set_default(['http' => ['proxy' => str_replace('http://', 'tcp://', $argv[1]), 'request_fulluri' => true]]);
check('GET requests use the proxy of the default stream context', $argv[1] . '/v1/watchlist', $client->watchlist()['path']);

exit($failed);
