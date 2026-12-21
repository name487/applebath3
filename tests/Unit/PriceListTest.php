<?php

namespace Tests\Unit;

use App\Http\Requests\Admin\SaveProductRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PriceListTest extends TestCase
{
    /**
     * @return array<string, array{string, list<int>}>
     */
    public static function priceLists(): array
    {
        return [
            'comma and space' => ['17100, 117000, 144000', [17100, 117000, 144000]],
            'no spaces' => ['17100,117000', [17100, 117000]],
            'indian grouping' => ['₹1,25,000, ₹1,50,000', [125000, 150000]],
            'international grouping' => ['125,000; 99', [125000, 99]],
            'one per line' => ["55000\n58000", [55000, 58000]],
            'single' => ['108000', [108000]],
            'empty' => ['', []],
        ];
    }

    #[DataProvider('priceLists')]
    public function test_price_lists_typed_in_the_admin_panel_are_read_correctly(string $text, array $expected): void
    {
        $this->assertSame($expected, SaveProductRequest::parsePrices($text));
    }
}
