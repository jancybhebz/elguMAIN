<?php

namespace App\Controllers\Legislative;

use App\Controllers\BaseController;
use App\Libraries\Legislative\DocketGenerator;
use App\Libraries\Legislative\DocumentExporter;
use App\Models\Legislative\AuthorModel;
use App\Models\Legislative\CommitteeActionModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\MeasureVersionModel;
use CodeIgniter\HTTP\ResponseInterface;

class PublicPortalController extends BaseController
{
    public function index(): string
    {
        $type   = $this->request->getGet('type');
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $tab    = $this->request->getGet('tab') ?: 'archive';

        $measureModel = new MeasureModel();
        $builder      = $measureModel->where('status', 'ENACTED_EFFECTIVE');

        if ($type !== null && in_array($type, ['Ordinance', 'Resolution'], true)) {
            $builder->where('type', $type);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('enacted_no', $search)
                ->orLike('docket_no', $search)
                ->orLike('title', $search)
                ->groupEnd();
        }

        $enacted  = $builder->orderBy('effectivity_date', 'DESC')->orderBy('id', 'DESC')->findAll();
        $hearings = (new CommitteeActionModel())->getUpcomingPublicHearings();

        return view('legislative/public/index', [
            'title'        => 'Public Ordinances & Resolutions — Paete',
            'measures'     => $enacted,
            'hearings'     => $hearings,
            'activeTab'    => $tab,
            'filterType'   => $type,
            'filterSearch' => $search,
        ]);
    }

    public function show(int $id): string
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null || ! in_array($measure['status'], ['ENACTED_EFFECTIVE', 'POSTING_PERIOD'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Public measure not found.');
        }

        $version = (new MeasureVersionModel())->getLatestForMeasure($id, 'Final')
            ?? (new MeasureVersionModel())->getLatestForMeasure($id);

        return view('legislative/public/show', [
            'title'   => ($measure['enacted_no'] ?: $measure['docket_no']) . ' — Paete Public Archive',
            'measure' => $measure,
            'version' => $version,
            'authors' => (new AuthorModel())->getByMeasure($id),
        ]);
    }

    public function downloadPdf(int $id): ResponseInterface
    {
        $measure = (new MeasureModel())->find($id);
        if ($measure === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Measure not found.');
        }

        $paper   = (string) ($this->request->getGet('paper') ?? 'legal');
        $pdfData = (new DocumentExporter())->renderMeasurePdf($id, $paper);
        $name    = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($measure['enacted_no'] ?: ($measure['docket_no'] ?: 'measure-' . $id)));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '.pdf"')
            ->setBody($pdfData);
    }

    public function verify(string $shortToken): ResponseInterface|string
    {
        $throttler = service('throttler');
        $ipKey     = 'leg_verify_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($ipKey, 30, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setBody(view('legislative/public/verify', [
                'title'  => 'Rate Limit Exceeded',
                'state'  => 'RATE_LIMITED',
                'token'  => $shortToken,
                'measure'=> null,
            ]));
        }

        $state   = 'NOT_FOUND';
        $measure = (new MeasureModel())->findByShortToken($shortToken);

        if ($measure !== null) {
            $version  = (new MeasureVersionModel())->getLatestForMeasure((int) $measure['id'], 'Final')
                ?? (new MeasureVersionModel())->getLatestForMeasure((int) $measure['id']);
            $bodyHtml = (string) ($version['body_html'] ?? '');

            $expectedHash = (new DocketGenerator())->computeVerificationHash([
                'measure_id'       => (int) $measure['id'],
                'enacted_no'       => $measure['enacted_no'],
                'docket_no'        => $measure['docket_no'],
                'title'            => $measure['title'],
                'effectivity_date' => $measure['effectivity_date'],
                'body_sha256'      => hash('sha256', $bodyHtml),
            ]);

            if (empty($measure['verification_hash']) || ! hash_equals((string) $measure['verification_hash'], $expectedHash)) {
                $state = 'HASH_MISMATCH';
            } elseif (! empty($measure['superseded_by_id'])) {
                $state = 'SUPERSEDED_OR_REPEALED';
            } else {
                $state = 'VERIFIED_ACTIVE';
            }
        }

        return view('legislative/public/verify', [
            'title'   => 'Document Verification — ' . $shortToken,
            'state'   => $state,
            'token'   => $shortToken,
            'measure' => $measure,
        ]);
    }
}
