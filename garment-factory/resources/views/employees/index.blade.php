<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barcode Records</title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body { background-color: #f5f6f8; padding: 2rem 1rem; font-size: 0.95rem; }
        .card { border: none; box-shadow: 0 2px 12px rgba(0,0,0,0.08); border-radius: 10px; overflow: hidden; }
        .card-header { background: linear-gradient(90deg, #0d6efd, #0b5ed7); color: white; font-weight: 500; }
        .form-floating > label { color: #6c757d; }
        .table-responsive { border-radius: 8px; overflow: hidden; }
        .table th { background-color: #e9ecef; font-weight: 600; white-space: nowrap; }
        .btn-clear { white-space: nowrap; }
        .pagination .page-item.active .page-link { background-color: #0d6efd; border-color: #0d6efd; }
        .toast { position: fixed; top: 20px; right: 20px; z-index: 9999; }
    </style>
</head>
<body>

<div class="container-full">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0 fw-semibold text-dark">GMS Records</h2>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header py-3">
            <h5 class="mb-0">GMS </h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('employees.index') }}" class="row g-3">
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <input type="text" name="bd_num" value="{{ request('bd_num') }}" class="form-control" id="bd_num" placeholder="BD Number">
                        <label for="bd_num">BD Number</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <input type="text" name="po_name" value="{{ request('po_name') }}" class="form-control" id="po_name" placeholder="PO Name">
                        <label for="po_name">PO Name</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <input type="text" name="process" value="{{ request('process') }}" class="form-control" id="process" placeholder="Process">
                        <label for="process">Process</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <input type="text" name="barcode_origin" value="{{ request('barcode_origin') }}" class="form-control" id="barcode_origin" placeholder="Barcode Origin">
                        <label for="barcode_origin">Barcode Origin</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <input type="text" name="styleNo" value="{{ request('styleNo') }}" class="form-control" id="styleNo" placeholder="StyleNo">
                        <label for="styleNo">styleNo</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-floating">
                        <select name="emp_name" id="emp_name" class="form-select">
                            <option value="">ALL</option>
                            @foreach($employeesList as $emp)
                                <option value="{{ $emp }}" {{ request('emp_name') == $emp ? 'selected' : '' }}> {{ $emp }} </option>
                            @endforeach
                        </select>
                        <label for="emp_name">Employee</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-3">
                    <div class="form-floating">
                        <input type="datetime-local" name="from_date" value="{{ request('from_date') }}" class="form-control" id="from_date">
                        <label for="from_date">From</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-3">
                    <div class="form-floating">
                        <input type="datetime-local" name="to_date" value="{{ request('to_date') }}" class="form-control" id="to_date">
                        <label for="to_date">To</label>
                    </div>
                </div>
                <div class="col-md-3 col-lg-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"> Filter </button>
                    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-clear"> Clear </a>
                </div>
            </form>
        </div>
        <div class="d-flex justify-content-center mt-4">
            {{ $employees->links('pagination::bootstrap-5') }}
        </div>
    </div>

    <!-- Records Table -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
                <div>
                    Showing <strong>{{ $employees->count() }}</strong> of
                    <strong>{{ $employees->total() }}</strong> records (Page {{ $employees->currentPage() }})
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-light">
                    <tr>
                        <th>Emp</th>
                        <th>EmpID</th>
                        <th>PO Name</th>
                        <th>Style No</th>
                        <th>BD Size</th>
                        <th>Bundle</th>
                        <th>Process</th>
                        <th>Barcode Origin</th>
                        <th>Barcode</th>
                        <th>PO_Qty</th>
                        <th>BD Qty</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($employees as $record)
                        <tr id="row-{{ $record->PK }}">
                            <td>{{ $record->EmpName }}</td>
                            <td>{{ $record->AssignEmployee }}</td>
                            <td>{{ $record->PO_Name }}</td>
                            <td>{{ $record->StyleNo }}</td>
                            <td>{{ $record->BD_Size }}</td>
                            <td>{{ $record->BD_Num }}</td>
                            <td>{{ $record->P_Number }}</td>
                            <td>{{ $record->BarcodeOrigin }}</td>
                            <td>{{ $record->Barcode }}</td>
                            <td>{{ $record->PO_Qty }}</td>
                            <td>{{ $record->BD_Qty }}</td>
                            <td> {{ \Carbon\Carbon::parse($record->CreatedAt)->format('d M Y, H:i') }} </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-btn"
                                        data-id="{{ $record->PK }}">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center py-5 text-muted fst-italic">
                                No records found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Success Toast -->
<div class="toast align-items-center text-white bg-success border-0" id="successToast" role="alert">
    <div class="d-flex">
        <div class="toast-body" id="toastMessage">Record deleted successfully!</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<script>
    const toastEl = document.getElementById('successToast');
    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });

    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const row = document.getElementById(`row-${id}`);

            if (confirm('Delete this record?')) {

                // Fixed Route URL
                const deleteUrl = `{{ route('employees.destroy', '__ID__') }}`.replace('__ID__', id);

                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('toastMessage').textContent = data.message || 'Record deleted successfully!';
                            toast.show();

                            // Smooth remove row
                            row.style.transition = 'opacity 0.4s ease';
                            row.style.opacity = '0';
                            setTimeout(() => row.remove(), 400);
                        } else {
                            alert(data.message || 'Failed to delete record.');
                        }
                    })
                    .catch(() => {
                        alert('Error deleting record. Please try again.');
                    });
            }
        });
    });
</script>

</body>
</html>
