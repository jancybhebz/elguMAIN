<?php

namespace App\Services\Waterworks;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;

class WaterworksService
{
    public const REQUEST_TYPES = [
        'new_connection' => 'New connection', 'reconnection' => 'Reconnection',
        'transfer_of_meter_different' => 'Transfer meter to another household',
        'transfer_of_meter_same' => 'Transfer meter within household', 'change_of_meter' => 'Change meter',
        'transfer_of_ownership' => 'Transfer ownership', 'disconnection' => 'Disconnection',
        'repairs_of_damage_connection' => 'Repair damaged connection', 'report_of_no_water_low_pressure' => 'Report no water or low pressure',
        'defective_meter_and_other_related_request' => 'Defective meter or related request', 'others' => 'Other request',
    ];

    private const FLOW = ['pending_building_inspection', 'pending_waterworks_inspection', 'pending_engineer_approval', 'pending_for_payment', 'ready', 'finished'];
    private ?BaseConnection $db;

    public function __construct(?BaseConnection $db = null) { $this->db = $db ?? db_connect(); }

    public function dashboard(): array
    {
        return [
            'customers' => $this->db->table('waterworks_customers')->countAllResults(),
            'active' => $this->db->table('waterworks_customers')->where('connection_status', 'active')->countAllResults(),
            'open_requests' => $this->db->table('waterworks_services')->whereNotIn('status', ['finished'])->countAllResults(),
            'pending_payment' => $this->db->table('waterworks_services')->where('status', 'pending_for_payment')->countAllResults(),
            'unpaid_balance' => (float) ($this->db->query('SELECT COALESCE(SUM(balance),0) AS amount FROM waterworks_transactions')->getRowArray()['amount'] ?? 0),
        ];
    }

    public function customers(string $keyword = ''): array
    {
        $builder = $this->db->table('waterworks_customers w')->select('w.*, COALESCE(b.name, w.barangay) AS barangay, a.name AS area', false)
            ->join('cims_barangays b', 'b.id = w.barangay_id', 'left')->join('waterworks_areas a', 'a.id = w.area_id', 'left');
        if (trim($keyword) !== '') {
            $needle = trim($keyword);
            $builder->groupStart()
                ->like('w.account_number', $needle)
                ->orLike('w.first_name', $needle)
                ->orLike('w.middle_name', $needle)
                ->orLike('w.last_name', $needle)
                ->orLike('w.contact_number', $needle)
                ->orLike('w.purok', $needle)
                ->orLike('w.meter_number', $needle)
                ->groupEnd();
        }
        return $builder->orderBy('last_name')->orderBy('first_name')->limit(100)->get()->getResultArray();
    }

    public function customer(string $accountNumber): ?array
    {
        return $this->db->table('waterworks_customers w')->select('w.*, COALESCE(b.name, w.barangay) AS barangay, a.name AS area', false)
            ->join('cims_barangays b', 'b.id = w.barangay_id', 'left')->join('waterworks_areas a', 'a.id = w.area_id', 'left')
            ->where('w.account_number', trim($accountNumber))->get()->getRowArray();
    }

    public function accountNumberSettings(): array
    {
        return $this->db->table('waterworks_account_number_settings')->where('id', 1)->get()->getRowArray() ?? ['format' => 'W{Barangay ID}{Area}SERIES', 'next_series' => 1];
    }

    public function previewAccountNumbers(string $format): array
    {
        $this->validateAccountFormat($format);
        $sample = $this->db->table('waterworks_customers w')->select('w.barangay_id, w.area_id')
            ->where('w.barangay_id IS NOT NULL', null, false)->where('w.area_id IS NOT NULL', null, false)
            ->orderBy('w.barangay_id')->orderBy('w.area_id')->orderBy('w.account_number')->get()->getRowArray();
        $series = (int) ($this->accountNumberSettings()['next_series'] ?? 1);
        return ['sample' => $sample ? $this->formatAccountNumber($format, (int) $sample['barangay_id'], (int) $sample['area_id'], $series) : null];
    }

