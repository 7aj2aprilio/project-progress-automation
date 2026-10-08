<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Preview Import BoQ : {{ $project->name }}
        </h2>
    </x-slot>

    @php $rupiah = fn ($value) => 'Rp ' . number_format($value, 0, ',', '.'); @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900" x-data="{ priceSet: {{ $table['default_price_set'] }} }">

                    <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                        <div class="text-sm text-gray-600">
                            <div><span class="font-semibold text-gray-800">File:</span> {{ $import['filename'] }}</div>
                            <div><span class="font-semibold text-gray-800">Sheet:</span> {{ $table['sheet'] }}</div>
                            <div><span class="font-semibold text-gray-800">Pekerjaan:</span> {{ $table['title'] }}</div>
                            <div><span class="font-semibold text-gray-800">Terbaca:</span> {{ $table['item_count'] }} item pekerjaan, {{ count($table['skipped']) }} baris dilewati</div>
                        </div>

                        <form action="{{ route('boq-import.confirm', [$project, $token]) }}" method="POST" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="table" value="{{ $tableIndex }}">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Kolom harga</label>
                                <select name="price_set" x-model.number="priceSet" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach($table['price_sets'] as $index => $set)
                                        <option value="{{ $index }}">{{ $set['label'] }} — {{ $rupiah($set['total']) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
                                Simpan ke BoQ
                            </button>
                            <button type="submit" form="boq-import-cancel" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300">
                                Batal
                            </button>
                        </form>
                        <form id="boq-import-cancel" action="{{ route('boq-import.cancel', [$project, $token]) }}" method="POST">
                            @csrf @method('DELETE')
                        </form>
                    </div>

                    @if(count($import['tables']) > 1)
                        <div class="mb-4 px-4 py-3 bg-indigo-50 border border-indigo-200 rounded-lg text-sm">
                            <div class="font-semibold text-indigo-900 mb-2">File ini berisi {{ count($import['tables']) }} pekerjaan. Pilih satu untuk proyek ini:</div>
                            <div class="flex flex-col gap-1">
                                @foreach($import['tables'] as $index => $option)
                                    <a href="{{ route('boq-import.preview', [$project, $token, 'table' => $index]) }}"
                                       class="{{ $index === $tableIndex ? 'font-bold text-indigo-700' : 'text-indigo-600 hover:underline' }}">
                                        {{ $index === $tableIndex ? '●' : '○' }} {{ $option['title'] }}
                                        <span class="font-normal text-gray-500">({{ $option['sheet'] }}, {{ $option['item_count'] }} item)</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @if($existingCount > 0)
                        <div class="mb-4 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-sm">
                            Proyek ini sudah punya BoQ ({{ $existingCount }} baris). Jika disimpan, BoQ lama dihapus dan diganti hasil import ini.
                        </div>
                    @endif

                    @include('weekly_reports.partials.boq-import-rows', ['table' => $table])

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
