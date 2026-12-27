<?php

use App\Cms\Content\PricePresenter;

it('presents an active sale price and original price in the product currency', function () {
    $price = app(PricePresenter::class)->present('3250000.0000','2990000.0000','VND');

    expect($price['on_sale'])->toBeTrue()
        ->and($price['amount'])->toBe(2990000.0)
        ->and($price['currency'])->toBe('VND')
        ->and($price['current'])->toContain('2.990.000')
        ->and($price['current'])->toContain('₫')
        ->and($price['original'])->toContain('3.250.000')
        ->and($price['original'])->toContain('₫');
});

it('uses the currency stored on the product and shows quote only without a price', function () {
    $presenter = app(PricePresenter::class);
    $usd = $presenter->present('1250',null,'USD');
    $quote = $presenter->present(null,null,'VND');

    expect($usd['current'])->toContain('US$')
        ->and($usd['on_sale'])->toBeFalse()
        ->and($quote)->toBe(['quote_only'=>true,'current'=>null,'original'=>null,'on_sale'=>false,'amount'=>null,'currency'=>'VND']);
});

it('ignores an invalid sale amount so the visible amount and structured offer stay aligned', function () {
    $price = app(PricePresenter::class)->present('100.00', '125.00', 'USD');
    expect($price['on_sale'])->toBeFalse()->and($price['amount'])->toBe(100.0);
});
