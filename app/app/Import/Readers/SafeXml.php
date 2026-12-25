<?php

declare(strict_types=1);

namespace App\Import\Readers;

use DOMDocument;
use RuntimeException;

/** Opens XML from files that cannot be trusted. */
final class SafeXml
{
    public static function parse(string $xml): DOMDocument
    {
        // No document type: it could contain references to other files or expand to a huge text.
        if (stripos(substr($xml, 0, 10000), '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new RuntimeException('XML with a document type definition is not accepted');
        }
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            throw new RuntimeException('The XML is damaged');
        }

        return $dom;
    }
}
