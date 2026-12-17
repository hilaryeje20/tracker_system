<?php

namespace App\Models;

use CodeIgniter\Model;

use function PHPSTORM_META\map;

class ViewHistoryModel extends Model
{
    protected $table            = 'view_list_docu_history';
    protected $primaryKey       = 'history_id';
    protected $useAutoIncrement = true;
    // protected $returnType       = 'array';
    // protected $useSoftDeletes   = false;
    // protected $protectFields    = true;
    protected $allowedFields    = [
        'document_id',
        'from_office',
        'to_office',
        'received_at',
        'received_by',
        'history_action_id',
        'history_status_id',
        'history_created_by_id',
        'history_created_at',
        'current_office',
        'concerned_staff',
        'outgoing_dt',
        'if_voided',
        'remarks',
        'master_id',
        'reference_no',
        'qril_no',
        'subject',
        'origin_office_id',
        'created_at',
        'created_by_id',
        'attachment',
        'docu_type_id',
        'docu_source_id',
        'attachment_path',
        'external_path',
        'qrcode_path',
        'user_id',
        'first_name',
        'last_name',
        'employee_no',
        'user_office_id',
        'email_address',
        'office_id',
        'office',
        'current_office_name',
        'status_id',
        'status',
        'action_id',
        'action',
        'source_id',
        'source',
        'type_id',
        'type',
        'current_office_name',
        'remarks',
        'actions_taken',
        'email_address',
        'processing_days',
        'due_date'
    ];

    // protected bool $allowEmptyInserts = false;
    // protected bool $updateOnlyChanged = true;

    // protected array $casts = [];
    // protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    // protected $dateFormat    = 'datetime';
    // protected $createdField  = 'created_at';
    // protected $updatedField  = 'updated_at';
    // protected $deletedField  = 'deleted_at';

    // Validation
    // protected $validationRules      = [];
    // protected $validationMessages   = [];
    // protected $skipValidation       = false;
    // protected $cleanValidationRules = true;

    // Callbacks
    // protected $allowCallbacks = true;
    // protected $beforeInsert   = [];
    // protected $afterInsert    = [];
    // protected $beforeUpdate   = [];
    // protected $afterUpdate    = [];
    // protected $beforeFind     = [];
    // protected $afterFind      = [];
    // protected $beforeDelete   = [];
    // protected $afterDelete    = [];
}
