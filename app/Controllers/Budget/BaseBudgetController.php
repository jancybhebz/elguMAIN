<?php

namespace App\Controllers\Budget;

use App\Controllers\BaseController;
use App\Models\Budget\FiscalYearModel;
use App\Services\Budget\BudgetPolicyService;

abstract class BaseBudgetController extends BaseController
{
    protected BudgetPolicyService $policy;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->policy = new BudgetPolicyService();
    }

    protected function resolveFiscalYear(): ?array
    {
        $fyId = (int) ($this->request->getGet('fy') ?? session()->get('budget_fiscal_year_id') ?? 0);
        $fy = (new FiscalYearModel())->getActiveOrLatest($fyId > 0 ? $fyId : null);
        if ($fy !== null) {
            session()->set('budget_fiscal_year_id', (int) $fy['id']);
        }

        return $fy;
    }

    protected function resolveFundCluster(): string
    {
        $cluster = (string) ($this->request->getGet('fund') ?? session()->get('budget_fund_cluster') ?? '100');
        if (! in_array($cluster, ['100', '200', '300'], true)) {
            $cluster = '100';
        }
        session()->set('budget_fund_cluster', $cluster);

        return $cluster;
    }

    protected function getCurrentUserId(): int
    {
        return (int) (session()->get('userID') ?? 0);
    }

    protected function getCurrentUserOfficeId(): ?int
    {
        $officeId = (int) ($this->data['user']['office_id'] ?? session()->get('office_id') ?? 0);
        return $officeId > 0 ? $officeId : null;
    }

    protected function getOffices(): array
    {
        return db_connect()->table('offices')
            ->where('status', 'active')
            ->orderBy('office_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    protected function baseViewData(string $title, ?array $fy = null): array
    {
        $fy = $fy ?? $this->resolveFiscalYear();
        $roles = $this->policy->resolveCurrentUserRoles();

        return array_merge($this->data, [
            'title'          => $title,
            'fiscalYears'    => (new FiscalYearModel())->orderBy('fiscal_year', 'DESC')->findAll(),
            'activeFy'       => $fy,
            'fundCluster'    => $this->resolveFundCluster(),
            'budgetRoles'    => $roles,
            'primaryRole'    => $this->policy->getPrimaryRoleSlug($roles),
            'policy'         => $this->policy,
            'userOfficeId'   => $this->getCurrentUserOfficeId(),
        ]);
    }
}
