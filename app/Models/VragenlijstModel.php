<?php

namespace App\Models;

use CodeIgniter\Model;

class VragenlijstModel extends Model
{
    protected $table          = 'vragenlijsten';
    protected $returnType     = 'array';
    protected $allowedFields  = ['uuid', 'project_id', 'sleutel', 'titel', 'inhoud'];
    protected $useTimestamps  = true;
    protected $dateFormat     = 'datetime';
    protected $createdField   = 'aangemaakt';
    protected $updatedField   = 'gewijzigd';
    protected $beforeInsert   = ['zetUuid'];

    protected function zetUuid(array $data): array
    {
        $data['data']['uuid'] ??= uuid_v4();

        return $data;
    }

    public function metUuid(string $uuid): ?array
    {
        return $this->where('uuid', $uuid)->first();
    }
}
