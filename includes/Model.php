<?php
/**
 * Base Model Class
 * MediVerse Project
 * 
 * Provides common data access patterns to reduce redundant database calls
 */

require_once __DIR__ . '/database.php';

abstract class Model {
    protected static $instance = null;
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    protected $includeSoftDeleted = false;
    protected $onlyDeleted = false;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }
    
    /**
     * Get table name
     */
    public function getTable() {
        return $this->table;
    }
    
    /**
     * Include soft deleted records in query
     */
    public function withTrashed() {
        $this->includeSoftDeleted = true;
        return $this;
    }
    
    /**
     * Only get soft deleted records
     */
    public function onlyTrashed() {
        $this->onlyDeleted = true;
        return $this;
    }
    
    /**
     * Reset soft delete filters
     */
    protected function resetSoftDeleteFilters() {
        $this->includeSoftDeleted = false;
        $this->onlyDeleted = false;
    }
    
    /**
     * Apply soft delete filters to query builder
     */
    protected function applySoftDeleteFilters($query) {
        if ($this->onlyDeleted) {
            return $query->where('deleted_at', 'IS NOT NULL');
        } elseif (!$this->includeSoftDeleted) {
            return $query->where('deleted_at', 'IS NULL');
        }
        return $query;
    }
    
    /**
     * Find by primary key
     */
    public function find($id) {
        $query = $this->db->table($this->table)
            ->where($this->primaryKey, $id);
        
        $query = $this->applySoftDeleteFilters($query);
        $result = $query->first();
        $this->resetSoftDeleteFilters();
        return $result;
    }
    
    /**
     * Find by primary key with cache
     */
    public function findCached($id, $ttl = 300) {
        $cacheKey = $this->table . '_' . $this->primaryKey . '_' . $id;
        return cache_remember($cacheKey, function() use ($id) {
            return $this->find($id);
        }, $ttl);
    }
    
    /**
     * Get all records (excludes soft deleted by default)
     */
    public function all() {
        $query = $this->db->table($this->table);
        $query = $this->applySoftDeleteFilters($query);
        $result = $query->get();
        $this->resetSoftDeleteFilters();
        return $result;
    }
    
    /**
     * Get records with conditions (excludes soft deleted by default)
     */
    public function where($column, $operator = null, $value = null) {
        $query = $this->db->table($this->table);
        
        if ($value === null) {
            $query->where($column, $operator);
        } else {
            $query->where($column, $operator, $value);
        }
        
        // Don't apply soft delete filters here - let method chaining handle it
        return $query;
    }
    
    /**
     * Get first record matching conditions
     */
    public function firstWhere($column, $operator = null, $value = null) {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        return $this->db->table($this->table)
            ->where($column, $operator, $value)
            ->first();
    }
    
    /**
     * Create new record
     */
    public function create($data) {
        return $this->db->table($this->table)->insert($data);
    }
    
    /**
     * Update record
     */
    public function update($id, $data) {
        return $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->update($data);
    }
    
    /**
     * Delete record
     */
    public function delete($id) {
        return $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->delete();
    }
    
    /**
     * Count records
     */
    public function count($column = null, $value = null) {
        $query = $this->db->table($this->table);
        
        if ($column !== null) {
            $query->where($column, $value ?? '=');
        }
        
        return $query->count();
    }
    
    /**
     * Check if record exists
     */
    public function exists($column, $value) {
        return $this->db->table($this->table)
            ->where($column, $value)
            ->exists();
    }
    
    /**
     * Get paginated results
     */
    public function paginate($perPage = 20, $page = 1) {
        $total = $this->count();
        $totalPages = ceil($total / $perPage);
        
        $records = $this->db->table($this->table)
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->get();
        
        return [
            'data' => $records,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_more' => $page < $totalPages
        ];
    }
    
    /**
     * Order by column
     */
    public function orderBy($column, $direction = 'ASC') {
        return $this->db->table($this->table)->orderBy($column, $direction);
    }
    
    /**
     * Limit results
     */
    public function limit($limit) {
        return $this->db->table($this->table)->limit($limit);
    }
    
    /**
     * Hydrate model from array
     */
    public function hydrate(array $data) {
        $hydrated = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $this->fillable) || $key === $this->primaryKey) {
                $hydrated[$key] = $value;
            }
        }
        return $hydrated;
    }
    
    /**
     * Convert to array (excluding hidden fields)
     */
    public function toArray($data) {
        if ($data === null) return null;
        
        if (is_array($data)) {
            return array_diff_key($data, array_flip($this->hidden));
        }
        
        $array = [];
        foreach ($data as $key => $value) {
            if (!in_array($key, $this->hidden)) {
                $array[$key] = $value;
            }
        }
        return $array;
    }
}

