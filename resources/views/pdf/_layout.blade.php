@php
    $logoPath = public_path('images/triple_one_care_130px.png');
    $logoEmbed = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Triple One Care report' }}</title>
    <style>
        @page { margin: 110px 0 70px 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.45;
        }

        /* Letterhead header (fixed, repeats every page) */
        .lh-header {
            position: fixed;
            top: -110px;
            left: 0;
            right: 0;
            height: 110px;
        }
        .lh-header .yellow-bar {
            height: 14px;
            background: #f9c81d;
            width: 30%;
        }
        .lh-header .gray-strip {
            background: #f5f5f7;
            height: 28px;
            margin-top: 12px;
        }
        .lh-header .logo-wrap {
            position: absolute;
            top: 0;
            right: 32px;
            width: 110px;
            text-align: right;
        }
        .lh-header .logo-wrap img { width: 100px; height: auto; }

        /* Letterhead footer (fixed, repeats every page) */
        .lh-footer {
            position: fixed;
            bottom: -70px;
            left: 0;
            right: 0;
            height: 70px;
        }
        .lh-footer .footer-text {
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #2a2769;
            padding: 12px 0 8px 0;
            letter-spacing: 0.3px;
        }
        .lh-footer .yellow-bar {
            height: 14px;
            background: #f9c81d;
            width: 100%;
        }

        /* Content frame */
        .page { padding: 0 36px; }

        /* Document title block */
        .doc-title {
            margin: 4px 0 18px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #f9c81d;
        }
        .doc-title .eyebrow {
            font-size: 9px;
            letter-spacing: 1.8px;
            color: #f9c81d;
            text-transform: uppercase;
            font-weight: bold;
        }
        .doc-title h1 {
            margin: 4px 0 0 0;
            color: #2a2769;
            font-size: 19px;
            font-weight: bold;
            letter-spacing: 0.2px;
        }
        .doc-title .meta {
            font-size: 10px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* Section heading */
        h2 {
            font-size: 11px;
            font-weight: bold;
            color: #2a2769;
            margin: 18px 0 8px 0;
            padding: 0 0 4px 0;
            border-bottom: 2px solid #f9c81d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Key-value table */
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.kv td { padding: 5px 8px; vertical-align: top; }
        table.kv td:first-child {
            color: #6b7280;
            width: 32%;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        table.kv td:last-child { color: #1f2937; }

        /* List table */
        table.list { font-size: 10px; }
        table.list thead th {
            background: #2a2769;
            color: #ffffff;
            text-align: left;
            padding: 8px 10px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: bold;
            border: 0;
        }
        table.list tbody td {
            padding: 7px 10px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        table.list tbody tr:nth-child(even) td { background: #fafafa; }
        table.list td.center, table.list th.center { text-align: center; }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-gray    { background: #e5e7eb; color: #374151; }

        /* Notes block */
        .notes-body {
            background: #fafafa;
            border: 1px solid #e5e7eb;
            border-left: 3px solid #f9c81d;
            padding: 10px 12px;
            color: #1f2937;
            font-size: 11px;
            white-space: pre-wrap;
        }

        /* Photos */
        .photos { margin-top: 8px; }
        .photos img {
            max-width: 240px;
            max-height: 180px;
            margin: 4px;
            border: 1px solid #e5e7eb;
            padding: 3px;
            background: #fff;
        }
    </style>
</head>
<body>
    <div class="lh-header">
        <div class="yellow-bar"></div>
        <div class="gray-strip"></div>
        @if ($logoEmbed)
            <div class="logo-wrap">
                <img src="{{ $logoEmbed }}" alt="Triple One Care">
            </div>
        @endif
    </div>

    <div class="lh-footer">
        <div class="footer-text">
            www.tripleonecare.nz &nbsp;|&nbsp; info@tripleonecare.nz &nbsp;|&nbsp; 0800 487 475
        </div>
        <div class="yellow-bar"></div>
    </div>

    <div class="page">
        <div class="doc-title">
            <div class="eyebrow">Triple One Care</div>
            <h1>{{ $title ?? 'Report' }}</h1>
            <div class="meta">Generated {{ now()->format('d M Y H:i') }} NZT</div>
        </div>

        @yield('content')
    </div>
</body>
</html>
