<?php

namespace Tests\Unit;

use App\Models\Legislative\LibraryArchiveModel;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;

final class LegislativeLibraryArchiveTest extends CIUnitTestCase
{
    public function testArchiveNumbersUseTheSevenDigitLibrarySequence(): void
    {
        $this->assertSame('LA0000001', LibraryArchiveModel::formatArchiveNumber(1));
        $this->assertSame('LA0000042', LibraryArchiveModel::formatArchiveNumber(42));
        $this->assertSame('LA9999999', LibraryArchiveModel::formatArchiveNumber(9999999));
    }

    public function testArchiveNumberRejectsValuesOutsideTheAvailableSequence(): void
    {
        $this->expectException(InvalidArgumentException::class);
        LibraryArchiveModel::formatArchiveNumber(10000000);
    }
}
