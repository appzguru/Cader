<?php

namespace App\Models;

use CodeIgniter\Model;

class UitnodigingModel extends Model
{
    protected $table          = 'uitnodigingen';
    protected $returnType     = 'array';
    protected $allowedFields  = ['uuid', 'vragenlijst_id', 'naam', 'token', 'status', 'antwoorden', 'opgeslagen', 'ingestuurd'];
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
