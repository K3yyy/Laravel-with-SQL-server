<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdGmsAssignEmployee extends Model
{
    // Try this first (no outer brackets, dot-separated)
//    protected $table = 'OGDB.OGDB.dbo.PROD_GMS_ASSIGN_EMPLOYEE';

    // Alternative versions to test (change one at a time):
     protected $table = 'OGDBKH.OGDB.dbo.PROD_GMS_ASSIGN_EMPLOYEE';
    // protected $table = 'OGDB..dbo.PROD_GMS_ASSIGN_EMPLOYEE';     // 3-part name
    // protected $table = '[OGDB].[OGDB].[dbo].[PROD_GMS_ASSIGN_EMPLOYEE]';

    protected $primaryKey = 'PK';
    public $timestamps = false;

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
