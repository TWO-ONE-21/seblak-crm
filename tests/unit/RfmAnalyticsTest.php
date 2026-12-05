<?php

use App\Libraries\QrSvgGenerator;
use App\Models\PromotionModel;
use App\Models\RfmAnalyticsModel;
use CodeIgniter\Test\CIUnitTestCase;

final class RfmAnalyticsTest extends CIUnitTestCase
{
    public function testRecencyScoringBoundaries(): void
    {
        $this->assertSame(5, RfmAnalyticsModel::scoreRecency(0));
        $this->assertSame(5, RfmAnalyticsModel::scoreRecency(7));
        $this->assertSame(4, RfmAnalyticsModel::scoreRecency(8));
        $this->assertSame(4, RfmAnalyticsModel::scoreRecency(14));
        $this->assertSame(3, RfmAnalyticsModel::scoreRecency(15));
        $this->assertSame(3, RfmAnalyticsModel::scoreRecency(30));
        $this->assertSame(2, RfmAnalyticsModel::scoreRecency(31));
        $this->assertSame(2, RfmAnalyticsModel::scoreRecency(60));
        $this->assertSame(1, RfmAnalyticsModel::scoreRecency(61));
        $this->assertSame(1, RfmAnalyticsModel::scoreRecency(null));
    }

    public function testFrequencyScoringBoundaries(): void
    {
        $this->assertSame(5, RfmAnalyticsModel::scoreFrequency(10));
        $this->assertSame(4, RfmAnalyticsModel::scoreFrequency(9));
        $this->assertSame(4, RfmAnalyticsModel::scoreFrequency(6));
        $this->assertSame(3, RfmAnalyticsModel::scoreFrequency(5));
        $this->assertSame(3, RfmAnalyticsModel::scoreFrequency(3));
        $this->assertSame(2, RfmAnalyticsModel::scoreFrequency(2));
        $this->assertSame(1, RfmAnalyticsModel::scoreFrequency(1));
    }

    public function testMonetaryScoringBoundaries(): void
    {
        $this->assertSame(5, RfmAnalyticsModel::scoreMonetary(250000));
        $this->assertSame(4, RfmAnalyticsModel::scoreMonetary(249999));
        $this->assertSame(4, RfmAnalyticsModel::scoreMonetary(150000));
        $this->assertSame(3, RfmAnalyticsModel::scoreMonetary(149999));
        $this->assertSame(3, RfmAnalyticsModel::scoreMonetary(75000));
        $this->assertSame(2, RfmAnalyticsModel::scoreMonetary(74999));
        $this->assertSame(2, RfmAnalyticsModel::scoreMonetary(30000));
        $this->assertSame(1, RfmAnalyticsModel::scoreMonetary(29999));
    }

    public function testSegmentClassification(): void
    {
        $this->assertSame('champions', RfmAnalyticsModel::classifySegment(15, 10)['key']);
        $this->assertSame('champions', RfmAnalyticsModel::classifySegment(13, 5)['key']);
        $this->assertSame('loyal', RfmAnalyticsModel::classifySegment(12, 6)['key']);
        $this->assertSame('loyal', RfmAnalyticsModel::classifySegment(10, 4)['key']);
        $this->assertSame('potential', RfmAnalyticsModel::classifySegment(9, 3)['key']);
        $this->assertSame('potential', RfmAnalyticsModel::classifySegment(7, 2)['key']);
        $this->assertSame('at_risk', RfmAnalyticsModel::classifySegment(6, 2)['key']);
        $this->assertSame('at_risk', RfmAnalyticsModel::classifySegment(5, 2)['key']);
        $this->assertSame('lost', RfmAnalyticsModel::classifySegment(4, 1)['key']);
        $this->assertSame('lost', RfmAnalyticsModel::classifySegment(3, 1)['key']);
        $this->assertSame('new', RfmAnalyticsModel::classifySegment(0, 0)['key']);
    }

    public function testPromoDiscountCalculation(): void
    {
        $percentPromo = ['discount_type' => 'percent', 'discount_value' => 20];
        $this->assertSame(6000, PromotionModel::calculateDiscount($percentPromo, 30000));

        $fixedPromo = ['discount_type' => 'fixed', 'discount_value' => 5000];
        $this->assertSame(5000, PromotionModel::calculateDiscount($fixedPromo, 20000));
        $this->assertSame(3000, PromotionModel::calculateDiscount($fixedPromo, 3000));
    }

    public function testQrSvgGeneration(): void
    {
        $url    = 'https://seblak.domcloud.dev/bayar/0123456789abcdef0123456789abcdef';
        $matrix = QrSvgGenerator::encodeMatrix($url);
        $size   = count($matrix);

        $this->assertSame(37, $size);
        $this->assertSame(1, $matrix[$size - 8][8]);

        $svg = QrSvgGenerator::renderSvg($url, 210);
        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('viewBox="0 0 45 45"', $svg);
        $this->assertStringContainsString('<path d="', $svg);
    }
}
