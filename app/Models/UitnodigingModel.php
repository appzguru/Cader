<?php

namespace App\Models;

use CodeIgniter\Model;

class UitnodigingModel extends Model
{
    protected $table          = 'uitnodigingen';
    protected $returnType     = 'array';
    protected $allowedFields  = ['vragenlijst_id', 'naam', 'token', 'status', 'antwoorden', 'opgeslagen', 'ingestuurd'];
    protected $useTimestamps  = true;
    protected $dateFormat     = 'datetime';
    protected $createdField   = 'aangemaakt';
    protected $updatedField   = 'gewijzigd';
}
