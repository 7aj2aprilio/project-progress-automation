<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Time Schedule - {{ $project->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            color: #333;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #777;
            padding: 4px;
            word-wrap: break-word;
        }
        th {
            background-color: #f0f0f0;
            text-align: center;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .pl-2 { padding-left: 10px; }
        .pl-4 { padding-left: 20px; }
        
        .main-work { background-color: #e5e7eb; font-weight: bold; }
        .sub-work { font-weight: bold; }
        .item-work { color: #4b5563; }
        
        .col-task { width: 28%; }
        .col-bobot { width: 5%; }
        
        /* Cell colors */
        .cell-active { background-color: #10b981; }
        .cell-empty { background-color: transparent; }
    </style>
</head>
<body>
    <h2>Time Schedule<br>{{ $project->name }}</h2>
    
    <table>
        <thead>
            <tr>
                <th rowspan="2" class="col-task">PROJECT MANAGEMENT</th>
                <th rowspan="2" class="col-bobot">BOBOT</th>
                @foreach($projectMonths as $month)
                    <th colspan="{{ $month['weeks_count'] }}">{{ $month['name'] }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach($projectMonths as $month)
                    @foreach($month['visible_weeks'] ?? range(1, $month['weeks_count']) as $w)
                        <th>W{{ $w }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($workItems as $main)
                {{-- Main Work --}}
                <tr class="main-work">
                    <td class="text-left">{{ $main->name }}</td>
                    <td class="text-right">{{ number_format($main->base_bobot, 2, ',', '.') }}%</td>
                    @foreach($projectMonths as $month)
                        @foreach($month['visible_weeks'] ?? range(1, $month['weeks_count']) as $w)
                            <td class="text-center @if(in_array($main->id.'_'.$month['key'].'_'.$w, $ganttData)) cell-active @endif"></td>
                        @endforeach
                    @endforeach
                </tr>

                @foreach($main->children as $sub)
                    @if($sub->type === 'sub')
                        {{-- Sub Work --}}
                        <tr class="sub-work">
                            <td class="text-left pl-2">{{ $sub->name }}</td>
                            <td class="text-right">{{ number_format($sub->base_bobot, 2, ',', '.') }}%</td>
                            @foreach($projectMonths as $month)
                                @foreach($month['visible_weeks'] ?? range(1, $month['weeks_count']) as $w)
                                    <td class="text-center @if(in_array($sub->id.'_'.$month['key'].'_'.$w, $ganttData)) cell-active @endif"></td>
                                @endforeach
                            @endforeach
                        </tr>

                        @foreach($sub->children as $item)
                            {{-- Item Work --}}
                            <tr class="item-work">
                                <td class="text-left pl-4">- {{ $item->name }}</td>
                                <td class="text-right">{{ number_format($item->base_bobot, 2, ',', '.') }}%</td>
                                @foreach($projectMonths as $month)
                                    @foreach($month['visible_weeks'] ?? range(1, $month['weeks_count']) as $w)
                                        <td class="text-center @if(in_array($item->id.'_'.$month['key'].'_'.$w, $ganttData)) cell-active @endif"></td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @endforeach
                    @else
                        {{-- Direct Item Work --}}
                        <tr class="item-work">
                            <td class="text-left pl-2">- {{ $sub->name }}</td>
                            <td class="text-right">{{ number_format($sub->base_bobot, 2, ',', '.') }}%</td>
                            @foreach($projectMonths as $month)
                                @foreach($month['visible_weeks'] ?? range(1, $month['weeks_count']) as $w)
                                    <td class="text-center @if(in_array($sub->id.'_'.$month['key'].'_'.$w, $ganttData)) cell-active @endif"></td>
                                @endforeach
                            @endforeach
                        </tr>
                    @endif
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>
</html>
