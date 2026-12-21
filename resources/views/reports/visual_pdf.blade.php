<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Visual Report</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
        }
        .page-break {
            page-break-after: always;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid black;
            padding: 4px;
        }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }

        .header-info { margin-bottom: 10px; }
        .header-info td { border: none; padding: 2px; font-size: 11px; font-weight: bold;}
    </style>
</head>
<body>

    @include('reports.partials.visual_pages')

</body>
</html>
