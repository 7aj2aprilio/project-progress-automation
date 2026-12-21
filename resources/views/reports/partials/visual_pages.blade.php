@php
    $visualsList = $weeklyReport->visuals()->orderBy('position')->get();
    $visualChunks = $visualsList->chunk(8);
    if ($visualChunks->isEmpty()) {
        $visualChunks = collect([collect([])]); // Ensure at least one page if no visuals
    }
@endphp

@foreach($visualChunks as $pageIndex => $chunk)
    @if($pageIndex > 0)
        <div class="page-break"></div>
    @endif
    <div>
        <table class="header-info" style="border: 1px solid black; width: 100%; margin-bottom: 20px;">
            <tr>
                <td colspan="4" class="text-center font-bold" style="border: 1px solid black; font-size: 14px;">VISUAL REPORT {{ $pageIndex > 0 ? '(Continued ' . $pageIndex . ')' : '' }}</td>
            </tr>
            <tr>
                <td colspan="2" style="border: 1px solid black; font-weight: bold;">
                    {{ strtoupper($project->name) }}
                </td>
                <td style="border: 1px solid black; width: 15%;">WEEK :</td>
                <td style="border: 1px solid black; width: 15%; text-align: center; font-weight: bold;">{{ $weeklyReport->week_number }}</td>
            </tr>
            <tr>
                <td style="width: 15%;">LOCATION</td>
                <td>: {{ $project->information->lokasi_project ?? '-' }}</td>
                <td colspan="2" rowspan="2" style="border: 1px solid black;">
                    {{ $weeklyReport->start_date->format('d F Y') }}<br>
                    {{ $weeklyReport->end_date->format('d F Y') }}
                </td>
            </tr>
            <tr>
                <td>YEAR</td>
                <td>: {{ $weeklyReport->start_date->format('Y') }}</td>
            </tr>
        </table>

        <!-- Visual Grid 4x2 (Dynamic). Sizes follow contoh.pdf: 2:1 photo, 6.4mm column gap, 3.8mm row gap.
             Photos are pre-cropped to 2:1 (VisualImageCropper), so they fill the box exactly. -->
        <table style="border: none; width: 169.4mm; margin: 0 auto;">
            @php $rows = $chunk->chunk(2); @endphp
            @foreach($rows as $row)
                <tr>
                    @foreach($row->values() as $col => $v)
                        @if($col == 1)
                            <td style="border: none; padding: 0; width: 6.4mm;"></td>
                        @endif
                        <td style="border: none; padding: 0 0 3.8mm 0; width: 81.5mm; text-align: center; vertical-align: top;">
                            <div style="border: 2px solid black;">
                                <div style="height: 40.2mm; overflow: hidden;">
                                    @if($v->image_path && file_exists(public_path($v->image_path)))
                                        <img src="{{ public_path($v->image_path) }}" style="display: block; width: 100%; height: 40.2mm;">
                                    @endif
                                </div>
                                <div style="height: 6.5mm; line-height: 6.5mm; font-weight: bold; font-size: 8px; overflow: hidden;">
                                    {{ $v->title }}
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($row->count() == 1)
                        <td style="border: none; padding: 0; width: 6.4mm;"></td>
                        <td style="border: none; padding: 0; width: 81.5mm;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    </div>
@endforeach
