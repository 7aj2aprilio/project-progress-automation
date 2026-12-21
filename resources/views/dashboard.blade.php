<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-800 leading-tight">
            {{ __('Profitability & Projects') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="px-4 sm:px-6 lg:px-8">

            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border border-emerald-300 text-emerald-700 px-4 py-3 rounded-lg flex items-center gap-2">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Total Projects -->
                <div class="bg-sky-50 rounded-2xl p-6 border border-sky-100 shadow-sm flex items-center gap-4">
                    <div class="bg-sky-100 p-3 rounded-xl text-sky-600">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-sky-800/70">Total Projects</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <h3 class="text-3xl font-bold text-sky-900">{{ $projects->count() }}</h3>
                        </div>
                    </div>
                </div>

                <!-- Active Projects -->
                <div class="bg-emerald-50 rounded-2xl p-6 border border-emerald-100 shadow-sm flex items-center gap-4">
                    <div class="bg-emerald-100 p-3 rounded-xl text-emerald-600">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-emerald-800/70">Active Projects</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <h3 class="text-3xl font-bold text-emerald-900">{{ $projects->where('status', 'active')->count() }}</h3>
                        </div>
                    </div>
                </div>

                <!-- Completed Projects -->
                <div class="bg-blue-50 rounded-2xl p-6 border border-blue-100 shadow-sm flex items-center gap-4">
                    <div class="bg-blue-100 p-3 rounded-xl text-blue-600">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-800/70">Completed Projects</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <h3 class="text-3xl font-bold text-blue-900">{{ $projects->where('status', 'completed')->count() }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Project Table --}}
            <div x-data="{
                search: '',
                names: @js($projects->pluck('name')->map(fn ($n) => mb_strtolower($n))->values()),
                matches(name) {
                    return name.includes(this.search.trim().toLowerCase());
                },
                get visibleCount() {
                    return this.names.filter(n => this.matches(n)).length;
                }
            }">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="relative w-full sm:w-72">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                    <input type="search" x-model="search" placeholder="Search project name..."
                           class="border-slate-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 w-full shadow-sm py-2 pl-9 pr-3">
                </div>
                @if(auth()->user()->canEdit())
                    <form action="{{ route('projects.store') }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        <input type="text" name="name" placeholder="New project name..." required
                               class="border-slate-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 w-64 shadow-sm py-2 px-3">
                        <button type="submit"
                           class="inline-flex items-center gap-2 px-4 py-2 bg-primary-700 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-600 focus:bg-primary-600 active:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                            Create
                        </button>
                    </form>
                @endif
            </div>
            <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-slate-200">
                <div class="p-6">
                    @if($projects->isEmpty())
                        <div class="text-center py-12 text-slate-500">
                            <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="mt-2 text-lg">No projects yet.</p>
                            @if(auth()->user()->canEdit())
                                <button onclick="document.querySelector('input[name=name]').focus()" class="mt-2 inline-block text-primary-600 hover:underline font-medium">Create first project →</button>
                            @endif
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead>
                                    <tr class="bg-slate-50">
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Project Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Cost</th>
                                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Revenue</th>
                                        <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Gross Margin</th>
                                        <th class="px-6 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Feasibility</th>
                                        <th class="px-6 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-100">
                                    @foreach($projects as $project)
                                        <tr class="hover:bg-slate-50 transition-colors"
                                            data-name="{{ mb_strtolower($project->name) }}"
                                            x-show="matches($el.dataset.name)">
                                            <td class="px-6 py-4 whitespace-normal min-w-[300px]">
                                                <a href="{{ route('projects.show', $project) }}" class="text-primary-700 hover:text-primary-500 font-semibold leading-tight block">
                                                    {{ $project->name }}
                                                </a>
                                            </td>
                                            <td class="px-6 py-4 whitespace-normal min-w-[200px] text-sm text-slate-500 leading-tight">
                                                {{ $project->information->nama_pelanggan ?? '-' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-slate-700">
                                                Rp {{ number_format($project->total_cost, 0, ',', '.') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-slate-700">
                                                Rp {{ number_format($project->total_revenue, 0, ',', '.') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-semibold {{ $project->estimasi_laba >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                                Rp {{ number_format($project->estimasi_laba, 0, ',', '.') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                @if($project->kelayakan === 'Layak')
                                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800">
                                                        Feasible
                                                    </span>
                                                @elseif($project->kelayakan === 'Tidak Layak')
                                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        Unfeasible
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">N/A</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                @php
                                                    $statusColors = [
                                                        'draft' => 'bg-amber-100 text-amber-800',
                                                        'active' => 'bg-emerald-100 text-emerald-800',
                                                        'completed' => 'bg-sky-100 text-sky-800',
                                                    ];
                                                @endphp
                                                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusColors[$project->status] ?? 'bg-slate-100 text-slate-800' }}">
                                                    {{ ucfirst($project->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                                <div class="flex items-center justify-center gap-2">
                                                    <a href="{{ route('projects.show', $project) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-primary-600 hover:bg-primary-50 transition-colors" title="View">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    </a>
                                                    @if(auth()->user()->canEdit())
                                                        <a href="{{ route('projects.edit', $project) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors" title="Edit">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                        </a>
                                                        <form action="{{ route('projects.destroy', $project) }}" method="POST" class="inline" onsubmit="return confirm('Delete this project?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Delete">
                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr x-show="visibleCount === 0" style="display: none;">
                                        <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">
                                            No projects match "<span x-text="search"></span>".
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            </div>
        </div>
    </div>
</x-app-layout>
