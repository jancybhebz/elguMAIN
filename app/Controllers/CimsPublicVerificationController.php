<?php

namespace App\Controllers;

use App\Services\Cims\CimsCitizenServicesService;
use App\Services\Cims\CimsQrService;

class CimsPublicVerificationController extends BaseController
{
    public function citizen(string $token)
    {
        if (! filter_var(env('CIMS_QR_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        $result = (new CimsQrService())->publicVerify($token, (string) $this->request->getIPAddress());
        return view('cims/public_verification', ['title' => 'Citizen credential verification', 'result' => $result, 'kind' => 'citizen']);
    }

    public function certificate(string $token)
    {
        if (! filter_var(env('CIMS_CERTIFICATE_VERIFY_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        $result = (new CimsCitizenServicesService())->verifyCertificate($token);
        return view('cims/public_verification', ['title' => 'Certificate verification', 'result' => $result, 'kind' => 'certificate']);
    }
}
