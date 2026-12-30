<?php

namespace CarsxeDeveloper\Carsxe;

class Carsxe
{
    // Seconds. Longer than the API's own limit of 540, so that slow calls can finish.
    private const DEFAULT_TIMEOUT = 600.0;

    private $apiKey;
    private $timeout = null;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getApiBaseUrl(): string
    {
        return 'https://api.carsxe.com';
    }

    // The longest wait, in seconds, to connect and for each read of the response. Fractions are allowed.
    // Not a constructor argument: a constructor error would have the API key in its stack trace.
    public function setTimeout(float $seconds): self
    {
        if (!($seconds > 0 && is_finite($seconds))) {
            throw new \InvalidArgumentException('The timeout must be a number of seconds greater than 0.');
        }
        $this->timeout = $seconds;

        return $this;
    }

    // Params must not replace the API key or the source that the client sends.
    private function withoutReserved(array $params): array
    {
        return array_diff_key($params, ['key' => true, 'source' => true]);
    }

    private function buildUrl(string $endpoint, array $params = []): string
    {
        // Set the separator, because php.ini can change it to "&amp;".
        // http_build_query can throw on bad params, and the stack trace has its arguments. Encode the key apart from them.
        $queryString = http_build_query(['key' => $this->getApiKey(), 'source' => 'php'], '', '&');
        $queryString = rtrim($queryString . '&' . http_build_query($this->withoutReserved($params), '', '&'), '&');
        return $this->getApiBaseUrl() . '/' . $endpoint . '?' . $queryString;
    }

    // Turns PHP's warnings into a reason without the URL. The API key can be in the URL, and a server can
    // repeat it in a redirect or a status line, so leave out what the server wrote except the status code.
    private function failureReason(array $warnings, bool $redirected): string
    {
        $failed = 'file_get_contents(): Failed to open stream: ';
        if (preg_match('/HTTP request failed! HTTP\/[\d.]+ \d{3}\b/', implode("\n", $warnings), $match)) {
            return $failed . $match[0];
        }
        if ($redirected) {
            return $failed . 'The request failed after a redirect';
        }

        return implode('; ', preg_replace(
            ['/^file_get_contents\(.*?\)/s', '/(HTTP request failed!).*/s', '/https?:\/\/\S*/i'],
            ['file_get_contents()', '$1', ''],
            $warnings
        ));
    }

