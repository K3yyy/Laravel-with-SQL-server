<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GmsReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->getValidatedFilters($request);

        $resultsRaw = $this->fetchRawData(
            $filters['fromDate'],
            $filters['toDate'],
            $filters['ftyName'],
            $filters['pNumber']
        );

        $grouped = $this->groupAndFilterResults($resultsRaw, $filters['styleFilter']);

        $allStyles = collect($grouped)
            ->pluck('StyleNo')
            ->map(fn($s) => trim($s ?? ''))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('reports.gms', [
            'fromDate'       => $filters['fromDate'],
            'toDate'         => $filters['toDate'],
            'ftyName'        => $filters['ftyName'],
            'styleFilter'    => $filters['styleFilter'],
            'groupFilter'    => $filters['groupFilter'],
            'progressFilter' => $filters['progressFilter'],
            'displayProcess' => $filters['displayProcess'],
            'results'        => array_values($grouped),
            'allStyles'      => $allStyles,
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $this->getValidatedFilters($request);

        $resultsRaw = $this->fetchRawData(
            $filters['fromDate'],
            $filters['toDate'],
            $filters['ftyName'],
            $filters['pNumber']
        );

        $grouped = $this->groupAndFilterResults($resultsRaw, $filters['styleFilter']);
        $results = array_values($grouped);

        $filename = "GMS_Report_{$filters['fromDate']}_to_{$filters['toDate']}.csv";

        return Response::streamDownload(function () use ($results, $filters) {
            $handle = fopen('php://output', 'w');
            echo "\xEF\xBB\xBF"; // UTF-8 BOM

            fputcsv($handle, [
                'Date','Style','PO','Description','Process No','Process Name',
                'Group','Chin Name','Order Qty','Daily Scan','Total Scan','Remaining','Progress (%)'
            ]);

            foreach ($results as $r) {
                $orderQty  = (int) ($r['PO_Qty'] ?? 0);
                $totalScan = (int) ($r['GMS_TOTAL_SCAN'] ?? 0);
                $remaining = $totalScan - $orderQty;
                $prog      = $orderQty > 0 ? round(($totalScan / $orderQty) * 100, 1) : 0;

                if ($filters['progressFilter'] !== '') {
                    if ($filters['progressFilter'] === '100'     && $prog != 100) continue;
                    if ($filters['progressFilter'] === 'under100' && $prog >= 100) continue;
                    if ($filters['progressFilter'] === 'over100'  && $prog <= 100) continue;
                }

                fputcsv($handle, [
                    $r['P_Time']           ?? '',
                    $r['StyleNo']          ?? '',
                    $r['PO_NAME']          ?? '',
                    $r['PO_Dscrptn_Clean'] ?? '',
                    $r['P_Number']         ?? '',
                    $r['P_Name']           ?? '',
                    $r['GroupName']        ?? '',
                    $r['ChinName']         ?? '',
                    $orderQty,
                    $r['DAILY_TOTAL_SCAN'] ?? 0,
                    $totalScan,
                    $remaining,
                    $prog . '%',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function getValidatedFilters(Request $request): array
    {
        $fromDate = $request->input('from_date', now()->subDays(7)->format('Y-m-d'));
        $toDate   = $request->input('to_date',   now()->format('Y-m-d'));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) $fromDate = now()->subDays(7)->format('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate))   $toDate   = now()->format('Y-m-d');

        if (strtotime($fromDate) > strtotime($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $ftyName      = trim($request->input('fty_name', ''));
        $styleFilter  = trim($request->input('style', ''));

        $allowedGroups = ['', 'Super_market_In', 'BD_Out', 'HT_Out', 'Super_market_Out', 'Sewing', 'EMB_OUT', 'EMB_IN'];
        $groupFilter   = $request->input('group', '');
        $groupFilter   = in_array($groupFilter, $allowedGroups) ? $groupFilter : '';

        $allowedProgress = ['', '100', 'under100', 'over100'];
        $progressFilter  = $request->input('progress_filter', '');
        $progressFilter  = in_array($progressFilter, $allowedProgress) ? $progressFilter : '';

        $pNumber = match ($groupFilter) {
            'Super_market_In'   => '1',
            'BD_Out'            => '30',
            'HT_Out'            => '31',
            'Super_market_Out'  => '2',
            'Sewing'            => '100',
            'EMB_OUT'           => '90',
            'EMB_IN'            => '91',
            default             => null,
        };

        $displayProcess = $groupFilter === '' ? 'All' : ($pNumber ?? '—');

        return compact(
            'fromDate', 'toDate', 'ftyName', 'styleFilter',
            'groupFilter', 'progressFilter', 'pNumber', 'displayProcess'
        );
    }

    private function fetchRawData(string $from, string $to, string $fty = '', ?string $pNum = null): array
    {
        return DB::connection('sqlsrv')->select(
            "{CALL dbo.PRO_GMSSMOUT(?, ?, ?, NULL, NULL, NULL, ?)}",
            [$from, $to, $fty ?: null, $pNum]
        );
    }

    private function groupAndFilterResults(array $rawRows, string $styleFilter): array
    {
        $grouped = [];

        foreach ($rawRows as $row) {
            $row = (array) $row;

            $row['PO_Dscrptn_Clean'] = trim(str_replace([';', ';;'], ' ', $row['PO_Dscrptn'] ?? ''));

            if ($styleFilter !== '' && ($row['StyleNo'] ?? '') !== $styleFilter) {
                continue;
            }

            $key = implode('|', [
                $row['StyleNo']        ?? '',
                $row['PO_NAME']        ?? '',
                $row['PO_Dscrptn_Clean'],
                (int) ($row['PO_Qty']        ?? 0),
                (int) ($row['GMS_TOTAL_SCAN'] ?? 0),
            ]);

            if (!isset($grouped[$key])) {
                $grouped[$key] = $row;
                $grouped[$key]['DAILY_TOTAL_SCAN'] = (int) ($row['DAILY_TOTAL_SCAN'] ?? 0);
                $grouped[$key]['NON_FINISH_QTY']   = (int) ($row['NON_FINISH_QTY']   ?? 0);
                $grouped[$key]['PROCESS']          = $row['PROCESS'] ?? 0;
            } else {
                $grouped[$key]['DAILY_TOTAL_SCAN'] += (int) ($row['DAILY_TOTAL_SCAN'] ?? 0);
                $grouped[$key]['NON_FINISH_QTY']   += (int) ($row['NON_FINISH_QTY']   ?? 0);
            }
        }

        return $grouped;
    }
}
