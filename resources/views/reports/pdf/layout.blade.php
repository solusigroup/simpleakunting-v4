<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@yield('title', 'Laporan Keuangan')</title>
    <style>
        @page {
            margin: 18mm 15mm 22mm 15mm;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi Korporasi */
        .header-section {
            display: table;
            width: 100%;
            margin-bottom: 6px;
            padding-bottom: 10px;
        }

        .header-logo {
            display: table-cell;
            width: 68px;
            vertical-align: middle;
        }

        .header-logo img {
            max-height: 58px;
            max-width: 58px;
            border-radius: 6px;
        }

        .header-logo-fallback {
            width: 54px;
            height: 54px;
            background-color: #0f172a;
            border: 2px solid #f59e0b;
            border-radius: 8px;
            text-align: center;
            line-height: 50px;
            color: #f59e0b;
            font-size: 20pt;
            font-weight: bold;
        }

        .header-info {
            display: table-cell;
            vertical-align: middle;
            text-align: left;
            padding-left: 12px;
        }

        .company-name {
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
            letter-spacing: 0.3px;
        }

        .company-details {
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.35;
        }

        .header-badge-box {
            display: table-cell;
            width: 150px;
            vertical-align: top;
            text-align: right;
        }

        .kop-badge {
            display: inline-block;
            background-color: #0f172a;
            color: #f59e0b;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            padding: 3px 9px;
            border-radius: 4px;
            border: 1px solid #f59e0b;
            text-transform: uppercase;
        }

        .kop-date {
            font-size: 7.5pt;
            color: #64748b;
            margin-top: 5px;
        }

        .kop-divider {
            border-top: 2px solid #0f172a;
            margin-bottom: 2px;
        }

        .kop-divider-sub {
            border-top: 1px solid #cbd5e1;
            margin-bottom: 16px;
        }

        /* Report Title Block */
        .report-title {
            text-align: center;
            margin: 10px 0 18px 0;
            padding: 12px 16px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #0f172a;
            border-radius: 6px;
        }

        .report-title h1 {
            font-size: 14.5pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 4px 0;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .report-title h2 {
            font-size: 9.5pt;
            font-weight: normal;
            color: #475569;
            margin: 0 0 6px 0;
        }

        .report-title .period {
            display: inline-block;
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 3px 12px;
            border-radius: 12px;
            margin: 2px 0 0 0;
        }

        /* Table Styles */
        .financial-table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
            font-size: 9pt;
        }

        .financial-table thead tr {
            background-color: #0f172a;
            color: #ffffff;
        }

        .financial-table thead th {
            padding: 8px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border: 1px solid #0f172a;
        }

        .financial-table thead th.amount-col {
            text-align: right;
        }

        .financial-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .financial-table tbody td {
            padding: 6px 8px;
            border: 0.5pt solid #e2e8f0;
            color: #1e293b;
        }

        .financial-table tbody td.code {
            width: 15%;
            font-family: 'Courier New', monospace;
            font-size: 8.5pt;
            color: #475569;
        }

        .financial-table tbody td.account-name {
            width: 55%;
        }

        .financial-table tbody td.amount {
            width: 30%;
            text-align: right;
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        /* Section Headers */
        .section-header {
            background-color: #f1f5f9 !important;
            border-top: 1.5pt solid #0f172a !important;
            border-bottom: 1pt solid #cbd5e1 !important;
        }

        .section-header td {
            font-weight: bold;
            font-size: 9.5pt;
            padding: 7px 8px !important;
            color: #0f172a;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        /* Subtotal Rows */
        .subtotal-row {
            background-color: #f8fafc !important;
            border-top: 1pt solid #94a3b8 !important;
            border-bottom: 1pt solid #cbd5e1 !important;
        }

        .subtotal-row td {
            font-weight: bold;
            padding: 7px 8px !important;
            color: #0f172a;
        }

        /* Grand Total */
        .grand-total-row {
            background-color: #0f172a !important;
            color: #ffffff !important;
            border-top: 2px solid #f59e0b !important;
            border-bottom: 2px solid #f59e0b !important;
        }

        .grand-total-row td {
            font-weight: bold;
            font-size: 10pt;
            padding: 9px 8px !important;
            color: #ffffff !important;
            border-color: #0f172a !important;
        }

        /* Negative & Positive Values */
        .negative {
            color: #dc2626;
        }

        .positive {
            color: #059669;
        }

        /* Signature Section */
        .signature-section {
            margin-top: 28px;
            padding-top: 12px;
            page-break-inside: avoid;
        }

        .signature-location {
            text-align: right;
            margin-bottom: 14px;
            font-size: 9pt;
            color: #334155;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 10px 16px;
            border: none;
        }

        .signature-role {
            font-size: 9pt;
            font-weight: normal;
            color: #475569;
            margin-bottom: 2px;
        }

        .signature-title {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 48px;
        }

        .signature-line {
            border-bottom: 1px solid #0f172a;
            width: 65%;
            margin: 0 auto 4px auto;
        }

        .signature-name {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }

        .signature-position {
            font-size: 8.5pt;
            color: #64748b;
        }

        /* Footer */
        .report-footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 7.5pt;
            color: #64748b;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 6px;
        }

        /* Page Numbers */
        .page-number:before {
            content: counter(page);
        }

        .page-total:before {
            content: counter(pages);
        }

        /* Comparative Tables */
        .comparative-table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
            font-size: 8.5pt;
        }

        .comparative-table thead tr.header-row-1 th {
            background-color: #0f172a;
            color: #ffffff;
            padding: 7px 6px;
            border: 1px solid #0f172a;
            text-align: center;
            text-transform: uppercase;
            font-size: 8pt;
        }

        .comparative-table thead tr.header-row-2 th {
            background-color: #1e293b;
            color: #f8fafc;
            padding: 5px 6px;
            border: 1px solid #334155;
            font-size: 8pt;
        }

        .comparative-table tbody td {
            padding: 5px 6px;
            border: 0.5pt solid #e2e8f0;
        }

        .comparative-table tbody td.variance-positive {
            color: #059669;
            font-weight: bold;
        }

        .comparative-table tbody td.variance-negative {
            color: #dc2626;
            font-weight: bold;
        }

        /* Summary Box */
        .summary-box {
            border: 1px solid #cbd5e1;
            border-left: 4px solid #f59e0b;
            border-radius: 4px;
            padding: 12px 14px;
            margin: 18px 0;
            background-color: #f8fafc;
            page-break-inside: avoid;
        }

        .summary-box h3 {
            font-size: 10pt;
            margin: 0 0 8px 0;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .summary-box p {
            margin: 4px 0;
            font-size: 9pt;
            color: #334155;
        }
    </style>
</head>
<body>
    @include('reports.pdf.partials.header')

    <div class="report-title">
        @yield('report-title')
    </div>

    <div class="report-content">
        @yield('content')
    </div>

    @yield('summary')

    @include('reports.pdf.partials.signature')

    <div class="report-footer">
        Halaman <span class="page-number"></span> dari <span class="page-total"></span>
        &nbsp;&bull;&nbsp;
        Dicetak: {{ $timestamp ?? now()->format('d M Y H:i') }} WIB
        &nbsp;&bull;&nbsp;
        SimpleAkunting V4 &bull; Standar SAK-EP
    </div>
</body>
</html>
