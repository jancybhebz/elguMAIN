<?php

namespace App\Services\Fleet;

class FleetService
{
    private $db;
    public function __construct() { $this->db = new FleetDatabaseAdapter(db_connect()); }



    public function ensure_schema() { $this->ensure_print_templates(); return true; }

    public function get_dashboard_summary() {
        return array(
            'total_vehicles' => $this -> scalar_count('fleet_vehicles', 'deleted_at IS NULL'),
            'active_vehicles' => $this -> scalar_count('fleet_vehicles', "deleted_at IS NULL AND status = 'active'"),
            'under_repair' => $this -> scalar_count('fleet_vehicles', "deleted_at IS NULL AND status = 'under_repair'"),
            'due_for_maintenance' => $this -> scalar_count('fleet_maintenance_records', "status <> 'completed' AND (next_service_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) OR service_date <= CURDATE())"),
            'expiring_registration' => $this -> expiring_document_count('certificate_of_registration'),
            'expiring_insurance' => $this -> expiring_document_count('insurance'),
            'active_trip_tickets' => $this -> scalar_count('fleet_trip_tickets', "deleted_at IS NULL AND status IN ('requested','approved','issued','dispatched')"),
            'fuel_issued_month' => $this -> money_sum('fleet_fuel_issuances', "status IN ('issued','liquidated') AND issued_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", 'total_cost'),
            'maintenance_cost_month' => $this -> money_sum('fleet_maintenance_records', "status = 'completed' AND completed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", 'total_cost'),
            'open_incidents' => $this -> scalar_count('fleet_incident_reports', "status IN ('reported','under_review')")
        );
    }

    public function get_vehicles($search = '') {
        $params = array();
        $sql = "SELECT v.*, o.office_name, d.full_name AS driver_name
            FROM fleet_vehicles v
            LEFT JOIN offices o ON o.id = v.assigned_office_id
            LEFT JOIN fleet_drivers d ON d.id = v.assigned_driver_id
            WHERE v.deleted_at IS NULL";
        if (trim((string) $search) !== '') {
            $term = '%' . $this -> db -> escapeLikeString(trim((string) $search)) . '%';
            $sql .= " AND (v.vehicle_code LIKE ? ESCAPE '!' OR v.plate_number LIKE ? ESCAPE '!' OR v.property_number LIKE ? ESCAPE '!' OR v.make LIKE ? ESCAPE '!' OR v.model LIKE ? ESCAPE '!')";
            $params = array($term, $term, $term, $term, $term);
        }
        $sql .= ' ORDER BY v.updated_at DESC, v.id DESC LIMIT 300';
        $q = $this -> db -> query($sql, $params);
        return $q ? $q -> getResultArray() : array();
    }

