# 🚗 CarsXE API (PHP Library)

**[CarsXE](https://carsxe.com)** is a powerful and developer-friendly API that gives you instant access to a wide range of vehicle data. From [VIN decoding](https://carsxe.com/vehicle-specifications) and [market value](https://carsxe.com/vehicle-market-value) estimation to [vehicle history](https://carsxe.com/vehicle-history), [images](https://carsxe.com/vehicle-images), OBD code explanations, and [plate recognition](https://carsxe.com/vehicle-plate-decoder), CarsXE provides everything you need to build automotive applications at scale.

🌐 **Website:** [https://carsxe.com](https://carsxe.com)  
📄 **Docs:** [https://carsxe.com/docs](https://carsxe.com/docs)  
📦 **Products:** [History](https://carsxe.com/vehicle-history) · [Plate decoder](https://carsxe.com/vehicle-plate-decoder) · [Specs / VIN](https://carsxe.com/vehicle-specifications) · [International VIN](https://carsxe.com/international-vin-decoder) · [Images](https://carsxe.com/vehicle-images) · [Recalls](https://carsxe.com/vehicle-recalls) · [Market value](https://carsxe.com/vehicle-market-value)

---

## Installation

Install the CarsXE PHP library using Composer:

```bash
composer require carsxe/carsxe
```

This will automatically download the library and its dependencies into your project.

If you installed the library on PHP 8 and got an old release, run the same command again to upgrade. It also updates the version saved in your `composer.json`.

---

## Usage

### Initialize the CarsXE Library

To start using the CarsXE API, include Composer's autoloader and create an instance of the `Carsxe` class with your API key:

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';
use CarsxeDeveloper\Carsxe\Carsxe;

$API_KEY = 'YOUR_API_KEY';
$carsxe = new Carsxe($API_KEY);
```

### Example: Decode Vehicle Specifications (`specs` Endpoint)

```php
try {
    $vehicle = $carsxe->specs(['vin' => 'WBAFR7C57CC811956']);
    print_r($vehicle);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

---

## Endpoints

### `specs` – Decode VIN & get full [vehicle specifications](https://carsxe.com/vehicle-specifications)

**Required:**

- `vin`

**Optional:**

- `deepdata`
- `disableIntVINDecoding`

**Example:**

```php
$vehicle = $carsxe->specs(['vin' => 'WBAFR7C57CC811956']);
```

---

### `intVinDecoder` – Decode VIN with [worldwide support](https://carsxe.com/international-vin-decoder)

**Required:**

- `vin`

**Optional:**

- None

**Example:**

```php
$intVin = $carsxe->intVinDecoder(['vin' => 'WF0MXXGBWM8R43240']);
```

---

### `plateDecoder` – Decode [license plate](https://carsxe.com/vehicle-plate-decoder) info (plate, country)

**Required:**

- `plate`
- `country` (always required except for US, where it is optional and defaults to 'US')

**Optional:**

- `state` (required for some countries, e.g. US, AU, CA)
- `district` (required for Pakistan)

**Example:**

```php
$decodedPlate = $carsxe->plateDecoder(['plate' => '7XER187', 'state' => 'CA', 'country' => 'US']);
```

---

### `marketValue` – Estimate vehicle [market value](https://carsxe.com/vehicle-market-value) based on VIN

**Required:**

- `vin`

**Optional:**

- `state`
- `mileage`
- `condition`

**Example:**

```php
$marketValue = $carsxe->marketValue(['vin' => 'WBAFR7C57CC811956', 'state' => 'CA', 'mileage' => 50000, 'condition' => 'clean']);
```

---

### `marketValueV1` – Legacy market value (v1)

This is the legacy v1 endpoint (`GET /marketvalue`). It still works for existing integrations. For new code, use `marketValue` (v2), which also supports `state`, `mileage` and `condition`.

> **Note:** This method is not in every release. In a release without it, calling it throws an `Error` (`Call to undefined method`). To upgrade to the newest release, run `composer require carsxe/carsxe`. If it is still missing, it is not published yet.

**Required:**

- `vin`

**Optional:**

- `format` — keep the default, `json`. This SDK parses JSON, so `xml` fails

**Example:**

```php
$marketValueV1 = $carsxe->marketValueV1(['vin' => 'WBAFR7C57CC811956']);
```

---

### `history` – Retrieve [vehicle history](https://carsxe.com/vehicle-history)

**Required:**

- `vin`

**Optional:**

- None

**Example:**

```php
$history = $carsxe->history(['vin' => 'WBAFR7C57CC811956']);
```

---

### `images` – Fetch [images](https://carsxe.com/vehicle-images) by make, model, year, trim

**Required:**

- `make`
- `model`

**Optional:**

- `year`
- `trim`
- `color`
- `transparent`
- `angle`
- `photoType`
- `size`
- `license`

**Example:**

```php
$images = $carsxe->images(['make' => 'BMW', 'model' => 'X5', 'year' => '2019']);
```

---

### `recalls` – Get [safety recall](https://carsxe.com/vehicle-recalls) data for a VIN

**Required:**

- `vin`

**Optional:**

- None

**Example:**

```php
$recalls = $carsxe->recalls(['vin' => '1C4JJXR64PW696340']);
```

---

### `plateImageRecognition` – Read & decode [plates](https://carsxe.com/vehicle-plate-decoder) from images

<img alt="Sample license plate used in the examples" src="https://imagedelivery.net/moyiiSImjJPI_EZVxNMBBw/f49aed53-d736-4370-f3f4-97418841c800/public" width="280">

**Required:**

- `upload_url`

**Optional:**

- None

**Example:**

```php
$plateImage = $carsxe->plateImageRecognition(['upload_url' => 'https://imagedelivery.net/moyiiSImjJPI_EZVxNMBBw/f49aed53-d736-4370-f3f4-97418841c800/public']);
```

---

### `vinOcr` – Extract VINs from images using OCR

**Required:**

- `upload_url`

**Optional:**

- None

**Example:**

```php
$vinOcr = $carsxe->vinOcr(['upload_url' => 'https://imagedelivery.net/moyiiSImjJPI_EZVxNMBBw/f49aed53-d736-4370-f3f4-97418841c800/public']);
```

---

### `yearMakeModel` – Query [vehicle specs](https://carsxe.com/vehicle-specifications) by year, make, model and trim (optional)

**Required:**

- `year`
- `make`
- `model`

**Optional:**

- `trim`

**Example:**

```php
$ymm = $carsxe->yearMakeModel(['year' => '2023', 'make' => 'Toyota', 'model' => 'Camry']);
```

---

### `obdCodesDecoder` – Decode OBD error/diagnostic codes

**Required:**

- `code`

**Optional:**

- None

**Example:**

```php
$obdCode = $carsxe->obdCodesDecoder(['code' => 'P0115']);
```

### `lienAndTheft` – Check lien and theft status by VIN

**Required:**

- `vin`

**Optional:**

- None

**Example:**

```php
$lienTheft = $carsxe->lienAndTheft(['vin' => '2C3CDXFG1FH762860']);
```

---

### `recallsYmm` – Get [safety recall](https://carsxe.com/vehicle-recalls) data by year, make, and model

**Required:**

- `year`
- `make`
- `model`

**Optional:**

- None

**Example:**

```php
$recallsYmm = $carsxe->recallsYmm(['year' => '2026', 'make' => 'toyota', 'model' => 'corolla']);
```

---

### `submitBulkRecallBatch` – Submit many VINs for async [recall](https://carsxe.com/vehicle-recalls) checking

**Required (at least one):**

- `vins` (array of 17-character VIN strings)
- `csv` (inline CSV text)
- `csvUrl` (HTTPS URL to a CSV file)

**Optional:**

- `webhookUrl`

**Example:**

```php
$batch = $carsxe->submitBulkRecallBatch([
    'vins' => ['1HGBH41JXMN109186', '5YJSA1E26HF000001', '1C4JJXR64PW696340'],
    'webhookUrl' => 'https://your-server.com/webhook',
]);
```

---

### `getBulkRecallBatchStatus` – Poll a [recalls](https://carsxe.com/vehicle-recalls) batch job

**Required:**

- `batchId`

**Optional:**

- None

**Example:**

```php
$status = $carsxe->getBulkRecallBatchStatus(['batchId' => 'brb_mnablbn7_wvbaqv']);
```

---

### `getBulkRecallBatchResults` – Fetch completed [recalls](https://carsxe.com/vehicle-recalls) batch results as JSON

**Required:**

- `batchId`

**Optional:**

- None

**Example:**

```php
$results = $carsxe->getBulkRecallBatchResults(['batchId' => 'brb_mnablbn7_wvbaqv']);
```

---

### `downloadBulkRecallBatch` / `getBulkRecallBatchDownloadUrl` – Download [recalls](https://carsxe.com/vehicle-recalls) batch results as CSV

**Required:**

- `batchId`

**Optional:**

- None

**Example:**

```php
$csv = $carsxe->downloadBulkRecallBatch(['batchId' => 'brb_mnablbn7_wvbaqv']);
$downloadUrl = $carsxe->getBulkRecallBatchDownloadUrl(['batchId' => 'brb_mnablbn7_wvbaqv']);
```

---

### `ymmOptions` – Populate year / make / model / variant dropdowns

**Required:**

- None (omit filters to list years)

**Optional:**

- `dimension` (`years` | `makes` | `models` | `trims` | `variants`)
- `year`
- `make`
- `model`

**Example:**

```php
$years = $carsxe->ymmOptions([]);
$makes = $carsxe->ymmOptions(['year' => '2026']);
$models = $carsxe->ymmOptions(['make' => 'Toyota']);
$variants = $carsxe->ymmOptions(['year' => '2026', 'make' => 'Toyota', 'model' => 'Tacoma']);
```

---

> **Note:** The 14 methods below, from `recallsCampaigns` to `watchlistEvents`, are not in every release. In a release without them, calling them throws an `Error` (`Call to undefined method`). To upgrade to the newest release, run `composer require carsxe/carsxe`. If they are still missing, they are not published yet.

### `recallsCampaigns` – Look up a manufacturer [recall campaign](https://carsxe.com/recalls-campaigns) code

`GET /v1/recalls-campaigns`

**Required:**

- `make`
- `code`

**Optional:**

- None

**Example:**

```php
$campaign = $carsxe->recallsCampaigns(['make' => 'volkswagen', 'code' => '37M2']);
```

---

### `recallsCampaignsBulk` – Look up 1 to 100 [recall campaign](https://carsxe.com/recalls-campaigns) codes for one make

`POST /v1/recalls-campaigns/bulk`

**Required:**

- `make`
- `codes` (array of 1 to 100 codes)

**Optional:**

- None

**Example:**

```php
$campaigns = $carsxe->recallsCampaignsBulk(['make' => 'volkswagen', 'codes' => ['37M2', '37M3']]);
```

---

### `vehicleDimensions` – Get measurements, parking category and weight class

`GET /v1/vehicle/dimensions`

**Required (exactly one set):**

- `vin`
- or `plate` and `state` (US)
- or `year`, `make`, `model` and `trim`

**Optional:**

- None

**Example:**

```php
$dimensions = $carsxe->vehicleDimensions(['vin' => '3TMKB5FNXRM012539']);
```

---

### `vehicleClassify` – Get the same dimensions data from a photo of one US plate

`POST /v1/vehicle/classify`

**Required:**

- `upload_url` (public image URL)

**Optional:**

- None

**Example:**

```php
$classified = $carsxe->vehicleClassify(['upload_url' => 'https://example.com/us-plate.jpg']);
```

---

### `vehicleTco` – Project the [total cost of ownership](https://carsxe.com/vehicle-tco)

`GET /v1/vehicle/tco`

Available on request.

**Required:**

- `vin`
- `zip` (string, to keep leading zeros)
- `annual_miles`

**Optional:**

- `years`

**Example:**

```php
$tco = $carsxe->vehicleTco(['vin' => '4T1BF1FK6HU280187', 'zip' => '20878', 'annual_miles' => 12000]);
```

---

### `collateralScore` – Score vehicle collateral risk for lenders

`POST /v1/vehicle/collateral-score`

Available on request.

**Required:**

- `vin`
- `mileage`
- `zip` (string, to keep leading zeros)

**Optional:**

- `loan_term_months`

**Example:**

```php
$loan = ['vin' => '3TMKB5FNXRM012539', 'mileage' => 42000, 'zip' => '20878', 'loan_term_months' => 48];
$score = $carsxe->collateralScore($loan);
```

---

### `submitCollateralScoreBatch` – Score 1 to 500 vehicles in one batch

`POST /v1/vehicle/collateral-score/batch`

Available on request.

**Required:**

- `vehicles` (array of arrays with the `collateralScore` parameters)

**Optional:**

- `webhook_url`

**Example:**

```php
$scoreBatch = $carsxe->submitCollateralScoreBatch(['vehicles' => [$loan]]);
```

---

### `getCollateralScoreBatchStatus` – Get batch progress and results

`GET /v1/vehicle/collateral-score/batch`

Available on request.

**Required:**

- `batch_id`

**Optional:**

- None

**Example:**

```php
$scoreResults = $carsxe->getCollateralScoreBatchStatus(['batch_id' => $scoreBatch['batch_id']]);
```

---

### `watchlistRegister` – Monitor 1 to 25 VINs and get webhooks for recall and value changes

`POST /v1/watchlist/register`

> **Note:** VIN Watchlist endpoints work only when VIN Watchlist is available (otherwise they return 404), and your account must be on credit billing (otherwise 403).

Store the `webhook_secret` returned for each VIN. You need it to verify webhooks.

**Required:**

- `vins` (array of 1 to 25 VINs)
- `events` (array of `recall_new`, `recall_remedy_available`, `value_shift`)
- `webhook_url`

**Optional:**

- `value_alert` (array with `interval_days`, `threshold_percent`, `comparison_days`; only with `value_shift`)
- `metadata` (associative array)

**Example:**

```php
$registered = $carsxe->watchlistRegister([
    'vins' => ['1HGCV1F34LA000001'],
    'events' => ['recall_new', 'recall_remedy_available', 'value_shift'],
    'webhook_url' => 'https://example.com/webhooks/carsxe-watchlist',
    'value_alert' => ['interval_days' => 7, 'threshold_percent' => 8, 'comparison_days' => 30],
]);
```

---

### `watchlistUnregister` – Stop monitoring 1 to 25 VINs

`DELETE /v1/watchlist/unregister`

**Required:**

- `vins` (array of 1 to 25 VINs)

**Optional:**

- None

**Example:**

```php
$carsxe->watchlistUnregister(['vins' => ['1HGCV1F34LA000001']]);
```

---

### `watchlist` – List monitored VINs

`GET /v1/watchlist`

**Required:**

- None

**Optional:**

- `limit`
- `cursor` (the `next_cursor` of the previous page)

**Example:**

```php
$watched = $carsxe->watchlist(['limit' => 25]);
```

---

### `watchlistDashboard` – Get a summary of the monitored fleet

`GET /v1/watchlist/dashboard`

**Required:**

- None

**Optional:**

- None

**Example:**

```php
$fleet = $carsxe->watchlistDashboard();
```

---

### `watchlistTest` – Send a test webhook event for a registered VIN

`POST /v1/watchlist/test`

**Required:**

- `vin`

**Optional:**

- None

**Example:**

```php
$carsxe->watchlistTest(['vin' => '1HGCV1F34LA000001']);
```

---

### `watchlistEvents` – List webhook events and delivery status

`GET /v1/watchlist/events`

**Required:**

- None

**Optional:**

- `limit`
- `cursor` (the `next_cursor` of the previous page)

**Example:**

```php
$events = $carsxe->watchlistEvents(['limit' => 25]);
```

---

## Timeout

> **Note:** `setTimeout` is not in every release.

Requests wait up to 600 seconds to connect and for each read of the response, so slow batch calls can finish. To change this for one client:

```php
$carsxe->setTimeout(30); // seconds
```

If your app changed PHP's `default_socket_timeout` from its default of 60, the client uses that value until you call `setTimeout`.

---

## Errors

A failed request, including any 4xx or 5xx response, throws an `Exception` with the reason and, if there is one, the HTTP status code. In newer releases:

- Error messages never contain the request URL or your API key.
- A response that is not valid JSON throws an `Exception` that starts with `Invalid JSON in API response`.
- The 14 newest methods throw an `InvalidArgumentException` when a required parameter is missing.

---

### Notes

- **Parameter Names**: Use parameter names exactly as shown in this README to avoid errors. The client always sends its own `key` and `source`, so parameters with these names are ignored.
- **Autoloader**: Add `require_once __DIR__ . '/vendor/autoload.php';` at the top of your script if not already included by your framework or tool.
- **Response Format**: All API responses are PHP arrays for easy access and manipulation.

---

## License

This library is licensed under the MIT License. See the LICENSE file for details.
