<?php

namespace Tests\Unit;

use App\Payments\VerotelFlexPay;
use PHPUnit\Framework\TestCase;

class VerotelFlexPayTest extends TestCase
{
    public function test_signature_matches_the_flexpay_purchase_example(): void
    {
        $flexPay = new VerotelFlexPay('64233', 'BddJxtUBkDgFB9kj7Zwguxde4gAqha', 'https://secure.verotel.com');

        $signature = $flexPay->sign([
            'custom1' => 'xxyyzz',
            'description' => 'Super video download',
            'priceAmount' => '9.99',
            'priceCurrency' => 'USD',
            'shopID' => '64233',
            'type' => 'purchase',
            'version' => '4',
        ]);

        $this->assertSame('ccaf2357fe330654322a1b0f3f92984b3fe2a1462d6fc5082650a00c5ada2f2a', $signature);
    }

    public function test_email_is_excluded_from_startorder_signature(): void
    {
        $flexPay = new VerotelFlexPay('12345', 'secret-key', 'https://secure.verotel.com');

        $withoutEmail = $flexPay->sign([
            'priceAmount' => '2.00',
            'priceCurrency' => 'EUR',
            'shopID' => '12345',
            'type' => 'purchase',
            'version' => '4',
        ]);

        $withEmail = $flexPay->sign([
            'email' => 'pareja@example.com',
            'priceAmount' => '2.00',
            'priceCurrency' => 'EUR',
            'shopID' => '12345',
            'type' => 'purchase',
            'version' => '4',
        ]);

        $this->assertSame($withoutEmail, $withEmail);
    }
}
