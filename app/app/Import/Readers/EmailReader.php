<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;
use App\Support\Text;
use ZBateson\MailMimeParser\Header\DateHeader;
use ZBateson\MailMimeParser\Header\HeaderConsts;
use ZBateson\MailMimeParser\MailMimeParser;

/** Emails. */
final class EmailReader implements FormatReader
{
    public function read(string $file): Content
    {
        $handle = fopen($file, 'r');
        $mail = new MailMimeParser()->parse($handle, true);
        $body = $mail->getTextContent();
        if ($body === null) {
            $body = html_entity_decode(
                strip_tags(preg_replace('#<(br|/p|/div)[^>]*>#i', "\n", $mail->getHtmlContent() ?? '')),
                ENT_QUOTES | ENT_HTML5,
            );
        }
        $header = fn(string $name) => trim(Text::clean((string) $mail->getHeaderValue($name)));
        $sent = $mail->getHeader(HeaderConsts::DATE);
        $date = $sent instanceof DateHeader ? $sent->getDateTime() : null;
        $content = new Content();
        $content->title = $header(HeaderConsts::SUBJECT);
        $content->fields = [
            'date' => $date?->format('Y-m-d'),
            'from' => $header(HeaderConsts::FROM),
            'to' => $header(HeaderConsts::TO),
        ];
        $content->ownWords = $content->title . "\n" . Text::clean((string) $body);
        $content->addTextPage(
            trim(
                "From: {$content->fields['from']}\nTo: {$content->fields['to']}\nDate: " .
                    $date?->format('Y-m-d H:i') .
                    "\nSubject: {$content->title}\n\n" .
                    trim(Text::clean((string) $body)),
            ),
        );

        return $content;
    }
}
