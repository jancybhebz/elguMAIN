<?php

namespace Tests\Unit\Procurement;

use App\Filters\RoleFilter;
use App\Models\Procurement\PpmpItemModel;
use App\Models\Procurement\PpmpModel;
use CodeIgniter\Test\CIUnitTestCase;

class PpmpModelTest extends CIUnitTestCase
{
    public function testRoleFilterNormalizesNgpaAliases(): void
    {
        $this->assertSame('end_user', RoleFilter::normalizeRole('End User'));
        $this->assertSame('dept_head', RoleFilter::normalizeRole('Department Head'));
        $this->assertSame('budget_officer', RoleFilter::normalizeRole('LGU Budget Officer'));
        $this->assertSame('bac_secretariat', RoleFilter::normalizeRole('BAC Secretariat'));
        $this->assertSame('hope', RoleFilter::normalizeRole('Head of Procuring Entity'));
        $this->assertSame('hope', RoleFilter::normalizeRole('Mayor'));
        $this->assertSame('administrator', RoleFilter::normalizeRole('Administrator'));
    }

    public function testPpmpItemModelRejectsInvalidDateFormatsAndZeroBudget(): void
    {
        $itemModel = new PpmpItemModel();

        $valid = $itemModel->validate([
            'ppmp_id'             => 1,
            'project_description' => 'Procurement of Office Supplies',
            'project_type'        => 'Goods',
            'quantity_size'       => str_repeat('Book Paper A4, ', 30), // > 255 chars
            'procurement_mode'    => 'Small Value Procurement',
            'pre_proc_conference' => 0,
            'start_procurement'   => '02/2026',
            'end_procurement'     => '03/2026',
            'delivery_period'     => '04/2026',
            'source_of_funds'     => 'General Fund',
            'estimated_budget'    => '150000.00',
        ]);
        $this->assertTrue($valid, 'Valid 12-column NGPA item should pass validation.');

        $invalid = $itemModel->validate([
            'ppmp_id'             => 1,
            'project_description' => 'Invalid Item',
            'project_type'        => 'Goods',
            'quantity_size'       => '1 lot',
            'procurement_mode'    => 'Competitive Bidding',
            'start_procurement'   => '2026-02', // invalid format (expects MM/YYYY)
            'end_procurement'     => '13/2026', // invalid month
            'delivery_period'     => '04/2026',
            'source_of_funds'     => 'General Fund',
            'estimated_budget'    => '0.00', // must be > 0
        ]);
        $this->assertFalse($invalid);
        $errors = $itemModel->errors();
        $this->assertArrayHasKey('start_procurement', $errors);
        $this->assertArrayHasKey('end_procurement', $errors);
        $this->assertArrayHasKey('estimated_budget', $errors);
    }

    public function testSaveWithItemsRejectsEmptyItemsArray(): void
    {
        $ppmpModel = new PpmpModel();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('At least one PPMP line item is required.');

        $ppmpModel->saveWithItems([
            'fiscal_year' => 2026,
            'plan_type'   => 'indicative',
            'office_id'   => 1,
        ], []);
    }
}
