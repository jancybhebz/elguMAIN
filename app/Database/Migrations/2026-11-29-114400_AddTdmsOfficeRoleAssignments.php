<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTdmsOfficeRoleAssignments extends Migration
{
    public function up()
    {
        $fields = [];
        if (! $this->db->fieldExists('office_id', 'tdms_transactions')) $fields['office_id'] = ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true];
        if (! $this->db->fieldExists('assigned_role_id', 'tdms_transactions')) $fields['assigned_role_id'] = ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true];
        if ($fields !== []) $this->forge->addColumn('tdms_transactions', $fields);

        $indexes = array_column($this->db->getIndexData('tdms_transactions'), 'name');
        $foreignKeys = array_column($this->db->getForeignKeyData('tdms_transactions'), 'constraint_name');
        $addedIndex = false;
        if (!in_array('idx_tdms_transactions_office_status', $indexes, true)) {$this->forge->addKey(['office_id', 'status'], false, false, 'idx_tdms_transactions_office_status');$addedIndex=true;}
        if (!in_array('idx_tdms_transactions_role_status', $indexes, true)) {$this->forge->addKey(['assigned_role_id', 'status'], false, false, 'idx_tdms_transactions_role_status');$addedIndex=true;}
        if (!in_array('fk_tdms_transactions_office', $foreignKeys, true)) {$this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'SET NULL', 'fk_tdms_transactions_office');$addedIndex=true;}
        if (!in_array('fk_tdms_transactions_role', $foreignKeys, true)) {$this->forge->addForeignKey('assigned_role_id', 'user_role', 'id', 'CASCADE', 'SET NULL', 'fk_tdms_transactions_role');$addedIndex=true;}
        if ($addedIndex) $this->forge->processIndexes('tdms_transactions');
    }

    public function down()
    {
        foreach (['fk_tdms_transactions_office', 'fk_tdms_transactions_role'] as $key) $this->forge->dropForeignKey('tdms_transactions', $key);
        foreach (['idx_tdms_transactions_office_status', 'idx_tdms_transactions_role_status'] as $key) $this->forge->dropKey('tdms_transactions', $key, false);
        $fields = [];
        if ($this->db->fieldExists('office_id', 'tdms_transactions')) $fields[] = 'office_id';
        if ($this->db->fieldExists('assigned_role_id', 'tdms_transactions')) $fields[] = 'assigned_role_id';
        if ($fields !== []) $this->forge->dropColumn('tdms_transactions', $fields);
    }
}
