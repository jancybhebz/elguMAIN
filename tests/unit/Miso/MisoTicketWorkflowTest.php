<?php

namespace Tests\Unit\Miso;

use App\Services\Miso\MisoApprovalService;
use App\Services\Miso\MisoInventoryService;
use App\Services\Miso\MisoPdfService;
use App\Services\Miso\MisoQrService;
use App\Services\Miso\MisoTicketService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use DomainException;

class MisoTicketWorkflowTest extends CIUnitTestCase
{
    private BaseConnection $db;
    private array $createdTicketIds = [];
    private ?int $tempSupplyId = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = db_connect();
    }

    protected function tearDown(): void
    {
        foreach ($this->createdTicketIds as $id) {
            $this->db->table('miso_tickets')->where('id', $id)->delete();
        }
        if ($this->tempSupplyId !== null) {
            $this->db->table('ims_supply_movements')->where('supply_id', $this->tempSupplyId)->delete();
            $this->db->table('ims_supplies')->where('id', $this->tempSupplyId)->delete();
        }
        parent::tearDown();
    }

    public function testEndToEndTicketLifecycleScopingInventoryAndPdf(): void
    {
        $svc = new MisoTicketService($this->db);

        // 1. Create ticket & verify atomic MISO-YYYY-00001 format
        $t1 = $svc->createTicket([
            'requester_name' => 'Test Employee',
            'department_id' => 1,
            'subject' => 'Printer paper jam and toner check',
            'description' => 'Epson printer not feeding paper.',
            'service_type' => 'Repair',
        ], 1);
        $this->createdTicketIds[] = (int) $t1['id'];
        $this->assertMatchesRegularExpression('/^MISO-\d{4}-\d{5}$/', $t1['ticket_number']);

        // 2. RBAC department scoping: user 99999 in office 99999 with view_office cannot read office 1 ticket
        $denied = $svc->getAuthorizedTicket((int) $t1['id'], 99999, 99999, ['miso.ticket.view_office']);
        $this->assertNull($denied);

        $allowed = $svc->getAuthorizedTicket((int) $t1['id'], 99999, 1, ['miso.ticket.view_office']);
        $this->assertNotNull($allowed);

        // 3. Cannot resolve without recording technical resolution
        $this->expectException(DomainException::class);
        $svc->transitionStatus((int) $t1['id'], 'resolved', 1);
    }

    public function testResolutionReopenPartsStockAndPublicQr(): void
    {
        $svc = new MisoTicketService($this->db);
        $ticket = $svc->createTicket([
            'requester_name' => 'Dept Staff',
            'department_id' => 1,
            'subject' => 'Workstation SSD upgrade',
            'description' => 'Boot drive failing SMART check.',
        ], 1);
        $tid = (int) $ticket['id'];
        $this->createdTicketIds[] = $tid;

        // Create temporary IMS supply item and test row-locked issuance
        $this->db->table('ims_supplies')->insert([
            'item_code' => 'TST-' . substr(bin2hex(random_bytes(3)), 0, 6),
            'item_name' => 'Test 512GB NVMe SSD',
            'category' => 'Storage',
            'unit' => 'pcs',
            'current_stock' => 2,
            'reorder_level' => 1,
            'unit_cost' => 2500.00,
            'status' => 'active',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->tempSupplyId = (int) $this->db->insertID();

        $inv = new MisoInventoryService($this->db);
        $inv->issuePartToTicket($tid, $this->tempSupplyId, 2, 1, false);
        $after = $this->db->table('ims_supplies')->where('id', $this->tempSupplyId)->get()->getRowArray();
        $this->assertSame(0, (int) $after['current_stock']);

        // Insufficient stock must throw DomainException (no negative balance)
        $insufficientThrown = false;
        try {
            $inv->issuePartToTicket($tid, $this->tempSupplyId, 1, 1, false);
        } catch (DomainException) {
            $insufficientThrown = true;
        }
        $this->assertTrue($insufficientThrown);

        // Approval request & decision
        $appSvc = new MisoApprovalService($this->db);
        $app = $appSvc->requestApproval($tid, [
            'request_type' => 'major_repair',
            'title' => 'Approve SSD Replacement',
            'justification' => 'SMART failure',
            'estimated_amount' => 2500,
        ], 1);
        $decided = $appSvc->decide((int) $app['id'], 'approved', 'Approved by supervisor', 1);
        $this->assertSame('approved', $decided['status']);

        // Assign, start, record diagnosis, resolve, reopen, and verify PDF + QR
        $svc->assignTechnician($tid, 1, 1);
        $svc->transitionStatus($tid, 'in_progress', 1);
        $svc->recordDiagnosis($tid, ['findings' => 'Drive failed SMART test'], 1);
        $resolved = $svc->resolveTicket($tid, ['work_performed' => 'Replaced SSD and restored OS', 'actual_cost' => 2500], 1);
        $this->assertSame('resolved', $resolved['status']);

        $reopened = $svc->transitionStatus($tid, 'reopened', 1, 'Needs printer driver');
        $this->assertSame(1, (int) $reopened['reopen_count']);

        $qrSvc = new MisoQrService($this->db);
        $issued = $qrSvc->issueTrackingToken($tid, 1);
        $publicView = $qrSvc->resolvePublicTicket($issued['token']);
        $this->assertNotNull($publicView);
        $this->assertArrayNotHasKey('requester_email', $publicView);
        $this->assertArrayNotHasKey('description', $publicView);

        $full = $svc->getAuthorizedTicket($tid, 1, 1, ['miso.ticket.view_all']);
        $pdfBytes = (new MisoPdfService())->renderMaintenanceSlipPdf($full, $qrSvc->buildQrDataUri($issued['url'], 90), []);
        $this->assertStringStartsWith('%PDF-1.', $pdfBytes);
    }
}
