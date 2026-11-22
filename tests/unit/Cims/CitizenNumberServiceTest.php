<?php

use App\Services\Cims\CitizenNumberService;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class CitizenNumberServiceTest extends CIUnitTestCase
{
    private $testDb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testDb = db_connect('tests');
        $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable('cims_number_sequences')));
        $forge = \Config\Database::forge('tests');
        $forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'sequence_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'scope_year' => ['type' => 'INTEGER'],
            'next_number' => ['type' => 'INTEGER', 'default' => 1],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $forge->addKey('id', true);
        $forge->addUniqueKey(['sequence_code', 'scope_year']);
        $forge->createTable('cims_number_sequences');
    }

    protected function tearDown(): void
    {
        $this->testDb->query('DROP TABLE IF EXISTS ' . $this->testDb->escapeIdentifiers($this->testDb->prefixTable('cims_number_sequences')));
        parent::tearDown();
    }

    public function testNumbersAreUniqueAndIncrementForEachSequence(): void
    {
        $service = new CitizenNumberService($this->testDb);
        $year = \CodeIgniter\I18n\Time::now('Asia/Manila')->format('Y');

        $this->assertSame('CIMS-' . $year . '-000001', $service->next('citizen', 'CIMS'));
        $this->assertSame('CIMS-' . $year . '-000002', $service->next('citizen', 'CIMS'));
        $this->assertSame('HH-' . $year . '-000001', $service->next('household', 'HH'));
    }
}
