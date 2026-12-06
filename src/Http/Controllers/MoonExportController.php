<?php

namespace MiningManager\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MiningManager\Http\Controllers\Concerns\GuardsDataExport;
use MiningManager\Services\Export\SimpleXlsx;
use MiningManager\Services\Moon\MoonExport;
use Seat\Web\Http\Controllers\Controller;

/**
 * The corporation's moons as a file: Excel, CSV or PDF.
 */
class MoonExportController extends Controller
{
    use GuardsDataExport;

    /**
     * The file pairs each structure with what its moon earns, which is the
     * corporation's business rather than a member's, and the people who run
     * the moons are the ones who need it. Admin is listed because the tiers
     * are inherited in the controllers, not the gate.
     */
    public const ABILITIES = [
        'mining-manager.director',
        'mining-manager.admin',
        'mining-manager.moon_manager',
    ];

    public const FORMATS = ['xlsx', 'csv', 'pdf'];

    public static function allowed(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny(self::ABILITIES);
    }

    public function export(Request $request, MoonExport $export)
    {
        if (!self::allowed()) {
            abort(403, trans('mining-manager::moons.export_no_access'));
        }

        if (!$this->dataExportIsAllowed()) {
            return $this->refuseDataExport($request);
        }

        $format = in_array($request->query('format'), self::FORMATS, true) ? $request->query('format') : 'xlsx';
        if ($format === 'xlsx' && !SimpleXlsx::available()) {
            $format = 'csv';
        }

        $data = $export->build($request->boolean('metenox'));

        if (!$data['corporation_id']) {
            return redirect()->back()->with('warning', trans('mining-manager::moons.export_no_owner'));
        }

        if (!$data['rows']) {
            return redirect()->back()->with('warning', trans('mining-manager::moons.export_no_moons'));
        }

        $filename = 'moons_' . Carbon::now()->format('Y-m-d_His') . '.' . $format;

        try {
            if ($format === 'pdf') {
                return \Barryvdh\DomPDF\Facade\Pdf::loadView('mining-manager::moon.pdf.export', ['data' => $data])
                    ->setPaper('A4', 'landscape')
                    ->download($filename);
            }

            $table = self::table($data);

            if ($format === 'xlsx') {
                $path = SimpleXlsx::write('Moons', $table['columns'], $table['rows']);

                return response()->download($path, $filename, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])->deleteFileAfterSend(true);
            }

            return response()->stream(function () use ($table) {
                $out = fopen('php://output', 'w');
                fputcsv($out, array_column($table['columns'], 'title'));
                foreach ($table['rows'] as $row) {
                    fputcsv($out, array_map([self::class, 'csvCell'], $row));
                }
                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        } catch (\Throwable $e) {
            Log::error('Mining Manager: moon export failed', ['format' => $format, 'error' => $e->getMessage()]);

            return redirect()->back()->with('error', trans('mining-manager::moons.export_failed'));
        }
    }

    /**
     * Columns and rows for the spreadsheet and the CSV. A Metenox's bay value
     * goes under the no-rig values, since no rig fits one.
     *
     * @return array{columns: array<int, array{title: string, type: string, width: int}>, rows: array<int, array<int, mixed>>}
     */
    public static function table(array $data): array
    {
        $text = SimpleXlsx::TEXT;
        $isk = SimpleXlsx::NUMBER;

        $columns = [
            ['title' => 'Region', 'type' => $text, 'width' => 18],
            ['title' => 'System', 'type' => $text, 'width' => 14],
            ['title' => 'Planet', 'type' => $text, 'width' => 16],
            ['title' => 'Moon', 'type' => $text, 'width' => 9],
            ['title' => 'Full moon name', 'type' => $text, 'width' => 26],
            ['title' => 'Structure', 'type' => $text, 'width' => 34],
            ['title' => 'Structure type', 'type' => $text, 'width' => 18],
            ['title' => 'Composition', 'type' => $text, 'width' => 60],
            ['title' => 'Yield rig fitted', 'type' => $text, 'width' => 14],
            ['title' => 'Fitted yield rig', 'type' => $text, 'width' => 38],
            ['title' => 'With-rig values use', 'type' => $text, 'width' => 48],
        ];
        foreach ($data['days'] as $days) {
            $columns[] = ['title' => "Refined value {$days}d, no rig (ISK)", 'type' => $isk, 'width' => 22];
        }
        foreach ($data['days'] as $days) {
            $columns[] = ['title' => "Refined value {$days}d, with rig (ISK)", 'type' => $isk, 'width' => 22];
        }
        if ($data['include_metenox']) {
            foreach ($data['days'] as $days) {
                $columns[] = ['title' => "Metenox fuel {$days}d (ISK)", 'type' => $isk, 'width' => 20];
            }
            foreach ($data['days'] as $days) {
                $columns[] = ['title' => "Metenox profit {$days}d after fuel (ISK)", 'type' => $isk, 'width' => 24];
            }
        }

        $rows = [];
        foreach ($data['rows'] as $row) {
            $rig = $row['rig'];
            $cells = [
                $row['region'],
                $row['system'],
                $row['planet'],
                $row['moon'],
                $row['moon_name'],
                $row['structure'],
                $row['structure_type'],
                self::compositionText($row),
                $rig ? ucfirst($rig['fitted']) : 'No rig fits',
                $rig['fitted_name'] ?? null,
                $rig ? $rig['valued_name'] . ($rig['assumed'] ? ' (assumed, none seen fitted)' : '') : null,
            ];
            foreach ($data['days'] as $days) {
                $cells[] = $row['value'][$days];
            }
            foreach ($data['days'] as $days) {
                $cells[] = $row['value_with_rig'][$days];
            }
            if ($data['include_metenox']) {
                foreach ($data['days'] as $days) {
                    $cells[] = $row['fuel'][$days];
                }
                foreach ($data['days'] as $days) {
                    $cells[] = $row['profit'][$days];
                }
            }
            $rows[] = $cells;
        }

        return ['columns' => $columns, 'rows' => $rows];
    }

    public static function compositionText(array $row): string
    {
        if (!$row['moon_id']) {
            return 'Moon not known';
        }
        if (!$row['scanned']) {
            return 'Not scanned';
        }

        return implode('; ', array_map(
            fn ($ore) => $ore['name'] . ' ' . rtrim(rtrim(number_format($ore['percent'], 1), '0'), '.') . '%',
            $row['composition']
        ));
    }

    /**
     * A spreadsheet opening a CSV runs a cell that starts like a formula, and
     * structure names are whatever their owner typed, so such a cell is
     * written as plain text.
     */
    public static function csvCell($value)
    {
        if (is_float($value)) {
            return sprintf('%.0f', $value);
        }
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
