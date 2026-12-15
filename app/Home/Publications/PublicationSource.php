<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * Where a publication comes from. The value is its segment in the reader
 * page's address (/principal/publicaciones/{source}/{id}).
 */
enum PublicationSource: string
{
    /** Written by Ideal 10 in ideal-10.com's panel, seen by every entity. */
    case General = 'general';

    /** Written by the entity itself, seen only by its own users. */
    case Entity = 'entidad';
}
