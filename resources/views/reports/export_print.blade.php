<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { font-family: Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 16px; }
        .company { font-size: 17px; font-weight: bold; color: #1e3a8a; }
        .title { font-size: 13px; font-weight: bold; text-align: right; }
        .meta { font-size: 10px; color: #64748b; text-align: right; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background-color: #1e3a8a; color: #fff; font-size: 10px; text-transform: uppercase; }
        .section-row td { background-color: #f1f5f9; font-weight: bold; font-size: 11px; }
        .subtotal-row td { background-color: #f8fafc; font-weight: bold; }
        .grand-row td { background-color: #dcfce7; font-weight: bold; font-size: 12px; color: #14532d; }
        .grand-row-neg td { background-color: #fee2e2; font-weight: bold; font-size: 12px; color: #7f1d1d; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .sign-box { margin-top: 28px; display: flex; justify-content: space-between; text-align: center; font-size: 10px; }
        .sign-col { width: 30%; }
        .sign-space { height: 50px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    @php
        $fmt = fn($val) => $val < 0
            ? '(Rp ' . number_format(abs($val), 0, ',', '.') . ')'
            : 'Rp ' . number_format($val, 0, ',', '.');
    @endphp

    <button class="no-print" onclick="window.print()" style="margin-bottom: 14px; padding: 8px 14px; background: #1e3a8a; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
        🖨️ Cetak Laporan (PDF)
    </button>

    {{-- <div class="header">
        <div>
            <div class="company">PT. BERLIAN MANDIRI PERKASA</div>
            <div style="font-size: 10px; color: #64748b;">Laporan Keuangan Resmi Sistem ERP</div>
        </div>
        <div>
            <div class="title">{{ $reportTitle }}</div>
            <div class="meta">Dicetak pada: {{ $printDate }}</div>
        </div>
    </div> --}}

    <div class="header">
        <div>
            <div class="company">PT. BERLIAN MANDIRI PERKASA</div>
            <div style="font-size: 10px; color: #64748b;">Laporan Keuangan Resmi Sistem ERP</div>
        </div>
        <div>
            <div class="title">{{ $reportTitle }}</div>
            <div class="meta" style="font-weight: bold; color: #1e293b;">{{ $periodLabel ?? 'Semua Periode' }}</div>
            <div class="meta">Dicetak pada: {{ $printDate }}</div>
        </div>
    </div>

    @if ($reportType === 'profit-loss')
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">Kode</th>
                    <th style="width: 55%;">Nama Akun / Keterangan</th>
                    <th style="width: 30%; text-align: right;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-row"><td colspan="3">PENDAPATAN</td></tr>
                @forelse ($revenues as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="center">Tidak ada mutasi pendapatan.</td></tr>
                @endforelse
                <tr class="subtotal-row"><td colspan="2">Total Pendapatan</td><td class="right">{{ $fmt($totalRevenues) }}</td></tr>

                <tr class="section-row"><td colspan="3">HARGA POKOK PENJUALAN (HPP)</td></tr>
                @forelse ($cogs as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="center">Tidak ada mutasi HPP.</td></tr>
                @endforelse
                <tr class="subtotal-row"><td colspan="2">Total HPP</td><td class="right">{{ $fmt($totalCogs) }}</td></tr>
                <tr class="subtotal-row" style="background-color:#e2e8f0;"><td colspan="2">LABA KOTOR</td><td class="right">{{ $fmt($grossProfit) }}</td></tr>

                <tr class="section-row"><td colspan="3">BEBAN OPERASIONAL</td></tr>
                @forelse ($expenses as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="center">Tidak ada mutasi beban operasional.</td></tr>
                @endforelse
                <tr class="subtotal-row"><td colspan="2">Total Beban Operasional</td><td class="right">{{ $fmt($totalExpenses) }}</td></tr>

                <tr class="{{ $netProfit >= 0 ? 'grand-row' : 'grand-row-neg' }}">
                    <td colspan="2">LABA (RUGI) BERSIH</td>
                    <td class="right">{{ $fmt($netProfit) }}</td>
                </tr>
            </tbody>
        </table>

    @elseif ($reportType === 'balance-sheet')
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">Kode</th>
                    <th style="width: 55%;">AKTIVA (HARTA)</th>
                    <th style="width: 30%; text-align: right;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($assets as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @endforeach
                <tr class="grand-row"><td colspan="2">TOTAL AKTIVA</td><td class="right">{{ $fmt($totalAssets) }}</td></tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">Kode</th>
                    <th style="width: 55%;">PASIVA (KEWAJIBAN & MODAL)</th>
                    <th style="width: 30%; text-align: right;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-row"><td colspan="3">KEWAJIBAN (UTANG)</td></tr>
                @foreach ($liabilities as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @endforeach
                <tr class="subtotal-row"><td colspan="2">Total Kewajiban</td><td class="right">{{ $fmt($totalLiabilities) }}</td></tr>

                <tr class="section-row"><td colspan="3">MODAL EKUITAS</td></tr>
                @foreach ($equities as $a)
                    <tr><td class="center">{{ $a['code'] }}</td><td>{{ $a['name'] }}</td><td class="right">{{ $fmt($a['balance']) }}</td></tr>
                @endforeach
                <tr><td class="center">-</td><td class="bold">Laba Berjalan (Tahun Ini)</td><td class="right bold">{{ $fmt($netProfit) }}</td></tr>

                @php $isBalanced = round($totalAssets, 2) === round($liabilitiesAndEquity, 2); @endphp
                <tr class="{{ $isBalanced ? 'grand-row' : 'grand-row-neg' }}">
                    <td colspan="2">TOTAL PASIVA (KEWAJIBAN + MODAL)</td>
                    <td class="right">{{ $fmt($liabilitiesAndEquity) }}</td>
                </tr>
            </tbody>
        </table>

    @elseif ($reportType === 'cash-flow')
        <table>
            <thead>
                <tr>
                    <th style="width: 12%;">Arus</th>
                    <th style="width: 58%;">Uraian Aktivitas Arus Kas</th>
                    <th style="width: 30%; text-align: right;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-row"><td colspan="3">ARUS KAS DARI AKTIVITAS OPERASI</td></tr>
                <tr><td class="center">IN</td><td>Penerimaan Kas dari Pelanggan &amp; Pendapatan Lain</td><td class="right">{{ $fmt($cashFlowData['operating_in']) }}</td></tr>
                <tr><td class="center">OUT</td><td>Pembayaran Kas ke Pemasok &amp; Biaya Operasional</td><td class="right">{{ $fmt(-$cashFlowData['operating_out']) }}</td></tr>
                <tr class="subtotal-row"><td colspan="2">Kas Bersih dari Aktivitas Operasi</td><td class="right">{{ $fmt($netOperating) }}</td></tr>

                <tr class="section-row"><td colspan="3">ARUS KAS DARI AKTIVITAS INVESTASI</td></tr>
                <tr><td class="center">IN</td><td>Penerimaan dari Penjualan Aset Tetap</td><td class="right">{{ $fmt($cashFlowData['investing_in']) }}</td></tr>
                <tr><td class="center">OUT</td><td>Pembayaran untuk Pembelian Aset Tetap Baru</td><td class="right">{{ $fmt(-$cashFlowData['investing_out']) }}</td></tr>
                <tr class="subtotal-row"><td colspan="2">Kas Bersih untuk Aktivitas Investasi</td><td class="right">{{ $fmt($netInvesting) }}</td></tr>

                <tr class="section-row"><td colspan="3">ARUS KAS DARI AKTIVITAS PENDANAAN</td></tr>
                <tr><td class="center">IN</td><td>Penerimaan dari Setoran Modal / Pinjaman Bank</td><td class="right">{{ $fmt($cashFlowData['financing_in']) }}</td></tr>
                <tr><td class="center">OUT</td><td>Pembayaran Dividen / Pelunasan Hutang Bank</td><td class="right">{{ $fmt(-$cashFlowData['financing_out']) }}</td></tr>
                <tr class="subtotal-row"><td colspan="2">Kas Bersih dari Aktivitas Pendanaan</td><td class="right">{{ $fmt($netFinancing) }}</td></tr>

                <tr class="{{ $netCashIncrease >= 0 ? 'grand-row' : 'grand-row-neg' }}">
                    <td colspan="2">KENAIKAN (PENURUNAN) KAS BERSIH</td>
                    <td class="right">{{ $fmt($netCashIncrease) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="sign-box">
        <div class="sign-col">Dibuat Oleh,<div class="sign-space"></div>( Accounting / Admin )</div>
        <div class="sign-col">Diperiksa Oleh,<div class="sign-space"></div>( HEAD / SPV )</div>
        <div class="sign-col">Disetujui Oleh,<div class="sign-space"></div>( Direktur )</div>
    </div>
</body>
</html>
