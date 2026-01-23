@extends('layouts.app')

@section('title', 'GMS Report' . ($groupFilter ? ' - ' . $groupFilter : ''))

@section('content')

    <div class="card mx-auto" style="max-width: 100%; margin: 0 ; padding: 0;">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h1 class="mb-0 fs-3 fw-bold">
                    GMS {{ $groupFilter ? e($groupFilter) : '' }} Report
                </h1>
                <div class="mt-2" style="font-size: 0.95rem; opacity: 0.9;">
                    Period: <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }}</strong>
                    @if($fromDate !== $toDate)
                        → <strong>{{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</strong>
                    @endif
                    @if($ftyName) | Factory: <strong>{{ e($ftyName) }}</strong> @endif
                    @if($groupFilter) | Group: <strong>{{ e($groupFilter) }}</strong> (Process: {{ e($displayProcess) }}) @endif
                    @if($styleFilter) | Style: <strong>{{ e($styleFilter) }}</strong> @endif
                </div>
            </div>

            <div class="d-flex  gap-3 flex-wrap">
                <a  href="{{ url('http://172.22.228.224/sqlConnection/pages/gmsComparison.php') }}"
                    class="btn btn-outline-warning btn-sm d-inline-flex align-items-center justify-content-center text-center">

                ← See all Report Comparison
                </a>

                @if(!empty($results))
                    <a href="{{ route('reports.gms.export') . '?' . http_build_query(request()->query()) }}"
                       class="btn btn-success px-4 py-2">
                        Export to Excel
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body p-2">

            <!-- Filter Form + Summary in same row -->
            <div class="d-flex flex-wrap gap-4 align-items-start mb-5">

                <!-- Left side: Filters -->
                <form method="GET" class="d-flex flex-wrap gap-3 align-items-end flex-grow-1">
                    <div style="min-width: 180px; max-width: 240px;">
                        <label class="form-label fw-semibold">From Date</label>
                        <input type="date" name="from_date" class="form-control"
                               value="{{ old('from_date', $fromDate) }}" required>
                    </div>

                    <div style="min-width: 180px; max-width: 240px;">
                        <label class="form-label fw-semibold">To Date</label>
                        <input type="date" name="to_date" class="form-control"
                               value="{{ old('to_date', $toDate) }}" required>
                    </div>

                    <div style="min-width: 180px; max-width: 240px;">
                        <label class="form-label fw-semibold">Factory</label>
                        <input type="text" name="fty_name" class="form-control"
                               value="{{ old('fty_name', $ftyName) }}" placeholder="e.g. DL">
                    </div>

                    <div style="min-width: 220px;">
                        <label class="form-label fw-semibold">Style</label>
                        <select name="style" class="form-select">
                            <option value="">All Styles</option>
                            @foreach($allStyles as $s)
                                <option value="{{ e($s) }}" {{ old('style', $styleFilter) === $s ? 'selected' : '' }}>
                                    {{ e($s) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div style="min-width: 160px;">
                        <label class="form-label fw-semibold">Group</label>
                        <select name="group" class="form-select">
                            <option value="">Select Group</option>
                            <option value="Super_market_In"   {{ old('group', $groupFilter) === 'Super_market_In'   ? 'selected' : '' }}>Super_market_In</option>
                            <option value="Super_market_Out"  {{ old('group', $groupFilter) === 'Super_market_Out'  ? 'selected' : '' }}>Super_market_Out</option>
                            <option value="BD_Out"            {{ old('group', $groupFilter) === 'BD_Out'            ? 'selected' : '' }}>BD_Out</option>
                            <option value="HT_Out"            {{ old('group', $groupFilter) === 'HT_Out'            ? 'selected' : '' }}>HT_Out</option>
                            <option value="Sewing"            {{ old('group', $groupFilter) === 'Sewing'            ? 'selected' : '' }}>Sewing</option>
                            <option value="EMB_OUT"           {{ old('group', $groupFilter) === 'EMB_OUT'           ? 'selected' : '' }}>EMB_OUT</option>
                            <option value="EMB_IN"            {{ old('group', $groupFilter) === 'EMB_IN'            ? 'selected' : '' }}>EMB_IN</option>
                        </select>
                    </div>

                    <div style="min-width: 140px;">
                        <label class="form-label fw-semibold">Progress</label>
                        <select name="progress_filter" class="form-select">
                            <option value="">All</option>
                            <option value="100"      {{ old('progress_filter', $progressFilter) === '100'      ? 'selected' : '' }}>Exactly 100%</option>
                            <option value="under100" {{ old('progress_filter', $progressFilter) === 'under100' ? 'selected' : '' }}>< 100%</option>
                            <option value="over100"  {{ old('progress_filter', $progressFilter) === 'over100'  ? 'selected' : '' }}>Over 100%</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">Filter</button>
                </form>

                <!-- Right side: Summary totals (aligned with form) -->
                <div class="flex-shrink-0" style="min-width: 520px; max-width: 600px;">
                    <div class="border rounded p-3 bg-light">
                        <h6 class="mb-2 fw-semibold text-muted">Summary</h6>
                        <table class="table table-sm mb-0 text-center">
                            <thead class="table-active">
                            <tr>
                                <th >Order Qty</th>
                                <th>Daily</th>
                                <th>Total</th>
                                <th>Remaining</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $sum_po = $sum_daily = $sum_total = $sum_remaining = 0;
                                foreach ($results as $r) {
                                    $orderQty  = (int) ($r['PO_Qty'] ?? 0);
                                    $totalScan = (int) ($r['GMS_TOTAL_SCAN'] ?? 0);
                                    $remaining = $totalScan - $orderQty;
                                    $prog      = $orderQty > 0 ? round($totalScan / $orderQty * 100, 1) : 0;

                                    if ($progressFilter !== '') {
                                        if ($progressFilter === '100'     && $prog != 100) continue;
                                        if ($progressFilter === 'under100' && $prog >= 100) continue;
                                        if ($progressFilter === 'over100'  && $prog <= 100) continue;
                                    }

                                    $sum_po        += $orderQty;
                                    $sum_daily     += ($r['DAILY_TOTAL_SCAN'] ?? 0);
                                    $sum_total     += $totalScan;
                                    $sum_remaining += $remaining;
                                }
                            @endphp

                            <tr class="fw-bold">
                                <td class="text-center">{{ number_format($sum_po) }}</td>
                                <td class="text-primary">{{ number_format($sum_daily) }}</td>
                                <td>{{ number_format($sum_total) }}</td>
                                <td class="{{ $sum_remaining < 0 ? 'text-danger' : '' }}">
                                    {{ number_format($sum_remaining) }}
                                    @if($sum_remaining < 0)
                                        <span class="badge bg-danger ms-1">Over</span>
                                    @endif
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Main Table -->
            @if(empty($results))
                <div class="text-center py-5 text-muted">
                    <h4>No data found</h4>
                    <p>Try adjusting the filters above.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead>
                        <tr class="fw-bold">
                            <th>Date</th>
                            <th>Style</th>
                            <th>PO</th>
                            <th>Description</th>
                            <th>Process</th>
                            <th>Group</th>
                            <th>Chin Name</th>
                            <th class="text-end">Order Qty</th>
                            <th class="text-end">Daily</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Remaining</th>
                            <th class="text-center">Progress</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($results as $r)
                            @php
                                $orderQty  = (int) ($r['PO_Qty'] ?? 0);
                                $totalScan = (int) ($r['GMS_TOTAL_SCAN'] ?? 0);
                                $remaining = $totalScan - $orderQty;
                                $prog      = $orderQty > 0 ? round($totalScan / $orderQty * 100, 1) : 0;

                                if ($progressFilter !== '') {
                                    if ($progressFilter === '100'     && $prog != 100) continue;
                                    if ($progressFilter === 'under100' && $prog >= 100) continue;
                                    if ($progressFilter === 'over100'  && $prog <= 100) continue;
                                }

                                $badgeClass = $prog >= 100 ? 'bg-complete' : ($prog >= 90 ? 'bg-warning' : 'bg-progress');
                            @endphp

                            <tr>
                                <td class="text-nowrap">{{ e($r['P_Time'] ?? '') }}</td>
                                <td class="style-bold">{{ e($r['StyleNo'] ?? '') }}</td>
                                <td>{{ e($r['PO_NAME'] ?? '') }}</td>
                                <td>{{ e($r['PO_Dscrptn_Clean'] ?? '') }}</td>
                                <td><strong>{{ e($r['P_Number'] ?? '') }} - {{ e($r['P_Name'] ?? '') }}</strong></td>
                                <td><span class="badge bg-secondary">{{ e($r['GroupName'] ?? '') }}</span></td>
                                <td class="text-muted">{{ e($r['ChinName'] ?? '') }}</td>
                                <td class="text-end fw-semibold">{{ number_format($orderQty) }}</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($r['DAILY_TOTAL_SCAN'] ?? 0) }}</td>
                                <td class="text-end">{{ number_format($totalScan) }}</td>
                                <td class="text-end {{ $remaining < 0 ? 'text-danger fw-bold' : '' }}">
                                    {{ number_format($remaining) }}
                                    @if($remaining < 0)
                                        <span class="badge badge-over ms-1">Over</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="progress-badge {{ $badgeClass }}">{{ $prog }}%</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>
    </div>

@endsection
