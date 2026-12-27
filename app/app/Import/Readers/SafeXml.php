<?php

declare(strict_types=1);

namespace App\Import\Readers;

use DOMDocument;
use RuntimeException;

/** Opens XML from files that cannot be trusted. */
final class SafeXml
{
    private const string REFUSED = 'XML with a document type definition is not accepted';

    public static function parse(string $xml): DOMDocument
    {
        // No document type: it could contain references to other files or expand to a huge text.
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new RuntimeException(self::REFUSED);
        }
        $dom = new DOMDocument();
        $wasCollecting = libxml_use_internal_errors(true);
        $isLoaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($wasCollecting);
        if (!$isLoaded || !$dom->documentElement) {
            throw new RuntimeException('The XML is damaged');
        }
        // In another encoding, such as UTF-16, the check above does not see it.
        if ($dom->doctype) {
            throw new RuntimeException(self::REFUSED);
        }

        return $dom;
    }
}
