<?php
// Answers one HTTPS request on 127.0.0.1:443 with JSON that echoes the request.
// Usage: php stub.php PEM_FILE_WITH_CERTIFICATE_AND_KEY
$context = stream_context_create(['ssl' => ['local_cert' => $argv[1]]]);
$server = stream_socket_server('ssl://127.0.0.1:443', $errno, $error, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);
echo "ready\n";
$client = stream_socket_accept($server, 30);
// Drop the protocol: PHP 7.4 sends HTTP/1.0 and PHP 8 sends HTTP/1.1.
$request = preg_replace('~ HTTP/[\d.]+$~', '', trim(fgets($client)));
while (trim(fgets($client)) !== '') {
}
$body = json_encode(['stub' => true, 'request' => $request], JSON_UNESCAPED_SLASHES);
fwrite($client, "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: " . strlen($body) . "\r\nConnection: close\r\n\r\n$body");
fclose($client);
