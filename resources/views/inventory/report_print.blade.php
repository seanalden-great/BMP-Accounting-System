<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Stok & Gula Harian</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .company {
            font-size: 16px;
            font-weight: bold;
            color: #0f766e;
        }

        .title {
            font-size: 13px;
            font-weight: bold;
            text-align: right;
        }

        .meta {
            font-size: 10px;
            color: #475569;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
        }

        th {
            background-color: #0f766e;
            color: #fff;
            text-align: center;
            font-size: 9px;
            text-transform: uppercase;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: bold;
        }

        .tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
        }

        .sign-box {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            text-align: center;
            font-size: 10px;
        }

        .sign-col {
            width: 28%;
        }

        .sign-space {
            height: 45px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <button class="no-print" onclick="window.print()"
        style="margin-bottom: 12px; padding: 8px 14px; background: #0f766e; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
        🖨️ Cetak Laporan (PDF)
    </button>

    <div class="header">
        <div>
            <div class="company">PT. BERLIAN MANDIRI PERKASA</div>
            <div style="font-size: 10px; color: #64748b;">Sistem Informasi Inventori & Distribusi Gula</div>
        </div>
        <div class="title">LAPORAN STOK & MUTASI GULA HARIAN</div>
    </div>

    <div class="meta">
        <div>
            <b>Periode:</b> {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d
            {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }} &nbsp;|&nbsp;
            <b>Gudang:</b> {{ $selectedWarehouse ? $selectedWarehouse->name : 'Semua Gudang' }} &nbsp;|&nbsp;
            <b>Kategori/PG:</b> {{ $category ?: 'Semua' }}
        </div>
        <div><b>Dicetak:</b> {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    {{-- <table>
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 10%;">SKU</th>
                <th style="width: 20%;">Nama Barang</th>
                <th style="width: 11%;">Kategori / PG</th>
                <th style="width: 8%;">Satuan</th>
                <th style="width: 10%;">Masuk (Qty)</th>
                <th style="width: 10%;">Masuk (Ton)</th>
                <th style="width: 9%;">Keluar (Qty)</th>
                <th style="width: 9%;">Stok Akhir</th>
                <th style="width: 9%;">Status</th>
            </tr>
        </thead>
        @forelse($rows as $i => $r)
            @php
                $isEmpty = $r['current_stock'] <= 0;
                $isLow = $isEmpty || ($r['min_stock'] > 0 && $r['current_stock'] < $r['min_stock']);
            @endphp
            <tr style="{{ $isLow ? 'background-color: #fef2f2;' : '' }}">
                <td class="center">{{ $i + 1 }}</td>
                <td class="center bold">{{ $r['sku'] }}</td>
                <td class="bold">{{ $r['name'] }}</td>
                <td class="center">{{ $r['category'] }}</td>
                <td class="center">{{ $r['unit'] }}</td>
                <td class="right" style="color: #059669;">{{ number_format($r['qty_in'], 0, ',', '.') }}</td>
                <td class="right bold">{{ number_format($r['in_ton'], 2, ',', '.') }}</td>
                <td class="right" style="color: #dc2626;">{{ number_format($r['qty_out'], 0, ',', '.') }}</td>
                <td class="right bold" style="{{ $isLow ? 'color: #dc2626;' : '' }}">
                    {{ number_format($r['current_stock'], 0, ',', '.') }}</td>
                <td class="center bold" style="color: {{ $isEmpty ? '#dc2626' : ($isLow ? '#d97706' : '#059669') }};">
                    {{ $isEmpty ? 'HABIS' : ($isLow ? 'MENIPIS' : 'AMAN') }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="center" style="padding: 15px;">Tidak ada data.</td>
            </tr>
        @endforelse
        <tr class="tfoot">
            <td colspan="5" class="right">TOTAL KESELURUHAN</td>
            <td class="right">{{ number_format($totalInQty, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($totalInTon, 2, ',', '.') }} Ton</td>
            <td class="right">{{ number_format($totalOutQty, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($totalCurrentStock, 0, ',', '.') }}</td>
            <td class="center">-</td>
        </tr>
    </table> --}}

    <table>
        <thead>
            <tr>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 4%;">No</th>
                <th style="width: 9%;">SKU</th>
                <th style="width: 19%;">Nama Barang</th>
                <th style="width: 11%;">Kategori / PG</th>
                <th style="width: 7%;">Satuan</th>
                <th style="width: 9%;">Masuk (Qty)</th>
                <th style="width: 9%;">Masuk (Ton)</th>
                <th style="width: 8%;">Keluar (Qty)</th>
                <th style="width: 8%;">Stok Akhir</th>
                <th style="width: 7%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $r)
                @php
                    $isEmpty = $r['current_stock'] <= 0;
                    $isLow = $isEmpty || ($r['min_stock'] > 0 && $r['current_stock'] < $r['min_stock']);
                @endphp
                <tr style="{{ $isLow ? 'background-color: #fef2f2;' : '' }}">
                    <td class="center">{{ !empty($r['last_date']) ? \Carbon\Carbon::parse($r['last_date'])->format('d/m/Y') : '-' }}</td>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center bold">{{ $r['sku'] }}</td>
                    <td class="bold">{{ $r['name'] }}</td>
                    <td class="center">{{ $r['category'] }}</td>
                    <td class="center">{{ $r['unit'] }}</td>
                    <td class="right" style="color: #059669;">{{ number_format($r['qty_in'], 0, ',', '.') }}</td>
                    <td class="right bold">{{ number_format($r['in_ton'], 2, ',', '.') }}</td>
                    <td class="right" style="color: #dc2626;">{{ number_format($r['qty_out'], 0, ',', '.') }}</td>
                    <td class="right bold" style="{{ $isLow ? 'color: #dc2626;' : '' }}">
                        {{ number_format($r['current_stock'], 0, ',', '.') }}</td>
                    <td class="center bold" style="color: {{ $isEmpty ? '#dc2626' : ($isLow ? '#d97706' : '#059669') }};">
                        {{ $isEmpty ? 'HABIS' : ($isLow ? 'MENIPIS' : 'AMAN') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="center" style="padding: 15px;">Tidak ada data.</td>
                </tr>
            @endforelse
            <tr class="tfoot">
                <td colspan="6" class="right">TOTAL KESELURUHAN</td>
                <td class="right">{{ number_format($totalInQty, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($totalInTon, 2, ',', '.') }} Ton</td>
                <td class="right">{{ number_format($totalOutQty, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($totalCurrentStock, 0, ',', '.') }}</td>
                <td class="center">-</td>
            </tr>
        </tbody>
    </table>

    <div class="sign-box">
        <div class="sign-col">Dibuat Oleh,<div class="sign-space"></div>( Admin Gudang / Operasional )</div>
        <div class="sign-col">Diperiksa Oleh,<div class="sign-space"></div>( HEAD / SPV )</div>
        <div class="sign-col">Disetujui Oleh,<div class="sign-space"></div>( Direktur )</div>
    </div>
</body>

</html>
