<?php

namespace App\Cms\Content;

use NumberFormatter;

final class PricePresenter
{
    /** @return array{quote_only:bool,current:?string,original:?string,on_sale:bool,amount:?float,currency:string} */
    public function present(mixed $price, mixed $salePrice, ?string $currency): array
    {
        $currency = strtoupper($currency ?: 'VND');
        if ($price === null || $price === '') {
            return ['quote_only' => true, 'current' => null, 'original' => null, 'on_sale' => false, 'amount' => null, 'currency' => $currency];
        }

        $price = (float) $price;
        $salePrice = $salePrice !== null && $salePrice !== '' ? (float) $salePrice : null;
        $onSale = $salePrice !== null && $salePrice >= 0 && $salePrice < $price;
        $formatter = new NumberFormatter(app()->getLocale() === 'en' ? 'en_US' : 'vi_VN', NumberFormatter::CURRENCY);
        $current = $formatter->formatCurrency($onSale ? $salePrice : $price, $currency);
        $original = $onSale ? $formatter->formatCurrency($price, $currency) : null;

        return [
            'quote_only' => false,
            'current' => $current === false ? number_format($onSale ? $salePrice : $price, 2, ',', '.').' '.$currency : $current,
            'original' => $original === false ? number_format($price, 2, ',', '.').' '.$currency : $original,
            'on_sale' => $onSale,
            'amount' => $onSale ? $salePrice : $price,
            'currency' => $currency,
        ];
    }
}
