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

    public function testGenerateTransferCodeUsesBankPrefixAndInvoiceDigits(): void
    {
        $codeMandiri = \App\Models\OrderModel::generateTransferCode('mandiri', 'INV-20261211-0042');
        $this->assertStringStartsWith('88908', $codeMandiri);
        $this->assertMatchesRegularExpression('/^88908\d{8}$/', $codeMandiri);

        $codeFallback = \App\Models\OrderModel::generateTransferCode('unknown-bank', 'INV-20261211-0007');
        $this->assertStringStartsWith('88908', $codeFallback);
        $this->assertMatchesRegularExpression('/^88908\d{8}$/', $codeFallback);

        $bri = transfer_bank_info('bri');
        $this->assertSame('Bank BRI', $bri['name']);
    }

    public function testOrderPaymentBadgeReflectsTransferAndQrisStates(): void
    {
        $unpaid = order_payment_badge([
            'payment_method' => 'transfer',
            'payment_status' => 'unpaid',
            'payment_proof'  => null,
        ]);
        $this->assertSame('Belum Transfer', $unpaid['label']);
        $this->assertSame('warning', $unpaid['badge']);

        $uploaded = order_payment_badge([
            'payment_method' => 'transfer',
            'payment_status' => 'unpaid',
            'payment_proof'  => 'assets/uploads/proofs/test.png',
        ]);
        $this->assertSame('Sudah Transfer (Cek Bukti)', $uploaded['label']);
        $this->assertSame('info', $uploaded['badge']);

        $paid = order_payment_badge([
            'payment_method' => 'transfer',
            'payment_status' => 'paid',
            'payment_proof'  => 'assets/uploads/proofs/test.png',
        ]);
        $this->assertSame('Lunas', $paid['label']);
        $this->assertSame('success', $paid['badge']);

        $qrisPaid = order_payment_badge([
            'payment_method' => 'qris',
            'payment_status' => 'paid',
        ]);
        $this->assertSame('QRIS Lunas', $qrisPaid['label']);
        $this->assertSame('success', $qrisPaid['badge']);
    }

    public function testNonMemberPromoSegmentEligibilityRules(): void
    {
        $this->assertTrue(\App\Models\PromotionModel::isCustomerEligibleForSegment('all', 'loyal', false));
        $this->assertTrue(\App\Models\PromotionModel::isCustomerEligibleForSegment('non_member', 'non_member', false));
        $this->assertTrue(\App\Models\PromotionModel::isCustomerEligibleForSegment('non_member', 'lost', true));
        $this->assertFalse(\App\Models\PromotionModel::isCustomerEligibleForSegment('non_member', 'loyal', false));
        $this->assertFalse(\App\Models\PromotionModel::isCustomerEligibleForSegment('champions', 'loyal', false));
    }
}
