<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GMS Process Comparison Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body { height: 100%; margin: 0; font-family: 'Inter', sans-serif; background: #f8fafc; }
        .full-screen-container { min-height: 100vh; display: flex; flex-direction: column; }
        .card { flex: 1; display: flex; flex-direction: column; border: none; border-radius: 16px; box-shadow: 0 4px 30px rgba(0,0,0,0.1); overflow: hidden; margin: 1rem; }
        .card-header { background: linear-gradient(135deg, #1e3a8a, #1e40af); color: white; padding: 1.5rem 2rem; }
        .card-body { flex: 1; padding: 2rem; display: flex; flex-direction: column; }
        .table-container { flex: 1; overflow: auto; }
        th { background: #e2e8f0; text-transform: uppercase; font-size: 0.8rem; font-weight: 600; color: #475569; position: sticky; top: 0; z-index: 10; }
        .progress-badge { padding: 0.45em 0.85em; border-radius: 50px; font-weight: 600; font-size: 0.85rem; color: white; }
        .bg-complete { background: #059669; }
        .bg-warning { background: #d97706; }
        .bg-progress { background: #2563eb; }
        .style-bold { font-weight: 600; color: #1e293b; }
        .text-danger.fw-bold { font-weight: 700 !important; }
        @media (max-width: 992px) { .card, .card-body { margin: 0.5rem; padding: 1.25rem; } }
    </style>
</head>
<body>

<!-- Loading overlay - starts hidden so page is clickable immediately -->
<div id="loadingOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-none d-flex align-items-center justify-content-center bg-dark bg-opacity-75"
     style="z-index: 9999; backdrop-filter: blur(4px); transition: opacity 0.4s;">
    <div class="text-center text-white">
        <div class="spinner-border text-light mb-4" style="width: 4.5rem; height: 4.5rem;" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h5 class="fw-semibold mb-2">Loading report data...</h5>
        <small class="text-white-75">Please wait a moment</small>
    </div>
</div>

<div class="full-screen-container">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="mb-1">GMS Process Comparison</h1>
                <div class="report-period mt-1">
                    Period: <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }}</strong>
                    → <strong>{{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</strong>
                    @if($ftyName) | Factory: <strong>{{ e($ftyName) }}</strong> @endif
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="#" class="btn btn-outline-warning btn-sm">← See Cutting Report</a>
                <a href="#" class="btn btn-outline-warning btn-sm">← Back to Report</a>
            </div>

            @if($results->isNotEmpty())
                <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn btn-success btn-lg px-4 shadow">Export CSV</a>
            @endif
        </div>

        <div class="card-body">
            <!-- FILTER FORM -->
            <form method="GET" class="d-flex flex-wrap gap-3 mb-4 align-items-end" id="filterForm">
                <div style="min-width: 180px;">
                    <label class="form-label fw-semibold">From Date</label>
                    <input type="date" name="from_date" class="form-control" value="{{ $fromDate }}" required>
                </div>
                <div style="min-width: 180px;">
                    <label class="form-label fw-semibold">To Date</label>
                    <input type="date" name="to_date" class="form-control" value="{{ $toDate }}" required>
                </div>
                <div style="min-width: 180px;">
                    <label class="form-label fw-semibold">Factory</label>
                    <input type="text" name="fty_name" class="form-control" value="{{ $ftyName }}" placeholder="e.g. DL">
                </div>
                <div style="min-width: 140px;">
                    <label class="form-label fw-semibold">Progress</label>
                    <select name="progress_filter" class="form-select">
                        <option value="">All</option>
                        <option value="100" {{ $progressFilter === '100' ? 'selected' : '' }}>Exactly 100%</option>
                        <option value="under100" {{ $progressFilter === 'under100' ? 'selected' : '' }}>Under 100%</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary px-4">Filter</button>
                </div>
            </form>

            @if($results->isEmpty())
                <div class="text-center py-5 flex-grow-1 d-flex align-items-center justify-content-center">
                    <div>
                        <h4 class="text-muted">No data found</h4>
                        <p class="text-muted">Try adjusting the date range or factory filter.</p>
                    </div>
                </div>
            @else
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle small">
                            <thead class="table-light">
                            <tr class="text-center">
                                <th rowspan="2" class="align-middle">Date</th>
                                <th rowspan="2" class="align-middle">Style</th>
                                <th rowspan="2" class="align-middle">PO</th>
                                <th rowspan="2" class="align-middle">Description</th>
                                <th rowspan="2" class="align-middle text-center">Order Qty</th>

                                <th colspan="4" class="bg-danger bg-opacity-10 text-danger fw-bold">Cutting</th>
                                <th colspan="4" class="bg-warning bg-opacity-10 text-warning fw-bold">BD_OUT(30)</th>
                                <th colspan="4" class="bg-primary bg-opacity-10 text-primary fw-bold">SM_IN(001)</th>
                                <th colspan="4" class="bg-success bg-opacity-10 text-success fw-bold">SM_OUT(002)</th>
                                <th colspan="4" class="bg-info bg-opacity-10 text-info fw-bold">Sewing(100)</th>
                            </tr>
                            <tr class="text-center small fw-semibold bg-light">
                                <th>Daily</th><th>Total</th><th>Remain</th><th>progress</th>
                                <th>Daily</th><th>Total</th><th>Remain</th><th>progress</th>
                                <th>Daily</th><th>Total</th><th>Remain</th><th>progress</th>
                                <th>Daily</th><th>Total</th><th>Remain</th><th>progress</th>
                                <th>Daily</th><th>Total</th><th>Remain</th><th>progress</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $grand_qty = 0;
                                $grand = ['daily' => 0, 'total' => 0, 'remain' => 0];
                            @endphp

                            @foreach($results as $group)
                                @php
                                    $qty = $group->OrderQty;
                                    $grand_qty += $qty;

                                    $cells = [];
                                    $rowHasData = false;

                                    // Cutting
                                    $cut = $group->cutting ?? null;
                                    if ($cut) {
                                        $rowHasData = true;
                                        $daily = (int)($cut->CUT_QTY ?? 0);
                                        $total = (int)($cut->TotalCutQty ?? 0);
                                        $remain = $total - $qty;
                                        $prog = $qty > 0 ? round($total / $qty * 100, 1) : 0;

                                        $remainClass = $remain < 0 ? 'text-danger fw-bold' : '';
                                        $badgeClass  = $prog >= 100 ? 'bg-complete' : ($prog >= 90 ? 'bg-warning' : 'bg-progress');

                                        $grand['daily']  += $daily;
                                        $grand['total']  += $total;
                                        $grand['remain'] += $remain;

                                        $cells[] = "<td class='text-end'>" . number_format($daily) . "</td>"
                                                 . "<td class='text-end'>" . number_format($total) . "</td>"
                                                 . "<td class='text-end $remainClass'>" . number_format($remain)
                                                 . ($remain < 0 ? " <span class='badge bg-danger ms-1'>Over</span>" : "") . "</td>"
                                                 . "<td class='text-center'><span class='progress-badge $badgeClass'>$prog%</span></td>";
                                    } else {
                                        $cells[] = str_repeat('<td class="text-center text-muted small">0</td>', 4);
                                    }

                                    // Processes
                                    foreach ([30, 1, 2, 100] as $pNum) {
                                        $proc = $group->processes[$pNum] ?? null;
                                        if (!$proc) {
                                            $cells[] = str_repeat('<td class="text-center text-muted small">0</td>', 4);
                                            continue;
                                        }

                                        $rowHasData = true;
                                        $daily  = (int)($proc->DAILY_TOTAL_SCAN ?? 0);
                                        $total  = (int)($proc->GMS_TOTAL_SCAN ?? 0);
                                        $remain = $total - $qty;
                                        $prog   = $qty > 0 ? round($total / $qty * 100, 1) : 0;

                                        $remainClass = $remain < 0 ? 'text-danger fw-bold' : '';
                                        $badgeClass  = $prog >= 100 ? 'bg-complete' : ($prog >= 90 ? 'bg-warning' : 'bg-progress');

                                        $grand['daily']  += $daily;
                                        $grand['total']  += $total;
                                        $grand['remain'] += $remain;

                                        $cells[] = "<td class='text-end'>" . number_format($daily) . "</td>"
                                                 . "<td class='text-end'>" . number_format($total) . "</td>"
                                                 . "<td class='text-end $remainClass'>" . number_format($remain)
                                                 . ($remain < 0 ? " <span class='badge bg-danger ms-1'>Over</span>" : "") . "</td>"
                                                 . "<td class='text-center'><span class='progress-badge $badgeClass'>$prog%</span></td>";
                                    }

                                    if (!$rowHasData) continue;
                                @endphp
                                <tr>
                                    <td class="text-nowrap">{{ e($group->Date) }}</td>
                                    <td class="style-bold">{{ e($group->StyleNo) }}</td>
                                    <td>{{ e($group->PO_NAME) }}</td>
                                    <td>{{ e($group->Description) }}</td>
                                    <td class="text-center fw-bold">{{ number_format($qty) }}</td>
                                    {!! implode("\n", $cells) !!}
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot class="table-active fw-bold">
                            <tr class="text-center">
                                <td colspan="10">TOTAL ({{ $results->count() }} lines)</td>
                                <td class="text-end text-primary">{{ number_format($grand['daily']) }}</td>
                                <td class="text-end">{{ number_format($grand['total']) }}</td>
                                <td class="text-end {{ $grand['remain'] < 0 ? 'text-danger' : '' }}">
                                    {{ number_format($grand['remain']) }}
                                    @if ($grand['remain'] < 0)
                                        <span class="badge bg-danger ms-1">Over</span>
                                    @endif
                                </td>
                                <td colspan="12"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- JS - only show loading on filter submit, never on initial load -->
<script>
    const overlay = document.getElementById('loadingOverlay');

    // Make sure overlay is hidden on page ready (safety)
    document.addEventListener('DOMContentLoaded', () => {
        if (overlay) overlay.classList.add('d-none');
    });

    // Show overlay ONLY when submitting filter form
    document.getElementById('filterForm')?.addEventListener('submit', function() {
        if (overlay) {
            overlay.classList.remove('d-none');
            overlay.style.display = 'flex';
            overlay.style.opacity = '1';
        }
    });
</script>

</body>
</html>
