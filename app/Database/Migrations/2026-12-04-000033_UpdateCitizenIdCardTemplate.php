<?php

namespace App\Database\Migrations;

use App\Services\TemplateDesignerService;
use CodeIgniter\Database\Migration;

class UpdateCitizenIdCardTemplate extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('document_templates')) {
            return;
        }

        $rows = $this->db->table('document_templates')
            ->where('template_code', 'cims.citizen-id')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return;
        }

        [$html, $css] = (new TemplateDesignerService($this->db))->defaultContent('cims.citizen-id');

        foreach ($rows as $row) {
            if (strpos((string) ($row['content_html'] ?? ''), 'citizen-template') !== false) {
                $this->db->table('document_templates')
                    ->where('id', (int) $row['id'])
                    ->update([
                        'content_html' => $html,
                        'content_css' => $css,
                        'updated_at' => gmdate('Y-m-d H:i:s'),
                    ]);
            }
        }
    }

    public function down()
    {
        // Keep user-editable template content intact on rollback.
    }
}
