<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;

class CompareReportsController extends Controller
{
    public function index(Request $request)
    {
        // ── Input handling + defaults (same as original) ─────────────────────
        $fromDate = $request->input('from_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->input('from_date'))
            ? $request->input('from_date')
            : Carbon::today()->subDays(7)->format('Y-m-d');

        $toDate = $request->input('to_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->input('to_date'))
            ? $request->input('to_date')
            : Carbon::today()->format('Y-m-d');

        $ftyName = trim($request->input('fty_name', ''));

        $progressFilter = $request->input('progress_filter', '');
        $allowed = ['', '100', 'under100', 'over100'];
        $progressFilter = in_array($progressFilter, $allowed) ? $progressFilter : '';

        // Swap if from > to (same as original)
        if (strtotime($fromDate) > strtotime($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        // ── Supermarket stored procedure (same as original) ──────────────────
        $smData = DB::connection('sqlsrv')->select(
            "{CALL dbo.PRO_GMSSMOUT(?, ?, ?, NULL, NULL, NULL, '1,30,2,100')}",
            [$fromDate, $toDate, $ftyName ?: null]
        );

        $smProcessed = collect($smData)->map(function ($row) {
            $row->PO_Dscrptn_Clean = trim(str_replace([';', ';;'], ' ', $row->PO_Dscrptn ?? ''));
            $row->PO_NAME_normalized = trim(preg_replace('/\s+/', ' ', strtoupper($row->PO_NAME ?? '')));
            return $row;
        });

        // ── Cutting query – improved factory filter & date handling ──────────
        $factoryLike = $ftyName ? '%' . trim($ftyName) . '%' : '%';

        $cuttingData = DB::connection('sqlsrv')->select(
            "SELECT
        CONVERT(CHAR(8), lo.Cut_Date, 112) AS Cut_Date,
        scg.NAME AS NAME,
        CASE WHEN SUBSTRING(scg.Description, 1, 4) = 'STOP' THEN 'N/A' ELSE scg.Description END AS Cut_Group,
        po.StyleNo AS StyleNo,
        SUBSTRING(po.PO_Name, 1, CHARINDEX('_', po.PO_Name + '_') - 1) AS PO_NAME,
        CASE WHEN po.PO_Name LIKE '%_%'
             THEN SUBSTRING(po.PO_Name, CHARINDEX('_', po.PO_Name) + 1, LEN(po.PO_Name))
             ELSE '' END AS PARTNO,
        po.PO_Dscrptn AS PO_Dscrptn,
        '' AS FabName,
        CONVERT(CHAR(8), po.PO_ETD, 112) AS PO_ETD,
        po.PO_Qty AS PO_Qty,

        -- daily cut (still grouped by date)
        SUM(lb.BD_Qty) AS CUT_QTY,

        -- total cut = lifetime, independent of Cut_Date
        (SELECT SUM(lb2.BD_Qty)
         FROM LAY_ORDER lo2
         INNER JOIN LAY_BUNDLE lb2 WITH (NOLOCK)
             ON lb2.POKey = lo2.POKey
            AND lb2.Lay_Num = lo2.Lay_Num
            AND lb2.Void_Flag = 0
         WHERE lo2.POKey = po.POKey
        ) AS TotalCutQty,

        -- remaining
        (SELECT SUM(lb2.BD_Qty)
         FROM LAY_ORDER lo2
         INNER JOIN LAY_BUNDLE lb2 WITH (NOLOCK)
             ON lb2.POKey = lo2.POKey
            AND lb2.Lay_Num = lo2.Lay_Num
            AND lb2.Void_Flag = 0
         WHERE lo2.POKey = po.POKey
        ) - po.PO_Qty AS Remaining,

        '' AS PlannedCuttingDate,
        po.Fty_Code AS PODD,
        '表布-VC' AS 裁剪_Loai_Vai_Cat
    FROM LAY_ORDER lo WITH (NOLOCK)
    INNER JOIN SET_CUTGROUP scg WITH (NOLOCK) ON lo.CutGroup = scg.PKey
    INNER JOIN LAY_BUNDLE lb WITH (NOLOCK)
        ON lb.POKey = lo.POKey
       AND lb.Lay_Num = lo.Lay_Num
       AND lb.Void_Flag = 0
    INNER JOIN PRODTN_ORDER po WITH (NOLOCK) ON lo.POKey = po.POKey
    WHERE CONVERT(CHAR(8), lo.Cut_Date, 112) BETWEEN ? AND ?
      AND scg.NAME LIKE ?
    GROUP BY
        lo.Cut_Date,
        scg.NAME, scg.Description,
        po.StyleNo, po.PO_Name, po.PO_Dscrptn,
        po.PO_ETD, po.PO_Qty, po.Fty_Code, po.POKey   -- ← add POKey if not already implicit
    ORDER BY lo.Cut_Date, po.StyleNo, po.PO_Name",
            [str_replace('-', '', $fromDate), str_replace('-', '', $toDate), $factoryLike]
        );

        $cuttingProcessed = collect($cuttingData)->map(function ($row) {
            $row->PO_Dscrptn_Clean = trim(str_replace([';', ';;'], ' ', $row->PO_Dscrptn ?? ''));
            $row->PO_NAME_normalized = trim(preg_replace('/\s+/', ' ', strtoupper($row->PO_NAME ?? '')));
            return $row;
        });

        // ── Grouping (with normalized key for better matching) ───────────────
        $grouped = collect();

        // Supermarket first
        foreach ($smProcessed as $row) {
            $key = implode('|||', [
                trim(strtoupper($row->StyleNo ?? '')),
                $row->PO_NAME_normalized,
                trim($row->PO_Dscrptn_Clean ?? ''),
                (int)($row->PO_Qty ?? 0)
            ]);

            if (!$grouped->has($key)) {
                $grouped[$key] = (object) [
                    'StyleNo'     => $row->StyleNo ?? '',
                    'PO_NAME'     => $row->PO_NAME ?? '',
                    'Description' => $row->PO_Dscrptn_Clean ?? '',
                    'OrderQty'    => (int)($row->PO_Qty ?? 0),
                    'Date'        => $row->P_Time ?? '-',
                    'processes'   => [30 => null, 1 => null, 2 => null, 100 => null],
                    'cutting'     => null
                ];
            }

            $pNum = (int)($row->P_Number ?? 0);
            if (in_array($pNum, [30, 1, 2, 100])) {
                $grouped[$key]->processes[$pNum] = $row;
            }
        }

        // Merge cutting
        foreach ($cuttingProcessed as $row) {
            $key = implode('|||', [
                trim(strtoupper($row->StyleNo ?? '')),
                $row->PO_NAME_normalized,
                trim($row->PO_Dscrptn_Clean ?? ''),
                (int)($row->PO_Qty ?? 0)
            ]);

            if (!$grouped->has($key)) {
                $grouped[$key] = (object) [
                    'StyleNo'     => $row->StyleNo ?? '',
                    'PO_NAME'     => $row->PO_NAME ?? '',
                    'Description' => $row->PO_Dscrptn_Clean ?? '',
                    'OrderQty'    => (int)($row->PO_Qty ?? 0),
                    'Date'        => $row->Cut_Date ?? '-',
                    'processes'   => [30 => null, 1 => null, 2 => null, 100 => null],
                    'cutting'     => null
                ];
            }

            $grouped[$key]->cutting = $row;
        }

        $results = $grouped->values();

        // ── CSV Export (exact same format as original) ───────────────────────
        if ($request->query('export') === 'excel') {
            $filename = "GMS_3Processes_With_Cutting_{$fromDate}_to_{$toDate}.csv";

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];

            $callback = function () use ($results) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM

                fputcsv($file, [
                    'Date', 'Style', 'PO', 'Description', 'Order Qty',
                    'Cut Daily', 'Cut Total', 'Cut Remain', 'Cut %',
                    'P1_Daily', 'P1_Total', 'P1_Remain', 'P1_%',
                    'P2_Daily', 'P2_Total', 'P2_Remain', 'P2_%',
                    'P30_Daily', 'P30_Total', 'P30_Remain', 'P30_%',
                    'P100_Daily', 'P100_Total', 'P100_Remain', 'P100_%'
                ]);

                foreach ($results as $group) {
                    $qty = $group->OrderQty;
                    $rowData = [
                        $group->Date,
                        $group->StyleNo,
                        $group->PO_NAME,
                        $group->Description,
                        $qty,
                    ];

                    // Cutting
                    $cut = $group->cutting;
                    $rowData = array_merge($rowData, $cut ? [
                        (int)($cut->CUT_QTY ?? 0),
                        (int)($cut->TotalCutQty ?? 0),
                        (int)($cut->Remaining ?? 0),
                        $qty > 0 ? round($cut->TotalCutQty / $qty * 100, 1) : 0
                    ] : [0, 0, 0, 0]);

                    // Processes in header order: 1,2,30,100
                    foreach ([1, 2, 30, 100] as $pNum) {
                        $proc = $group->processes[$pNum] ?? null;
                        $rowData = array_merge($rowData, $proc ? [
                            (int)($proc->DAILY_TOTAL_SCAN ?? 0),
                            (int)($proc->GMS_TOTAL_SCAN ?? 0),
                            (int)($proc->GMS_TOTAL_SCAN - $qty ?? 0),
                            $qty > 0 ? round($proc->GMS_TOTAL_SCAN / $qty * 100, 1) : 0
                        ] : [0, 0, 0, 0]);
                    }

                    fputcsv($file, $rowData);
                }

                fclose($file);
            };

            return Response::stream($callback, 200, $headers);
        }

        // ── Render view ──────────────────────────────────────────────────────
        return view('reports.compare-progress.index', compact(
            'fromDate', 'toDate', 'ftyName', 'progressFilter', 'results'
        ));
    }
}
