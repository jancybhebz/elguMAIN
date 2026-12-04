<?php

namespace Tests\Unit\SocialWelfare;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\SocialWelfare\Models\BeneficiaryModel;

class BeneficiaryDeduplicationTest extends CIUnitTestCase
{
    public function testNormalizeNameStripsPunctuationAndCase(): void
    {
        $this->assertSame('mariadelacruz', BeneficiaryModel::normalizeName(' Maria  De La Cruz '));
        $this->assertSame('juanjr', BeneficiaryModel::normalizeName('Juan, Jr.'));
    }

    public function testFuzzyNameMatchDetectsMinorSpellingVariations(): void
    {
        $normFirst = BeneficiaryModel::normalizeName('Catherine');
        $normLast = BeneficiaryModel::normalizeName('Santos');

        $this->assertTrue(BeneficiaryModel::isFuzzyNameMatch($normFirst, $normLast, 'Katherine', 'Santos'));
        $this->assertTrue(BeneficiaryModel::isFuzzyNameMatch($normFirst, $normLast, 'Catherine', 'Santoz'));
        $this->assertFalse(BeneficiaryModel::isFuzzyNameMatch($normFirst, $normLast, 'Roberto', 'Reyes'));
    }
}
