<?php

namespace App\Controllers\SocialWelfare;

use App\Controllers\BaseController;
use App\Models\SocialWelfare\AssistanceRequestModel;
use App\Services\SocialWelfare\EncryptionService;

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

        return view('social_welfare/verify/show', [
            'title' => 'AICS Certificate Verification',
            'valid' => $valid,
            'controlNo' => $controlNo,
            'record' => $valid ? $model->getFullDetail((int) $record['id']) : null,
            'SystemPreferences' => $this->data['SystemPreferences'] ?? [],
        ]);
    }
}