    // Takes the endpoint, not the URL: arguments appear in stack traces, and the URL has the API key.
    // $http has PHP's HTTP context options for a request with a body.
    private function fetch(string $endpoint, array $params, ?array $http = null): string
    {
        $url = $this->buildUrl($endpoint, $params);

        // GET requests use the default stream context, where the app can set a proxy, for example.
        $options = $http === null ? stream_context_get_options(stream_context_get_default()) : ['http' => $http];
        if ($this->timeout !== null) {
            $options['http']['timeout'] = $this->timeout;
        } elseif (!isset($options['http']['timeout']) && (int) ini_get('default_socket_timeout') === 60) {
            // 60 is PHP's own default. Any other value was set by the app, so keep it.
            $options['http']['timeout'] = self::DEFAULT_TIMEOUT;
        }

        $redirected = false;
        $context = stream_context_create($options, [
            'notification' => static function (int $code) use (&$redirected): void {
                $redirected = $redirected || $code === STREAM_NOTIFY_REDIRECTED;
            },
        ]);

        $warnings = [];
        // PHP's own warnings show the full URL. Collect them so that no other handler or log gets them.
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        });
        try {
            $response = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        if ($response === false) {
            $reason = $this->failureReason($warnings, $redirected);
            throw new \Exception("Failed to fetch API response for $endpoint: $reason");
        }
        if ($warnings) {
            // For example, the connection was lost while reading the response.
            trigger_error($this->failureReason($warnings, $redirected), E_USER_WARNING);
        }

        return $response;
    }

    private function fetchJson(string $endpoint, array $params, ?array $http = null): array
    {
        $data = json_decode($this->fetch($endpoint, $params, $http), true);
        if (!is_array($data)) {
            // Leave out the response, because it can repeat the API key.
            $reason = json_last_error() === JSON_ERROR_NONE ? 'expected an object or array' : json_last_error_msg();
            throw new \Exception("Invalid JSON in API response for $endpoint: $reason");
        }

        return $data;
    }

    private function get(string $endpoint, array $params): array
    {
        return $this->fetchJson($endpoint, $params);
    }

    private function sendJson(string $method, string $endpoint, array $body): array
    {
        return $this->fetchJson($endpoint, [], [
            'method' => $method,
            'header' => "Content-Type: application/json\r\n",
            'content' => json_encode($this->withoutReserved($body)),
        ]);
    }

    private function post(string $endpoint, array $body): array
    {
        return $this->sendJson('POST', $endpoint, $body);
    }

    private function delete(string $endpoint, array $body): array
    {
        return $this->sendJson('DELETE', $endpoint, $body);
    }

    // Checks the required params and leaves out the ones that are null.
    private function checkParams(array $params, array $required): array
    {
        foreach ($required as $name) {
            if (!isset($params[$name])) {
                throw new \InvalidArgumentException("Missing required parameter: $name");
            }
        }

        return array_filter($params, static function ($value): bool {
            return $value !== null;
        });
    }

    public function specs(array $params): array
    {
        return $this->get('specs', $params);
    }

    public function intVinDecoder(array $params): array
    {
        return $this->get('v1/international-vin-decoder', $params);
    }

    public function recalls(array $params): array
    {
        return $this->get('v1/recalls', $params);
    }

    public function plateDecoder(array $params): array
    {
        return $this->get('v2/platedecoder', $params);
    }

    public function images(array $params): array
    {
        return $this->get('images', $params);
    }

    // Required: vin
    // Optional: state (US state code), mileage (numeric), condition (excellent|clean|average|rough)
    public function marketValue(array $params): array
    {
        return $this->get('v2/marketvalue', $params);
    }

    // Legacy v1 endpoint. Use marketValue (v2) for new code.
    // Required: vin
    // Optional: format (keep the default, json, because this method parses JSON)
    public function marketValueV1(array $params): array
    {
        return $this->get('marketvalue', $this->checkParams($params, ['vin']));
    }

    public function history(array $params): array
    {
        return $this->get('history', $params);
    }

    public function plateImageRecognition(array $params): array
    {
        return $this->post('platerecognition', ['upload_url' => $params['upload_url']]);
    }

    public function vinOcr(array $params): array
    {
        return $this->post('v1/vinocr', ['upload_url' => $params['upload_url']]);
    }

    public function yearMakeModel(array $params): array
    {
        return $this->get('v1/ymm', $params);
    }

    public function obdCodesDecoder(array $params): array
    {
        return $this->get('obdcodesdecoder', $params);
    }

    public function lienAndTheft(array $params): array
    {
        return $this->get('v1/lien-theft', $params);
    }

    // Required: year, make, model
    public function recallsYmm(array $params): array
    {
        return $this->get('v1/recalls-ymm', $params);
    }

    // Provide at least one of: vins (array), csv, csvUrl
    // Optional: webhookUrl
    public function submitBulkRecallBatch(array $params): array
    {
        return $this->post('v1/recalls-batch/submit', $params);
    }

    // Required: batchId
    public function getBulkRecallBatchStatus(array $params): array
    {
        return $this->get('v1/recalls-batch/status', $params);
    }

    // Required: batchId
    public function getBulkRecallBatchResults(array $params): array
    {
        return $this->get('v1/recalls-batch/results', $params);
    }

    // Required: batchId
    public function getBulkRecallBatchDownloadUrl(array $params): string
    {
        return $this->buildUrl('v1/recalls-batch/download', $params);
    }

    // Required: batchId — returns CSV text
    public function downloadBulkRecallBatch(array $params): string
    {
        return $this->fetch('v1/recalls-batch/download', $params);
    }

    // Optional: dimension, year, make, model
    public function ymmOptions(array $params): array
    {
        return $this->get('v1/ymm-options', $params);
    }

    // Required: make, code
    public function recallsCampaigns(array $params): array
    {
        return $this->get('v1/recalls-campaigns', $this->checkParams($params, ['make', 'code']));
    }

    // Required: make, codes (array of 1 to 100 codes)
    public function recallsCampaignsBulk(array $params): array
    {
        return $this->post('v1/recalls-campaigns/bulk', $this->checkParams($params, ['make', 'codes']));
    }

    // Provide exactly one of: vin; plate and state (US); or year, make, model and trim
    public function vehicleDimensions(array $params): array
    {
        return $this->get('v1/vehicle/dimensions', $params);
    }

    // Required: upload_url (public URL of an image that shows one US plate)
    public function vehicleClassify(array $params): array
    {
        $params = $this->checkParams($params, ['upload_url']);
        return $this->post('v1/vehicle/classify', ['upload_url' => $params['upload_url']]);
    }

    // Required: vin, zip, annual_miles
    // Optional: years
    public function vehicleTco(array $params): array
    {
        return $this->get('v1/vehicle/tco', $this->checkParams($params, ['vin', 'zip', 'annual_miles']));
    }

    // Required: vin, mileage, zip
    // Optional: loan_term_months
    public function collateralScore(array $params): array
    {
        return $this->post('v1/vehicle/collateral-score', $this->checkParams($params, ['vin', 'mileage', 'zip']));
    }

    // Required: vehicles (array of 1 to 500 arrays with the collateralScore params)
    // Optional: webhook_url
    public function submitCollateralScoreBatch(array $params): array
    {
        return $this->post('v1/vehicle/collateral-score/batch', $this->checkParams($params, ['vehicles']));
    }

    // Required: batch_id. Returns the progress and the results
    public function getCollateralScoreBatchStatus(array $params): array
    {
        return $this->get('v1/vehicle/collateral-score/batch', $this->checkParams($params, ['batch_id']));
    }

    // Optional: limit, cursor
    public function watchlist(array $params = []): array
    {
        return $this->get('v1/watchlist', $params);
    }

    // Required: vins (array of 1 to 25 VINs), events (recall_new|recall_remedy_available|value_shift), webhook_url
    // Optional: metadata, value_alert (interval_days, threshold_percent, comparison_days; needs value_shift)
    public function watchlistRegister(array $params): array
    {
        $params = $this->checkParams($params, ['vins', 'events', 'webhook_url']);
        foreach (['metadata', 'value_alert'] as $name) {
            // The API needs a JSON object, but PHP encodes an empty array as [].
            if (($params[$name] ?? null) === []) {
                $params[$name] = new \stdClass();
            }
        }

        return $this->post('v1/watchlist/register', $params);
    }

    // Required: vins (array of 1 to 25 VINs)
    public function watchlistUnregister(array $params): array
    {
        return $this->delete('v1/watchlist/unregister', $this->checkParams($params, ['vins']));
    }

    public function watchlistDashboard(): array
    {
        return $this->get('v1/watchlist/dashboard', []);
    }

    // Required: vin. Sends a test webhook event for a registered VIN
    public function watchlistTest(array $params): array
    {
        return $this->post('v1/watchlist/test', $this->checkParams($params, ['vin']));
    }

    // Optional: limit, cursor
    public function watchlistEvents(array $params = []): array
    {
        return $this->get('v1/watchlist/events', $params);
    }
}