    public function saveAccountNumberFormatAndRenumber(string $format, ?int $actorId): int
    {
        $this->validateAccountFormat($format);
        $this->db->transBegin();
        try {
            if ($this->db->query('SELECT id FROM waterworks_account_number_settings WHERE id = 1 FOR UPDATE')->getRowArray() === null) throw new DomainException('Waterworks account number settings are unavailable. Apply database migrations first.');
            $rows = $this->db->query('SELECT account_number, barangay_id, area_id FROM waterworks_customers ORDER BY barangay_id, area_id, account_number FOR UPDATE')->getResultArray();
            $planned = [];
            $series = 1;
            foreach ($rows as $row) {
                if ($row['barangay_id'] === null || $row['area_id'] === null) throw new DomainException('Every consumer account must have a barangay and area before renumbering.');
                $number = $this->formatAccountNumber($format, (int) $row['barangay_id'], (int) $row['area_id'], $series++);
                if (mb_strlen($number) > 255) throw new DomainException('The generated account number exceeds the 255 character column limit.');
                $planned[] = ['old' => (string) $row['account_number'], 'new' => $number];
            }
            $numbers = array_column($planned, 'new');
            if (count(array_unique($numbers)) !== count($numbers)) throw new DomainException('The selected format generates duplicate account numbers. Include enough distinguishing tokens.');
            $oldNumbers = array_fill_keys(array_column($planned, 'old'), true);
            foreach ($numbers as $number) {
                if ($this->db->table('waterworks_customers')->where('account_number', $number)->countAllResults() > 0 && ! isset($oldNumbers[$number])) throw new DomainException('A generated account number collides with an existing account.');
            }
            $stamp = bin2hex(random_bytes(8));
            foreach ($planned as $i => &$item) {
                $item['temporary'] = '__WW_RENUMBER_' . $stamp . '_' . $i;
                $this->db->table('waterworks_customers')->where('account_number', $item['old'])->update(['account_number' => $item['temporary']]);
            }
            unset($item);
            $accountMap = array_column($planned, 'new', 'old');
            foreach ($planned as $item) {
                $this->db->table('waterworks_customers')->where('account_number', $item['temporary'])->update(['account_number' => $item['new'], 'updated_at' => gmdate('Y-m-d H:i:s')]);
                $this->db->table('waterworks_audit_logs')->where('subject_type', 'customer')->where('subject_id', $item['old'])->update(['subject_id' => $item['new']]);
                $this->audit($actorId, 'customer.account_number_changed', 'customer', $item['new'], ['old_account_number' => $item['old'], 'new_account_number' => $item['new']]);
            }
            $logs = $this->db->table('waterworks_audit_logs')->select('id, details_json')->where('details_json IS NOT NULL', null, false)->get()->getResultArray();
            foreach ($logs as $log) {
                $details = json_decode((string) $log['details_json'], true);
                if (is_array($details) && isset($details['account']) && isset($accountMap[(string) $details['account']])) {
                    $details['account'] = $accountMap[(string) $details['account']];
                    $this->db->table('waterworks_audit_logs')->where('id', $log['id'])->update(['details_json' => json_encode($details)]);
                }
            }
            $this->db->table('waterworks_account_number_settings')->where('id', 1)->update(['format' => $format, 'next_series' => $series, 'updated_at' => gmdate('Y-m-d H:i:s')]);
            if ($this->db->transStatus() === false) throw new DomainException('Account number renumbering failed; no changes were saved.');
            $this->db->transCommit();
            return count($planned);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function validateAccountFormat(string $format): void
    {
        if ($format === '' || substr_count($format, 'SERIES') !== 1) throw new InvalidArgumentException('Use exactly one SERIES token and only the supported {Barangay ID} and {Area} tokens.');
        $withoutTokens = str_replace(['{Barangay ID}', '{Area}', 'SERIES'], '', $format);
        if (str_contains($withoutTokens, '{') || str_contains($withoutTokens, '}') || str_contains($withoutTokens, 'SERIES')) throw new InvalidArgumentException('Use exactly one SERIES token and only the supported {Barangay ID} and {Area} tokens.');
    }

    private function formatAccountNumber(string $format, int $barangayId, int $areaId, int $series): string
    {
        return str_replace(['{Barangay ID}', '{Area}', 'SERIES'], [(string) $barangayId, (string) $areaId, str_pad((string) $series, 4, '0', STR_PAD_LEFT)], $format);
    }

    public function saveCustomer(array $input, ?string $existing = null): string
    {
        $required = ['first_name', 'last_name', 'civil_status', 'contact_number', 'connection_type', 'purchase_option'];
        foreach ($required as $field) if (trim((string) ($input[$field] ?? '')) === '') throw new InvalidArgumentException('Complete all required consumer account fields.');
        $barangayId = trim((string) ($input['barangay_id'] ?? ''));
        if ($barangayId === 'legacy' && $existing !== null) {
            $currentBarangay = $this->db->table('waterworks_customers')->where('account_number', $existing)->get()->getRowArray();
            if ($currentBarangay === null || $currentBarangay['barangay_id'] !== null) throw new InvalidArgumentException('Choose an active barangay from System Preferences.');
            $barangay = null;
        } else {
            $barangay = ctype_digit($barangayId) ? $this->db->table('cims_barangays')->where(['id' => (int) $barangayId, 'active' => 1])->get()->getRowArray() : null;
            if ($barangay === null) throw new InvalidArgumentException('Choose an active barangay from System Preferences.');
        }
        $areaId = filter_var($input['area_id'] ?? null, FILTER_VALIDATE_INT);
        $area = $areaId && $barangay !== null
            ? $this->db->table('waterworks_areas')->where(['id' => $areaId, 'barangay_id' => (int) $barangay['id']])->get()->getRowArray()
            : null;
        if ($area === null) throw new InvalidArgumentException('Choose an area belonging to the selected barangay.');
        $data = [
            'first_name' => trim((string) $input['first_name']), 'middle_name' => trim((string) ($input['middle_name'] ?? '')) ?: null,
            'last_name' => trim((string) $input['last_name']), 'civil_status' => trim((string) $input['civil_status']),
            'area_id' => (int) $area['id'], 'purok' => trim((string) ($input['purok'] ?? '')) ?: $area['name'],
            'contact_number' => trim((string) $input['contact_number']), 'connection_type' => trim((string) $input['connection_type']),
            'connection_status' => trim((string) ($input['connection_status'] ?? 'inactive')),
            'purchase_option' => trim((string) $input['purchase_option']), 'organization_name' => trim((string) ($input['organization_name'] ?? '')) ?: null,
            'meter_number' => trim((string) ($input['meter_number'] ?? '')) ?: null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if ($barangay !== null) {
            $data['barangay_id'] = (int) $barangay['id'];
            $data['barangay'] = $barangay['name'];
        }
        if ($existing !== null) {
            $this->db->table('waterworks_customers')->where('account_number', $existing)->update($data);
            $this->audit((int) session()->get('userID'), 'customer.updated', 'customer', $existing);
            return $existing;
        }
        $account = trim((string) ($input['account_number'] ?? ''));
        $generated = false;
        if ($account === '') {
            $generated = true;
            $this->db->transBegin();
            try {
                $settings = $this->db->query('SELECT format, next_series FROM waterworks_account_number_settings WHERE id = 1 FOR UPDATE')->getRowArray();
                if ($settings === null) throw new DomainException('Waterworks account number settings are unavailable. Apply database migrations first.');
                if ($barangay === null) throw new DomainException('Choose a barangay to generate an account number.');
                $account = $this->formatAccountNumber((string) $settings['format'], (int) $barangay['id'], (int) $area['id'], (int) $settings['next_series']);
                if (mb_strlen($account) > 255) throw new DomainException('The generated account number exceeds the 255 character column limit.');
                $this->db->table('waterworks_account_number_settings')->where('id', 1)->update(['next_series' => (int) $settings['next_series'] + 1, 'updated_at' => gmdate('Y-m-d H:i:s')]);
                if ($this->customer($account) !== null) throw new DomainException('The next generated account number already exists. Update the account number format before registering another consumer.');
            } catch (\Throwable $e) {
                $this->db->transRollback();
                throw $e;
            }
        }
        if (! $generated && $this->customer($account) !== null) throw new InvalidArgumentException('That account number already exists.');
        $data['account_number'] = $account;
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        try {
            $this->db->table('waterworks_customers')->insert($data);
            $this->audit((int) session()->get('userID'), 'customer.created', 'customer', $account);
            if ($this->db->transStatus() === false) throw new DomainException('Consumer account could not be saved.');
            if ($this->db->transDepth() > 0) $this->db->transCommit();
        } catch (\Throwable $e) {
            if ($this->db->transDepth() > 0) $this->db->transRollback();
            throw $e;
        }
        return $account;
    }

    public function requests(?string $status = null, string $keyword = ''): array
    {
        $builder = $this->db->table('waterworks_services s')->select('s.*, c.first_name, c.middle_name, c.last_name, COALESCE(b.name, c.barangay) AS barangay, COALESCE(a.name, "") AS area, c.contact_number', false)
            ->join('waterworks_customers c', 'c.account_number = s.customer_id')->join('cims_barangays b', 'b.id = c.barangay_id', 'left')->join('waterworks_areas a', 'a.id = c.area_id', 'left');
        if ($status !== null && $status !== '') $builder->where('s.status', $status);
        if (trim($keyword) !== '') $builder->groupStart()->like('s.request_number', trim($keyword))->orLike('s.customer_id', trim($keyword))->orLike('c.first_name', trim($keyword))->orLike('c.last_name', trim($keyword))->groupEnd();
        return $builder->orderBy('s.created_at', 'DESC')->limit(150)->get()->getResultArray();
    }

    public function submitRequest(string $account, string $type, array $input, ?int $actorId): int
    {
        if (! isset(self::REQUEST_TYPES[$type])) throw new InvalidArgumentException('Choose a valid service request type.');
        if ($this->customer($account) === null) throw new InvalidArgumentException('Waterworks account was not found.');
        $status = match ($type) {
            'new_connection', 'reconnection', 'transfer_of_meter_different' => self::FLOW[0],
            'transfer_of_meter_same', 'change_of_meter' => self::FLOW[1],
            'transfer_of_ownership', 'disconnection' => self::FLOW[2],
            default => self::FLOW[3],
        };
        $requestNumber = date('mdY') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('waterworks_services')->insert([
            'customer_id' => $account, 'type_of_service' => $type,
            'remarks' => trim((string) ($input['remarks'] ?? '')) ?: null,
            'landmarks' => trim((string) ($input['landmarks'] ?? '')) ?: null,
            'status' => $status, 'start_status' => $status, 'request_number' => $requestNumber,
            'created_by' => $actorId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $id = (int) $this->db->insertID();
        $this->audit($actorId, 'request.submitted', 'service', (string) $id, ['request_number' => $requestNumber, 'type' => $type]);
        return $id;
    }

    public function decideRequest(int $id, int $actorId, string $decision, string $stage): void
    {
        $row = $this->db->table('waterworks_services')->where('id', $id)->get()->getRowArray();
        if ($row === null) throw new InvalidArgumentException('Service request was not found.');
        $expected = match ($stage) {
            'building' => self::FLOW[0], 'waterworks' => self::FLOW[1], 'engineer' => self::FLOW[2],
            default => throw new InvalidArgumentException('Invalid approval stage.'),
        };
        if ($row['status'] !== $expected) throw new DomainException('This request is no longer awaiting your review.');
        if ($decision === 'approve') $next = self::FLOW[array_search($expected, self::FLOW, true) + 1];
        elseif ($decision === 'reject') {
            if ($row['status'] === $row['start_status']) throw new DomainException('A request cannot be rejected at its initial stage.');
            $next = self::FLOW[max(0, array_search($expected, self::FLOW, true) - 1)];
        } else throw new InvalidArgumentException('Choose approve or return.');
        $this->db->table('waterworks_services')->where(['id' => $id, 'status' => $expected])->update(['status' => $next, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) throw new DomainException('The request changed while it was being reviewed. Refresh and try again.');
        $this->audit($actorId, 'request.' . $decision, 'service', (string) $id, ['from' => $expected, 'to' => $next]);
    }

    public function markComplete(int $id, int $actorId, ?string $schedule): void
    {
        $row = $this->db->table('waterworks_services')->where('id', $id)->get()->getRowArray();
        if ($row === null || $row['status'] !== 'ready') throw new DomainException('Only paid, ready work orders can be scheduled or completed.');
        if ($schedule !== null && $schedule !== '' && ! $this->validDate($schedule)) throw new InvalidArgumentException('Enter a valid work date.');
        if ($schedule === null || $schedule === '') {
            $this->db->transBegin();
            $this->db->table('waterworks_services')->where(['id' => $id, 'status' => 'ready'])->update(['status' => 'finished', 'date_completed' => date('Y-m-d'), 'updated_at' => gmdate('Y-m-d H:i:s')]);
            if ($row['type_of_service'] === 'new_connection') $this->db->table('waterworks_customers')->where('account_number', $row['customer_id'])->update(['connection_status' => 'active', 'updated_at' => gmdate('Y-m-d H:i:s')]);
            if ($this->db->transStatus()) $this->db->transCommit();
            else { $this->db->transRollback(); throw new DomainException('Service completion could not be saved.'); }
            $this->audit($actorId, 'request.completed', 'service', (string) $id);
        } else {
            $this->db->table('waterworks_services')->where('id', $id)->update(['work_schedule' => $schedule, 'updated_at' => gmdate('Y-m-d H:i:s')]);
            $this->audit($actorId, 'request.scheduled', 'service', (string) $id, ['date' => $schedule]);
        }
    }

    public function ledger(string $account): array
    {
        $customer = $this->customer($account);
        if ($customer === null) throw new InvalidArgumentException('Consumer account was not found.');
        $transactions = $this->db->table('waterworks_transactions')->where('customer_id', $account)->orderBy('reading_date', 'DESC')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $customer['transactions'] = $transactions;
        $customer['payments'] = $this->db->table('waterworks_payments p')
            ->select('p.*, t.billing_number, t.period_covered')
            ->join('waterworks_transactions t', 't.id = p.transaction_id', 'left')
            ->where('p.customer_id', $account)
            ->orderBy('p.payment_date', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
        $customer['work_order_payments'] = $this->db->table('waterworks_work_order_payments wp')
            ->select('wp.*, s.request_number, s.type_of_service')
            ->join('waterworks_services s', 's.id = wp.service_id', 'left')
            ->where('wp.customer_id', $account)
            ->orderBy('wp.created_at', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
        $customer['services'] = $this->db->table('waterworks_services')->where('customer_id', $account)->orderBy('created_at', 'DESC')->limit(30)->get()->getResultArray();
        $customer['citizen_links'] = $this->db->table('waterworks_citizen_links l')
            ->select('l.*, c.cid, c.first_name, c.middle_name, c.last_name')
            ->join('cims_citizens c', 'c.id = l.citizen_id', 'left')
            ->where('l.account_number', $account)
            ->orderBy('l.created_at', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        return $customer;
    }

    public function billingTransaction(int $transactionId): ?array
    {
        $transaction=$this->db->table('waterworks_transactions')->where('id',$transactionId)->get()->getRowArray();
        if($transaction===null)return null;
        $customer=$this->customer((string)$transaction['customer_id']);
        if($customer===null)return null;
        $row=array_merge($customer,$transaction);
        $row['payments']=$this->db->table('waterworks_payments')->where('transaction_id',$transactionId)->orderBy('payment_date')->orderBy('id')->get()->getResultArray();
        return $row;
    }

    /** Load one bounded page of generated bills with their recorded payments. */
    public function billingBatchBills(int $batchId, int $page = 1, int $pageSize = 40): ?array
    {
        $batch = $this->db->table('waterworks_billing_batches b')
            ->select("b.*, COALESCE(br.name, 'All barangays') AS barangay, COALESCE(a.name, 'All areas') AS area", false)
            ->join('cims_barangays br', 'br.id = b.barangay_id', 'left')
            ->join('waterworks_areas a', 'a.id = b.area_id', 'left')
            ->where('b.id', $batchId)
            ->get()->getRowArray();
        if ($batch === null) return null;

        $page = max(1, $page);
        $pageSize = max(1, min(100, $pageSize));
        $count = $this->db->table('waterworks_billing_batch_items')
            ->where('batch_id', $batchId)
            ->where('status !=', 'skipped')
            ->where('transaction_id IS NOT NULL', null, false)
            ->countAllResults();
        $page = min($page, max(1, (int) ceil($count / $pageSize)));

        $bills = $this->db->table('waterworks_billing_batch_items i')
            ->select('w.*, COALESCE(b.name, w.barangay) AS barangay, a.name AS area, t.*, t.id AS transaction_id', false)
            ->join('waterworks_transactions t', 't.id = i.transaction_id')
            ->join('waterworks_customers w', 'w.account_number = t.customer_id')
            ->join('cims_barangays b', 'b.id = w.barangay_id', 'left')
            ->join('waterworks_areas a', 'a.id = w.area_id', 'left')
            ->where('i.batch_id', $batchId)
            ->where('i.status !=', 'skipped')
            ->where('i.transaction_id IS NOT NULL', null, false)
            ->orderBy('t.billing_number', 'ASC')
            ->orderBy('t.id', 'ASC')
            ->limit($pageSize, ($page - 1) * $pageSize)
            ->get()->getResultArray();

        $paymentsByTx = [];
        $txIds = array_values(array_filter(array_map(static fn($row) => (int) ($row['transaction_id'] ?? 0), $bills)));
        if ($txIds !== []) {
            $payments = $this->db->table('waterworks_payments')
                ->whereIn('transaction_id', $txIds)
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get()->getResultArray();
            foreach ($payments as $payment) {
                $paymentsByTx[(int) $payment['transaction_id']][] = $payment;
            }
        }

        foreach ($bills as &$bill) {
            $bill['payments'] = $paymentsByTx[(int) $bill['transaction_id']] ?? [];
        }
        unset($bill);

        return ['batch' => $batch, 'bills' => $bills, 'total' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }

    public function suggestedPeriod(string $account): string
    {
        $previous = $this->db->table('waterworks_transactions')->where('customer_id', $account)->orderBy('reading_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        $start = new \DateTimeImmutable($previous['reading_date'] ?? date('Y-m-d'));
        $end = $start->modify('+1 month');
        return $start->format('M d') . ' – ' . $end->format('M d, Y');
    }

    public function previewReading(string $account, string $readingDate, float $meter, string $period): array
    {
        return $this->readingQuote($account, $readingDate, $meter, $period);
    }

    public function billingBatches(): array
    {
        return $this->db->table('waterworks_billing_batches b')
            ->select("b.*, COALESCE(br.name, 'All barangays') AS barangay, COALESCE(a.name, 'All areas') AS area", false)
            ->join('cims_barangays br', 'br.id = b.barangay_id', 'left')->join('waterworks_areas a', 'a.id = b.area_id', 'left')
            ->orderBy('b.id', 'DESC')->get()->getResultArray();
    }

    /** Create one provisional 10-unit ledger bill for each eligible active account. */
    public function generateBillingBatch(string $from, string $to, int $barangayId, int $areaId, int $actorId): array
    {
        $today = date('Y-m-d');
        if (! $this->validDate($from) || ! $this->validDate($to) || $from > $to || $to > $today) {
            throw new InvalidArgumentException('Choose a valid billing date range ending today or earlier.');
        }
        if ($barangayId < 0 || $areaId < 0) throw new InvalidArgumentException('Choose valid barangay and area filters.');
        if ($barangayId > 0 && $this->db->table('cims_barangays')->where(['id' => $barangayId, 'active' => 1])->countAllResults() !== 1) {
            throw new InvalidArgumentException('Choose an active barangay.');
        }
        if ($areaId > 0) {
            $areaQuery = $this->db->table('waterworks_areas')->where('id', $areaId);
            if ($barangayId > 0) $areaQuery->where('barangay_id', $barangayId);
            if ($areaQuery->countAllResults() !== 1) throw new InvalidArgumentException('Choose an area matching the selected barangay.');
        }

        $builder = $this->db->table('waterworks_customers')->where('connection_status', 'active');
        if ($barangayId > 0) $builder->where('barangay_id', $barangayId);
        if ($areaId > 0) $builder->where('area_id', $areaId);
        $accounts = $builder->orderBy('account_number')->get()->getResultArray();
        if ($accounts === []) throw new DomainException('No active consumer accounts match the selected locations.');

        $this->db->transBegin();
        try {
            $now = gmdate('Y-m-d H:i:s');
            $sequence = $this->db->query('SELECT next_number FROM waterworks_billing_number_sequence WHERE id = 1 FOR UPDATE')->getRowArray();
            if ($sequence === null) throw new DomainException('Billing number sequence is unavailable. Apply database migrations first.');
            $nextNumber = (int) $sequence['next_number'];
            $this->db->table('waterworks_billing_batches')->insert([
                'cycle_from' => $from, 'cycle_to' => $to,
                'barangay_id' => $barangayId > 0 ? $barangayId : null,
                'area_id' => $areaId > 0 ? $areaId : null,
                'actor_id' => $actorId, 'created_at' => $now,
            ]);
            $batchId = (int) $this->db->insertID();
            $generated = 0;
            $skipped = 0;
            foreach ($accounts as $account) {
                $accountNumber = (string) $account['account_number'];
                $this->db->query('SELECT account_number FROM waterworks_customers WHERE account_number = ? FOR UPDATE', [$accountNumber]);
                $previous = $this->db->table('waterworks_transactions')->where('customer_id', $accountNumber)
                    ->orderBy('reading_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
                if ($previous !== null && $previous['reading_date'] > $to) {
                    $this->db->table('waterworks_billing_batch_items')->insert([
                        'batch_id' => $batchId, 'customer_id' => $accountNumber, 'status' => 'skipped',
                        'note' => 'A later reading already exists.', 'created_at' => $now,
                    ]);
                    $skipped++;
                    continue;
                }
                if ($nextNumber > 9999999999) throw new DomainException('The 10-digit billing number sequence is exhausted.');
                try {
                    $meter = (float) ($previous['reading_meter'] ?? 0) + 10;
                    $period = $from . ' to ' . $to;
                    $quote = $this->readingQuote($accountNumber, $to, $meter, $period, false);
                } catch (DomainException|InvalidArgumentException $exception) {
                    $this->db->table('waterworks_billing_batch_items')->insert([
                        'batch_id' => $batchId, 'customer_id' => $accountNumber, 'status' => 'skipped',
                        'note' => mb_substr($exception->getMessage(), 0, 255), 'created_at' => $now,
                    ]);
                    $skipped++;
                    continue;
                }
                $billingNumber = str_pad((string) $nextNumber, 10, '0', STR_PAD_LEFT);
                $this->insertQuotedTransaction($accountNumber, $to, $meter, $quote, $actorId, $now, $billingNumber);
                $transactionId = (int) $this->db->insertID();
                $this->db->table('waterworks_billing_batch_items')->insert([
                    'batch_id' => $batchId, 'customer_id' => $accountNumber, 'transaction_id' => $transactionId,
                    'status' => 'generated', 'created_at' => $now,
                ]);
                $this->audit($actorId, 'billing.batch_posted', 'transaction', (string) $transactionId,
                    ['batch_id' => $batchId, 'account' => $accountNumber, 'billing_number' => $billingNumber]);
                $generated++;
                $nextNumber++;
            }
            $this->db->table('waterworks_billing_number_sequence')->where('id', 1)->update(['next_number' => $nextNumber]);
            $this->db->table('waterworks_billing_batches')->where('id', $batchId)->update([
                'generated_count' => $generated, 'skipped_count' => $skipped,
            ]);
            if (! $this->db->transStatus()) throw new DomainException('Billing batch could not be saved.');
            $this->db->transCommit();
            return ['id' => $batchId, 'generated' => $generated, 'skipped' => $skipped];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function searchBillingBatchAccounts(int $batchId, string $keyword): array
    {
        $needle = trim($keyword);
        if ($needle === '') return [];
        return $this->db->table('waterworks_billing_batch_items i')
            ->select('i.customer_id AS account_number, i.transaction_id, i.status, c.first_name, c.middle_name, c.last_name, t.reading_meter, t.previous_reading, t.billing_number', false)
            ->join('waterworks_customers c', 'c.account_number = i.customer_id')
            ->join('waterworks_transactions t', 't.id = i.transaction_id', 'left')
            ->where('i.batch_id', $batchId)->where('i.status !=', 'skipped')->like('i.customer_id', $needle)
            ->orderBy('i.customer_id')->limit(20)->get()->getResultArray();
    }

    public function skippedBillingBatchAccounts(int $batchId): array
    {
        return $this->db->table('waterworks_billing_batch_items i')
            ->select('i.customer_id AS account_number, i.note, c.first_name, c.middle_name, c.last_name', false)
            ->join('waterworks_customers c', 'c.account_number = i.customer_id')
            ->where(['i.batch_id' => $batchId, 'i.status' => 'skipped'])
            ->orderBy('i.customer_id')->get()->getResultArray();
    }

    /** Replace the provisional batch reading and recalculate the bill in place. */
    public function replaceBatchReading(int $batchId, string $account, float $meter, int $actorId, ?string $clientUuid = null): void
    {
        if (! is_finite($meter) || $meter < 0) throw new InvalidArgumentException('Enter a valid meter reading.');
        $this->db->transBegin();
        try {
            $item = $this->db->query(
                'SELECT i.*, b.cycle_from, b.cycle_to FROM waterworks_billing_batch_items i '
                . 'JOIN waterworks_billing_batches b ON b.id = i.batch_id '
                . 'WHERE i.batch_id = ? AND i.customer_id = ? FOR UPDATE', [$batchId, trim($account)]
            )->getRowArray();
            if ($item === null || $item['status'] === 'skipped' || $item['transaction_id'] === null) {
                throw new DomainException('Choose an account with a generated bill in this batch.');
            }
            $transaction = $this->db->query('SELECT * FROM waterworks_transactions WHERE id = ? FOR UPDATE', [(int) $item['transaction_id']])->getRowArray();
            if ($transaction === null || $transaction['billing_number'] === null) throw new DomainException('The batch bill could not be found.');
            $later = $this->db->table('waterworks_transactions')->where('customer_id', trim($account))
                ->groupStart()->where('reading_date >', $transaction['reading_date'])
                ->orGroupStart()->where('reading_date', $transaction['reading_date'])->where('id >', $transaction['id'])->groupEnd()->groupEnd()
                ->countAllResults();
            if ($later > 0) throw new DomainException('This bill is no longer the account’s latest reading and cannot be replaced.');
            $period = (string) $transaction['period_covered'];
            $quote = $this->readingQuote(trim($account), (string) $transaction['reading_date'], $meter, $period, true, (int) $transaction['id']);
            $paid = (float) ($this->db->table('waterworks_payments')->selectSum('payment_amount', 'paid')
                ->where('transaction_id', (int) $transaction['id'])->get()->getRowArray()['paid'] ?? 0);
            if ($paid > $quote['total']) throw new DomainException('The new bill total is less than payments already recorded.');
            $updateData = [
                'previous_reading' => $quote['previous_reading'], 'reading_meter' => $meter,
                'reading_consumption' => $quote['consumption'], 'billing_amount' => $quote['amount'],
                'billing_surcharge' => $quote['surcharge'], 'billing_total' => $quote['total'],
                'balance' => round($quote['total'] - $paid, 2), 'updated_at' => gmdate('Y-m-d H:i:s'),
            ];
            if ($clientUuid !== null && $this->db->fieldExists('client_uuid', 'waterworks_transactions')) {
                $updateData['client_uuid'] = $clientUuid;
            }
            $this->db->table('waterworks_transactions')->where('id', (int) $transaction['id'])->update($updateData);
            $this->db->table('waterworks_billing_batch_items')->where('id', (int) $item['id'])->update([
                'status' => 'reading_updated', 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->audit($actorId, 'billing.batch_reading_updated', 'transaction', (string) $transaction['id'], [
                'batch_id' => $batchId, 'account' => trim($account), 'billing_number' => $transaction['billing_number'],
                'reading_meter' => $meter, 'balance' => round($quote['total'] - $paid, 2),
            ]);
            if (! $this->db->transStatus()) throw new DomainException('Actual meter reading could not be saved.');
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function insertQuotedTransaction(string $account, string $readingDate, float $meter, array $quote, int $actorId, string $now, ?string $billingNumber = null, ?string $clientUuid = null): void
    {
        $row = [
            'customer_id' => $account, 'billing_number' => $billingNumber,
            'period_covered' => $quote['period'], 'reading_date' => $readingDate,
            'previous_reading' => $quote['previous_reading'], 'reading_meter' => $meter, 'reading_consumption' => $quote['consumption'],
            'billing_amount' => $quote['amount'], 'billing_surcharge' => $quote['surcharge'], 'billing_meter_ips' => 0,
            'billing_total' => $quote['total'], 'balance' => $quote['total'], 'posted_by' => $actorId, 'user_id' => $actorId,
            'created_at' => $now, 'updated_at' => $now,
        ];
        if ($clientUuid !== null && $this->db->fieldExists('client_uuid', 'waterworks_transactions')) {
            $row['client_uuid'] = $clientUuid;
        }
        $this->db->table('waterworks_transactions')->insert($row);
    }

    public function postReading(string $account, string $readingDate, float $meter, string $period, int $actorId, ?string $clientUuid = null): int
    {
        $this->db->transBegin();
        try {
            $this->db->query('SELECT account_number FROM waterworks_customers WHERE account_number = ? FOR UPDATE', [$account]);
            $quote = $this->readingQuote($account, $readingDate, $meter, $period, true);
            $now = gmdate('Y-m-d H:i:s');
            $this->insertQuotedTransaction($account, $readingDate, $meter, $quote, $actorId, $now, null, $clientUuid);
            if (! $this->db->transStatus()) throw new DomainException('Water bill could not be saved.');
            $id = (int) $this->db->insertID();
            $this->audit($actorId, 'billing.posted', 'transaction', (string) $id, ['account' => $account, 'amount' => $quote['amount']]);
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function readingQuote(string $account, string $readingDate, float $meter, string $period, bool $lock = false, ?int $excludeTransactionId = null): array
    {
        $customer = $this->customer($account);
        if ($customer === null) throw new InvalidArgumentException('Consumer account was not found.');
        if (! $this->validDate($readingDate) || $readingDate > date('Y-m-d') || ! is_finite($meter) || $meter < 0 || trim($period) === '' || mb_strlen($period) > 255) throw new InvalidArgumentException('Enter a valid period, meter reading date, and value.');
        if ($lock) {
            $sql = 'SELECT * FROM waterworks_transactions WHERE customer_id = ?';
            $params = [$account];
            if ($excludeTransactionId !== null) { $sql .= ' AND id <> ?'; $params[] = $excludeTransactionId; }
            $previous = $this->db->query($sql . ' ORDER BY reading_date DESC, id DESC LIMIT 1 FOR UPDATE', $params)->getRowArray();
        } else {
            $builder = $this->db->table('waterworks_transactions')->where('customer_id', $account);
            if ($excludeTransactionId !== null) $builder->where('id !=', $excludeTransactionId);
            $previous = $builder->orderBy('reading_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        }
        $previousMeter = (float) ($previous['reading_meter'] ?? 0);
        if ($meter <= $previousMeter) throw new InvalidArgumentException('Current meter reading must be greater than the previous reading.');
        $consumption = $meter - $previousMeter;
        $rate = $this->db->table('waterworks_rates')->where('type', $customer['connection_type'])->orderBy('consumption_max_range')->get()->getRowArray();
        if ($rate === null) throw new DomainException('A water tariff is not configured for this connection type.');
        $amount = $consumption <= (int) $rate['consumption_max_range'] ? (float) $rate['min_rate'] : (float) $rate['min_rate'] + ($consumption - (int) $rate['consumption_max_range']) * (float) $rate['excess_rate'];
        $surchargeRate = (float) (($this->db->table('waterworks_surcharges')->orderBy('id', 'DESC')->get()->getRowArray()['rate'] ?? 0));
        $oldBalance = (float) ($previous['balance'] ?? 0);
        $surcharge = $oldBalance > 0 ? round($oldBalance * $surchargeRate, 2) : 0;
        return [
            'period' => trim($period), 'previous_reading' => $previousMeter, 'consumption' => $consumption,
            'amount' => round($amount, 2), 'surcharge' => $surcharge,
            'previous_balance' => $oldBalance,
            'total' => round($oldBalance + $surcharge + (float) ($previous['billing_meter_ips'] ?? 0) + $amount, 2),
        ];
    }

    public function postPayment(int $transactionId, string $or, float $amount, string $date, int $actorId): void
    {
        if ($amount <= 0 || $or === '' || ! $this->validDate($date) || $date > date('Y-m-d')) throw new InvalidArgumentException('Enter a valid receipt number, amount, and payment date.');
        $this->db->transBegin();
        try {
            $transaction = $this->db->query('SELECT * FROM waterworks_transactions WHERE id = ? FOR UPDATE', [$transactionId])->getRowArray();
            if ($transaction === null || (float) $transaction['balance'] <= 0) throw new DomainException('This transaction has no outstanding balance.');
            if ($amount > (float) $transaction['balance']) throw new InvalidArgumentException('Payment cannot exceed the outstanding bill balance.');
            $balance = round((float) $transaction['balance'] - $amount, 2);
            $now = gmdate('Y-m-d H:i:s');
            $paidBefore = (float) ($this->db->table('waterworks_payments')->selectSum('payment_amount', 'paid')->where('transaction_id', $transactionId)->get()->getRowArray()['paid'] ?? 0);
            $this->db->table('waterworks_payments')->insert([
                'transaction_id' => $transactionId, 'customer_id' => $transaction['customer_id'], 'or_no' => $or,
                'payment_date' => $date, 'payment_amount' => $amount, 'balance' => $balance, 'user_id' => $actorId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->db->table('waterworks_transactions')->where('id', $transactionId)->update([
                'payment_or_no' => $or, 'payment_date' => $date, 'payment_amount' => round($paidBefore + $amount, 2), 'balance' => $balance,
                'updated_at' => $now,
            ]);
            if (! $this->db->transStatus()) throw new DomainException('Payment could not be saved.');
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
        $this->audit($actorId, 'payment.posted', 'transaction', (string) $transactionId, ['or_no' => $or, 'amount' => $amount]);
    }

    public function payWorkOrder(int $serviceId, string $or, float $amount, string $remarks, int $actorId): void
    {
        if ($or === '' || $amount <= 0) throw new InvalidArgumentException('Enter a receipt number and a payment amount greater than zero.');
        $service = $this->db->table('waterworks_services')->where('id', $serviceId)->get()->getRowArray();
        if ($service === null || $service['status'] !== 'pending_for_payment') throw new DomainException('This request is not awaiting a work order payment.');
        $this->db->transBegin();
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('waterworks_work_order_payments')->insert([
            'service_id' => $serviceId, 'customer_id' => $service['customer_id'], 'or_no' => $or,
            'payment_amount' => $amount, 'remarks' => trim($remarks) ?: null, 'user_id' => $actorId,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->db->table('waterworks_services')->where(['id' => $serviceId, 'status' => 'pending_for_payment'])->update(['status' => 'ready', 'updated_at' => $now]);
        if ($this->db->affectedRows() !== 1) { $this->db->transRollback(); throw new DomainException('The request has already moved to another stage.'); }
        if ($this->db->transStatus()) $this->db->transCommit(); else { $this->db->transRollback(); throw new DomainException('Work order payment could not be recorded.'); }
        $this->audit($actorId, 'work_order.payment_posted', 'service', (string) $serviceId, ['or_no' => $or, 'amount' => $amount]);
    }

    public function connectionTypes(): array
    {
        $rows = $this->db->table('waterworks_rates')->select('type')->distinct()->orderBy('type')->get()->getResultArray();
        return array_values(array_filter(array_column($rows, 'type'), static fn ($t): bool => trim((string) $t) !== ''));
    }

    public function rates(): array
    {
        return ['rates' => $this->db->table('waterworks_rates')->orderBy('type')->orderBy('consumption_max_range')->get()->getResultArray(),
            'surcharge' => $this->db->table('waterworks_surcharges')->orderBy('id', 'DESC')->get()->getRowArray(),
            'officers' => $this->db->table('waterworks_officers')->orderBy('position')->get()->getResultArray(),
            'areas' => $this->areas(),
            'barangays' => $this->db->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray()];
    }

    public function areas(): array
    {
        return $this->db->table('waterworks_areas a')->select('a.*, b.name AS barangay, (SELECT COUNT(*) FROM waterworks_customers w WHERE w.area_id = a.id) AS assigned_accounts', false)
            ->join('cims_barangays b', 'b.id = a.barangay_id')->orderBy('b.name')->orderBy('a.name')->get()->getResultArray();
    }

    public function saveArea(array $input, ?int $id = null): void
    {
        $name = trim((string) ($input['name'] ?? ''));
        $barangayId = filter_var($input['barangay_id'] ?? null, FILTER_VALIDATE_INT);
        if ($name === '' || mb_strlen($name) > 180 || ! $barangayId) throw new InvalidArgumentException('Choose a barangay and enter a valid area name.');
        if ($this->db->table('cims_barangays')->where(['id' => $barangayId, 'active' => 1])->countAllResults() !== 1) {
            throw new InvalidArgumentException('Choose an active barangay.');
        }
        $duplicate = $this->db->table('waterworks_areas')->where(['barangay_id' => $barangayId, 'name' => $name]);
        if ($id !== null) $duplicate->where('id !=', $id);
        if ($duplicate->countAllResults() > 0) throw new InvalidArgumentException('That area already exists in the selected barangay.');
        $data = ['barangay_id' => $barangayId, 'name' => $name, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($id === null) {
            $data['created_at'] = gmdate('Y-m-d H:i:s');
            $this->db->table('waterworks_areas')->insert($data);
            return;
        }
        if ($this->db->table('waterworks_areas')->where('id', $id)->countAllResults() !== 1) throw new InvalidArgumentException('Area was not found.');
        $this->db->table('waterworks_areas')->where('id', $id)->update($data);
    }

    public function deleteArea(int $id): void
    {
        if ($this->db->table('waterworks_areas')->where('id', $id)->countAllResults() !== 1) throw new InvalidArgumentException('Area was not found.');
        if ($this->db->table('waterworks_customers')->where('area_id', $id)->countAllResults() > 0) {
            throw new DomainException('This area is assigned to consumer accounts. Reassign those accounts before deleting it.');
        }
        $this->db->table('waterworks_areas')->where('id', $id)->delete();
    }

    public function workOrder(int $serviceId): ?array
    {
        $row = $this->db->table('waterworks_services s')->select('s.*, c.account_number, c.first_name, c.middle_name, c.last_name, c.organization_name, c.contact_number, COALESCE(a.name, "") AS area, COALESCE(b.name, c.barangay) AS barangay, c.connection_type, c.meter_number', false)
            ->join('waterworks_customers c', 'c.account_number = s.customer_id')->join('cims_barangays b', 'b.id = c.barangay_id', 'left')->join('waterworks_areas a', 'a.id = c.area_id', 'left')->where('s.id', $serviceId)->get()->getRowArray();
        if ($row === null) return null;
        $row['payments'] = $this->db->table('waterworks_work_order_payments')->where('service_id', $serviceId)->orderBy('id')->get()->getResultArray();
        $row['officers'] = $this->db->table('waterworks_officers')->orderBy('id')->get()->getResultArray();
        return $row;
    }

    public function saveRate(array $input): void
    {
        $type = trim((string) ($input['type'] ?? '')); $range = (int) ($input['consumption_max_range'] ?? 0);
        $min = filter_var($input['min_rate'] ?? null, FILTER_VALIDATE_FLOAT); $excess = filter_var($input['excess_rate'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($type === '' || $range < 1 || $min === false || $min < 0 || $excess === false || $excess < 0) throw new InvalidArgumentException('Enter a valid tariff type, range, and rates.');
        $this->db->table('waterworks_rates')->insert(['type' => $type, 'consumption_max_range' => $range, 'min_rate' => $min, 'excess_rate' => $excess, 'created_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function updateRate(int $id, array $input): void
    {
        $type = trim((string) ($input['type'] ?? '')); $range = (int) ($input['consumption_max_range'] ?? 0);
        $min = filter_var($input['min_rate'] ?? null, FILTER_VALIDATE_FLOAT); $excess = filter_var($input['excess_rate'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($type === '' || $range < 1 || $min === false || $min < 0 || $excess === false || $excess < 0) throw new InvalidArgumentException('Enter a valid tariff type, range, and rates.');
        if ($this->db->table('waterworks_rates')->where('id', $id)->countAllResults() !== 1) throw new InvalidArgumentException('Tariff was not found.');
        $this->db->table('waterworks_rates')->where('id', $id)->update(['type' => $type, 'consumption_max_range' => $range, 'min_rate' => $min, 'excess_rate' => $excess]);
    }

    public function saveSurcharge(float $rate): void
    {
        if ($rate < 0 || $rate > 1) throw new InvalidArgumentException('Surcharge must be between 0 and 1 (0% to 100%).');
        $this->db->table('waterworks_surcharges')->insert(['rate' => $rate, 'created_at' => gmdate('Y-m-d H:i:s')]);
    }

    private function validDate(string $date): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1) return false;
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public function officer(array $input): void
    {
        $name = trim((string) ($input['fullname'] ?? '')); $position = trim((string) ($input['position'] ?? ''));
        if ($name === '' || $position === '') throw new InvalidArgumentException('Enter the officer name and position.');
        $this->db->table('waterworks_officers')->insert(['fullname' => $name, 'position' => $position, 'created_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function pendingLinks(): array
    {
        return $this->db->table('waterworks_citizen_links l')->select('l.*, c.first_name, c.middle_name, c.last_name, cb.name AS barangay, ca.purok, w.first_name AS ww_first_name, w.last_name AS ww_last_name, COALESCE(wb.name, w.barangay) AS ww_barangay, COALESCE(wa.name, "") AS ww_area', false)
            ->join('cims_citizens c', 'c.id = l.citizen_id')->join('waterworks_customers w', 'w.account_number = l.account_number')
            ->join('cims_citizen_addresses cca', 'cca.citizen_id = c.id AND cca.is_current = 1', 'left')->join('cims_addresses ca', 'ca.id = cca.address_id', 'left')->join('cims_barangays cb', 'cb.id = ca.barangay_id', 'left')
            ->join('cims_barangays wb', 'wb.id = w.barangay_id', 'left')->join('waterworks_areas wa', 'wa.id = w.area_id', 'left')
            ->where('l.status', 'pending')->orderBy('l.created_at')->get()->getResultArray();
    }

    public function reviewLink(int $linkId, int $actorId, bool $approve, string $note = ''): void
    {
        $link = $this->db->table('waterworks_citizen_links')->where(['id' => $linkId, 'status' => 'pending'])->get()->getRowArray();
        if ($link === null) throw new DomainException('This account link has already been reviewed.');
        $this->db->transBegin();
        if ($approve) {
            $this->db->table('waterworks_citizen_links')->where('account_number', $link['account_number'])->where('status', 'active')->update(['status' => 'revoked']);
            $this->db->table('waterworks_citizen_links')->where('account_number', $link['account_number'])->where('status', 'pending')->where('id !=', $linkId)->update([
                'status' => 'rejected', 'review_note' => 'Superseded by another approved account link.',
                'reviewed_by' => $actorId, 'reviewed_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
        $this->db->table('waterworks_citizen_links')->where('id', $linkId)->update([
            'status' => $approve ? 'active' : 'rejected', 'review_note' => trim($note) ?: null,
            'reviewed_by' => $actorId, 'reviewed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if ($this->db->transStatus()) $this->db->transCommit(); else { $this->db->transRollback(); throw new DomainException('The account link review could not be saved.'); }
        $this->audit($actorId, 'citizen_link.' . ($approve ? 'approved' : 'rejected'), 'citizen_link', (string) $linkId);
    }

    public function portalAccounts(int $userId): array
    {
        return $this->db->table('waterworks_citizen_links l')->select('l.account_number, c.first_name, c.middle_name, c.last_name, c.id AS citizen_id, (SELECT t.balance FROM waterworks_transactions t WHERE t.customer_id = l.account_number ORDER BY t.reading_date DESC, t.id DESC LIMIT 1) AS latest_balance', false)
            ->join('cims_portal_links pl', 'pl.citizen_id = l.citizen_id AND pl.user_id = ' . (int) $userId . ' AND pl.link_status = "active"')
            ->join('cims_citizens c', 'c.id = l.citizen_id')->where('l.status', 'active')->get()->getResultArray();
    }

    public function portalRequests(int $userId): array
    {
        $accounts = $this->portalAccounts($userId);
        if ($accounts === []) return [];
        $ids = array_column($accounts, 'account_number');
        return $this->db->table('waterworks_services')->whereIn('customer_id', $ids)->orderBy('created_at', 'DESC')->limit(100)->get()->getResultArray();
    }

    public function submitPortalRequest(int $userId, int $citizenId, string $type, array $input): int
    {
        $accounts = $this->portalAccounts($userId);
        foreach ($accounts as $account) {
            if ((int) $account['citizen_id'] === $citizenId) return $this->submitRequest($account['account_number'], $type, $input, $userId);
        }
        throw new DomainException('A verified Waterworks account link is required to submit a request.');
    }

    public function linkCustomerToCitizen(string $account, int $citizenId, int $actorId): void
    {
        if ($this->customer($account) === null || $this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->countAllResults() !== 1) throw new InvalidArgumentException('Choose an existing account and active CIMS citizen.');
        if ($this->db->table('waterworks_citizen_links')->where(['account_number' => $account, 'citizen_id' => $citizenId, 'status' => 'pending'])->countAllResults() > 0) return;
        $this->db->table('waterworks_citizen_links')->insert(['account_number' => $account, 'citizen_id' => $citizenId, 'status' => 'pending', 'match_source' => 'manual', 'created_at' => gmdate('Y-m-d H:i:s')]);
        $this->audit($actorId, 'citizen_link.requested', 'customer', $account, ['citizen_id' => $citizenId]);
    }

    public function recordImport(string $hash, array $summary, ?int $actorId): void
    {
        $this->db->table('waterworks_import_runs')->insert(['source_hash' => $hash, 'status' => 'completed', 'summary_json' => json_encode($summary), 'actor_id' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'), 'completed_at' => gmdate('Y-m-d H:i:s')]);
    }

    /** Bootstrap reference data for the Waterworks Meter Reader mobile app. */
    public function mobileBootstrap(): array
    {
        $rates = $this->db->table('waterworks_rates')
            ->select('id, type, consumption_max_range, min_rate, excess_rate')
            ->orderBy('type')->orderBy('consumption_max_range')
            ->get()->getResultArray();
        $surchargeRow = $this->db->table('waterworks_surcharges')->orderBy('id', 'DESC')->get()->getRowArray();
        $barangays = $this->db->table('cims_barangays')
            ->select('id, name')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get()->getResultArray();
        $areas = $this->db->table('waterworks_areas')
            ->select('id, barangay_id, name')
            ->orderBy('name')
            ->get()->getResultArray();
        $batches = $this->db->table('waterworks_billing_batches b')
            ->select('b.id, b.cycle_from, b.cycle_to, b.barangay_id, b.area_id, b.generated_count, b.skipped_count, b.created_at')
            ->orderBy('b.id', 'DESC')
            ->limit(20)
            ->get()->getResultArray();

        return [
            'rates' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'type' => (string) $r['type'],
                'consumption_max_range' => (int) $r['consumption_max_range'],
                'min_rate' => (float) $r['min_rate'],
                'excess_rate' => (float) $r['excess_rate'],
            ], $rates),
            'surcharge_rate' => (float) ($surchargeRow['rate'] ?? 0),
            'barangays' => array_map(static fn (array $b): array => [
                'id' => (int) $b['id'],
                'name' => (string) $b['name'],
            ], $barangays),
            'areas' => array_map(static fn (array $a): array => [
                'id' => (int) $a['id'],
                'barangay_id' => (int) $a['barangay_id'],
                'name' => (string) $a['name'],
            ], $areas),
            'batches' => array_map(static fn (array $b): array => [
                'id' => (int) $b['id'],
                'cycle_from' => (string) $b['cycle_from'],
                'cycle_to' => (string) $b['cycle_to'],
                'barangay_id' => $b['barangay_id'] !== null ? (int) $b['barangay_id'] : null,
                'area_id' => $b['area_id'] !== null ? (int) $b['area_id'] : null,
                'generated_count' => (int) $b['generated_count'],
                'skipped_count' => (int) $b['skipped_count'],
                'created_at' => (string) $b['created_at'],
            ], $batches),
            'server_time' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
    }

    /** Paginated active consumer accounts with latest reading snapshot for offline route sync. */
    public function mobileAccounts(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(500, max(1, (int) ($filters['per_page'] ?? 200)));
        $barangayId = (int) ($filters['barangay_id'] ?? 0);
        $areaId = (int) ($filters['area_id'] ?? 0);
        $batchId = (int) ($filters['batch_id'] ?? 0);
        $q = trim((string) ($filters['q'] ?? ''));

        $builder = $this->db->table('waterworks_customers c')
            ->select('c.account_number, c.first_name, c.middle_name, c.last_name, c.purok, c.barangay, c.barangay_id, c.area_id, c.connection_type, c.connection_status, c.meter_number, a.name AS area_name')
            ->join('waterworks_areas a', 'a.id = c.area_id', 'left')
            ->where('c.connection_status', 'active');

        if ($barangayId > 0) {
            $builder->where('c.barangay_id', $barangayId);
        }
        if ($areaId > 0) {
            $builder->where('c.area_id', $areaId);
        }
        if ($batchId > 0) {
            $builder->join('waterworks_billing_batch_items bi', 'bi.customer_id = c.account_number AND bi.batch_id = ' . $batchId . ' AND bi.status != \'skipped\'', 'inner');
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('c.account_number', $q)
                ->orLike('c.meter_number', $q)
                ->orLike('c.first_name', $q)
                ->orLike('c.last_name', $q)
                ->groupEnd();
        }

        $total = (clone $builder)->countAllResults(false);
        $rows = $builder->orderBy('c.barangay')->orderBy('c.purok')->orderBy('c.account_number')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        $accounts = [];
        if ($rows !== []) {
            $accountNumbers = array_column($rows, 'account_number');
            $latestRows = $this->db->table('waterworks_transactions t')
                ->select('t.customer_id, t.id, t.reading_meter, t.reading_date, t.period_covered, t.balance, t.billing_meter_ips')
                ->whereIn('t.customer_id', $accountNumbers)
                ->orderBy('t.reading_date', 'DESC')
                ->orderBy('t.id', 'DESC')
                ->get()->getResultArray();

            $latestByAccount = [];
            foreach ($latestRows as $lr) {
                $cid = (string) $lr['customer_id'];
                if (! isset($latestByAccount[$cid])) {
                    $latestByAccount[$cid] = $lr;
                }
            }

            foreach ($rows as $r) {
                $acct = (string) $r['account_number'];
                $prev = $latestByAccount[$acct] ?? null;
                $fullName = trim($r['first_name'] . ' ' . ($r['middle_name'] ? $r['middle_name'] . ' ' : '') . $r['last_name']);
                $accounts[] = [
                    'account_number' => $acct,
                    'full_name' => $fullName,
                    'barangay_id' => $r['barangay_id'] !== null ? (int) $r['barangay_id'] : null,
                    'barangay_name' => (string) $r['barangay'],
                    'area_id' => $r['area_id'] !== null ? (int) $r['area_id'] : null,
                    'area_name' => (string) ($r['area_name'] ?? $r['purok']),
                    'purok' => (string) $r['purok'],
                    'meter_number' => $r['meter_number'] !== null ? (string) $r['meter_number'] : null,
                    'connection_type' => (string) $r['connection_type'],
                    'connection_status' => (string) $r['connection_status'],
                    'previous_reading' => $prev !== null ? (float) $prev['reading_meter'] : 0.0,
                    'previous_reading_date' => $prev !== null ? (string) $prev['reading_date'] : null,
                    'unpaid_balance' => $prev !== null ? (float) $prev['balance'] : 0.0,
                    'billing_meter_ips' => $prev !== null ? (float) $prev['billing_meter_ips'] : 0.0,
                    'suggested_period' => $this->suggestedPeriod($acct),
                ];
            }
        }

        return [
            'data' => $accounts,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'has_more' => ($page * $perPage) < $total,
            ],
        ];
    }

    /** Idempotent batch upload of offline meter readings from mobile clients. */
    public function syncMobileReadings(array $readings, int $actorId): array
    {
        $results = [];
        $hasClientUuid = $this->db->fieldExists('client_uuid', 'waterworks_transactions');

        foreach ($readings as $item) {
            $clientUuid = trim((string) ($item['client_uuid'] ?? ''));
            $account = trim((string) ($item['account_number'] ?? ''));
            $readingDate = trim((string) ($item['reading_date'] ?? ''));
            $period = trim((string) ($item['period_covered'] ?? ''));
            $meterRaw = $item['reading_meter'] ?? null;
            $batchId = isset($item['batch_id']) && is_numeric($item['batch_id']) ? (int) $item['batch_id'] : null;

            if ($clientUuid === '' || strlen($clientUuid) > 36 || $account === '') {
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'account_number' => $account,
                    'status' => 'error',
                    'message' => 'Missing client_uuid or account_number.',
                ];
                continue;
            }

            if ($hasClientUuid) {
                $existing = $this->db->table('waterworks_transactions')
                    ->where('client_uuid', $clientUuid)
                    ->get()->getRowArray();
                if ($existing !== null) {
                    $results[] = [
                        'client_uuid' => $clientUuid,
                        'account_number' => (string) $existing['customer_id'],
                        'status' => 'already_synced',
                        'transaction_id' => (int) $existing['id'],
                        'billing_number' => $existing['billing_number'] !== null ? (string) $existing['billing_number'] : null,
                        'billing_amount' => (float) $existing['billing_amount'],
                        'billing_surcharge' => (float) $existing['billing_surcharge'],
                        'billing_total' => (float) $existing['billing_total'],
                        'balance' => (float) $existing['balance'],
                        'message' => 'Already synced.',
                    ];
                    continue;
                }
            }

            if (! is_numeric($meterRaw)) {
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'account_number' => $account,
                    'status' => 'error',
                    'message' => 'Enter a valid meter reading.',
                ];
                continue;
            }

            try {
                if ($batchId !== null && $batchId > 0) {
                    $this->replaceBatchReading($batchId, $account, (float) $meterRaw, $actorId, $clientUuid);
                    $tx = $this->db->table('waterworks_transactions')
                        ->where('customer_id', $account)
                        ->orderBy('reading_date', 'DESC')->orderBy('id', 'DESC')
                        ->get()->getRowArray();
                } else {
                    $txId = $this->postReading($account, $readingDate, (float) $meterRaw, $period, $actorId, $clientUuid);
                    $tx = $this->db->table('waterworks_transactions')->where('id', $txId)->get()->getRowArray();
                }

                $results[] = [
                    'client_uuid' => $clientUuid,
                    'account_number' => $account,
                    'status' => 'synced',
                    'transaction_id' => $tx !== null ? (int) $tx['id'] : null,
                    'billing_number' => ($tx !== null && $tx['billing_number'] !== null) ? (string) $tx['billing_number'] : null,
                    'billing_amount' => $tx !== null ? (float) $tx['billing_amount'] : null,
                    'billing_surcharge' => $tx !== null ? (float) $tx['billing_surcharge'] : null,
                    'billing_total' => $tx !== null ? (float) $tx['billing_total'] : null,
                    'balance' => $tx !== null ? (float) $tx['balance'] : null,
                    'message' => 'Reading synced.',
                ];
            } catch (InvalidArgumentException | DomainException $e) {
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'account_number' => $account,
                    'status' => 'conflict',
                    'message' => $e->getMessage(),
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'client_uuid' => $clientUuid,
                    'account_number' => $account,
                    'status' => 'error',
                    'message' => 'Server error while saving reading.',
                ];
            }
        }

        return ['results' => $results];
    }

    private function audit(?int $actorId, string $action, string $subject, ?string $subjectId, array $details = []): void
    {
        $this->db->table('waterworks_audit_logs')->insert([
            'actor_id' => $actorId && $this->db->table('users')->where('id', $actorId)->countAllResults() > 0 ? $actorId : null,
            'action' => $action, 'subject_type' => $subject, 'subject_id' => $subjectId,
            'details_json' => $details === [] ? null : json_encode($details), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
