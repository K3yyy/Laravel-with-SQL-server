<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdGmsAssignEmployee extends Model
{
    protected $table = 'PROD_GMS_ASSIGN_EMPLOYEE'; // exact table name
    protected $primaryKey = 'PK'; // primary key column
    public $timestamps = false; // table has its own CreatedAt, don't auto-manage

    protected $fillable = [
        'Barcode',
        'BarcodeOrigin',
        'POKey',
        'BD_Num',
        'P_Number',
        'PO_Name',
        'StyleNo',
        'PO_Qty',
        'BD_Size',
        'BD_Qty',
        'Lay_Num',
        'P_Name',
        'CreatedBy',
        'CreatedAt',
        'Factory',
        'EmpNo',
        'EmpName',
        'EmpKey',
        'EmpOrigin',
        'AssignEmployee',
        'LotNumber'
    ];
}
