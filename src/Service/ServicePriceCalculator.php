<?php
declare(strict_types=1);

namespace App\Service;

/**
 * Расчёт цен по классам кузова от базовой цены (Хэтчбек = 1.0).
 */
final class ServicePriceCalculator
{
    /**
     * Коэффициенты привязаны к названиям из car_classes().
     *
     * @var array<string, float>
     */
    private const MULTIPLIERS = [
        'Хэтчбек' => 1.0,
        'Седан' => 1.2,
        'Универсал' => 1.3,
        'Купе / Спорт' => 1.4,
        'Кроссовер / SUV' => 1.5,
        'Минивэн' => 1.7,
    ];

    /**
     * @return array<string, float>
     */
    public static function multipliers(): array
    {
        return self::MULTIPLIERS;
    }

    /**
     * Рассчитать цены всех классов. Округление вниз до сотен рублей.
     *
     * @return array<string, float|null>
     */
    public static function calculate(?float $basePrice): array
    {
        $prices = [];
        foreach (car_classes() as $bodyType) {
            if ($basePrice === null) {
                $prices[$bodyType] = null;
                continue;
            }
            $multiplier = self::MULTIPLIERS[$bodyType] ?? 1.0;
            $prices[$bodyType] = self::floorToHundreds($basePrice * $multiplier);
        }
        return $prices;
    }

    public static function floorToHundreds(float $amount): float
    {
        return floor(round($amount, 2) / 100) * 100;
    }

    /**
     * Минимальная рассчитанная цена (она же «Цена от»).
     *
     * @param array<string, float|null> $prices
     */
    public static function priceFrom(array $prices): ?float
    {
        $minimum = null;
        foreach ($prices as $price) {
            if ($price !== null && ($minimum === null || $price < $minimum)) {
                $minimum = (float) $price;
            }
        }
        return $minimum;
    }
}
