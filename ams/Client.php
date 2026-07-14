<?php

namespace AMS;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\RequestException;

class Client
{
    private GuzzleClient $http;

    public function __construct(?GuzzleClient $http = null)
    {
        $this->http = $http ?? new GuzzleClient;
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $options['headers'] = array_merge($options['headers'] ?? [], array_filter([
            'Authorization' => 'Bearer ' . ams_service_token(),
            'Accept' => 'application/json',
            'Host' => ams_tenant_domain(),
        ]));

        try {
            $response = $this->http->request($method, ams_api($path), $options);
        } catch (RequestException $e) {
            $response = $e->getResponse();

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

        return $body === '' ? [] : json_decode($body, true);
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
