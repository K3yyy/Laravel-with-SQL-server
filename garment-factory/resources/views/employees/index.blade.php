<!DOCTYPE html>
<html>
<head>
    <title>Barcode Records</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body { padding: 20px; background: #f9f9f9; }
        .filters { background: #fff; padding: 15px; border-radius: 6px; margin-bottom: 20px; box-shadow: 0 0 10px rgba(0,0,0,0.05);}
        .table-container { background: #fff; padding: 15px; border-radius: 6px; box-shadow: 0 0 10px rgba(0,0,0,0.05);}
        .filter-row .form-group { margin-right: 10px; }
        .btn-clear { margin-top: 24px; }
    </style>
</head>
<body>
<div class="container">
    <h2>Barcode Records</h2>

    <!-- Filters -->
    <div class="filters">
        <form method="GET" action="{{ route('employees.index') }}" class="form-inline">
            <div class="row filter-row">
                <div class="col-md-2 form-group">
                    <label>BD Number:</label>
                    <input type="text" name="bd_num" value="{{ request('bd_num') }}" class="form-control" placeholder="Search by BD Number">
                </div>
                <div class="col-md-2 form-group">
                    <label>PO Name:</label>
                    <input type="text" name="po_name" value="{{ request('po_name') }}" class="form-control" placeholder="Search by PO Name">
                </div>
                <div class="col-md-2 form-group">
                    <label>Process:</label>
                    <input type="text" name="process" value="{{ request('process') }}" class="form-control" placeholder="Search by Process">
                </div>
                <div class="col-md-2 form-group">
                    <label>Barcode Origin:</label>
                    <input type="text" name="barcode_origin" value="{{ request('barcode_origin') }}" class="form-control" placeholder="Search by Barcode Origin">
                </div>
                <div class="col-md-2 form-group">
                    <label>Employee:</label>
                    <select name="emp_name" class="form-control">
                        @foreach($employeesList as $emp)
                            <option value="{{ $emp }}" {{ request('emp_name', 'DL_Bundling') == $emp ? 'selected' : '' }}>
                                {{ $emp }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label>From:</label>
                    <input type="datetime-local" name="from_date" value="{{ request('from_date') }}" class="form-control">
                </div>
                <div class="col-md-2 form-group">
                    <label>To:</label>
                    <input type="datetime-local" name="to_date" value="{{ request('to_date') }}" class="form-control">
                </div>
                <div class="col-md-2 form-group">
                    <button type="submit" class="btn btn-primary" style="margin-top:24px;">Filter</button>
                    <a href="{{ route('employees.index') }}" class="btn btn-default btn-clear">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Records Table -->
    <div class="table-container">
        <p>Showing {{ $employees->count() }} of {{ $employees->total() }} records (Page {{ $employees->currentPage() }})</p>
        <table class="table table-bordered table-striped table-hover">
            <thead>
            <tr>
                <th>Employee</th>
                <th>PO Name</th>
                <th>Style No</th>
                <th>BD Size</th>
                <th>Bundle</th>
                <th>Process</th>
                <th>Barcode Origin</th>
                <th>Barcode</th>
                <th>PK</th>
                <th>BD Qty</th>
                <th>Created Date</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($employees as $record)
                <tr>
                    <td>{{ $record->EmpName }}</td>
                    <td>{{ $record->PO_Name }}</td>
                    <td>{{ $record->StyleNo }}</td>
                    <td>{{ $record->BD_Size }}</td>
                    <td>{{ $record->Lay_Num }}</td>
                    <td>{{ $record->P_Number }}</td>
                    <td>{{ $record->BarcodeOrigin }}</td>
                    <td>{{ $record->Barcode }}</td>
                    <td>{{ $record->PK }}</td>
                    <td>{{ $record->BD_Qty }}</td>
                    <td>{{ \Carbon\Carbon::parse($record->CreatedAt)->format('d/m/Y, H:i:s') }}</td>
                    <td>
                        <form action="{{ route('employees.destroy', $record->PK) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center">No records found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="text-center">
            {{ $employees->links() }}
        </div>
    </div>
</div>
</body>
</html>
