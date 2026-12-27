<?php

declare(strict_types=1);

namespace App\Enums;

/** Kind of a document. The folder of a file decides it: config/documents.php. */
enum DocumentType: string
{
    use HasValues;

    case Invoice = 'invoice';
    case ElectronicInvoice = 'einvoice';
    case DeliveryNote = 'delivery_note';
    case Email = 'email';
    case Contract = 'contract';
    case PriceList = 'price_list';
    case Rule = 'rule';
    case Law = 'law';
    /** A file in an unknown folder. */
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Invoice => 'Invoice',
            self::ElectronicInvoice => 'Electronic invoice',
            self::DeliveryNote => 'Delivery note',
            self::Email => 'E-mail',
            self::Contract => 'Contract',
            self::PriceList => 'Price list',
            self::Rule => 'Company rule',
            self::Law => 'Law',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> the types that can be chosen in a filter, with their labels */
    public static function getChoices(): array
    {
        $types = array_filter(self::cases(), fn(self $type) => $type !== self::Other);

        return array_combine(array_column($types, 'value'), array_map(fn(self $type) => $type->getLabel(), $types));
    }

    /** @return list<self> */
    public static function getInvoices(): array
    {
        return [self::Invoice, self::ElectronicInvoice];
    }

    /** @return list<self> documents that agree on prices */
    public static function getPriceSources(): array
    {
        return [self::Contract, self::PriceList];
    }

    public function isInvoice(): bool
    {
        return in_array($this, self::getInvoices(), true);
    }

    public function agreesPrices(): bool
    {
        return in_array($this, self::getPriceSources(), true);
    }

    /** Business forms with a number, parties, a table and totals. */
    public function isForm(): bool
    {
        return $this->isInvoice() || $this === self::DeliveryNote;
    }

    /** Documents that exist in several versions, each valid for some time. */
    public function hasVersions(): bool
    {
        return $this->agreesPrices() || $this === self::Rule;
    }
}
