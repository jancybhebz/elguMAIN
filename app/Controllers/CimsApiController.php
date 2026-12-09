<?php

namespace App\Controllers;

use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsRegistryService;
use DomainException;
use InvalidArgumentException;
use Throwable;

class CimsApiController extends BaseController
{
    private CimsRegistryModel $registry;
    private CimsRegistryService $service;

    public function __construct()
    {
        $this->registry = new CimsRegistryModel();
        $this->service = new CimsRegistryService();
    }

    public function citizens()
    {
        return $this->response->setJSON($this->registry->citizensData($this->request->getGet(), $this->hasPermission('cims.classifications.view')));
    }

    public function createCitizen()
    {
        try {
            $id = $this->service->registerCitizen($this->payload(), (int) $this->session->get('userID'));
            return $this->success(['id' => $id, 'citizen' => $this->visibleCitizen($id)], 201);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function citizen(int $id)
    {
        $citizen = $this->visibleCitizen($id);
        return $citizen === null ? $this->error('NOT_FOUND', 'Citizen record was not found.', 404) : $this->success($citizen);
    }

    public function updateCitizen(int $id)
    {
        try {
            $this->service->updateCitizen($id, $this->payload(), (int) $this->session->get('userID'));
            return $this->success($this->visibleCitizen($id));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function archiveCitizen(int $id)
    {
        try {
            $this->service->archiveCitizen($id, (int) $this->session->get('userID'));
            return $this->response->setStatusCode(204);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function households()
    {
        return $this->response->setJSON($this->registry->householdsData($this->request->getGet()));
    }

    public function createHousehold()
    {
        try {
            $id = $this->service->createHousehold($this->payload(), (int) $this->session->get('userID'));
            return $this->success(['id' => $id, 'household' => $this->registry->household($id)], 201);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function household(int $id)
    {
        $household = $this->registry->household($id);
        return $household === null ? $this->error('NOT_FOUND', 'Household record was not found.', 404) : $this->success($household);
    }

    public function updateHousehold(int $id)
    {
        try {
            $this->service->updateHousehold($id, $this->payload(), (int) $this->session->get('userID'));
            return $this->success($this->registry->household($id));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function archiveHousehold(int $id)
    {
        try {
            $this->service->archiveHousehold($id, (int) $this->session->get('userID'));
            return $this->response->setStatusCode(204);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function addHouseholdMember(int $id)
    {
        $body = $this->payload();
        try {
            $this->service->addHouseholdMember($id, (int) ($body['citizen_id'] ?? 0), (string) ($body['relationship_type'] ?? 'member'), (int) $this->session->get('userID'));
            return $this->success($this->registry->household($id));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function transferHouseholdMember(int $id)
    {
        $body = $this->payload();
        try {
            $this->service->transferMember((int) ($body['citizen_id'] ?? 0), $id, (string) ($body['relationship_type'] ?? 'member'), (int) $this->session->get('userID'));
            return $this->success($this->registry->household($id));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function classifications()
    {
        return $this->success($this->registry->classifications());
    }

    public function createClassification()
    {
        $body = $this->payload();
        try {
            $this->service->createClassification((int) ($body['group_id'] ?? 0), (string) ($body['code'] ?? ''), (string) ($body['name'] ?? ''), (int) $this->session->get('userID'));
            return $this->success(['created' => true], 201);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function assignClassification(int $id)
    {
        $body = $this->payload();
        try {
            $this->service->assignClassification($id, (int) ($body['classification_id'] ?? 0), (int) $this->session->get('userID'));
            return $this->success(['assigned' => true]);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function lookups()
    {
        $data = [
            'barangays' => $this->registry->barangays(),
            'citizens' => $this->registry->activeCitizens(),
        ];
        if ($this->hasPermission('cims.classifications.view')) {
            $data['classifications'] = $this->registry->classifications();
        }
        return $this->success($data);
    }

    private function payload(): array
    {
        $json = $this->request->getJSON(true);
        $post = $this->request->getPost();
        return is_array($json) ? $json : (is_array($post) ? $post : []);
    }

    private function failure(Throwable $exception)
    {
        if ($exception instanceof DomainException) {
            $code = str_contains(strtolower($exception->getMessage()), 'changed while') ? 'CONFLICT' : 'INVALID_STATE';
            return $this->error($code, $exception->getMessage(), $code === 'CONFLICT' ? 409 : 422);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->error('VALIDATION_FAILED', $exception->getMessage(), 422);
        }
        log_message('error', 'CIMS API operation failed: {message}', ['message' => $exception->getMessage()]);
        return $this->error('REQUEST_FAILED', 'The CIMS request could not be completed.', 500);
    }

    private function success(mixed $data, int $status = 200)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => true, 'data' => $data,
            'meta' => ['request_id' => $this->requestId(), 'version' => 'v1'],
        ]);
    }

    private function error(string $code, string $message, int $status)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
            'meta' => ['request_id' => $this->requestId()],
        ]);
    }

    private function requestId(): string
    {
        $requestId = trim($this->request->getHeaderLine('X-Request-ID'));
        return preg_match('/^[a-zA-Z0-9-]{1,80}$/', $requestId) === 1 ? $requestId : bin2hex(random_bytes(16));
    }

    private function hasPermission(string $permission): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $permission)->countAllResults() > 0;
    }

    private function visibleCitizen(int $id): ?array
    {
        $citizen = $this->registry->citizen($id);
        if ($citizen === null) {
            return null;
        }
        unset($citizen['created_by'], $citizen['updated_by'], $citizen['archived_at']);
        if (! $this->hasPermission('cims.classifications.view') && ! $this->hasPermission('cims.classifications.manage')) {
            unset($citizen['classifications']);
        }
        if (! $this->hasPermission('cims.audit.view')) {
            unset($citizen['history']);
        }
        return $citizen;
    }
}
