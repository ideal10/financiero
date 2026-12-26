<?php

declare(strict_types=1);

namespace AMS;

use GuzzleHttp\Client as GuzzleClient;
use RuntimeException;

/**
 * What Ideal 10 writes in AMS's Admin for every financiero: the help
 * (App\Help\HelpCenter) and the general publications of the home page
 * (App\Home\Publications\GeneralPublications). Read through the AMS bridge
 * (/office/api/financiero/content/…) with the entity's own token.
 *
 * The home page waits for it, so it gives up sooner than the rest of the
 * bridge, and every failure is one ContentUnavailable: the pages go on
 * without the content.
 */
final readonly class Content
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client(new GuzzleClient(['connect_timeout' => 3, 'timeout' => 10]));
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed> the decoded body; [] for a 404 when $allowNotFound
     *
     * @throws ContentUnavailable
     */
    public function get(string $path, array $query = [], bool $allowNotFound = false): array
    {
        try {
            return $this->client->get('/content/' . $path, $query);
        } catch (RuntimeException $e) {
            // Also a missing AMS_* setting, which ams_env() reports as a RuntimeException.
            if ($allowNotFound && $e instanceof ApiException && $e->statusCode === 404) {
                return [];
            }

            $status = $e instanceof ApiException && $e->statusCode !== 0 ? " ({$e->statusCode})" : '';

            throw new ContentUnavailable("AMS content could not be read: {$path}: {$e->getMessage()}{$status}", 0, $e);
        }
    }
}
