<?php

namespace App\Controllers;

use App\Services\HrSystem\ReferenceDataService;
use Throwable;

class HrReferenceDataController extends BaseController
{
    private ReferenceDataService $references;

    public function __construct()
    {
        $this->references = new ReferenceDataService();
    }

    public function index(string $slug = ''): string
    {
        $resources = $this->references->resources();
        $selected = null;
        $rows = [];
        $search = trim((string) $this->request->getGet('search'));
        $error = '';

        if ($slug !== '') {
            try {
                $selected = $this->references->resource($slug);
                $rows = $this->references->rows($slug, $search);
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        return view('hr_system/reference_data', array_merge($this->data, [
            'title' => 'HR reference data',
            'resources' => $resources,
            'selected' => $selected,
            'rows' => $rows,
            'search' => $search,
            'error' => $error,
        ]));
    }

    public function form(string $slug, string $id = ''): string
    {
        try {
            $selected = $this->references->resource($slug);
            $record = $id === '' ? [] : $this->references->find($slug, $id);
            if ($id !== '' && $record === null) {
                throw new \RuntimeException('The reference record was not found.');
            }
            $error = '';
        } catch (Throwable $exception) {
            $selected = null;
            $record = [];
            $error = $exception->getMessage();
        }

        return view('hr_system/reference_data_form', array_merge($this->data, [
            'title' => $selected === null ? 'HR reference data' : ($id === '' ? 'Add ' : 'Edit ') . $selected['label'],
            'selected' => $selected,
            'record' => $record,
            'recordId' => $id,
            'error' => $error,
        ]));
    }

    public function save(string $slug, string $id = '')
    {
        try {
            $this->references->save($slug, $this->request->getPost(), $id === '' ? null : $id);
            $this->session->setFlashdata('notif_success', 'HR reference data saved.');
        } catch (Throwable $exception) {
            log_message('error', 'HR reference data save failed: {message}', ['message' => $exception->getMessage()]);
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('hr-system/reference-data/' . rawurlencode($slug)))->withInput();
    }

    public function delete(string $slug, string $id)
    {
        try {
            $deleted = $this->references->delete($slug, $id);
            $this->session->setFlashdata($deleted ? 'notif_success' : 'notif_error', $deleted ? 'HR reference data deleted.' : 'The record could not be deleted.');
        } catch (Throwable $exception) {
            log_message('error', 'HR reference data delete failed: {message}', ['message' => $exception->getMessage()]);
            $this->session->setFlashdata('notif_error', 'The record could not be deleted because it is unavailable or still in use.');
        }
        return redirect()->to(base_url('hr-system/reference-data/' . rawurlencode($slug)));
    }
}