    public function get_vehicle($id) {
        $q = $this -> db -> query("SELECT v.*, o.office_name, d.full_name AS driver_name
            FROM fleet_vehicles v
            LEFT JOIN offices o ON o.id = v.assigned_office_id
            LEFT JOIN fleet_drivers d ON d.id = v.assigned_driver_id
            WHERE v.id = ? AND v.deleted_at IS NULL LIMIT 1", array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function save_vehicle($id, $data, $id_user) {
        $payload = array(
            'vehicle_code' => trim((string) $data['vehicle_code']) !== '' ? strtoupper(trim((string) $data['vehicle_code'])) : $this -> next_number('FLEET_VEHICLE', 'VEH'),
            'plate_number' => strtoupper(trim((string) $data['plate_number'])),
            'conduction_sticker' => strtoupper(trim((string) $data['conduction_sticker'])),
            'property_number' => strtoupper(trim((string) $data['property_number'])),
            'vehicle_type' => trim((string) $data['vehicle_type']) !== '' ? trim((string) $data['vehicle_type']) : 'service_vehicle',
            'make' => trim((string) $data['make']),
            'model' => trim((string) $data['model']),
            'year_model' => (int) $data['year_model'] > 0 ? (int) $data['year_model'] : null,
            'engine_number' => strtoupper(trim((string) $data['engine_number'])),
            'chassis_number' => strtoupper(trim((string) $data['chassis_number'])),
            'fuel_type' => trim((string) $data['fuel_type']),
            'acquisition_date' => $this -> sql_date($data['acquisition_date']),
            'acquisition_cost' => (float) $data['acquisition_cost'],
            'assigned_office_id' => (int) $data['assigned_office_id'] > 0 ? (int) $data['assigned_office_id'] : null,
            'assigned_driver_id' => (int) $data['assigned_driver_id'] > 0 ? (int) $data['assigned_driver_id'] : null,
            'odometer_reading' => (float) $data['odometer_reading'],
            'status' => $this -> normalize_choice($data['status'], $this -> vehicle_statuses(), 'active'),
            'remarks' => trim((string) $data['remarks']),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['plate_number'] === '' && $payload['property_number'] === '') {
            return array('success' => FALSE, 'message' => 'Enter plate number or property number.');
        }
        if ($this -> value_exists('fleet_vehicles', 'vehicle_code', $payload['vehicle_code'], (int) $id)) {
            return array('success' => FALSE, 'message' => 'Vehicle code already exists.');
        }

        $this -> db -> transStart();
        $before = (int) $id > 0 ? $this -> get_vehicle((int) $id) : null;
        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_vehicles', $payload);
            $vehicle_id = (int) $id;
            $action = 'update';
        } else {
            $payload['verification_code'] = $this -> verification_code('vehicle');
            $payload['created_by'] = (int) $id_user;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_vehicles', $payload);
            $vehicle_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        if (!empty($payload['assigned_driver_id']) || !empty($payload['assigned_office_id'])) {
            $this -> create_assignment_snapshot($vehicle_id, $payload['assigned_driver_id'], $payload['assigned_office_id'], (int) $id_user, 'Vehicle registry assignment.');
        }
        $this -> write_audit('fleet', 'fleet_vehicles', $vehicle_id, $action, $before, $payload, $id_user, 'Saved vehicle record.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'vehicle_id' => $vehicle_id, 'message' => 'Vehicle record was saved.');
    }

    public function archive_vehicle($id, $id_user) {
        $vehicle = $this -> get_vehicle((int) $id);
        if (!$vehicle) {
            return array('success' => FALSE, 'message' => 'Vehicle was not found.');
        }
        $payload = array('status' => 'archived', 'deleted_at' => date('Y-m-d H:i:s'), 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s'));
        $this -> db -> where('id', (int) $id) -> update('fleet_vehicles', $payload);
        $this -> write_audit('fleet', 'fleet_vehicles', (int) $id, 'archive', $vehicle, $payload, $id_user, 'Archived vehicle record.');
        return array('success' => TRUE, 'message' => 'Vehicle was archived.');
    }

    public function get_drivers($active_only = FALSE) {
        $sql = "SELECT d.*, c.cid, o.office_name
            FROM fleet_drivers d
            LEFT JOIN cims_citizens c ON c.id = d.citizen_id
            LEFT JOIN offices o ON o.id = d.assigned_office_id
            WHERE d.deleted_at IS NULL";
        if ($active_only) {
            $sql .= " AND d.status = 'active'";
        }
        $sql .= ' ORDER BY d.full_name ASC';
        $q = $this -> db -> query($sql);
        return $q ? $q -> getResultArray() : array();
    }

    public function get_driver($id) {
        $q = $this -> db -> query('SELECT * FROM fleet_drivers WHERE id = ? AND deleted_at IS NULL LIMIT 1', array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function save_driver($id, $data, $id_user) {
        $payload = array(
            'driver_code' => trim((string) $data['driver_code']) !== '' ? strtoupper(trim((string) $data['driver_code'])) : $this -> next_number('FLEET_DRIVER', 'DRV'),
            'citizen_id' => (int) $data['citizen_id'] > 0 ? (int) $data['citizen_id'] : null,
            'user_id' => (int) $data['user_id'] > 0 ? (int) $data['user_id'] : null,
            'full_name' => trim((string) $data['full_name']),
            'license_number' => strtoupper(trim((string) $data['license_number'])),
            'license_type' => trim((string) $data['license_type']),
            'license_expiry_date' => $this -> sql_date($data['license_expiry_date']),
            'contact_number' => trim((string) $data['contact_number']),
            'assigned_office_id' => (int) $data['assigned_office_id'] > 0 ? (int) $data['assigned_office_id'] : null,
            'employment_status' => trim((string) $data['employment_status']),
            'status' => $this -> normalize_choice($data['status'], array('active','inactive','suspended','archived'), 'active'),
            'remarks' => trim((string) $data['remarks']),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['full_name'] === '' || $payload['license_number'] === '') {
            return array('success' => FALSE, 'message' => 'Driver name and license number are required.');
        }
        if ($this -> value_exists('fleet_drivers', 'driver_code', $payload['driver_code'], (int) $id)) {
            return array('success' => FALSE, 'message' => 'Driver code already exists.');
        }
        $before = (int) $id > 0 ? $this -> get_driver((int) $id) : null;
        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_drivers', $payload);
            $driver_id = (int) $id;
            $action = 'update';
        } else {
            $payload['created_by'] = (int) $id_user;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_drivers', $payload);
            $driver_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        $this -> write_audit('fleet', 'fleet_drivers', $driver_id, $action, $before, $payload, $id_user, 'Saved driver record.');
        return array('success' => TRUE, 'driver_id' => $driver_id, 'message' => 'Driver record was saved.');
    }

    public function save_assignment($data, $id_user) {
        $vehicle = $this -> get_vehicle((int) $data['vehicle_id']);
        if (!$vehicle) {
            return array('success' => FALSE, 'message' => 'Vehicle was not found.');
        }
        $this -> db -> transStart();
        $this -> db -> where('vehicle_id', (int) $data['vehicle_id']) -> where('status', 'active') -> update('fleet_vehicle_assignments', array('status' => 'ended', 'end_date' => date('Y-m-d'), 'updated_at' => date('Y-m-d H:i:s')));
        $assignment_id = $this -> create_assignment_snapshot((int) $data['vehicle_id'], (int) $data['driver_id'] > 0 ? (int) $data['driver_id'] : null, (int) $data['office_id'] > 0 ? (int) $data['office_id'] : null, (int) $id_user, trim((string) $data['assignment_purpose']));
        $this -> db -> where('id', (int) $data['vehicle_id']) -> update('fleet_vehicles', array(
            'assigned_driver_id' => (int) $data['driver_id'] > 0 ? (int) $data['driver_id'] : null,
            'assigned_office_id' => (int) $data['office_id'] > 0 ? (int) $data['office_id'] : null,
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        ));
        $this -> write_audit('fleet', 'fleet_vehicle_assignments', $assignment_id, 'assign', null, $data, $id_user, 'Assigned vehicle.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'message' => 'Vehicle assignment was saved.');
    }

    public function get_assignments() {
        $q=$this->db->query("SELECT a.*, v.vehicle_code, v.plate_number, d.full_name AS driver_name, o.office_name FROM fleet_vehicle_assignments a INNER JOIN fleet_vehicles v ON v.id=a.vehicle_id LEFT JOIN fleet_drivers d ON d.id=a.driver_id LEFT JOIN offices o ON o.id=a.office_id WHERE a.deleted_at IS NULL ORDER BY a.created_at DESC, a.id DESC LIMIT 200");
        return $q ? $q->getResultArray() : [];
    }

    public function get_trip_tickets($limit = 200) {
        $q = $this -> db -> query("SELECT t.*, v.vehicle_code, v.plate_number, d.full_name AS driver_name, o.office_name
            FROM fleet_trip_tickets t
            INNER JOIN fleet_vehicles v ON v.id = t.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = t.driver_id
            LEFT JOIN offices o ON o.id = t.office_id
            WHERE t.deleted_at IS NULL
            ORDER BY t.created_at DESC, t.id DESC LIMIT ?", array((int) $limit));
        return $q ? $q -> getResultArray() : array();
    }

    public function get_trip_ticket($id) {
        $q = $this -> db -> query("SELECT t.*, v.vehicle_code, v.plate_number, v.make, v.model, d.full_name AS driver_name, d.license_number, o.office_name
            FROM fleet_trip_tickets t
            INNER JOIN fleet_vehicles v ON v.id = t.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = t.driver_id
            LEFT JOIN offices o ON o.id = t.office_id
            WHERE t.id = ? AND t.deleted_at IS NULL LIMIT 1", array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function get_trip_ticket_print_document($id) {
        $trip = $this -> get_trip_ticket((int) $id);
        if (!$trip) {
            return null;
        }
        $tokens = $this -> trip_print_tokens($trip);
        return $this -> render_print_document('FLEET_TRIP_TICKET', 'Trip Ticket', 'Trip Ticket '.$trip['trip_ticket_number'], $tokens, $this -> default_trip_template());
    }

    public function save_trip_ticket($id, $data, $id_user) {
        $vehicle = $this -> get_vehicle((int) $data['vehicle_id']);
        $driver = $this -> get_driver((int) $data['driver_id']);
        if (!$vehicle || !$driver) {
            return array('success' => FALSE, 'message' => 'Select a valid vehicle and driver.');
        }
        if ($vehicle['status'] !== 'active' && (int) $id === 0) {
            return array('success' => FALSE, 'message' => 'Vehicle must be active and available.');
        }
        if (!$this -> driver_license_valid($driver)) {
            return array('success' => FALSE, 'message' => 'Driver license is expired or missing.');
        }

        $start_odometer = $data['start_odometer'] === '' ? (float) $vehicle['odometer_reading'] : (float) $data['start_odometer'];
        $payload = array(
            'trip_ticket_number' => trim((string) $data['trip_ticket_number']) !== '' ? strtoupper(trim((string) $data['trip_ticket_number'])) : $this -> next_number('FLEET_TRIP', 'TRIP'),
            'requested_by' => (int) $data['requested_by'] > 0 ? (int) $data['requested_by'] : (int) $id_user,
            'office_id' => (int) $data['office_id'] > 0 ? (int) $data['office_id'] : null,
            'vehicle_id' => (int) $data['vehicle_id'],
            'driver_id' => (int) $data['driver_id'],
            'destination' => trim((string) $data['destination']),
            'purpose' => trim((string) $data['purpose']),
            'passenger_count' => (int) $data['passenger_count'],
            'passenger_names' => $this -> json_lines($data['passenger_names']),
            'start_odometer' => $start_odometer,
            'departure_datetime' => $this -> sql_datetime($data['departure_datetime']),
            'status' => $this -> normalize_choice($data['status'], array('requested','approved','issued','dispatched','completed','cancelled'), 'requested'),
            'remarks' => trim((string) $data['remarks']),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['destination'] === '' || $payload['purpose'] === '') {
            return array('success' => FALSE, 'message' => 'Destination and purpose are required.');
        }
        $before = (int) $id > 0 ? $this -> get_trip_ticket((int) $id) : null;
        if ($before && in_array($before['status'], array('completed','cancelled'), true)) {
            return array('success' => FALSE, 'message' => 'Completed or cancelled trip tickets cannot be edited.');
        }

        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_trip_tickets', $payload);
            $trip_id = (int) $id;
            $action = 'update';
        } else {
            $payload['verification_code'] = $this -> verification_code('trip');
            $payload['created_by'] = (int) $id_user;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_trip_tickets', $payload);
            $trip_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        $this -> write_audit('fleet', 'fleet_trip_tickets', $trip_id, $action, $before, $payload, $id_user, 'Saved trip ticket.');
        return array('success' => TRUE, 'trip_id' => $trip_id, 'message' => 'Trip ticket was saved.');
    }

    public function approve_trip($id, $id_user) {
        return $this -> update_trip_status((int) $id, 'approved', array('approved_by' => (int) $id_user, 'approved_at' => date('Y-m-d H:i:s')), (int) $id_user, array('requested'));
    }

    public function dispatch_trip($id, $id_user) {
        $trip = $this -> get_trip_ticket((int) $id);
        if (!$trip) {
            return array('success' => FALSE, 'message' => 'Trip ticket was not found.');
        }
        $vehicle = $this -> get_vehicle((int) $trip['vehicle_id']);
        $driver = $this -> get_driver((int) $trip['driver_id']);
        if (!$vehicle || $vehicle['status'] !== 'active') {
            return array('success' => FALSE, 'message' => 'Vehicle must be active before dispatch.');
        }
        if (!$driver || !$this -> driver_license_valid($driver)) {
            return array('success' => FALSE, 'message' => 'Driver license is expired or missing.');
        }
        return $this -> update_trip_status((int) $id, 'dispatched', array('issued_by' => (int) $id_user, 'issued_at' => date('Y-m-d H:i:s'), 'departure_datetime' => date('Y-m-d H:i:s')), (int) $id_user, array('approved','issued'));
    }

    public function complete_trip($id, $end_odometer, $arrival_datetime, $id_user) {
        $trip = $this -> get_trip_ticket((int) $id);
        if (!$trip) {
            return array('success' => FALSE, 'message' => 'Trip ticket was not found.');
        }
        if ($trip['status'] !== 'dispatched') {
            return array('success' => FALSE, 'message' => 'Only dispatched trips can be completed.');
        }
        $end_odometer = (float) $end_odometer;
        if ($end_odometer < (float) $trip['start_odometer']) {
            return array('success' => FALSE, 'message' => 'Ending odometer must not be lower than starting odometer.');
        }
        $distance = $end_odometer - (float) $trip['start_odometer'];
        $payload = array(
            'status' => 'completed',
            'end_odometer' => $end_odometer,
            'distance_travelled' => $distance,
            'arrival_datetime' => $this -> sql_datetime($arrival_datetime) ?: date('Y-m-d H:i:s'),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        $this -> db -> transStart();
        $this -> db -> where('id', (int) $id) -> update('fleet_trip_tickets', $payload);
        $this -> db -> where('id', (int) $trip['vehicle_id']) -> update('fleet_vehicles', array('odometer_reading' => $end_odometer, 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s')));
        $this -> write_audit('fleet', 'fleet_trip_tickets', (int) $id, 'complete', $trip, $payload, $id_user, 'Completed trip ticket.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'message' => 'Trip ticket was completed.');
    }

    public function cancel_trip($id, $id_user) {
        return $this -> update_trip_status((int) $id, 'cancelled', array(), (int) $id_user, array('requested','approved','issued'));
    }

    public function save_fuel_request($data, $id_user) {
        $payload = array(
            'fuel_request_number' => $this -> next_number('FLEET_FUEL_REQUEST', 'FREQ'),
            'vehicle_id' => (int) $data['vehicle_id'],
            'driver_id' => (int) $data['driver_id'],
            'trip_ticket_id' => (int) $data['trip_ticket_id'] > 0 ? (int) $data['trip_ticket_id'] : null,
            'fuel_type' => trim((string) $data['fuel_type']),
            'requested_liters' => (float) $data['requested_liters'],
            'purpose' => trim((string) $data['purpose']),
            'requested_by' => (int) $id_user,
            'requested_at' => date('Y-m-d H:i:s'),
            'status' => 'requested',
            'remarks' => trim((string) $data['remarks']),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['vehicle_id'] <= 0 || $payload['driver_id'] <= 0 || $payload['requested_liters'] <= 0) {
            return array('success' => FALSE, 'message' => 'Vehicle, driver, and requested liters are required.');
        }
        $this -> db -> insert('fleet_fuel_requests', $payload);
        $id = (int) $this -> db -> insertID();
        $this -> write_audit('fleet', 'fleet_fuel_requests', $id, 'create', null, $payload, $id_user, 'Created fuel request.');
        return array('success' => TRUE, 'message' => 'Fuel request was saved.');
    }

    public function issue_fuel($data, $id_user) {
        $request = null;
        if ((int) $data['fuel_request_id'] > 0) {
            $request = $this -> get_fuel_request((int) $data['fuel_request_id']);
            if (!$request) {
                return array('success' => FALSE, 'message' => 'Fuel request was not found.');
            }
            if (!in_array($request['status'], array('requested','approved'), true)) {
                return array('success' => FALSE, 'message' => 'Fuel request has already been '.$request['status'].'.');
            }
            foreach (array('vehicle_id','driver_id','trip_ticket_id','fuel_type') as $field) {
                if (empty($data[$field]) && isset($request[$field])) {
                    $data[$field] = $request[$field];
                }
            }
        }
        $reference = trim((string) $data['fuel_reference_number']) !== '' ? strtoupper(trim((string) $data['fuel_reference_number'])) : $this -> next_number('FLEET_FUEL', 'FUEL');
        if ($this -> value_exists('fleet_fuel_issuances', 'fuel_reference_number', $reference, 0)) {
            return array('success' => FALSE, 'message' => 'Fuel reference number already exists.');
        }
        $liters = (float) $data['liters_issued'];
        $unit_cost = (float) $data['unit_cost'];
        $payload = array(
            'fuel_reference_number' => $reference,
            'fuel_request_id' => (int) $data['fuel_request_id'] > 0 ? (int) $data['fuel_request_id'] : null,
            'vehicle_id' => (int) $data['vehicle_id'],
            'driver_id' => (int) $data['driver_id'],
            'trip_ticket_id' => (int) $data['trip_ticket_id'] > 0 ? (int) $data['trip_ticket_id'] : null,
            'fuel_type' => trim((string) $data['fuel_type']),
            'liters_issued' => $liters,
            'unit_cost' => $unit_cost,
            'total_cost' => round($liters * $unit_cost, 2),
            'odometer_reading' => (float) $data['odometer_reading'],
            'issued_by' => (int) $id_user,
            'issued_at' => $this -> sql_datetime($data['issued_at']) ?: date('Y-m-d H:i:s'),
            'vendor_name' => trim((string) $data['vendor_name']),
            'receipt_number' => trim((string) $data['receipt_number']),
            'status' => 'issued',
            'verification_code' => $this -> verification_code('fuel'),
            'remarks' => trim((string) $data['remarks']),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['vehicle_id'] <= 0 || $payload['driver_id'] <= 0 || $liters <= 0) {
            return array('success' => FALSE, 'message' => 'Vehicle, driver, and issued liters are required.');
        }
        if ($unit_cost < 0) {
            return array('success' => FALSE, 'message' => 'Unit cost cannot be negative.');
        }
        $this -> db -> transStart();
        $this -> db -> insert('fleet_fuel_issuances', $payload);
        $fuel_id = (int) $this -> db -> insertID();
        if ($payload['fuel_request_id']) {
            $this -> db -> where('id', (int) $payload['fuel_request_id']) -> update('fleet_fuel_requests', array('status' => 'issued', 'updated_at' => date('Y-m-d H:i:s')));
        }
        if ((float) $payload['odometer_reading'] > 0) {
            $this -> db -> where('id', (int) $payload['vehicle_id']) -> where('odometer_reading <', (float) $payload['odometer_reading']) -> update('fleet_vehicles', array('odometer_reading' => (float) $payload['odometer_reading'], 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s')));
        }
        $this -> post_cost_ledger((int) $payload['vehicle_id'], 'fleet_fuel_issuances', $fuel_id, 'fuel', (float) $payload['total_cost'], (float) $payload['odometer_reading'], 'Fuel issuance '.$reference, (int) $id_user);
        $this -> write_audit('fleet', 'fleet_fuel_issuances', $fuel_id, 'issue', null, $payload, $id_user, 'Issued fuel.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'fuel_id' => $fuel_id, 'message' => 'Fuel was issued.');
    }

    public function get_fuel_requests() {
        $q = $this -> db -> query("SELECT r.*, v.vehicle_code, v.plate_number, d.full_name AS driver_name
            FROM fleet_fuel_requests r
            INNER JOIN fleet_vehicles v ON v.id = r.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = r.driver_id
            ORDER BY r.created_at DESC, r.id DESC LIMIT 200");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_fuel_request($id) {
        $q = $this -> db -> query("SELECT * FROM fleet_fuel_requests WHERE id = ? LIMIT 1", array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function get_fuel_issuances() {
        $q = $this -> db -> query("SELECT f.*, v.vehicle_code, v.plate_number, d.full_name AS driver_name, t.trip_ticket_number
            FROM fleet_fuel_issuances f
            INNER JOIN fleet_vehicles v ON v.id = f.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = f.driver_id
            LEFT JOIN fleet_trip_tickets t ON t.id = f.trip_ticket_id
            ORDER BY f.issued_at DESC, f.id DESC LIMIT 200");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_fuel_issuance($id) {
        $q = $this -> db -> query("SELECT f.*, v.vehicle_code, v.plate_number, v.make, v.model, d.full_name AS driver_name
            FROM fleet_fuel_issuances f
            INNER JOIN fleet_vehicles v ON v.id = f.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = f.driver_id
            WHERE f.id = ? LIMIT 1", array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function get_fuel_print_document($id) {
        $fuel = $this -> get_fuel_issuance((int) $id);
        if (!$fuel) {
            return null;
        }
        $tokens = $this -> fuel_print_tokens($fuel);
        return $this -> render_print_document('FLEET_FUEL_SLIP', 'Fuel Slip', 'Fuel Slip '.$fuel['fuel_reference_number'], $tokens, $this -> default_fuel_template());
    }

    public function save_maintenance($id, $data, $id_user) {
        $labor = (float) $data['labor_cost'];
        $parts = (float) $data['parts_cost'];
        $payload = array(
            'maintenance_number' => trim((string) $data['maintenance_number']) !== '' ? strtoupper(trim((string) $data['maintenance_number'])) : $this -> next_number('FLEET_MAINTENANCE', 'MNT'),
            'vehicle_id' => (int) $data['vehicle_id'],
            'maintenance_type' => trim((string) $data['maintenance_type']),
            'service_date' => $this -> sql_date($data['service_date']),
            'odometer_reading' => (float) $data['odometer_reading'],
            'service_provider' => trim((string) $data['service_provider']),
            'parts_used' => $this -> json_lines($data['parts_used']),
            'labor_cost' => $labor,
            'parts_cost' => $parts,
            'total_cost' => round($labor + $parts, 2),
            'next_service_date' => $this -> sql_date($data['next_service_date']),
            'next_service_odometer' => $data['next_service_odometer'] === '' ? null : (float) $data['next_service_odometer'],
            'status' => $this -> normalize_choice($data['status'], array('scheduled','in_progress','completed','cancelled'), 'scheduled'),
            'remarks' => trim((string) $data['remarks']),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['vehicle_id'] <= 0 || $payload['maintenance_type'] === '') {
            return array('success' => FALSE, 'message' => 'Vehicle and maintenance type are required.');
        }
        $before = (int) $id > 0 ? $this -> get_maintenance_record((int) $id) : null;
        if ($before && $before['status'] === 'completed') {
            return array('success' => FALSE, 'message' => 'Completed maintenance records cannot be edited.');
        }
        $this -> db -> transStart();
        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_maintenance_records', $payload);
            $record_id = (int) $id;
            $action = 'update';
        } else {
            $payload['verification_code'] = $this -> verification_code('maintenance');
            $payload['created_by'] = (int) $id_user;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_maintenance_records', $payload);
            $record_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        if ($payload['status'] === 'completed') {
            $this -> complete_maintenance_internal($record_id, $payload, (int) $id_user);
        } elseif ($payload['status'] === 'in_progress') {
            $this -> db -> where('id', (int) $payload['vehicle_id']) -> update('fleet_vehicles', array('status' => 'under_repair', 'updated_at' => date('Y-m-d H:i:s')));
        }
        $this -> write_audit('fleet', 'fleet_maintenance_records', $record_id, $action, $before, $payload, $id_user, 'Saved maintenance record.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'message' => 'Maintenance record was saved.');
    }

    public function complete_maintenance($id, $id_user) {
        $record = $this -> get_maintenance_record((int) $id);
        if (!$record) {
            return array('success' => FALSE, 'message' => 'Maintenance record was not found.');
        }
        if ($record['status'] === 'completed') {
            return array('success' => FALSE, 'message' => 'Maintenance record is already completed.');
        }
        $this -> db -> transStart();
        $payload = array('status' => 'completed', 'completed_by' => (int) $id_user, 'completed_at' => date('Y-m-d H:i:s'), 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s'));
        $this -> db -> where('id', (int) $id) -> update('fleet_maintenance_records', $payload);
        $record = array_merge($record, $payload);
        $this -> complete_maintenance_internal((int) $id, $record, (int) $id_user);
        $this -> write_audit('fleet', 'fleet_maintenance_records', (int) $id, 'complete', null, $payload, $id_user, 'Completed maintenance record.');
        $this -> db -> transComplete();
        return array('success' => $this -> db -> transStatus(), 'message' => 'Maintenance record was completed.');
    }

    public function get_maintenance_records() {
        $q = $this -> db -> query("SELECT m.*, v.vehicle_code, v.plate_number
            FROM fleet_maintenance_records m
            INNER JOIN fleet_vehicles v ON v.id = m.vehicle_id
            ORDER BY m.created_at DESC, m.id DESC LIMIT 200");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_maintenance_record($id) {
        $q = $this -> db -> query("SELECT m.*, v.vehicle_code, v.plate_number
            FROM fleet_maintenance_records m
            INNER JOIN fleet_vehicles v ON v.id = m.vehicle_id
            WHERE m.id = ? LIMIT 1", array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function save_vehicle_document($id, $data, $id_user) {
        $payload = array(
            'vehicle_id' => (int) $data['vehicle_id'],
            'document_type' => trim((string) $data['document_type']),
            'document_number' => trim((string) $data['document_number']),
            'issue_date' => $this -> sql_date($data['issue_date']),
            'expiry_date' => $this -> sql_date($data['expiry_date']),
            'file_attachment_id' => (int) $data['file_attachment_id'] > 0 ? (int) $data['file_attachment_id'] : null,
            'status' => $this -> normalize_choice($data['status'], array('active','expired','missing','cancelled','archived'), 'active'),
            'remarks' => trim((string) $data['remarks']),
            'updated_by' => (int) $id_user,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['vehicle_id'] <= 0 || $payload['document_type'] === '') {
            return array('success' => FALSE, 'message' => 'Vehicle and document type are required.');
        }
        $before = (int) $id > 0 ? $this -> get_vehicle_document((int) $id) : null;
        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_vehicle_documents', $payload);
            $doc_id = (int) $id;
            $action = 'update';
        } else {
            $payload['created_by'] = (int) $id_user;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_vehicle_documents', $payload);
            $doc_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        $this -> write_audit('fleet', 'fleet_vehicle_documents', $doc_id, $action, $before, $payload, $id_user, 'Saved vehicle document.');
        return array('success' => TRUE, 'message' => 'Vehicle document was saved.');
    }

    public function get_vehicle_documents() {
        $q = $this -> db -> query("SELECT doc.*, v.vehicle_code, v.plate_number
            FROM fleet_vehicle_documents doc
            INNER JOIN fleet_vehicles v ON v.id = doc.vehicle_id
            WHERE doc.deleted_at IS NULL
            ORDER BY doc.expiry_date ASC, doc.id DESC LIMIT 250");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_vehicle_document($id) {
        $q = $this -> db -> query('SELECT * FROM fleet_vehicle_documents WHERE id = ? AND deleted_at IS NULL LIMIT 1', array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function save_incident($id, $data, $id_user) {
        $payload = array(
            'incident_number' => trim((string) $data['incident_number']) !== '' ? strtoupper(trim((string) $data['incident_number'])) : $this -> next_number('FLEET_INCIDENT', 'INC'),
            'vehicle_id' => (int) $data['vehicle_id'],
            'driver_id' => (int) $data['driver_id'],
            'trip_ticket_id' => (int) $data['trip_ticket_id'] > 0 ? (int) $data['trip_ticket_id'] : null,
            'incident_date' => $this -> sql_datetime($data['incident_date']) ?: date('Y-m-d H:i:s'),
            'location' => trim((string) $data['location']),
            'description' => trim((string) $data['description']),
            'damage_description' => trim((string) $data['damage_description']),
            'estimated_cost' => (float) $data['estimated_cost'],
            'reported_by' => (int) $data['reported_by'] > 0 ? (int) $data['reported_by'] : (int) $id_user,
            'status' => $this -> normalize_choice($data['status'], array('reported','under_review','resolved','closed'), 'reported'),
            'remarks' => trim((string) $data['remarks']),
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['vehicle_id'] <= 0 || $payload['driver_id'] <= 0 || $payload['location'] === '' || $payload['description'] === '') {
            return array('success' => FALSE, 'message' => 'Vehicle, driver, location, and description are required.');
        }
        $before = (int) $id > 0 ? $this -> get_incident((int) $id) : null;
        if ($before) {
            $this -> db -> where('id', (int) $id) -> update('fleet_incident_reports', $payload);
            $incident_id = (int) $id;
            $action = 'update';
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_incident_reports', $payload);
            $incident_id = (int) $this -> db -> insertID();
            $action = 'create';
        }
        $this -> write_audit('fleet', 'fleet_incident_reports', $incident_id, $action, $before, $payload, $id_user, 'Saved incident report.');
        return array('success' => TRUE, 'message' => 'Incident report was saved.');
    }

    public function get_incidents() {
        $q = $this -> db -> query("SELECT i.*, v.vehicle_code, v.plate_number, d.full_name AS driver_name
            FROM fleet_incident_reports i
            INNER JOIN fleet_vehicles v ON v.id = i.vehicle_id
            INNER JOIN fleet_drivers d ON d.id = i.driver_id
            ORDER BY i.incident_date DESC, i.id DESC LIMIT 200");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_incident($id) {
        $q = $this -> db -> query('SELECT * FROM fleet_incident_reports WHERE id = ? LIMIT 1', array((int) $id));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    public function save_setting($data) {
        $payload = array(
            'setting_group' => trim((string) $data['setting_group']),
            'setting_key' => strtolower(trim((string) $data['setting_key'])),
            'setting_label' => trim((string) $data['setting_label']),
            'sort_order' => (int) $data['sort_order'],
            'status' => $this -> normalize_choice($data['status'], array('active','inactive'), 'active'),
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($payload['setting_group'] === '' || $payload['setting_key'] === '' || $payload['setting_label'] === '') {
            return array('success' => FALSE, 'message' => 'Group, key, and label are required.');
        }
        $existing = $this -> db -> query('SELECT id FROM fleet_settings WHERE setting_group = ? AND setting_key = ? LIMIT 1', array($payload['setting_group'], $payload['setting_key']));
        if ($existing && $existing -> getNumRows() > 0) {
            $this -> db -> where('id', (int) $existing ->getRow()->id) -> update('fleet_settings', $payload);
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this -> db -> insert('fleet_settings', $payload);
        }
        return array('success' => TRUE, 'message' => 'Fleet setting was saved.');
    }

    public function get_settings($group = '') {
        $params = array();
        $sql = 'SELECT * FROM fleet_settings WHERE 1=1';
        if (trim((string) $group) !== '') {
            $sql .= ' AND setting_group = ?';
            $params[] = trim((string) $group);
        }
        $sql .= ' ORDER BY setting_group ASC, sort_order ASC, setting_label ASC';
        $q = $this -> db -> query($sql, $params);
        return $q ? $q -> getResultArray() : array();
    }

    public function get_setting_options($group) {
        $q = $this -> db -> query("SELECT * FROM fleet_settings WHERE setting_group = ? AND status = 'active' ORDER BY sort_order ASC, setting_label ASC", array($group));
        return $q ? $q -> getResultArray() : array();
    }

    public function get_offices() {
        if (!$this -> db -> tableExists('offices')) {
            return array();
        }
        $q = $this -> db -> query("SELECT * FROM offices WHERE status = 'active' ORDER BY office_name ASC");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_citizens_for_select() {
        if (!$this -> db -> tableExists('cims_citizens')) {
            return array();
        }
        $q = $this -> db -> query("SELECT id, cid, TRIM(CONCAT_WS(' ', first_name, middle_name, last_name)) AS full_name FROM cims_citizens WHERE record_status = 'active' ORDER BY last_name ASC, first_name ASC LIMIT 500");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_cost_ledger() {
        $q = $this -> db -> query("SELECT l.*, v.vehicle_code, v.plate_number
            FROM fleet_cost_ledger l
            INNER JOIN fleet_vehicles v ON v.id = l.vehicle_id
            ORDER BY l.transaction_date DESC, l.id DESC LIMIT 300");
        return $q ? $q -> getResultArray() : array();
    }

    public function get_reports() {
        return array(
            'Vehicle masterlist',
            'Driver masterlist',
            'Trip ticket register',
            'Fuel issuance report',
            'Fuel consumption report',
            'Maintenance history',
            'Repair cost report',
            'Vehicle document expiry report',
            'Incident report',
            'Vehicle utilization report',
            'Fleet cost summary'
        );
    }

    public function get_chart_data() {
        return array(
            'vehicle_status' => $this -> grouped_count('fleet_vehicles', 'status', 'deleted_at IS NULL'),
            'fuel_by_vehicle' => $this -> grouped_sum("fleet_fuel_issuances f INNER JOIN fleet_vehicles v ON v.id = f.vehicle_id", "CONCAT(v.vehicle_code, ' ', COALESCE(v.plate_number, ''))", "f.status IN ('issued','liquidated')", 'f.liters_issued'),
            'maintenance_by_vehicle' => $this -> grouped_sum("fleet_maintenance_records m INNER JOIN fleet_vehicles v ON v.id = m.vehicle_id", "CONCAT(v.vehicle_code, ' ', COALESCE(v.plate_number, ''))", "m.status = 'completed'", 'm.total_cost'),
            'trips_by_office' => $this -> grouped_count("fleet_trip_tickets t LEFT JOIN offices o ON o.id = t.office_id", "COALESCE(o.office_name, 'Unassigned')", "t.deleted_at IS NULL"),
            'monthly_cost' => $this -> monthly_cost_summary()
        );
    }

    public function verify_record($type, $code) {
        $map = array(
            'vehicle' => array('table' => 'fleet_vehicles', 'field' => 'verification_code', 'label' => 'Vehicle profile'),
            'trip' => array('table' => 'fleet_trip_tickets', 'field' => 'verification_code', 'label' => 'Trip ticket'),
            'fuel' => array('table' => 'fleet_fuel_issuances', 'field' => 'verification_code', 'label' => 'Fuel slip')
        );
        if (empty($map[$type])) {
            return null;
        }
        $meta = $map[$type];
        $q = $this -> db -> query('SELECT * FROM '.$meta['table'].' WHERE '.$meta['field'].' = ? LIMIT 1', array($code));
        if (!$q || $q -> getNumRows() === 0) {
            return null;
        }
        $row = $q -> getRowArray();
        return array('document_type' => $meta['label'], 'reference_number' => $this -> verify_reference($type, $row), 'status' => isset($row['status']) ? $row['status'] : 'active', 'issue_date' => isset($row['created_at']) ? $row['created_at'] : '', 'verification_result' => 'Valid');
    }

    private function update_trip_status($id, $status, $extra, $id_user, $allowed) {
        $trip = $this -> get_trip_ticket((int) $id);
        if (!$trip) {
            return array('success' => FALSE, 'message' => 'Trip ticket was not found.');
        }
        if (!in_array($trip['status'], $allowed, true)) {
            return array('success' => FALSE, 'message' => 'Trip ticket status cannot be changed from '.$trip['status'].'.');
        }
        $payload = array_merge($extra, array('status' => $status, 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s')));
        $this -> db -> where('id', (int) $id) -> update('fleet_trip_tickets', $payload);
        $this -> write_audit('fleet', 'fleet_trip_tickets', (int) $id, $status, $trip, $payload, $id_user, 'Updated trip ticket status.');
        return array('success' => TRUE, 'message' => 'Trip ticket was updated.');
    }

    private function complete_maintenance_internal($record_id, $record, $id_user) {
        $this -> db -> where('id', (int) $record['vehicle_id']) -> update('fleet_vehicles', array('status' => 'active', 'odometer_reading' => max((float) $record['odometer_reading'], 0), 'updated_by' => (int) $id_user, 'updated_at' => date('Y-m-d H:i:s')));
        $this -> post_cost_ledger((int) $record['vehicle_id'], 'fleet_maintenance_records', (int) $record_id, 'maintenance', (float) $record['total_cost'], (float) $record['odometer_reading'], 'Maintenance '.$record['maintenance_number'], (int) $id_user);
    }

    private function create_assignment_snapshot($vehicle_id, $driver_id, $office_id, $id_user, $purpose) {
        $payload = array(
            'vehicle_id' => (int) $vehicle_id,
            'driver_id' => $driver_id,
            'office_id' => $office_id,
            'assignment_date' => date('Y-m-d'),
            'assignment_purpose' => $purpose,
            'status' => 'active',
            'assigned_by' => (int) $id_user,
            'remarks' => $purpose,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );
        $this -> db -> insert('fleet_vehicle_assignments', $payload);
        return (int) $this -> db -> insertID();
    }

    private function render_print_document($template_code, $category, $title, $tokens, $fallback) {
        $template = $this -> get_active_print_template($template_code, $category);
        $source = $template ? $template : $fallback;
        foreach (array('header_html','body_html','footer_html','css') as $key) {
            if (!isset($source[$key]) || trim((string) $source[$key]) === '') {
                $source[$key] = isset($fallback[$key]) ? $fallback[$key] : '';
            }
        }
        return array(
            'title' => $title,
            'template' => $source,
            'css' => $this -> replace_template_tokens($source['css'], $tokens),
            'html' => $this -> replace_template_tokens($source['header_html'].$source['body_html'].$source['footer_html'], $tokens),
            'tokens' => $tokens
        );
    }

    private function get_active_print_template($template_code, $category) {
        if (!$this -> db -> tableExists('fleet_print_templates')) {
            return null;
        }
        $q = $this -> db -> query("SELECT * FROM fleet_print_templates
            WHERE template_code = ? AND is_active = 1 AND status IN ('approved','active')
            ORDER BY updated_at DESC, id DESC LIMIT 1", array($template_code));
        if ($q && $q -> getNumRows() > 0) {
            return $q -> getRowArray();
        }
        $q = $this -> db -> query("SELECT * FROM fleet_print_templates
            WHERE template_category = ? AND is_active = 1 AND status IN ('approved','active')
            ORDER BY updated_at DESC, id DESC LIMIT 1", array($category));
        return ($q && $q -> getNumRows() > 0) ? $q -> getRowArray() : null;
    }

    private function replace_template_tokens($html, $tokens) {
        $replace = array();
        foreach ($tokens as $key => $value) {
            $replace['{{'.$key.'}}'] = esc((string) $value);
        }
        return strtr((string) $html, $replace);
    }

    private function trip_print_tokens($trip) {
        return array(
            'system_name' => 'Fleet Management',
            'lgu_name' => 'Republic of the Philippines',
            'office_name' => 'Fleet Management',
            'document_title' => 'Trip Ticket',
            'document_number' => $trip['trip_ticket_number'],
            'reference_number' => $trip['trip_ticket_number'],
            'trip_ticket_number' => $trip['trip_ticket_number'],
            'status' => $this -> display_label($trip['status']),
            'vehicle' => trim($trip['vehicle_code'].' '.$trip['plate_number'].' '.$trip['make'].' '.$trip['model']),
            'vehicle_code' => $trip['vehicle_code'],
            'plate_number' => $trip['plate_number'],
            'driver' => $trip['driver_name'],
            'driver_name' => $trip['driver_name'],
            'license_number' => $trip['license_number'],
            'office' => $trip['office_name'],
            'destination' => $trip['destination'],
            'purpose' => $trip['purpose'],
            'passenger_count' => $trip['passenger_count'],
            'passenger_names' => $this -> decode_json_lines($trip['passenger_names']),
            'departure_datetime' => $trip['departure_datetime'],
            'arrival_datetime' => $trip['arrival_datetime'],
            'start_odometer' => number_format((float) $trip['start_odometer'], 2),
            'end_odometer' => number_format((float) $trip['end_odometer'], 2),
            'distance_travelled' => number_format((float) $trip['distance_travelled'], 2),
            'remarks' => $trip['remarks'],
            'prepared_by' => '',
            'approved_by' => '',
            'verification_code' => $trip['verification_code'],
            'verification_url' => site_url('fleet/verify_trip/'.$trip['verification_code'])
        );
    }

    private function fuel_print_tokens($fuel) {
        return array(
            'system_name' => 'Fleet Management',
            'lgu_name' => 'Republic of the Philippines',
            'office_name' => 'Fleet Management',
            'document_title' => 'Fuel Slip',
            'document_number' => $fuel['fuel_reference_number'],
            'reference_number' => $fuel['fuel_reference_number'],
            'fuel_reference_number' => $fuel['fuel_reference_number'],
            'status' => $this -> display_label($fuel['status']),
            'vehicle' => trim($fuel['vehicle_code'].' '.$fuel['plate_number'].' '.$fuel['make'].' '.$fuel['model']),
            'vehicle_code' => $fuel['vehicle_code'],
            'plate_number' => $fuel['plate_number'],
            'driver' => $fuel['driver_name'],
            'driver_name' => $fuel['driver_name'],
            'fuel_type' => $this -> display_label($fuel['fuel_type']),
            'liters_issued' => number_format((float) $fuel['liters_issued'], 3),
            'unit_cost' => number_format((float) $fuel['unit_cost'], 2),
            'total_cost' => number_format((float) $fuel['total_cost'], 2),
            'odometer_reading' => number_format((float) $fuel['odometer_reading'], 2),
            'issued_at' => $fuel['issued_at'],
            'vendor_name' => $fuel['vendor_name'],
            'receipt_number' => $fuel['receipt_number'],
            'remarks' => $fuel['remarks'],
            'prepared_by' => '',
            'approved_by' => '',
            'verification_code' => $fuel['verification_code'],
            'verification_url' => site_url('fleet/verify_fuel/'.$fuel['verification_code'])
        );
    }

    private function default_trip_template() {
        return array(
            'template_code' => 'FLEET_TRIP_TICKET',
            'template_name' => 'Fleet Trip Ticket',
            'header_html' => '<div class="print-head"><p>{{lgu_name}}</p><h1>{{document_title}}</h1><p>{{office_name}}</p></div>',
            'body_html' => '<div class="print-grid"><div><span>Trip Ticket Number</span><strong>{{trip_ticket_number}}</strong></div><div><span>Status</span><strong>{{status}}</strong></div><div><span>Vehicle</span><strong>{{vehicle}}</strong></div><div><span>Driver</span><strong>{{driver_name}}</strong></div><div><span>License Number</span><strong>{{license_number}}</strong></div><div><span>Office</span><strong>{{office}}</strong></div></div><table><tr><th>Destination</th><td>{{destination}}</td></tr><tr><th>Purpose</th><td>{{purpose}}</td></tr><tr><th>Passengers</th><td>{{passenger_count}} passenger(s)<br>{{passenger_names}}</td></tr><tr><th>Departure</th><td>{{departure_datetime}}</td></tr><tr><th>Arrival</th><td>{{arrival_datetime}}</td></tr><tr><th>Odometer</th><td>Start: {{start_odometer}} | End: {{end_odometer}} | Distance: {{distance_travelled}}</td></tr><tr><th>Remarks</th><td>{{remarks}}</td></tr></table>',
            'footer_html' => '<div class="print-sign"><div>Requested By</div><div>Approved By</div><div>Driver</div></div><p class="verify">Verify: {{verification_url}}</p>',
            'css' => $this -> default_print_css('letter')
        );
    }

    private function default_fuel_template() {
        return array(
            'template_code' => 'FLEET_FUEL_SLIP',
            'template_name' => 'Fleet Fuel Slip',
            'header_html' => '<div class="print-head"><p>{{lgu_name}}</p><h1>{{document_title}}</h1><p>{{office_name}}</p></div>',
            'body_html' => '<div class="print-grid slip"><div><span>Reference</span><strong>{{fuel_reference_number}}</strong></div><div><span>Issued At</span><strong>{{issued_at}}</strong></div><div><span>Vehicle</span><strong>{{vehicle}}</strong></div><div><span>Driver</span><strong>{{driver_name}}</strong></div><div><span>Fuel Type</span><strong>{{fuel_type}}</strong></div><div><span>Liters</span><strong>{{liters_issued}}</strong></div><div><span>Unit Cost</span><strong>PHP {{unit_cost}}</strong></div><div><span>Total Cost</span><strong>PHP {{total_cost}}</strong></div><div><span>Vendor</span><strong>{{vendor_name}}</strong></div><div><span>Receipt No.</span><strong>{{receipt_number}}</strong></div></div><table><tr><th>Odometer</th><td>{{odometer_reading}}</td></tr><tr><th>Remarks</th><td>{{remarks}}</td></tr></table>',
            'footer_html' => '<div class="print-sign two"><div>Issued By</div><div>Received By</div></div><p class="verify">Verify: {{verification_url}}</p>',
            'css' => $this -> default_print_css('slip')
        );
    }

    private function default_print_css($size) {
        $width = $size === 'slip' ? '5.5in' : '8.5in';
        $padding = $size === 'slip' ? '.3in' : '.45in';
        return 'body{font-family:Arial,Helvetica,sans-serif;margin:0;background:#f3f4f6;color:#111827;font-size:12px}.print-sheet{width:'.$width.';min-height:'.($size === 'slip' ? '7in' : '11in').';margin:16px auto;background:#fff;padding:'.$padding.';box-shadow:0 16px 38px rgba(15,23,42,.18);border:1px solid #111827}.print-head{text-align:center;border-bottom:2px solid #111827;padding-bottom:10px;margin-bottom:14px}.print-head h1{margin:0;font-size:20px;text-transform:uppercase}.print-head p{margin:3px 0}.print-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.print-grid div{border:1px solid #111827;padding:9px;min-height:38px}.print-grid span{display:block;font-size:10px;color:#475569;text-transform:uppercase}.print-grid strong{display:block;font-size:14px}table{width:100%;border-collapse:collapse;margin-top:12px}td,th{border:1px solid #111827;padding:7px;text-align:left;vertical-align:top}.print-sign{display:grid;grid-template-columns:1fr 1fr 1fr;gap:18px;margin-top:46px;text-align:center}.print-sign.two{grid-template-columns:1fr 1fr}.print-sign div{border-top:1px solid #111827;padding-top:5px}.verify{font-size:10px;color:#64748b;margin-top:16px}.no-print{text-align:center;margin:16px}.no-print button{border:0;border-radius:6px;background:#0f766e;color:#fff;padding:8px 12px}@media print{body{background:#fff}.print-sheet{box-shadow:none;margin:0;width:auto;border:0}.no-print{display:none}}';
    }

    private function post_cost_ledger($vehicle_id, $source_module, $source_record_id, $cost_type, $amount, $odometer, $remarks, $id_user) {
        if ((float) $amount <= 0) {
            return;
        }
        $existing = $this -> db -> query('SELECT id FROM fleet_cost_ledger WHERE source_module = ? AND source_record_id = ? AND cost_type = ? LIMIT 1', array($source_module, (int) $source_record_id, $cost_type));
        if ($existing && $existing -> getNumRows() > 0) {
            return;
        }
        $this -> db -> insert('fleet_cost_ledger', array(
            'ledger_reference' => $this -> next_number('FLEET_COST', 'FCOST'),
            'vehicle_id' => (int) $vehicle_id,
            'source_module' => $source_module,
            'source_record_id' => (int) $source_record_id,
            'cost_type' => $cost_type,
            'transaction_date' => date('Y-m-d H:i:s'),
            'amount' => (float) $amount,
            'odometer_reading' => $odometer,
            'remarks' => $remarks,
            'posted_by' => (int) $id_user,
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    private function ensure_print_templates() {
        if (!$this -> db -> tableExists('fleet_print_templates')) {
            return;
        }
        $templates = array($this -> default_trip_template(), $this -> default_fuel_template());
        foreach ($templates as $template) {
            $q = $this -> db -> query('SELECT * FROM fleet_print_templates WHERE template_code = ? LIMIT 1', array($template['template_code']));
            if ($q && $q -> getNumRows() > 0) {
                $row = $q -> getRowArray();
                $is_minimal_seed = trim((string) $row['header_html']) === '' && trim((string) $row['footer_html']) === '' && trim((string) $row['css']) === '';
                if ($is_minimal_seed) {
                    $this -> db -> where('id', (int) $row['id']) -> update('fleet_print_templates', array(
                        'header_html' => $template['header_html'],
                        'body_html' => $template['body_html'],
                        'footer_html' => $template['footer_html'],
                        'css' => $template['css'],
                        'updated_at' => date('Y-m-d H:i:s')
                    ));
                }
                continue;
            }
            $this -> db -> insert('fleet_print_templates', array(
                'template_code' => $template['template_code'],
                'template_category' => $template['template_code'] === 'FLEET_TRIP_TICKET' ? 'Trip Ticket' : 'Fuel Slip',
                'template_name' => $template['template_name'],
                'header_html' => $template['header_html'],
                'body_html' => $template['body_html'],
                'footer_html' => $template['footer_html'],
                'css' => $template['css'],
                'status' => 'approved',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
        }
    }

    private function next_number($series_code, $fallback_prefix) {
        if (!$this -> db -> tableExists('fleet_numbering_series')) {
            return $fallback_prefix . '-' . date('Ymd') . '-' . str_pad((string) mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        }
        $exists = $this -> db -> query("SELECT id FROM fleet_numbering_series WHERE series_code = ? AND status = 'active' LIMIT 1", array($series_code));
        if (!$exists || $exists -> getNumRows() === 0) {
            return $fallback_prefix . '-' . date('Ymd') . '-' . str_pad((string) mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        }
        $this -> db -> transBegin();
        $q = $this -> db -> query("SELECT * FROM fleet_numbering_series WHERE series_code = ? AND status = 'active' FOR UPDATE", array($series_code));
        if (!$q || $q -> getNumRows() === 0) {
            $this -> db -> transRollback();
            return $fallback_prefix . '-' . date('Ymd') . '-' . str_pad((string) mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        }
        $row = $q -> getRowArray();
        $next = (int) $row['current_number'] + 1;
        $year = $this -> year_token($row['year_format']);
        $number = trim($row['prefix'].'-'.$year.'-'.str_pad((string) $next, max(1, (int) $row['padding_length']), '0', STR_PAD_LEFT).(!empty($row['suffix']) ? '-'.$row['suffix'] : ''), '-');
        $this -> db -> where('id', (int) $row['id']) -> update('fleet_numbering_series', array('current_number' => $next, 'updated_at' => date('Y-m-d H:i:s')));
        $this -> db -> transCommit();
        return $number;
    }

    private function verification_code($type) {
        return strtoupper($type) . '-' . bin2hex(random_bytes(12));
    }

    private function driver_license_valid($driver) {
        return !empty($driver['license_number']) && !empty($driver['license_expiry_date']) && $driver['license_expiry_date'] >= date('Y-m-d') && $driver['status'] === 'active';
    }

    private function expiring_document_count($type) {
        $q = $this -> db -> query("SELECT COUNT(*) AS total_rows FROM fleet_vehicle_documents WHERE document_type = ? AND status = 'active' AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)", array($type));
        return ($q && $q -> getNumRows() > 0) ? (int) $q ->getRow()->total_rows : 0;
    }

    private function verify_reference($type, $row) {
        if ($type === 'vehicle') {
            return trim($row['vehicle_code'].' '.$row['plate_number']);
        }
        if ($type === 'trip') {
            return $row['trip_ticket_number'];
        }
        if ($type === 'fuel') {
            return $row['fuel_reference_number'];
        }
        return '';
    }

    private function decode_json_lines($value) {
        $decoded = json_decode((string) $value, true);
        if (is_array($decoded)) {
            return implode("\n", array_map('trim', $decoded));
        }
        return (string) $value;
    }

    private function display_label($value) {
        return ucwords(str_replace('_', ' ', strtolower((string) $value)));
    }

    private function grouped_count($table, $label, $where) {
        $q = $this -> db -> query('SELECT '.$label.' AS label, COUNT(*) AS total_rows FROM '.$table.' WHERE '.$where.' GROUP BY label ORDER BY total_rows DESC LIMIT 12');
        return $q ? $q -> getResultArray() : array();
    }

    private function grouped_sum($table, $label, $where, $field) {
        $q = $this -> db -> query('SELECT '.$label.' AS label, COALESCE(SUM('.$field.'), 0) AS total_rows FROM '.$table.' WHERE '.$where.' GROUP BY label ORDER BY total_rows DESC LIMIT 12');
        return $q ? $q -> getResultArray() : array();
    }

    private function monthly_cost_summary() {
        $q = $this -> db -> query("SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS label, SUM(amount) AS total_rows FROM fleet_cost_ledger WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY label ORDER BY label ASC");
        return $q ? $q -> getResultArray() : array();
    }

    private function scalar_count($table, $where) {
        if (!$this -> db -> tableExists($table)) {
            return 0;
        }
        $q = $this -> db -> query('SELECT COUNT(*) AS total_rows FROM '.$table.' WHERE '.$where);
        return ($q && $q -> getNumRows() > 0) ? (int) $q ->getRow()->total_rows : 0;
    }

    private function money_sum($table, $where, $field) {
        $q = $this -> db -> query('SELECT COALESCE(SUM('.$field.'), 0) AS total_rows FROM '.$table.' WHERE '.$where);
        return ($q && $q -> getNumRows() > 0) ? (float) $q ->getRow()->total_rows : 0;
    }

    private function value_exists($table, $field, $value, $except_id) {
        $q = $this -> db -> query('SELECT id FROM '.$table.' WHERE '.$field.' = ? AND id <> ? LIMIT 1', array($value, (int) $except_id));
        return $q && $q -> getNumRows() > 0;
    }

    private function vehicle_statuses() {
        return array('active','under_repair','for_maintenance','unavailable','disposed','archived');
    }

    private function normalize_choice($value, $allowed, $default) {
        $value = strtolower(trim((string) $value));
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function json_lines($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return json_encode(array());
        }
        json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $value;
        }
        $lines = preg_split('/\r\n|\r|\n|,/', $value);
        $lines = array_values(array_filter(array_map('trim', $lines)));
        return json_encode($lines);
    }

    private function sql_date($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d', $ts);
    }

    private function sql_datetime($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }

    private function year_token($format) {
        switch (strtoupper((string) $format)) {
            case 'YYYYMMDD': return date('Ymd');
            case 'YYYYMM': return date('Ym');
            case 'YY': return date('y');
            case 'YYYY':
            default: return date('Y');
        }
    }

    private function split_sql($sql) {
        $statements = array();
        $buffer = '';
        $in_string = false;
        $quote = '';
        $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            if ($in_string) {
                $buffer .= $char;
                if ($char === $quote && ($i === 0 || $sql[$i - 1] !== '\\')) {
                    $in_string = false;
                }
                continue;
            }
            if ($char === "'" || $char === '"') {
                $in_string = true;
                $quote = $char;
                $buffer .= $char;
                continue;
            }
            if ($char === ';') {
                $statements[] = $buffer;
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }
        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }
        return $statements;
    }

    private function write_audit($module, $entity_type, $entity_id, $action, $old_values, $new_values, $id_user, $remarks) {
        $this->db->table('fleet_audit_logs')->insert([
            'module' => $module, 'entity_type' => $entity_type, 'entity_id' => (int)$entity_id, 'action' => $action,
            'old_values' => $old_values === null ? null : json_encode($old_values),
            'new_values' => $new_values === null ? null : json_encode($new_values), 'remarks' => $remarks,
            'created_by' => (int)$id_user, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}

/** Minimal adapter for the legacy fleet service's chained query-builder calls. */
class FleetDatabaseAdapter
{
    private $connection;
    private array $conditions = [];
    public function __construct($connection) { $this->connection=$connection; }
    public function where($key,$value=null) { $this->conditions[]=[$key,$value]; return $this; }
    public function update($table,$data) { $builder=$this->connection->table($table); foreach($this->conditions as [$key,$value])$builder->where($key,$value); $this->conditions=[]; return $builder->update($data); }
    public function insert($table,$data) { return $this->connection->table($table)->insert($data); }
    public function table($table) { return $this->connection->table($table); }
    public function __call($method,$arguments) { return $this->connection->$method(...$arguments); }
}
