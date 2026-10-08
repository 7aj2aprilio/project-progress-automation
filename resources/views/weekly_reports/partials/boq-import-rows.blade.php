{{-- Tabel hasil baca satu BoQ. Butuh $table dan variabel Alpine `priceSet` di scope induk. --}}
@php $rupiah = fn ($value) => 'Rp ' . number_format($value, 0, ',', '.'); @endphp

<div class="bg-white border rounded-lg overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Baris Excel</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Work Item</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Volume</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Price</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($table['rows'] as $row)
                @if($row['type'] === 'main')
                    <tr class="bg-gray-50 font-semibold">
                        <td class="px-4 py-3 text-gray-400">{{ $row['row'] }}</td>
                        <td class="px-4 py-3" colspan="5">{{ $row['name'] }}</td>
                    </tr>
                @elseif($row['type'] === 'sub')
                    <tr class="bg-white font-medium">
                        <td class="px-4 py-3 text-gray-400">{{ $row['row'] }}</td>
                        <td class="px-4 py-3 pl-8" colspan="5">{{ $row['name'] }}</td>
                    </tr>
                @else
                    <tr class="bg-white text-sm text-gray-600">
                        <td class="px-4 py-2 text-gray-400">{{ $row['row'] }}</td>
                        <td class="px-4 py-2 pl-12">{{ $row['name'] }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($row['volume'], 2, ',', '.') }}</td>
                        <td class="px-4 py-2">{{ $row['unit'] }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            @foreach($row['prices'] as $index => $price)
                                <span x-show="priceSet === {{ $index }}">{{ $rupiah($price['price']) }}</span>
                            @endforeach
                        </td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            @foreach($row['prices'] as $index => $price)
                                <span x-show="priceSet === {{ $index }}">{{ $rupiah($price['total']) }}</span>
                            @endforeach
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
        <tfoot class="bg-gray-100 font-bold border-t-2 border-gray-300">
            <tr>
                <td colspan="5" class="px-4 py-4 text-right uppercase tracking-wider text-slate-800">Total Work Overall</td>
                <td class="px-4 py-4 text-right text-indigo-700 text-lg whitespace-nowrap">
                    @foreach($table['price_sets'] as $index => $set)
                        <span x-show="priceSet === {{ $index }}">{{ $rupiah($set['total']) }}</span>
                    @endforeach
                </td>
            </tr>
        </tfoot>
    </table>
</div>

@if(count($table['skipped']) > 0)
    <details class="mt-4">
        <summary class="cursor-pointer text-sm font-semibold text-gray-700">
            Baris yang dilewati ({{ count($table['skipped']) }})
        </summary>
        <table class="mt-3 min-w-full divide-y divide-gray-200 border rounded-lg text-sm text-gray-600">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Baris Excel</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Isi</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($table['skipped'] as $skipped)
                    <tr>
                        <td class="px-4 py-2 text-gray-400">{{ $skipped['row'] }}</td>
                        <td class="px-4 py-2">{{ \Illuminate\Support\Str::limit($skipped['text'], 120) }}</td>
                        <td class="px-4 py-2">{{ $skipped['reason'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
@endif
