<?php

namespace AMS;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\ResponseException;

class Client
{
    private readonly GuzzleClient $http;

    public function __construct(?GuzzleClient $http = null)
    {
        $this->http = $http ?? new GuzzleClient(['connect_timeout' => 5, 'timeout' => 30]);
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $options['headers'] = array_merge($options['headers'] ?? [], array_filter([
            'Authorization' => 'Bearer ' . ams_service_token(),
            'Accept' => 'application/json',
        ]));

        try {
            $response = $this->http->request($method, ams_api($path), $options);
        } catch (GuzzleException $e) {
            $response = $e instanceof ResponseException ? $e->getResponse() : null;

            if ($response === null) {
                throw new ApiException($e->getMessage(), 0);
            }

            throw new ApiException(
                'AMS API request failed: ' . $method . ' ' . $path,
                $response->getStatusCode(),
                json_decode((string) $response->getBody(), true),
            );
        }

        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('AMS API returned invalid JSON: ' . $method . ' ' . $path, $response->getStatusCode());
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