/**
 * User Model
 */
class UserModel extends Model {
    protected $table = 'users';
    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'status', 'created_at'];
    
    public function find($id) {
        return $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->where('deleted_at', 'IS NULL')
            ->first();
    }
    
    public function findByEmail($email) {
        return $this->db->table($this->table)
            ->where('email', $email)
            ->where('deleted_at', 'IS NULL')
            ->first();
    }
    
    public function findByRole($role) {
        return $this->db->table($this->table)
            ->where('role', $role)
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function findActiveByRole($role) {
        return $this->db->table($this->table)
            ->where('role', $role)
            ->where('is_active', 1)
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    /**
     * Get all users including soft-deleted
     */
    public function allIncludingDeleted() {
        return $this->db->table($this->table)->get();
    }
    
    /**
     * Get only deleted users
     */
    public function deletedOnly() {
        return $this->db->table($this->table)
            ->where('deleted_at', 'IS NOT NULL')
            ->get();
    }
}

/**
 * Doctor Model
 */
class DoctorModel extends Model {
    protected $table = 'doctors';
    protected $fillable = ['user_id', 'specialization', 'qualification', 'experience', 'hospital_id', 'consultation_fee', 'status', 'created_at'];
    
    public function withUser() {
        return $this->db->table($this->table)
            ->select('doctors.*, users.name as doctor_name, users.email, users.phone, users.profile_pic')
            ->join('users', 'doctors.user_id', '=', 'users.id')
            ->where('doctors.status', 'active')
            ->where('doctors.deleted_at', 'IS NULL')
            ->where('users.deleted_at', 'IS NULL');
    }
    
    public function findBySpecialization($specialization) {
        return $this->db->table($this->table)
            ->where('specialization', $specialization)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function findByHospital($hospitalId) {
        return $this->db->table($this->table)
            ->where('hospital_id', $hospitalId)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function search($keyword) {
        return $this->db->table($this->table)
            ->select('doctors.*, users.name as doctor_name')
            ->join('users', 'doctors.user_id', '=', 'users.id')
            ->where('users.name', 'LIKE', "%{$keyword}%")
            ->orWhere('doctors.specialization', 'LIKE', "%{$keyword}%")
            ->where('doctors.deleted_at', 'IS NULL')
            ->where('users.deleted_at', 'IS NULL')
            ->get();
    }
}

/**
 * Hospital Model
 */
class HospitalModel extends Model {
    protected $table = 'hospitals';
    protected $fillable = ['name', 'address', 'phone', 'email', 'type', 'status', 'created_at'];
    
    public function findActive() {
        return $this->db->table($this->table)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function search($keyword) {
        return $this->db->table($this->table)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->where('name', 'LIKE', "%{$keyword}%")
            ->get();
    }
    
    public function withBranches() {
        return $this->db->table($this->table)
            ->select('hospitals.*, COUNT(branches.id) as branch_count')
            ->leftJoin('branches', 'hospitals.id', '=', 'branches.hospital_id')
            ->where('branches.deleted_at', 'IS NULL')
            ->where('hospitals.deleted_at', 'IS NULL')
            ->groupBy('hospitals.id')
            ->get();
    }
}

/**
 * Appointment Model
 */
class AppointmentModel extends Model {
    protected $table = 'appointments';
    protected $fillable = ['patient_id', 'doctor_id', 'hospital_id', 'appointment_date', 'time_slot', 'status', 'notes', 'created_at'];
    
    public function findByPatient($patientId) {
        return $this->db->table($this->table)
            ->where('patient_id', $patientId)
            ->where('deleted_at', 'IS NULL')
            ->orderBy('appointment_date', 'DESC')
            ->get();
    }
    
    public function findByDoctor($doctorId) {
        return $this->db->table($this->table)
            ->where('doctor_id', $doctorId)
            ->where('deleted_at', 'IS NULL')
            ->orderBy('appointment_date', 'DESC')
            ->get();
    }
    
    public function findUpcoming($userId, $role = 'patient') {
        $column = $role === 'patient' ? 'patient_id' : 'doctor_id';
        return $this->db->table($this->table)
            ->where($column, $userId)
            ->where('appointment_date', '>=', date('Y-m-d'))
            ->where('status', '!=', 'cancelled')
            ->where('deleted_at', 'IS NULL')
            ->orderBy('appointment_date', 'ASC')
            ->get();
    }
    
    public function withDetails() {
        return $this->db->table($this->table)
            ->select('appointments.*', 
                'p.name as patient_name', 
                'd.name as doctor_name',
                'h.name as hospital_name')
            ->join('users as p', 'appointments.patient_id', '=', 'p.id')
            ->join('doctors', 'appointments.doctor_id', '=', 'doctors.id')
            ->join('users as d', 'doctors.user_id', '=', 'd.id')
            ->join('hospitals', 'appointments.hospital_id', '=', 'hospitals.id')
            ->where('appointments.deleted_at', 'IS NULL');
    }
    
    public function getStats($doctorId = null, $startDate = null, $endDate = null) {
        $query = $this->db->table($this->table)
            ->where('deleted_at', 'IS NULL');
        
        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }
        
        if ($startDate) {
            $query->where('appointment_date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('appointment_date', '<=', $endDate);
        }
        
        return [
            'total' => $query->count(),
            'completed' => $query->clone()->where('status', 'completed')->count(),
            'cancelled' => $query->clone()->where('status', 'cancelled')->count(),
            'pending' => $query->clone()->where('status', 'pending')->count()
        ];
    }
}

/**
 * Bed Model
 */
class BedModel extends Model {
    protected $table = 'beds';
    protected $fillable = ['hospital_id', 'ward_type', 'bed_number', 'price', 'status', 'created_at'];
    
    public function findAvailable($hospitalId = null, $wardType = null) {
        $query = $this->db->table($this->table)
            ->where('status', 'available')
            ->where('deleted_at', 'IS NULL');
        
        if ($hospitalId) {
            $query->where('hospital_id', $hospitalId);
        }
        
        if ($wardType) {
            $query->where('ward_type', $wardType);
        }
        
        return $query->get();
    }
    
    public function findByHospital($hospitalId) {
        return $this->db->table($this->table)
            ->where('hospital_id', $hospitalId)
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function getStatusByHospital($hospitalId) {
        return $this->db->table($this->table)
            ->select('status, COUNT(*) as count')
            ->where('hospital_id', $hospitalId)
            ->where('deleted_at', 'IS NULL')
            ->groupBy('status')
            ->get();
    }
}

/**
 * Ambulance Model
 */
class AmbulanceModel extends Model {
    protected $table = 'ambulances';
    protected $fillable = ['hospital_id', 'vehicle_number', 'driver_name', 'driver_phone', 'type', 'status', 'created_at'];
    
    public function findAvailable() {
        return $this->db->table($this->table)
            ->where('status', 'available')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function findByHospital($hospitalId) {
        return $this->db->table($this->table)
            ->where('hospital_id', $hospitalId)
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
}

/**
 * Lab Test Model
 */
class LabTestModel extends Model {
    protected $table = 'lab_tests';
    protected $fillable = ['name', 'description', 'price', 'category', 'status', 'created_at'];
    
    public function findActive() {
        return $this->db->table($this->table)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function findByCategory($category) {
        return $this->db->table($this->table)
            ->where('category', $category)
            ->where('status', 'active')
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function getByCategories() {
        $tests = $this->findActive();
        $grouped = [];
        foreach ($tests as $test) {
            $grouped[$test['category']][] = $test;
        }
        return $grouped;
    }
}

/**
 * Blood Donor Model
 */
class BloodDonorModel extends Model {
    protected $table = 'blood_donors';
    protected $fillable = ['user_id', 'blood_group', 'last_donation_date', 'available', 'created_at'];
    
    public function findByBloodGroup($bloodGroup) {
        return $this->db->table($this->table)
            ->where('blood_group', $bloodGroup)
            ->where('available', 1)
            ->where('deleted_at', 'IS NULL')
            ->get();
    }
    
    public function findAvailableDonors($bloodGroup = null) {
        $query = $this->db->table($this->table)
            ->where('available', 1)
            ->where('deleted_at', 'IS NULL');
        
        if ($bloodGroup) {
            $query->where('blood_group', $bloodGroup);
        }
        
        return $query->get();
    }
    
    public function withUserInfo() {
        return $this->db->table($this->table)
            ->select('blood_donors.*', 
                'users.name as donor_name', 
                'users.phone',
                'users.email')
            ->join('users', 'blood_donors.user_id', '=', 'users.id')
            ->where('blood_donors.available', 1)
            ->where('blood_donors.deleted_at', 'IS NULL')
            ->where('users.deleted_at', 'IS NULL');
    }
}

// Model factory function
function model($modelName) {
    $models = [
        'User' => UserModel::class,
        'Doctor' => DoctorModel::class,
        'Hospital' => HospitalModel::class,
        'Appointment' => AppointmentModel::class,
        'Bed' => BedModel::class,
        'Ambulance' => AmbulanceModel::class,
        'LabTest' => LabTestModel::class,
        'BloodDonor' => BloodDonorModel::class
    ];
    
    $modelClass = $models[$modelName] ?? null;
    
    if ($modelClass === null) {
        throw new Exception("Model {$modelName} not found");
    }
    
    return $modelClass::getInstance();
}
