<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Weekly Report No {{ $weeklyReport->week_number }} : {{ $project->name }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('weekly-reports.download-pdf', $weeklyReport) }}" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold hover:bg-emerald-700">
                    Print PDF
                </a>
                <a href="{{ route('weekly-reports.project-dashboard', ['project' => $project->id, 'tab' => 'weekly_reports']) }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12" x-data="{ activeTab: new URLSearchParams(window.location.search).get('tab') || @js(old('_tab', 'progress')) }"
         x-init="$watch('activeTab', t => { const u = new URL(window.location); u.searchParams.set('tab', t); history.replaceState(null, '', u) })">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="mb-4">
                <nav class="flex space-x-4 border-b">
                    <button @click="activeTab = 'progress'" :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'progress' }" class="px-3 py-2 border-b-2 border-transparent font-medium text-sm">
                        Input Progress
                    </button>
                    <button @click="activeTab = 'visual'" :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'visual' }" class="px-3 py-2 border-b-2 border-transparent font-medium text-sm">
                        Visual Report
                    </button>
                </nav>
            </div>

            <!-- Menampilkan Pesan Error / Sukses -->
            @if ($errors->any())
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
                    <strong class="font-bold">There is an error:</strong>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Tab Progress -->
            <div x-show="activeTab === 'progress'" class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('weekly-reports.update', $weeklyReport) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th rowspan="2" class="px-4 py-2 border text-xs text-center font-medium">NO</th>
                                    <th rowspan="2" class="px-4 py-2 border text-xs text-left font-medium">WORK ITEM</th>
                                    <th rowspan="2" class="px-4 py-2 border text-xs text-center font-medium">WEIGHT (%)</th>
                                    <th colspan="2" class="px-4 py-2 border text-xs text-center font-medium">UP TO THIS WEEK</th>
                                </tr>
                                <tr>
                                    <th class="px-4 py-2 border text-xs text-center font-medium bg-indigo-50 text-indigo-700">ACHIEVEMENT (%)<br>(Input)</th>
                                    <th class="px-4 py-2 border text-xs text-center font-medium">WEIGHT (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($workItems as $mainIndex => $mainItem)
                                    @php
                                        $mBobot = $mainItem->base_bobot;
                                        $mBobotSD = 0;
                                        foreach($mainItem->children as $child) {
                                            if ($child->type === 'sub') {
                                                foreach($child->children as $c) {
                                                    $mBobotSD += ($c->base_bobot * ($progresses[$c->id] ?? 0)) / 100;
                                                }
                                            } else {
                                                $mBobotSD += ($child->base_bobot * ($progresses[$child->id] ?? 0)) / 100;
                                            }
                                        }
                                    @endphp
                                    @php
                                        $mainClasses = $mainIndex > 0 ? 'border-t-4 border-t-slate-300' : '';
                                    @endphp
                                    <tr class="bg-gray-100 font-bold">
                                        <td class="px-4 py-2 border {{ $mainClasses }} text-center">{{ App\Helpers\FormatHelper::romawi($mainIndex + 1) }}</td>
                                        <td class="px-4 py-2 border {{ $mainClasses }}">{{ $mainItem->name }}</td>
                                        <td class="px-4 py-2 border {{ $mainClasses }} text-right">{{ number_format($mBobot, 2) }}</td>
                                        <td class="px-4 py-2 border {{ $mainClasses }} text-right bg-indigo-50"></td>
                                        <td class="px-4 py-2 border {{ $mainClasses }} text-right">{{ number_format($mBobotSD, 2) }}</td>
                                    </tr>
                                    @foreach($mainItem->children as $subIndex => $subItem)
                                        @if($subItem->type === 'sub')
                                            @php
                                                $sBobotSD = 0;
                                                foreach($subItem->children as $c) {
                                                    $sBobotSD += ($c->base_bobot * ($progresses[$c->id] ?? 0)) / 100;
                                                }
                                            @endphp
                                            @php
                                                $subClasses = $subIndex > 0 ? 'border-t-[3px] border-t-slate-200' : '';
                                            @endphp
                                            <tr class="font-semibold bg-gray-50">
                                                <td class="px-4 py-2 border {{ $subClasses }} text-center"></td>
                                                <td class="px-4 py-2 border {{ $subClasses }} pl-8">{{ $subItem->name }}</td>
                                                <td class="px-4 py-2 border {{ $subClasses }} text-right">{{ number_format($subItem->base_bobot, 2) }}</td>
                                                <td class="px-4 py-2 border {{ $subClasses }} text-right bg-indigo-50"></td>
                                                <td class="px-4 py-2 border {{ $subClasses }} text-right">{{ number_format($sBobotSD, 2) }}</td>
                                            </tr>
                                            @foreach($subItem->children as $itemIndex => $item)
                                                <tr>
                                                    <td class="px-4 py-2 border text-center">{{ $itemIndex + 1 }}</td>
                                                    <td class="px-4 py-2 border pl-12">{{ $item->name }}</td>
                                                    <td class="px-4 py-2 border text-right" id="bobot_{{ $item->id }}">{{ number_format($item->base_bobot, 2) }}</td>
                                                    <td class="px-4 py-2 border">
                                                        @php
                                                            $prevProgress = $previousProgresses[$item->id] ?? 0;
                                                            $currProgress = old('progress.' . $item->id, $progresses[$item->id] ?? $prevProgress);
                                                            $isComplete = $prevProgress >= 100;
                                                        @endphp
                                                        @if($isComplete)
                                                            <input type="number" name="progress[{{ $item->id }}]" value="100" readonly class="w-full border-gray-200 bg-gray-100 text-gray-500 rounded text-right shadow-sm cursor-not-allowed" title="Already 100% in previous week">
                                                        @else
                                                            <input type="number" step="0.01" min="{{ $prevProgress }}" max="100" name="progress[{{ $item->id }}]" value="{{ $currProgress > 0 ? round($currProgress, 2) : '' }}" class="w-full border-gray-300 rounded text-right shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-2 border text-right bg-gray-50">
                                                        {{ number_format(($progresses[$item->id] ?? 0) / 100 * $item->base_bobot, 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td class="px-4 py-2 border text-center">{{ $subIndex + 1 }}</td>
                                                <td class="px-4 py-2 border pl-8">{{ $subItem->name }}</td>
                                                <td class="px-4 py-2 border text-right" id="bobot_{{ $subItem->id }}">{{ number_format($subItem->base_bobot, 2) }}</td>
                                                <td class="px-4 py-2 border">
                                                    @php
                                                        $prevProgress = $previousProgresses[$subItem->id] ?? 0;
                                                        $currProgress = old('progress.' . $subItem->id, $progresses[$subItem->id] ?? $prevProgress);
                                                        $isComplete = $prevProgress >= 100;
                                                    @endphp
                                                    @if($isComplete)
                                                        <input type="number" name="progress[{{ $subItem->id }}]" value="100" readonly class="w-full border-gray-200 bg-gray-100 text-gray-500 rounded text-right shadow-sm cursor-not-allowed" title="Already 100% in previous week">
                                                    @else
                                                        <input type="number" step="0.01" min="{{ $prevProgress }}" max="100" name="progress[{{ $subItem->id }}]" value="{{ $currProgress > 0 ? round($currProgress, 2) : '' }}" class="w-full border-gray-300 rounded text-right shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                    @endif
                                                </td>
                                                <td class="px-4 py-2 border text-right bg-gray-50">
                                                    {{ number_format(($progresses[$subItem->id] ?? 0) / 100 * $subItem->base_bobot, 2) }}
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex justify-end">
                        @if(auth()->user()->canEdit())
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow">Save Progress</button>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tab Visual -->
            <div x-show="activeTab === 'visual'" class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6" x-cloak>
                <div class="mb-4 flex justify-end">
                    <a href="{{ route('weekly-reports.download-visual-pdf', $weeklyReport) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold hover:bg-emerald-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"></path></svg>
                        Download Visual Report (PDF)
                    </a>
                </div>
                <form action="{{ route('weekly-reports.visuals.store', $weeklyReport) }}" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="_tab" value="visual">
                    @csrf

                    @if(auth()->user()->canEdit())
                        <!-- Bulk Upload Section -->
                        <div class="mb-6"
                             x-data="{
                                 items: [],
                                 dragging: false,
                                 dragDepth: 0,
                                 warning: '',
                                 max: 20,
                                 maxSize: 5 * 1024 * 1024,
                                 addFiles(fileList) {
                                     const skipped = [];
                                     for (const f of Array.from(fileList)) {
                                         if (!['image/jpeg', 'image/png', 'image/gif'].includes(f.type)) { skipped.push(f.name + ' (format harus JPG/PNG/GIF)'); continue; }
                                         if (f.size > this.maxSize) { skipped.push(f.name + ' (> 5MB)'); continue; }
                                         if (this.items.some(i => i.file.name === f.name && i.file.size === f.size && i.file.lastModified === f.lastModified)) { skipped.push(f.name + ' (sudah dipilih)'); continue; }
                                         if (this.items.length >= this.max) { skipped.push(f.name + ' (melebihi 20 foto)'); continue; }
                                         this.items.push({ id: Date.now() + Math.random(), file: f, url: URL.createObjectURL(f), crop: null, preview: null });
                                     }
                                     this.warning = skipped.length ? 'Dilewati: ' + skipped.join(', ') : '';
                                     this.sync();
                                 },
                                 remove(index) {
                                     URL.revokeObjectURL(this.items[index].url);
                                     this.items.splice(index, 1);
                                     this.sync();
                                 },
                                 clearAll() {
                                     this.items.forEach(i => URL.revokeObjectURL(i.url));
                                     this.items = [];
                                     this.warning = '';
                                     this.sync();
                                 },
                                 sync() {
                                     const dt = new DataTransfer();
                                     this.items.forEach(i => dt.items.add(i.file));
                                     this.$refs.bulkInput.files = dt.files;
                                 },
                                 onDrop(e) {
                                     this.dragging = false;
                                     this.dragDepth = 0;
                                     this.addFiles(e.dataTransfer.files);
                                 },
                                 edit(item) {
                                     this.$dispatch('open-photo-editor', {
                                         src: item.url,
                                         data: item.crop,
                                         onSave: (crop, preview) => { item.crop = crop; item.preview = preview; },
                                     });
                                 }
                             }">
                            <h4 class="font-bold text-gray-700 mb-1">Upload Banyak Foto Sekaligus</h4>
                            <p class="text-xs text-gray-500 mb-3">Seret &amp; lepas foto ke kotak di bawah atau klik untuk memilih (maks. 20 foto per upload, 5MB per foto). Foto yang dipilih akan ditambahkan, bukan mengganti. Keterangan bisa diisi setelah foto ter-upload.</p>

                            {{-- Real input stays hidden; its FileList is rebuilt from `items` on every change --}}
                            <input type="file" name="bulk_visual_images[]" accept="image/*" multiple x-ref="bulkInput" class="hidden">
                            {{-- One crop per file, same order as the FileList; empty = auto center crop --}}
                            <template x-for="item in items" :key="item.id">
                                <input type="hidden" name="bulk_visual_crops[]" :value="item.crop ? JSON.stringify(item.crop) : ''">
                            </template>
                            <input type="file" accept="image/jpeg,image/png,image/gif" multiple x-ref="picker" class="hidden"
                                   @change="addFiles($event.target.files); $event.target.value = ''">

                            <div @click="$refs.picker.click()"
                                 @dragenter.prevent="dragDepth++; dragging = true"
                                 @dragover.prevent="dragging = true"
                                 @dragleave.prevent="if (--dragDepth <= 0) { dragDepth = 0; dragging = false }"
                                 @drop.prevent="onDrop($event)"
                                 :class="dragging
                                     ? 'border-emerald-500 bg-emerald-100 scale-[1.02] shadow-lg ring-4 ring-emerald-200'
                                     : 'border-emerald-300 bg-emerald-50 hover:border-emerald-400 hover:bg-emerald-100/60'"
                                 class="cursor-pointer p-6 border-2 border-dashed rounded-lg text-center transition-all duration-200 ease-out select-none">
                                <svg :class="dragging ? 'animate-bounce text-emerald-600' : 'text-emerald-400'"
                                     class="mx-auto h-10 w-10 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                </svg>
                                <p class="mt-2 text-sm font-semibold" :class="dragging ? 'text-emerald-700' : 'text-gray-600'"
                                   x-text="dragging ? 'Lepaskan foto di sini...' : 'Seret & lepas foto di sini, atau klik untuk memilih'"></p>
                                <p class="text-xs text-gray-400 mt-1">JPG, PNG, GIF &middot; maks. 5MB per foto</p>
                            </div>

                            <p x-show="warning" x-text="warning" class="mt-2 text-sm text-red-600 font-semibold"></p>

                            <div x-show="items.length" class="mt-3 grid grid-cols-3 md:grid-cols-6 gap-2">
                                <template x-for="(item, index) in items" :key="item.id">
                                    <div class="relative transition duration-200 ease-out opacity-0 scale-90"
                                         x-init="requestAnimationFrame(() => $el.classList.remove('opacity-0', 'scale-90'))">
                                        <img :src="item.preview || item.url" :title="item.file.name" style="aspect-ratio: 2 / 1;" class="w-full object-cover rounded border">
                                        <button type="button" @click.stop="edit(item)"
                                                class="mt-1 w-full text-xs font-semibold rounded border border-indigo-300 text-indigo-700 bg-white hover:bg-indigo-50 py-0.5"
                                                x-text="item.crop ? '✓ Diatur' : 'Atur Foto'"></button>
                                        <button type="button" @click.stop="remove(index)" title="Batalkan foto ini"
                                                class="absolute -top-2 -right-2 bg-red-600 text-white rounded-full w-6 h-6 flex items-center justify-center shadow hover:bg-red-700">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div x-show="items.length" class="mt-2 flex items-center justify-between text-xs text-gray-600">
                                <span><span x-text="items.length"></span>/20 foto dipilih. Foto yang tidak diatur akan di-crop tengah otomatis. Klik "Upload Visual" untuk menyimpan.</span>
                                <button type="button" @click="clearAll()" class="text-red-600 font-semibold hover:underline">Hapus semua pilihan</button>
                            </div>
                        </div>
                    @endif

                    <!-- Logo Upload Section -->
                    <div class="mb-6 p-4 border rounded-lg bg-gray-50">
                        <h4 class="font-bold text-gray-700 mb-2">Report Logo (Left Cover)</h4>
                        <div class="flex items-start gap-4">
                            @if($weeklyReport->logo_left_path)
                                <div class="relative">
                                    <img src="{{ asset($weeklyReport->logo_left_path) }}" alt="Logo" class="h-16 object-contain bg-white p-1 border rounded shadow-sm">
                                    <label class="block mt-2 text-sm text-red-600 font-semibold cursor-pointer">
                                        <input type="checkbox" name="delete_logo" value="1" class="rounded border-red-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                                        Delete Logo
                                    </label>
                                </div>
                            @endif
                            <div class="flex-1">
                                <label class="block text-xs text-gray-500 mb-1">{{ $weeklyReport->logo_left_path ? 'Change Logo:' : 'Upload Logo:' }}</label>
                                <input type="file" name="logo_left" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            </div>
                        </div>
                    </div>

                    <div x-data="{
                             newVisuals: [],
                             orderStatus: '',
                             relabel() {
                                 document.querySelectorAll('[data-visual-label]').forEach((l, i) => l.textContent = 'Visual ' + (i + 1));
                             },
                             async saveOrder() {
                                 const ids = Array.from(this.$refs.grid.querySelectorAll('[data-visual-id]')).map(el => +el.dataset.visualId);
                                 this.relabel();
                                 this.orderStatus = 'saving';
                                 try {
                                     const res = await fetch('{{ route('weekly-reports.visuals.reorder', $weeklyReport) }}', {
                                         method: 'POST',
                                         headers: {
                                             'Content-Type': 'application/json',
                                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                             'Accept': 'application/json',
                                         },
                                         body: JSON.stringify({ ids }),
                                     });
                                     if (!res.ok) throw new Error();
                                     this.orderStatus = 'saved';
                                 } catch (e) {
                                     this.orderStatus = 'error';
                                 }
                             }
                         }" class="space-y-6">
                        @if(auth()->user()->canEdit() && $weeklyReport->visuals()->count() > 1)
                            <p class="text-xs text-gray-500 -mb-3">
                                Geser kartu lewat ikon <span class="font-bold">⠿</span> untuk mengubah urutan foto di PDF.
                                <span x-show="orderStatus === 'saving'" class="text-gray-500">Menyimpan urutan...</span>
                                <span x-show="orderStatus === 'saved'" class="text-emerald-600">✓ Urutan tersimpan</span>
                                <span x-show="orderStatus === 'error'" class="text-red-600">Gagal menyimpan urutan, coba lagi</span>
                            </p>
                        @endif
                        <div x-ref="grid" class="grid grid-cols-1 md:grid-cols-2 gap-6"
                             @if(auth()->user()->canEdit())
                                 x-init="window.Sortable && Sortable.create($el, { draggable: '[data-visual-id]', handle: '[data-drag-handle]', animation: 150, ghostClass: 'opacity-50', onEnd: (e) => { if (e.oldIndex !== e.newIndex) saveOrder() } })"
                             @endif>
                            @foreach($weeklyReport->visuals()->orderBy('position')->get() as $index => $visual)
                                <div id="visual-card-{{ $visual->id }}" data-visual-id="{{ $visual->id }}" class="border p-4 rounded-lg bg-white shadow-sm transition-all duration-300"
                                     x-data="{
                                         photoUrl: @js(asset($visual->image_path)),
                                         cropping: false,
                                         editPhoto() {
                                             this.$dispatch('open-photo-editor', {
                                                 src: @js(asset($visual->original_path ?: $visual->image_path)),
                                                 data: this.cropData,
                                                 onSave: (crop) => this.saveCrop(crop),
                                             });
                                         },
                                         cropData: @js($visual->crop_data),
                                         async saveCrop(crop) {
                                             this.cropping = true;
                                             try {
                                                 const res = await fetch('{{ route('weekly-visuals.crop', $visual) }}', {
                                                     method: 'POST',
                                                     headers: {
                                                         'Content-Type': 'application/json',
                                                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                         'Accept': 'application/json',
                                                     },
                                                     body: JSON.stringify(crop),
                                                 });
                                                 if (!res.ok) throw new Error();
                                                 this.photoUrl = (await res.json()).image_url;
                                                 this.cropData = crop;
                                             } catch (e) {
                                                 alert('Gagal menyimpan foto. Silakan coba lagi.');
                                             }
                                             this.cropping = false;
                                         },
                                         deleting: false,
                                         async deleteVisual() {
                                             if (!confirm('Hapus foto ini? Foto akan langsung terhapus permanen.')) return;
                                             this.deleting = true;
                                             try {
                                                 const res = await fetch('{{ route('weekly-visuals.destroy', $visual) }}', {
                                                     method: 'DELETE',
                                                     headers: {
                                                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                         'Accept': 'application/json',
                                                     },
                                                 });
                                                 if (!res.ok) throw new Error();
                                                 const card = document.getElementById('visual-card-{{ $visual->id }}');
                                                 card.classList.add('opacity-0', 'scale-95');
                                                 setTimeout(() => {
                                                     card.remove();
                                                     document.querySelectorAll('[data-visual-label]').forEach((l, i) => l.textContent = 'Visual ' + (i + 1));
                                                 }, 300);
                                             } catch (e) {
                                                 this.deleting = false;
                                                 alert('Gagal menghapus foto. Silakan coba lagi.');
                                             }
                                         }
                                     }"
                                     :class="deleting && 'pointer-events-none opacity-60'">
                                    <input type="hidden" name="existing_visual_ids[]" value="{{ $visual->id }}">
                                    <div class="flex justify-between items-center mb-2">
                                        <div class="flex items-center gap-2">
                                            @if(auth()->user()->canEdit())
                                                <span data-drag-handle title="Geser untuk mengubah urutan" class="text-gray-400 hover:text-gray-700 text-lg leading-none select-none" style="cursor: grab;">⠿</span>
                                            @endif
                                            <label data-visual-label class="block text-sm font-medium text-gray-700">Visual {{ $index + 1 }}</label>
                                        </div>
                                        @if(auth()->user()->canEdit())
                                            <div class="flex items-center gap-4">
                                                <button type="button" @click="editPhoto()" :disabled="cropping" class="inline-flex items-center text-sm text-indigo-600 font-semibold hover:text-indigo-800">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                    <span x-text="cropping ? 'Menyimpan...' : 'Atur Foto'"></span>
                                                </button>
                                                <button type="button" @click="deleteVisual()" class="inline-flex items-center text-sm text-red-600 font-semibold hover:text-red-800">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                    <span x-text="deleting ? 'Menghapus...' : 'Delete'"></span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        {{-- Same 2:1 ratio as the PDF box, so this is exactly what gets printed --}}
                                        <img :src="photoUrl" src="{{ asset($visual->image_path) }}" alt="Preview" style="aspect-ratio: 2 / 1;" class="w-full object-cover rounded border"
                                             :class="cropping && 'opacity-50'">
                                    </div>
                                    <div class="space-y-2">
                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">Change Image (Optional):</label>
                                            <input type="file" name="existing_visual_images[{{ $visual->id }}]" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                        </div>
                                        <div x-data="{
                                                 status: '',
                                                 timer: null,
                                                 last: @js($visual->title ?? ''),
                                                 queue(value) {
                                                     clearTimeout(this.timer);
                                                     this.status = 'typing';
                                                     this.timer = setTimeout(() => this.save(value), 800);
                                                 },
                                                 async save(value) {
                                                     clearTimeout(this.timer);
                                                     if (value === this.last) { this.status = this.status === 'typing' ? '' : this.status; return; }
                                                     this.status = 'saving';
                                                     try {
                                                         const res = await fetch('{{ route('weekly-visuals.update-title', $visual) }}', {
                                                             method: 'PATCH',
                                                             headers: {
                                                                 'Content-Type': 'application/json',
                                                                 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                                 'Accept': 'application/json',
                                                             },
                                                             body: JSON.stringify({ title: value }),
                                                         });
                                                         if (!res.ok) throw new Error();
                                                         this.last = value;
                                                         this.status = 'saved';
                                                     } catch (e) {
                                                         this.status = 'error';
                                                     }
                                                 }
                                             }">
                                            <input type="text" name="existing_visual_titles[{{ $visual->id }}]" value="{{ $visual->title }}" placeholder="Image Title"
                                                   @if(auth()->user()->canEdit())
                                                       @input="queue($event.target.value)" @blur="save($event.target.value)" @keydown.enter.prevent="save($event.target.value)"
                                                   @else
                                                       readonly
                                                   @endif
                                                   class="w-full border-gray-300 rounded shadow-sm text-sm">
                                            <p class="mt-1 h-4 text-xs">
                                                <span x-show="status === 'typing'" class="text-gray-400">Mengetik...</span>
                                                <span x-show="status === 'saving'" class="text-gray-500">Menyimpan...</span>
                                                <span x-show="status === 'saved'" class="text-emerald-600">✓ Tersimpan</span>
                                                <span x-show="status === 'error'" class="text-red-600">Gagal menyimpan, coba lagi</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <template x-for="(item, index) in newVisuals" :key="item.id">
                                <div class="border p-4 rounded-lg bg-gray-50 border-dashed border-2 border-indigo-300 relative">
                                    <button type="button" @click="newVisuals.splice(index, 1)" class="absolute top-2 right-2 text-red-500 hover:text-red-700">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">New Visual</label>
                                    <div class="space-y-3">
                                        <div>
                                            <input type="file" :name="`new_visual_images[${item.id}]`" accept="image/*" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                                        </div>
                                        <div>
                                            <input type="text" :name="`new_visual_titles[${item.id}]`" placeholder="Image Title" class="w-full border-gray-300 rounded shadow-sm text-sm">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        @if(auth()->user()->canEdit())
                            <div class="mt-4">
                                <button type="button" @click="newVisuals.push({ id: Date.now() })" class="inline-flex items-center px-4 py-2 bg-white border border-indigo-300 rounded-lg text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Add New Visual
                                </button>
                            </div>
                        @endif
                    </div>
                    <div class="mt-4 flex justify-end">
                        @if(auth()->user()->canEdit())
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700">Upload Visual</button>
                        @endif
                    </div>
                </form>

                @if(auth()->user()->canEdit())
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
                    <script>
                        // Photo editor popup: drag to move, scroll/pinch or buttons to zoom, rotate 90°.
                        // The box is locked to 2:1, the same ratio as the Visual Report PDF box.
                        window.photoEditor = function () {
                            let cropper = null; // kept outside Alpine state; a reactive proxy breaks Cropper
                            return {
                                show: false,
                                onSave: null,
                                open(detail) {
                                    this.onSave = detail.onSave;
                                    this.show = true;
                                    this.$nextTick(() => {
                                        const img = this.$refs.img;
                                        if (cropper) cropper.destroy();
                                        img.src = detail.src;
                                        cropper = new Cropper(img, {
                                            aspectRatio: 2,
                                            viewMode: 1,
                                            dragMode: 'move',
                                            autoCropArea: 1,
                                            checkOrientation: false, // browser already applies EXIF orientation, as the server does
                                            toggleDragModeOnDblclick: false,
                                            data: detail.data || undefined,
                                        });
                                    });
                                },
                                zoom(r) { cropper && cropper.zoom(r); },
                                rotate(d) { cropper && cropper.rotate(d); },
                                reset() { cropper && cropper.reset(); },
                                close() {
                                    this.show = false;
                                    if (cropper) { cropper.destroy(); cropper = null; }
                                },
                                save() {
                                    if (!cropper) return;
                                    const d = cropper.getData(true);
                                    const preview = cropper.getCroppedCanvas({ width: 400, height: 200 }).toDataURL('image/jpeg', 0.8);
                                    this.onSave && this.onSave({ x: d.x, y: d.y, width: d.width, height: d.height, rotate: d.rotate }, preview);
                                    this.close();
                                },
                            };
                        };
                    </script>

                    <div x-data="photoEditor()" x-show="show" x-cloak
                         @open-photo-editor.window="open($event.detail)" @keydown.escape.window="show && close()"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background: rgba(0, 0, 0, 0.6);">
                        <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl overflow-hidden">
                            <div class="px-4 py-3 border-b flex justify-between items-center">
                                <h4 class="font-bold text-gray-700">Atur Foto</h4>
                                <span class="text-xs text-gray-500">Geser foto, scroll untuk zoom. Kotak = area yang tampil di PDF.</span>
                            </div>
                            <div style="height: 60vh; background: #1f2937;">
                                <img x-ref="img" alt="" style="display: block; max-width: 100%;">
                            </div>
                            <div class="px-4 py-3 border-t flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" @click="zoom(-0.1)" title="Perkecil" class="px-3 py-1.5 border rounded text-sm font-semibold text-gray-700 hover:bg-gray-50">− Zoom</button>
                                    <button type="button" @click="zoom(0.1)" title="Perbesar" class="px-3 py-1.5 border rounded text-sm font-semibold text-gray-700 hover:bg-gray-50">+ Zoom</button>
                                    <button type="button" @click="rotate(-90)" title="Putar kiri" class="px-3 py-1.5 border rounded text-sm font-semibold text-gray-700 hover:bg-gray-50">⟲ Putar</button>
                                    <button type="button" @click="rotate(90)" title="Putar kanan" class="px-3 py-1.5 border rounded text-sm font-semibold text-gray-700 hover:bg-gray-50">⟳ Putar</button>
                                    <button type="button" @click="reset()" class="px-3 py-1.5 border rounded text-sm font-semibold text-gray-700 hover:bg-gray-50">Reset</button>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" @click="close()" class="px-4 py-2 border rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                                    <button type="button" @click="save()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">Simpan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
