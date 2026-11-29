<?php

namespace App\Models;

use CodeIgniter\Model;

class VragenlijstModel extends Model
{
    protected $table          = 'vragenlijsten';
    protected $returnType     = 'array';
    protected $allowedFields  = ['project_id', 'sleutel', 'titel', 'inhoud'];
    protected $useTimestamps  = true;
    protected $dateFormat     = 'datetime';
    protected $createdField   = 'aangemaakt';
    protected $updatedField   = 'gewijzigd';
}
