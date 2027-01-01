<?php

namespace AMS;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

/**
 * Reads AMS and asks it for things, outside the messages of the outbox
 * (AMS\BridgeClient). An answer is a 2xx with JSON and anything else is an
 * ApiException, so a screen never takes a redirect to a login page or an empty
 * answer for an empty list.
 */
class Client
{
    private readonly GuzzleClient $http;

    public function __construct(?GuzzleClient $http = null)
    {
        $this->http = $http ?? new GuzzleClient(['connect_timeout' => 5, 'timeout' => 30]);
    }

    private function request(string $method, string $path, array $options = []): array
    {
        try {
            $url = ams_api($path);
            $options['headers'] = ['Authorization' => 'Bearer ' . ams_service_token(), 'Accept' => 'application/json'];
        } catch (RuntimeException $e) {
            throw new ApiException($e->getMessage(), 0, null, $e);
        }

        try {
            $response = $this->http->request($method, $url, [...$options, 'allow_redirects' => false, 'http_errors' => false]);
        } catch (GuzzleException $e) {
            throw new ApiException($e->getMessage(), 0, null, $e);
        }

        $status = $response->getStatusCode();
        $decoded = json_decode((string) $response->getBody(), true);

        if ($status < 200 || $status >= 300) {
            throw new ApiException('AMS API request failed: ' . $method . ' ' . $path, $status, is_array($decoded) ? $decoded : null);
        }

        if (! is_array($decoded)) {
            throw new ApiException('AMS API returned no JSON: ' . $method . ' ' . $path, $status);
        }

        return $decoded;
    }

    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, ['query' => $query]);
    }

    public function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, ['json' => $body]);
    }

    public function put(string $path, array $body = []): array
    {
        return $this->request('PUT', $path, ['json' => $body]);
    }

    public function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }
}
