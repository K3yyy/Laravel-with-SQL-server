<?php

namespace App\Http\Controllers;

use App\Models\ProdGmsAssignEmployee;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB; // <--- add this line

class ProdGmsAssignEmployeeController extends Controller
{
    /**
     * Display a listing of employee barcode assignments with filters and pagination.
     */
    public function index(Request $request): View
    {
        // Get distinct employee names for dropdown (including "ALL" handled in Blade)
        $employeesList = ProdGmsAssignEmployee::distinct()
            ->orderBy('EmpName')
            ->pluck('EmpName')
            ->toArray();

        $query = ProdGmsAssignEmployee::query()
            ->when($request->filled('bd_num'), fn($q) =>
                $q->where('BD_Num', $request->bd_num))

            ->when($request->filled('styleNo'), fn($q) =>
            $q->where('StyleNo', $request->styleNo))

            ->when($request->filled('po_name'), fn($q) =>
                $q->where('PO_Name', 'like', '%' . trim($request->po_name) . '%'))
            ->when($request->filled('process'), fn($q) =>
                $q->where('P_Number', $request->process))
            ->when($request->filled('barcode_origin'), fn($q) =>
                $q->where('BarcodeOrigin', 'like', '%' . trim($request->barcode_origin) . '%'))
            ->when($request->filled('emp_name'), fn($q) =>
                $q->where('EmpName', $request->emp_name))
            // Only apply default filter when emp_name is NOT present at all
            ->when(!$request->has('emp_name'), fn($q) =>
                $q->where('EmpName', 'DL_Bundling'))
            ->when($request->filled('from_date'), fn($q) =>
                $q->where('CreatedAt', '>=', Carbon::parse($request->from_date)->startOfMinute()))
            ->when($request->filled('to_date'), fn($q) =>
                $q->where('CreatedAt', '<=', Carbon::parse($request->to_date)->endOfMinute()))
            ->orderBy('CreatedAt', 'desc');

        $employees = $query->paginate(50)->withQueryString();

        return view('employees.index', compact('employees', 'employeesList'));
    }

    /**
     * Store a newly created employee assignment record.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'Barcode'       => ['required', 'string', 'max:50'],
            'PO_Name'       => ['required', 'string', 'max:100'],
            'EmpName'       => ['required', 'string', 'max:100'],
            'StyleNo'       => ['nullable', 'string', 'max:50'],
            'BD_Size'       => ['nullable', 'string', 'max:10'],
            'BD_Qty'        => ['nullable', 'integer', 'min:0'],
            'Lay_Num'       => ['nullable', 'integer', 'min:0'],
            'P_Number'      => ['nullable', 'string', 'max:10'],
            'BarcodeOrigin' => ['nullable', 'string', 'max:50'],
        ]);

        ProdGmsAssignEmployee::create($validated);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Record created successfully.');
    }

    /**
     * Update the specified employee assignment record.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $employee = ProdGmsAssignEmployee::findOrFail($id);

        $validated = $request->validate([
            'Barcode' => ['required', 'string', 'max:50'],
            'PO_Name' => ['required', 'string', 'max:100'],
            'EmpName' => ['required', 'string', 'max:100'],
        ]);

        $employee->update($validated);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Record updated successfully.');
    }

    /**
     * Remove the specified employee assignment record.
     */
    public function destroy(Request $request, $id)
    {
        try {
            DB::connection('sqlsrv')->delete("
            DELETE FROM OGDBKH.OGDB.dbo.PROD_GMS_ASSIGN_EMPLOYEE
            WHERE PK = ?
        ", [$id]);

            // Check if request is AJAX (from our JavaScript)
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Record deleted successfully!'
                ]);
            }

            // Fallback for normal form submission
            return redirect()
                ->route('employees.index')
                ->with('success', 'Record deleted successfully!');

        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete record.'
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Failed to delete record.');
        }
    }
}
