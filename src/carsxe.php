<?php

namespace CarsxeDeveloper\Carsxe;

class Carsxe
{
    private $apiKey;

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

    private function buildUrl(string $endpoint, array $params = []): string
    {
        // Ensure key and source are always included in the query
        $defaults = array_diff_key(['key' => $this->getApiKey(), 'source' => 'php'], $params);

        // http_build_query can throw on bad params, and the stack trace has its arguments. Encode the key apart from them.
        $queryString = trim(http_build_query($defaults) . '&' . http_build_query($params), '&');
        return $this->getApiBaseUrl() . '/' . $endpoint . '?' . $queryString;
    }

    // Takes the endpoint, not the URL: arguments appear in stack traces, and the URL has the API key.
    private function fetch(string $endpoint, array $params, $context = null): string
    {
        $url = $this->buildUrl($endpoint, $params);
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

        // Keep the reason, such as the HTTP status, but remove query strings.
        $reason = trim(preg_replace('/\?[^\s)]*/', '', implode('; ', $warnings)));

        if ($response === false) {
            throw new \Exception("Failed to fetch API response from {$this->getApiBaseUrl()}/$endpoint: $reason");
        }
        if ($reason !== '') {
            // For example, the connection was lost while reading the response.
            trigger_error($reason, E_USER_WARNING);
        }

        return $response;
    }

    private function get(string $endpoint, array $params): array
    {
        return json_decode($this->fetch($endpoint, $params), true);
    }

    private function post(string $endpoint, array $body): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => json_encode($body),
            ],
        ]);

        return json_decode($this->fetch($endpoint, [], $context), true);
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

    public function history(array $params): array
    {
        return $this->get('history', $params);
    }

    public function plateImageRecognition(array $params): array
    {
        $data = ['upload_url' => $params['upload_url']];

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => json_encode($data),
            ],
        ]);

        return json_decode($this->fetch('platerecognition', [], $context), true);
    }

    public function vinOcr(array $params): array
    {
        $data = ['upload_url' => $params['upload_url']];

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => json_encode($data),
            ],
        ]);

        return json_decode($this->fetch('v1/vinocr', [], $context), true);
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
}