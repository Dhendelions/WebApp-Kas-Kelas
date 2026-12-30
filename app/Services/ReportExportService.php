<?php

namespace App\Services;

use App\Models\Group;
use App\Models\GroupTransaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generates privacy-aware PDF and XLSX financial reports for KasKelas groups.
 */
class ReportExportService
{
    public function __construct(
        private readonly FinanceLedgerService $ledger
    ) {}

    /**
     * Build the authorized dataset for both preview counts and report generation.
     *
     * @param array<string, mixed> $params
     * @return array{
     *     group: Group,
     *     period: array{period_type: string, start: \Carbon\CarbonImmutable, end: \Carbon\CarbonImmutable, label: string, file_suffix: string},
     *     summary: array<string, mixed>,
     *     transactions: \Illuminate\Support\Collection<int, GroupTransaction>,
     *     is_admin: bool,
     *     exported_at: \Carbon\CarbonImmutable
     * }
     */
    public function buildReportData(Group $group, User $user, string $periodType, array $params = []): array
    {
        $period = $this->ledger->resolvePeriodRange($periodType, $params);
        $summary = $this->ledger->summaryForPeriod($group, $user, $period['start'], $period['end']);

        $transactions = $this->ledger->accessibleTransactionsQuery($group, $user)
            ->with('recorder:id,name')
            ->whereBetween('occurred_at', [$period['start'], $period['end']])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        return [
            'group' => $group,
            'period' => $period,
            'summary' => $summary,
            'transactions' => $transactions,
            'is_admin' => $group->isAdmin($user),
            'exported_at' => \Carbon\CarbonImmutable::now(),
        ];
    }

    public function buildFilename(Group $group, string $fileSuffix, string $extension): string
    {
        $cleanName = Str::of($group->name)
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9]+/', '_')
            ->trim('_')
            ->limit(40, '')
            ->toString();

        $cleanName = $cleanName !== '' ? $cleanName : 'Grup';

