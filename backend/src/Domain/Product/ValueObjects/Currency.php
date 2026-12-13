<?php

declare(strict_types=1);

namespace Src\Domain\Product\ValueObjects;

enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case CAD = 'CAD';
    case AUD = 'AUD';
    case JPY = 'JPY';
    case NZD = 'NZD';
    case CHF = 'CHF';
    case SEK = 'SEK';
    case PLN = 'PLN';

    public static function fromString(string $value): self
    {
        return self::from(strtoupper(trim($value)));
    }

    public static function tryFromString(string $value): ?self
    {
        return self::tryFrom(strtoupper(trim($value)));
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
            self::CAD => 'C$',
            self::AUD => 'A$',
            self::JPY => '¥',
            self::NZD => 'NZ$',
            self::CHF => 'CHF ',
            self::SEK => 'kr ',
            self::PLN => 'zł',
        };
    }

    public function format(int $amountInCents): string
    {
        $decimal = $amountInCents / 100;

        return match ($this) {
            self::USD => sprintf('$%.2f', $decimal),
            self::EUR => sprintf('%.2f EUR', $decimal),
            self::GBP => sprintf('£%.2f', $decimal),
            self::CAD => sprintf('C$%.2f', $decimal),
            self::AUD => sprintf('A$%.2f', $decimal),
            self::JPY => sprintf('¥%.2f', $decimal),
            self::NZD => sprintf('NZ$%.2f', $decimal),
            self::CHF => sprintf('CHF %.2f', $decimal),
            self::SEK => sprintf('%.2f kr', $decimal),
            self::PLN => sprintf('%.2f zł', $decimal),
        };
    }

    /**
     * @return array<self>
     */
    public static function all(): array
    {
        return self::cases();
    }
}
