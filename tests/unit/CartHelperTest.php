<?php

use CodeIgniter\Test\CIUnitTestCase;

final class CartHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper(['url', 'crm']);
    }

    public function testCartSummaryHandlesEmptyCart(): void
    {
        $summary = cart_summary([]);

        $this->assertSame([], $summary['items']);
        $this->assertSame(0, $summary['count']);
        $this->assertSame(0, $summary['subtotal']);
    }

    public function testCartSummaryComputesCountSubtotalAndFallbackImage(): void
    {
        $summary = cart_summary([
            'k1' => [
                'key'        => 'k1',
                'product_id' => 1,
                'name'       => 'Seblak Original',
                'price'      => 15000,
                'image_path' => 'assets/images/products/ceker-mercon.jpg',
                'qty'        => 2,
                'notes'      => 'Level 3 | Berkuah',
            ],
            'k2' => [
                'key'        => 'k2',
                'product_id' => 4,
                'name'       => 'Chicken Roll Crispy',
                'price'      => 10000,
                'image_path' => '',
                'qty'        => 1,
                'notes'      => '',
            ],
            'zero' => [
                'key'        => 'zero',
                'product_id' => 9,
                'name'       => 'Ignored',
                'price'      => 5000,
                'image_path' => '',
                'qty'        => 0,
            ],
        ]);

        $this->assertSame(3, $summary['count']);
        $this->assertSame(40000, $summary['subtotal']);
        $this->assertCount(2, $summary['items']);
        $this->assertSame(30000, $summary['items'][0]['line_subtotal']);
        $this->assertStringContainsString('assets/images/docs/outlet-spanduk.jpg', $summary['items'][1]['image_url']);
    }

    public function testAssetUrlAppendsVersionQuery(): void
    {
        $url = asset_url('assets/css/crm-theme.css');
        $this->assertMatchesRegularExpression('/assets\/css\/crm-theme\.css\?v=\d+$/', $url);
    }
}