        return "KasKelas_{$cleanName}_Laporan_{$fileSuffix}.{$extension}";
    }

    /**
     * Stream an A4 PDF financial report (landscape when transactions exist for clean multi-column layout).
     *
     * @param array<string, mixed> $params
     */
    public function downloadPdf(Group $group, User $user, string $periodType, array $params = []): Response
    {
        $data = $this->buildReportData($group, $user, $periodType, $params);
        $orientation = $data['transactions']->isNotEmpty() ? 'landscape' : 'portrait';
        $filename = $this->buildFilename($group, $data['period']['file_suffix'], 'pdf');

        $pdf = Pdf::loadView('exports.finance-pdf', $data)
            ->setPaper('a4', $orientation);

        return $pdf->download($filename);
    }

    /**
     * Stream a structured 3-sheet XLSX workbook using OpenSpout (low memory, auto-filter, frozen headers, IDR formats).
     *
     * @param array<string, mixed> $params
     */
    public function downloadXlsx(Group $group, User $user, string $periodType, array $params = []): StreamedResponse
    {
        $data = $this->buildReportData($group, $user, $periodType, $params);
        $filename = $this->buildFilename($group, $data['period']['file_suffix'], 'xlsx');

        return response()->streamDownload(function () use ($data): void {
            $options = new Options();
            $writer = new Writer($options);
            $writer->openToFile('php://output');

            $headerStyle = (new Style())
                ->setFontBold()
                ->setFontSize(11)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor('087F5B');

            $subHeaderStyle = (new Style())
                ->setFontBold()
                ->setFontSize(11)
                ->setFontColor('17332D')
                ->setBackgroundColor('E6F4EF');

            $labelStyle = (new Style())
                ->setFontBold()
                ->setFontColor('17332D');

            $idrFormat = '"Rp "#,##0;[Red]"-Rp "#,##0;"-"';
            $idrStyle = (new Style())->setFormat($idrFormat);
            $idrBoldStyle = (new Style())->setFontBold()->setFormat($idrFormat);
            $dateStyle = (new Style())->setFormat('yyyy-mm-dd');

            // =================================================================
            // Sheet 1: Ringkasan
            // =================================================================
            $summarySheet = $writer->getCurrentSheet();
            $summarySheet->setName('Ringkasan');
            $summarySheet->setColumnWidth(28, 1);
            $summarySheet->setColumnWidth(36, 2);

            $writer->addRow(Row::fromValuesWithStyles([
                'KasKelas — Ringkasan Laporan Kas',
                '',
            ], $headerStyle));

            $writer->addRow(Row::fromValues(['Nama Grup', $data['group']->name]));
            $writer->addRow(Row::fromValues(['Periode Laporan', $data['period']['label']]));
            $writer->addRow(Row::fromValues(['Diekspor Pada', $data['exported_at']->format('Y-m-d H:i')]));
            $writer->addRow(Row::fromValues(['Cakupan Akses', $data['is_admin'] ? 'Admin (Semua Data Grup)' : 'Anggota (Data Publik Grup)']));
            $writer->addRow(Row::fromValues(['', '']));

            $summary = $data['summary'];
            if ($summary['can_view_summary']) {
                $writer->addRow(Row::fromValuesWithStyles(['Metrik Ringkasan', 'Nilai'], $subHeaderStyle));
                $writer->addRow(new Row([
                    Cell::fromValue('Saldo Awal Periode', $labelStyle),
                    Cell::fromValue((int) $summary['opening_balance'], $idrStyle),
                ]));
                $writer->addRow(new Row([
                    Cell::fromValue('Total Pemasukan', $labelStyle),
                    Cell::fromValue((int) $summary['total_income'], $idrStyle),
                ]));
                $writer->addRow(new Row([
                    Cell::fromValue('Total Pengeluaran', $labelStyle),
                    Cell::fromValue((int) $summary['total_expense'], $idrStyle),
                ]));
                $writer->addRow(new Row([
                    Cell::fromValue('Selisih (Surplus / Defisit)', $labelStyle),
                    Cell::fromValue((int) $summary['net_change'], $idrBoldStyle),
                ]));
                $writer->addRow(new Row([
                    Cell::fromValue('Saldo Akhir Periode', $labelStyle),
                    Cell::fromValue((int) $summary['closing_balance'], $idrBoldStyle),
                ]));
                $writer->addRow(new Row([
                    Cell::fromValue('Jumlah Transaksi Terakses', $labelStyle),
                    Cell::fromValue((int) $summary['transaction_count']),
                ]));
            } else {
                $writer->addRow(Row::fromValuesWithStyles(['Metrik Ringkasan', 'Status'], $subHeaderStyle));
                $writer->addRow(Row::fromValues(['Visibilitas Saldo Grup', 'Terbatas (Hanya Admin)']));
                $writer->addRow(Row::fromValues(['Jumlah Transaksi Publik', (int) $summary['transaction_count']]));
            }

            // =================================================================
            // Sheet 2: Transaksi (No merged cells, 1 row per tx, auto-filter, frozen header)
            // =================================================================
            $txSheet = $writer->addNewSheetAndMakeItCurrent();
            $txSheet->setName('Transaksi');
            $txSheet->setSheetView((new SheetView())->setFreezeRow(2));

            $txSheet->setColumnWidth(7, 1);
            $txSheet->setColumnWidth(13, 2);
            $txSheet->setColumnWidth(9, 3);
            $txSheet->setColumnWidth(14, 4);
            $txSheet->setColumnWidth(20, 5);
            $txSheet->setColumnWidth(36, 6);
            $txSheet->setColumnWidth(18, 7);
            $txSheet->setColumnWidth(18, 8);
            $txSheet->setColumnWidth(15, 9);
            $txSheet->setColumnWidth(22, 10);
            $txSheet->setColumnWidth(18, 11);

            $writer->addRow(Row::fromValuesWithStyles([
                'No.',
                'Tanggal',
                'Waktu',
                'Jenis',
                'Kategori',
                'Keterangan',
                'Pemasukan (IDR)',
                'Pengeluaran (IDR)',
                'Visibilitas',
                'Pencatat',
                'Referensi Bukti',
            ], $headerStyle));

            $txCount = $data['transactions']->count();
            foreach ($data['transactions'] as $index => $tx) {
                $incomeVal = $tx->isIncome() ? (int) $tx->amount_idr : 0;
                $expenseVal = $tx->isIncome() ? 0 : (int) $tx->amount_idr;
                $receiptRef = $tx->hasReceipt() ? 'Terlampir (Privat)' : 'Tidak ada';

                $writer->addRow(new Row([
                    Cell::fromValue($index + 1),
                    Cell::fromValue($tx->occurred_at->format('Y-m-d'), $dateStyle),
                    Cell::fromValue($tx->occurred_at->format('H:i')),
                    Cell::fromValue($tx->isIncome() ? 'Pemasukan' : 'Pengeluaran'),
                    Cell::fromValue($tx->category),
                    Cell::fromValue($tx->description),
                    Cell::fromValue($incomeVal, $idrStyle),
                    Cell::fromValue($expenseVal, $idrStyle),
                    Cell::fromValue($tx->visibilityLabel()),
                    Cell::fromValue($tx->recorder?->name ?? 'Admin'),
                    Cell::fromValue($receiptRef),
                ]));
            }

            $txSheet->setAutoFilter(new AutoFilter(0, 1, 10, max(1, $txCount + 1)));

            // =================================================================
            // Sheet 3: Rekap Harian (for monthly/weekly/multi-day exports)
            // =================================================================
            if ($data['period']['period_type'] !== 'daily' || ! empty($summary['daily_summary'])) {
                $dailySheet = $writer->addNewSheetAndMakeItCurrent();
                $dailySheet->setName('Rekap Harian');
                $dailySheet->setSheetView((new SheetView())->setFreezeRow(2));
                $dailySheet->setColumnWidth(14, 1);
                $dailySheet->setColumnWidth(20, 2);
                $dailySheet->setColumnWidth(20, 3);
                $dailySheet->setColumnWidth(20, 4);

                $writer->addRow(Row::fromValuesWithStyles([
                    'Tanggal',
                    'Pemasukan (IDR)',
                    'Pengeluaran (IDR)',
                    'Selisih Harian (IDR)',
                ], $headerStyle));

                foreach ($summary['daily_summary'] ?? [] as $day) {
                    $writer->addRow(new Row([
                        Cell::fromValue($day['date'], $dateStyle),
                        Cell::fromValue((int) $day['income'], $idrStyle),
                        Cell::fromValue((int) $day['expense'], $idrStyle),
                        Cell::fromValue((int) $day['net'], $idrBoldStyle),
                    ]));
                }
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
