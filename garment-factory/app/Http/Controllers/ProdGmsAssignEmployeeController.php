<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProdGmsAssignEmployee;
use Carbon\Carbon;

class ProdGmsAssignEmployeeController extends Controller
{
    /**
     * Display a listing of the employee assignments with filters and pagination.
     */
    public function index(Request $request)
    {
        // Get distinct employee names for the filter dropdown
        $employeesList = ProdGmsAssignEmployee::distinct()->pluck('EmpName');

        // Build query with optional filters
        $employees = ProdGmsAssignEmployee::query()
            ->when($request->bd_num, fn($q, $v) => $q->where('BD_Num', $v))
            ->when($request->po_name, fn($q, $v) => $q->where('PO_Name', 'like', "%$v%"))
            ->when($request->process, fn($q, $v) => $q->where('P_Number', $v))
            ->when($request->barcode_origin, fn($q, $v) => $q->where('BarcodeOrigin', 'like', "%$v%"))
            ->when($request->emp_name, fn($q, $v) => $q->where('EmpName', $v), fn($q) => $q->where('EmpName', 'DL_Bundling'))
            ->when($request->from_date, function($q, $v) {
                $from = Carbon::parse($v)->format('Y-m-d H:i:s');
                return $q->where('CreatedAt', '>=', $from);
            })
            ->when($request->to_date, function($q, $v) {
                $to = Carbon::parse($v)->format('Y-m-d H:i:s');
                return $q->where('CreatedAt', '<=', $to);
            })
            ->orderBy('CreatedAt', 'desc')
            ->paginate(50)
            ->withQueryString(); // keep filters on pagination links

        return view('employees.index', compact('employees', 'employeesList'));
    }

    /**
     * Store a newly created employee assignment.
     */
    public function store(Request $request)
    {
        $request->validate([
            'Barcode' => 'required|string|max:50',
            'PO_Name' => 'required|string|max:100',
            'EmpName' => 'required|string|max:100',
            'StyleNo' => 'nullable|string|max:50',
            'BD_Size' => 'nullable|string|max:10',
            'BD_Qty' => 'nullable|integer',
            'Lay_Num' => 'nullable|integer',
            'P_Number' => 'nullable|string|max:10',
            'BarcodeOrigin' => 'nullable|string|max:50',
        ]);

        ProdGmsAssignEmployee::create($request->only(
            'Barcode','PO_Name','EmpName','StyleNo','BD_Size','BD_Qty','Lay_Num','P_Number','BarcodeOrigin'
        ));

        return redirect()->route('employees.index')->with('success', 'Record added!');
    }

    /**
     * Update an existing employee assignment.
     */
    public function update(Request $request, $id)
    {
        $employee = ProdGmsAssignEmployee::findOrFail($id);

        $request->validate([
            'Barcode' => 'required|string|max:50',
            'PO_Name' => 'required|string|max:100',
            'EmpName' => 'required|string|max:100',
        ]);

        $employee->update($request->only('Barcode', 'PO_Name', 'EmpName'));

        return redirect()->route('employees.index')->with('success', 'Record updated!');
    }

    /**
     * Remove an employee assignment.
     */
    public function destroy($id)
    {
        $employee = ProdGmsAssignEmployee::findOrFail($id);
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Record deleted!');
    }
}
