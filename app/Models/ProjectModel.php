<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectModel extends Model
{
    protected $table          = 'projecten';
    protected $returnType     = 'array';
    protected $allowedFields  = ['uuid', 'naam', 'omschrijving'];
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

    /** Zet 'gewijzigd' op nu, zodat het project bovenaan de lijst komt. */
    public function raak(int $id): void
    {
        $this->builder()->where('id', $id)->update(['gewijzigd' => date('Y-m-d H:i:s')]);
    }
}
