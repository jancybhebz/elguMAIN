<?php

namespace App\Cells;

use App\Models\PbxPermissionModel;
use App\Models\PbxSettingModel;
use App\Models\PbxUserExtensionModel;

class PbxAgentCell
{
    public function renderFooter(): string
    {
        try {
            $userId = (int) (session()->get('userID') ?? 0);
            if ($userId <= 0) {
                return '';
            }

            $settings = new PbxSettingModel();
            if (! $settings->isMasterEnabled()) {
                return '';
            }

            $ext = (new PbxUserExtensionModel())->getForUser($userId);
            if ($ext === null) {
                return '';
            }

            $permModel = new PbxPermissionModel();

            return view('cells/pbx_agent_footer', [
                'pbxExt'          => $ext,
                'transport'       => (string) $settings->getValue('screenpop_transport', 'sse'),
                'canOriginate'    => ((int) ($ext['enable_click_to_call'] ?? 0) === 1) && $permModel->userHasAny(['pbx.calls.originate']),
                'enableScreenpop' => (int) ($ext['enable_screenpop'] ?? 0) === 1,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[PBX_CELL] Render skipped: ' . $e->getMessage());
            return '';
        }
    }
}
