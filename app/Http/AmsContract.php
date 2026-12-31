<?php

declare(strict_types=1);

namespace App\Http;

/**
 * The AMS bridge contract financiero speaks on api/*.php. Its example files
 * are in tests/Fixtures/AmsBridge/v1/, byte for byte the ones AMS has: a
 * change to the contract changes both copies and EXAMPLES_DIGEST together.
 */
final class AmsContract
{
    public const int VERSION = 1;

    /** `digest` of the example files' manifest.json. */
    public const string EXAMPLES_DIGEST = 'ff96ef4a7240cb6ec5e700265c208ba526120e42ca2e810e6b05acd063529c50';
}
