<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Preview Import Proyek dari Excel
        </h2>
    </x-slot>

    @php $rupiah = fn ($value) => 'Rp ' . number_format($value, 0, ',', '.'); @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                        <div class="text-sm text-gray-600">
                            <div><span class="font-semibold text-gray-800">File:</span> {{ $import['filename'] }}</div>
                            <div><span class="font-semibold text-gray-800">Terbaca:</span> {{ count($import['tables']) }} pekerjaan. Tiap pekerjaan yang dicentang jadi 1 proyek baru beserta BoQ-nya.</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="submit" form="boq-import-confirm" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
                                Buat Proyek
                            </button>
                            <button type="submit" form="boq-import-cancel" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300">
                                Batal
                            </button>
                        </div>
                    </div>

                    @if(session('error') || $errors->any())
                        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                            {{ session('error') ?? $errors->first() }}
                        </div>
                    @endif

                    <form id="boq-import-cancel" action="{{ route('boq-import.cancel-new', $token) }}" method="POST">
                        @csrf @method('DELETE')
                    </form>

                    <form id="boq-import-confirm" action="{{ route('boq-import.confirm-new', $token) }}" method="POST" class="flex flex-col gap-4">
                        @csrf
                        @foreach($import['tables'] as $index => $table)
                            @php $duplicate = in_array($table['title'], $existingNames); @endphp
                            {{-- Input pekerjaan yang tidak dicentang di-disable supaya tidak terkirim. --}}
                            <div class="border rounded-lg p-4"
                                 x-data="{ selected: {{ $duplicate ? 'false' : 'true' }}, open: false, priceSet: {{ $table['default_price_set'] }} }"
                                 :class="selected ? 'border-indigo-300' : 'border-gray-200 bg-gray-50'">
                                <div class="flex flex-wrap items-end gap-4">
                                    <label class="flex items-center gap-2 pb-2">
                                        <input type="checkbox" x-model="selected" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-sm font-semibold text-gray-700">Buat</span>
                                    </label>
                                    <div class="flex-1 min-w-[16rem]">
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Nama proyek</label>
                                        <input type="text" name="tables[{{ $index }}][name]" value="{{ old("tables.$index.name", $table['title']) }}" maxlength="255" required
                                               :disabled="!selected"
                                               class="block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100 disabled:text-gray-400">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Kolom harga</label>
                                        <select name="tables[{{ $index }}][price_set]" x-model.number="priceSet" :disabled="!selected"
                                                class="rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100 disabled:text-gray-400">
                                            @foreach($table['price_sets'] as $setIndex => $set)
                                                <option value="{{ $setIndex }}">{{ $set['label'] }} — {{ $rupiah($set['total']) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-1 text-sm text-gray-600">
                                    <span><span class="font-semibold text-gray-800">Sheet:</span> {{ $table['sheet'] }} (baris {{ $table['header_row'] }})</span>
                                    <span><span class="font-semibold text-gray-800">Lokasi:</span> {{ $table['location'] ?? '-' }}</span>
                                    <span><span class="font-semibold text-gray-800">Item:</span> {{ $table['item_count'] }}</span>
                                    <span><span class="font-semibold text-gray-800">Dilewati:</span> {{ count($table['skipped']) }} baris</span>
                                    <button type="button" @click="open = !open" class="text-indigo-600 font-semibold hover:underline" x-text="open ? 'Tutup rincian' : 'Lihat rincian BoQ'"></button>
                                </div>

                                @if($duplicate)
                                    <div class="mt-3 px-3 py-2 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-sm">
                                        Proyek dengan nama ini sudah ada. Centang "Buat" jika tetap ingin membuat proyek baru.
                                    </div>
                                @endif

                                <div x-show="open" x-cloak class="mt-4">
                                    @include('weekly_reports.partials.boq-import-rows', ['table' => $table])
                                </div>
                            </div>
                        @endforeach
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
