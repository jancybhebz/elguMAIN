<?php

namespace Modules\SocialWelfare\Controllers;

use App\Controllers\BaseController;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Services\EncryptionService;

class Verify extends BaseController
{
    public function check(string $controlNo, string $hash): string
    {
        $model = new AssistanceRequestModel();
        $record = $model->where('control_no', $controlNo)->first();

        $valid = $record !== null
            && ! empty($record['verification_hash'])
            && hash_equals((string) $record['verification_hash'], $hash)
            && EncryptionService::verifyHash($controlNo, $hash);

        return view('Modules\\SocialWelfare\\Views\\verify\\show', [
            'title' => 'AICS Certificate Verification',
            'valid' => $valid,
            'controlNo' => $controlNo,
            'record' => $valid ? $model->getFullDetail((int) $record['id']) : null,
            'SystemPreferences' => $this->data['SystemPreferences'] ?? [],
        ]);
    }
}
