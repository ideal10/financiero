<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

/**
 * An answer without what the bridge contract added to it, so a test of what a
 * module does reads only the keys of its endpoint. AmsAnswerContractTest and
 * AmsEndpointTest cover the envelope.
 */
trait OldAnswerKeys
{
    /**
     * @param  array<mixed>  $body
     * @return array<mixed>
     */
    private static function oldKeys(array $body): array
    {
        if (! array_key_exists('outcome', $body)) {
            return $body;
        }
        if ($body['ok'] === false) {
            unset($body['ok']);
        }

        return array_diff_key($body, array_flip(['outcome', 'code', 'retryable', 'message', 'replayed']));
    }
}
