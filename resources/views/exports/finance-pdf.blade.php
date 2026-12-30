<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kas — {{ $group->name }}</title>
    <style>
        @page {
            margin: 16mm 14mm 18mm 14mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #17332D;
            margin: 0;
            padding: 0;
        }

        .header {
            border-bottom: 2px solid #087F5B;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #087F5B;
        }

        .title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 2px;
            color: #17332D;
        }

        .meta {
            font-size: 9px;
            color: #60736D;
            text-align: right;
            line-height: 1.5;
        }

        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }

        .summary-card {
            border: 1px solid #DCE5E1;
            background-color: #F5F8F7;
            border-radius: 6px;
            padding: 7px 9px;
            vertical-align: top;
        }

        .summary-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #60736D;
            font-weight: bold;
        }

        .summary-value {
            font-size: 11px;
            font-weight: bold;
            margin-top: 3px;
            color: #17332D;
        }

        .income {
            color: #087F5B;
        }

        .expense {
            color: #C2413B;
        }

        table.tx-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.tx-table thead {
            display: table-header-group;
        }

        table.tx-table th {
            background-color: #087F5B;
            color: #FFFFFF;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            border: 1px solid #087F5B;
        }

        table.tx-table td {
            font-size: 8.5px;
            padding: 5px;
            border: 1px solid #DCE5E1;
            vertical-align: top;
            word-wrap: break-word;
        }

        table.tx-table tbody tr:nth-child(even) {
            background-color: #F7FAF9;
        }

        .num {
            text-align: right !important;
            white-space: nowrap;
        }

        .center {
            text-align: center !important;
        }

        .empty-box {
            border: 1px dashed #DCE5E1;
            background-color: #F5F8F7;
            padding: 20px;
            text-align: center;
            color: #60736D;
            font-size: 10.5px;
            border-radius: 6px;
        }

        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            height: 10mm;
            font-size: 8px;
            color: #60736D;
            border-top: 1px solid #DCE5E1;
            padding-top: 4px;
        }

        .page-number:after {
            content: "Halaman " counter(page) " dari " counter(pages);
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="vertical-align: top;">
                    <div class="brand">KasKelas</div>
                    <div class="title">Laporan Keuangan Grup: {{ $group->name }}</div>
                </td>
                <td class="meta">
                    <div><strong>Periode:</strong> {{ $period['label'] }}</div>
                    <div><strong>Diekspor:</strong> {{ $exported_at->format('d/m/Y H:i') }}</div>
                    <div><strong>Akses:</strong> {{ $is_admin ? 'Admin (Semua Data)' : 'Anggota (Publik Grup)' }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if ($summary['can_view_summary'])
        <table class="summary-grid">
            <tr>
                <td class="summary-card">
                    <div class="summary-label">Saldo Awal</div>
                    <div class="summary-value">{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['opening_balance']) }}</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Total Pemasukan</div>
                    <div class="summary-value income">{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['total_income']) }}</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Total Pengeluaran</div>
                    <div class="summary-value expense">{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['total_expense']) }}</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Saldo Akhir</div>
                    <div class="summary-value">{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['closing_balance']) }}</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Transaksi</div>
                    <div class="summary-value">{{ $summary['transaction_count'] }} catatan</div>
                </td>
            </tr>
        </table>
    @else
        <div class="summary-card" style="margin-bottom: 12px;">
            <div class="summary-label">Ringkasan Saldo</div>
            <div class="summary-value">Terbatas (Hanya Admin) — Menampilkan {{ $summary['transaction_count'] }} transaksi publik</div>
        </div>
    @endif

    @if ($transactions->isEmpty())
        <div class="empty-box">
            <strong>Tidak ada transaksi pada periode ini.</strong>
            <div style="margin-top: 4px;">Ringkasan pemasukan dan pengeluaran tercatat nol untuk periode yang dipilih.</div>
        </div>
    @else
        <table class="tx-table">
            <thead>
                <tr>
                    <th style="width: 4%;" class="center">No.</th>
                    <th style="width: 12%;">Tanggal &amp; Waktu</th>
                    <th style="width: 9%;">Jenis</th>
                    <th style="width: 12%;">Kategori</th>
                    <th style="width: 24%;">Keterangan</th>
                    <th style="width: 11%;" class="num">Pemasukan</th>
                    <th style="width: 11%;" class="num">Pengeluaran</th>
                    <th style="width: 8%;">Visibilitas</th>
                    <th style="width: 9%;">Pencatat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $idx => $tx)
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td>{{ $tx->occurred_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $tx->isIncome() ? 'Pemasukan' : 'Pengeluaran' }}</td>
                        <td>{{ $tx->category }}</td>
                        <td>{{ $tx->description }}</td>
                        <td class="num income">{{ $tx->isIncome() ? \App\Services\FinanceLedgerService::formatIdr($tx->amount_idr) : '-' }}</td>
                        <td class="num expense">{{ ! $tx->isIncome() ? \App\Services\FinanceLedgerService::formatIdr($tx->amount_idr) : '-' }}</td>
                        <td>{{ $tx->visibilityLabel() }}</td>
                        <td>{{ $tx->recorder?->name ?? 'Admin' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>Laporan ini dihasilkan secara otomatis oleh sistem KasKelas.</td>
                <td style="text-align: right;" class="page-number"></td>
            </tr>
        </table>
    </div>
</body>
</html>
