<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApplicationSecurityHeaders implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $path = trim($request->getUri()->getPath(), '/');
        $isTdmsFilePreview = $request->getMethod() === 'GET'
            && $request->getGet('preview') === '1'
            && preg_match('~(?:^|/)transaction-documents/documents/\d+/file$~', $path) === 1;
        $isLegisVerifyPdf = $request->getMethod() === 'GET'
            && preg_match('~(?:^|/)legislative/verify/[A-Za-z0-9]+/pdf$~', $path) === 1;
        $response->setHeader('X-Frame-Options', ($isTdmsFilePreview || $isLegisVerifyPdf) ? 'SAMEORIGIN' : 'DENY');
        $response->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->setHeader('Cache-Control', 'no-store, private, max-age=0');
        $response->setHeader('Pragma', 'no-cache');

        if ($request->isSecure()) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
