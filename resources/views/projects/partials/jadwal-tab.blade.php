<div x-show="activeTab === 'jadwal'" style="display: none;">
    <div x-data="{
        ganttData: {{ json_encode($ganttData ?? []) }},
        weekConfig: {},
        configOpen: null,
        toggleCell(workItemId, monthYear, week) {
            let key = workItemId + '_' + monthYear + '_' + week;
            let exists = this.ganttData.includes(key);
            
            if(exists) {
                this.ganttData = this.ganttData.filter(k => k !== key);
            } else {
                this.ganttData.push(key);
            }
            
            fetch('{{ route('projects.toggle-gantt', $project) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    work_item_id: workItemId,
                    month_year: monthYear,
                    week: week
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'error') {
                    alert('Failed to save schedule');
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        },
        initWeekConfig(monthKey) {
            if (!this.weekConfig[monthKey]) {
                this.weekConfig[monthKey] = {1: true, 2: true, 3: true, 4: true, 5: false};
            }
        },
        isWeekVisible(monthKey, week) {
            this.initWeekConfig(monthKey);
            return this.weekConfig[monthKey][week] === true;
        },
        toggleWeekVisibility(monthKey, week) {
            this.initWeekConfig(monthKey);
            this.weekConfig[monthKey][week] = !this.weekConfig[monthKey][week];
            
            fetch('{{ route('projects.save-gantt-week-config', $project) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    week_config: this.weekConfig
                })
            }).catch(error => console.error('Error saving week config:', error));
        },
        getVisibleWeeks(monthKey) {
            this.initWeekConfig(monthKey);
            return [1,2,3,4,5].filter(w => this.weekConfig[monthKey][w] === true);
        },
        getVisibleWeeksCount(monthKey) {
            return this.getVisibleWeeks(monthKey).length;
        },
        toggleConfig(monthKey) {
            this.configOpen = this.configOpen === monthKey ? null : monthKey;
        },
        buildPdfUrl() {
            let base = '{{ route('projects.gantt.pdf', $project->id) }}';
            let params = new URLSearchParams();
            for (let monthKey in this.weekConfig) {
                let visible = [1,2,3,4,5].filter(w => this.weekConfig[monthKey][w] === true);
                params.set('weeks[' + monthKey + ']', visible.join(','));
            }
            return base + '?' + params.toString();
        },
        init() {
            let savedConfig = JSON.parse(decodeURIComponent('{{ rawurlencode(json_encode($project->gantt_week_config ?? null)) }}'));
            
            if (savedConfig && Object.keys(savedConfig).length > 0) {
                this.weekConfig = savedConfig;
                // Ensure all current months are present in config
                @foreach($projectMonths ?? [] as $month)
                    if (!this.weekConfig['{{ $month['key'] }}']) {
                        this.weekConfig['{{ $month['key'] }}'] = {1: true, 2: true, 3: true, 4: true, 5: false};
                    }
                @endforeach
            } else {
                // Initialize all month configs defaults
                @foreach($projectMonths ?? [] as $month)
                    this.weekConfig['{{ $month['key'] }}'] = {1: true, 2: true, 3: true, 4: true, 5: false};
                @endforeach

                // Auto-show week 5 for months that already have gantt data in week 5
                @foreach($projectMonths ?? [] as $month)
                    if (this.ganttData.some(g => g.includes('{{ $month['key'] }}_5'))) {
                        this.weekConfig['{{ $month['key'] }}'][5] = true;
                    }
                @endforeach
            }
        }
    }">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h3 class="text-lg font-semibold text-slate-800">Time Schedule</h3>
                <p class="text-sm text-slate-500">Click the box in the week column to mark the work schedule. Use ⚙ to show/hide weeks per month.</p>
            </div>
            <a :href="buildPdfUrl()" target="_blank" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold hover:bg-emerald-700 shadow-sm transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Export PDF
            </a>
        </div>

        @if(count($projectMonths ?? []) === 0)
            <div class="bg-yellow-50 text-yellow-800 p-4 rounded-lg flex items-start">
                <svg class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <div>
                    <h4 class="font-bold text-yellow-900">Project Period Not Set</h4>
                    <p class="mt-1">Schedule columns cannot be displayed because <strong>Estimated Start</strong> or <strong>Estimated End</strong> has not been set.</p>
                    <a href="{{ route('projects.show', $project) }}" class="mt-2 inline-block bg-yellow-100 text-yellow-800 font-semibold px-3 py-1 rounded hover:bg-yellow-200 transition-colors">View Project Information</a>
                </div>
            </div>
        @else
            {{-- Week Configuration per Month --}}
            @if(auth()->user()->canEdit())
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach($projectMonths as $month)
                    <div class="relative">
                        <button type="button"
                                @click="toggleConfig('{{ $month['key'] }}')"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg border transition-all duration-200"
                                :class="configOpen === '{{ $month['key'] }}'
                                    ? 'bg-indigo-100 text-indigo-800 border-indigo-300'
                                    : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">
                            <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            {{ $month['name'] }}
                            <span class="ml-1.5 text-[10px] opacity-70" x-text="'(' + getVisibleWeeksCount('{{ $month['key'] }}') + ' weeks)'"></span>
                        </button>

                        {{-- Dropdown for week toggles --}}
                        <div x-show="configOpen === '{{ $month['key'] }}'"
                             x-transition
                             @click.outside="configOpen = null"
                             class="absolute top-full left-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-lg p-3 z-30 min-w-[160px]">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Show/Hide Weeks</p>
                            @for($w = 1; $w <= 5; $w++)
                                <label class="flex items-center gap-2 py-1 cursor-pointer hover:bg-slate-50 rounded px-1 -mx-1">
                                    <input type="checkbox"
                                           :checked="isWeekVisible('{{ $month['key'] }}', {{ $w }})"
                                           @change="toggleWeekVisibility('{{ $month['key'] }}', {{ $w }})"
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5">
                                    <span class="text-xs text-slate-700 font-medium">Week {{ $w }}</span>
                                </label>
                            @endfor
                        </div>
                    </div>
                @endforeach
            </div>
            @endif

            <div class="overflow-x-auto border border-slate-300 rounded-lg shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 border-collapse table-fixed">
                    <thead class="bg-[#1E293B] text-white">
                        <tr>
                            <th rowspan="2" class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider border-r border-slate-600 w-1/4 align-middle sticky left-0 bg-[#1E293B] z-20">
                                PROJECT MANAGEMENT
                            </th>
                            <th rowspan="2" class="px-2 py-3 text-center text-xs font-bold uppercase tracking-wider border-r border-slate-600 w-16 align-middle">
                                BOBOT
                            </th>
                            @foreach($projectMonths as $month)
                                <th :colspan="getVisibleWeeksCount('{{ $month['key'] }}')"
                                    x-show="getVisibleWeeksCount('{{ $month['key'] }}') > 0"
                                    class="px-2 py-2 text-center text-xs font-semibold uppercase tracking-wider border-b border-r border-slate-600">
                                    {{ $month['name'] }}
                                </th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach($projectMonths as $month)
                                @for($w = 1; $w <= 5; $w++)
                                    <template x-if="isWeekVisible('{{ $month['key'] }}', {{ $w }})">
                                        <th class="px-1 py-1 text-center text-xs font-medium border-r border-slate-600 bg-slate-700 w-10">
                                            W{{ $w }}
                                        </th>
                                    </template>
                                @endfor
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @foreach($workItems as $main)
                            {{-- Main Work (NOT clickable) --}}
                            <tr class="bg-slate-50 group/row">
                                <td class="px-4 py-2 whitespace-nowrap text-sm font-bold text-slate-800 border-r border-slate-200 sticky left-0 bg-slate-50 z-10">
                                    {{ $main->name }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-bold text-slate-700 border-r border-slate-200">
                                    {{ number_format($main->base_bobot, 2, ',', '.') }}%
                                </td>
                                @foreach($projectMonths as $month)
                                    @for($w = 1; $w <= 5; $w++)
                                        <template x-if="isWeekVisible('{{ $month['key'] }}', {{ $w }})">
                                            <td class="border-r border-slate-200 p-0 text-center">
                                                <div class="w-full h-8 bg-slate-100/50"></div>
                                            </td>
                                        </template>
                                    @endfor
                                @endforeach
                            </tr>

                            @foreach($main->children as $sub)
                                @if($sub->type === 'sub')
                                    {{-- Sub Work (NOT clickable) --}}
                                    <tr class="bg-white group/row">
                                        <td class="px-4 py-2 pl-8 whitespace-nowrap text-sm font-semibold text-slate-700 border-r border-slate-200 sticky left-0 bg-white z-10">
                                            {{ $sub->name }}
                                        </td>
                                        <td class="px-2 py-2 text-center text-xs font-semibold text-slate-600 border-r border-slate-200">
                                            {{ number_format($sub->base_bobot, 2, ',', '.') }}%
                                        </td>
                                        @foreach($projectMonths as $month)
                                            @for($w = 1; $w <= 5; $w++)
                                                <template x-if="isWeekVisible('{{ $month['key'] }}', {{ $w }})">
                                                    <td class="border-r border-slate-200 p-0 text-center">
                                                        <div class="w-full h-7 bg-slate-50/50"></div>
                                                    </td>
                                                </template>
                                            @endfor
                                        @endforeach
                                    </tr>

                                    @foreach($sub->children as $item)
                                        {{-- Item Work (CLICKABLE) --}}
                                        <tr class="bg-white hover:bg-slate-50 group/row">
                                            <td class="px-4 py-2 pl-12 whitespace-nowrap text-sm text-slate-600 border-r border-slate-200 sticky left-0 bg-white group-hover/row:bg-slate-50 z-10">
                                                - {{ $item->name }}
                                            </td>
                                            <td class="px-2 py-2 text-center text-xs text-slate-500 border-r border-slate-200">
                                                {{ number_format($item->base_bobot, 2, ',', '.') }}%
                                            </td>
                                            @foreach($projectMonths as $month)
                                                @for($w = 1; $w <= 5; $w++)
                                                    <template x-if="isWeekVisible('{{ $month['key'] }}', {{ $w }})">
                                                        <td class="border-r border-slate-200 p-0 text-center cursor-pointer transition-all duration-200 group"
                                                            @click="toggleCell({{ $item->id }}, '{{ $month['key'] }}', {{ $w }})">
                                                            <div class="w-full h-6 flex items-center justify-center transition-all duration-200"
                                                                 :class="ganttData.includes('{{ $item->id }}_{{ $month['key'] }}_{{ $w }}') ? 'bg-emerald-500 border-y border-emerald-600' : 'group-hover:bg-slate-200/50'">
                                                            </div>
                                                        </td>
                                                    </template>
                                                @endfor
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @else
                                    {{-- Direct Item Work (CLICKABLE) --}}
                                    <tr class="bg-white hover:bg-slate-50 group/row">
                                        <td class="px-4 py-2 pl-8 whitespace-nowrap text-sm text-slate-600 border-r border-slate-200 sticky left-0 bg-white group-hover/row:bg-slate-50 z-10">
                                            - {{ $sub->name }}
                                        </td>
                                        <td class="px-2 py-2 text-center text-xs text-slate-500 border-r border-slate-200">
                                            {{ number_format($sub->base_bobot, 2, ',', '.') }}%
                                        </td>
                                        @foreach($projectMonths as $month)
                                            @for($w = 1; $w <= 5; $w++)
                                                <template x-if="isWeekVisible('{{ $month['key'] }}', {{ $w }})">
                                                    <td class="border-r border-slate-200 p-0 text-center cursor-pointer transition-all duration-200 group"
                                                        @click="toggleCell({{ $sub->id }}, '{{ $month['key'] }}', {{ $w }})">
                                                        <div class="w-full h-6 flex items-center justify-center transition-all duration-200"
                                                             :class="ganttData.includes('{{ $sub->id }}_{{ $month['key'] }}_{{ $w }}') ? 'bg-emerald-500 border-y border-emerald-600' : 'group-hover:bg-slate-200/50'">
                                                        </div>
                                                    </td>
                                                </template>
                                            @endfor
                                        @endforeach
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
