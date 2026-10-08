<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Progress & Weekly Reports') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900" x-data="{ search: '' }">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
                        <h3 class="text-lg font-bold">Select Project</h3>
                        
                        <!-- Search Bar -->
                        <div class="relative w-full md:w-1/3">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-gray-500" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z"/>
                                </svg>
                            </div>
                            <input type="text" x-model="search" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 p-2.5" placeholder="Search project name or location...">
                        </div>
                    </div>
                    
                    @if(auth()->user()->canEdit())
                        <form action="{{ route('boq-import.upload-new') }}" method="POST" enctype="multipart/form-data" x-ref="boqImportForm"
                              class="flex flex-wrap items-center justify-between gap-3 mb-6 px-4 py-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                            @csrf
                            <p class="text-sm text-emerald-900">Upload Excel BoQ / RAB. Tiap pekerjaan di file jadi 1 proyek baru beserta BoQ-nya.</p>
                            <input type="file" name="file" accept=".xlsx,.xls" class="hidden" x-ref="boqImportFile" @change="$refs.boqImportForm.submit()">
                            <button type="button" @click="$refs.boqImportFile.click()" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold hover:bg-emerald-700">
                                Import Projects from Excel
                            </button>
                        </form>
                    @endif

                    @if(session('success'))
                        <div class="mb-4 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if(session('error') || $errors->has('file'))
                        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                            {{ session('error') ?? $errors->first('file') }}
                        </div>
                    @endif

                    <div class="flex flex-col space-y-4">
                        @forelse($projects as $project)
                            <a href="{{ route('weekly-reports.project-dashboard', $project) }}" 
                               x-show="search === '' || '{{ strtolower(addslashes($project->name . ' ' . ($project->information->lokasi_project ?? ''))) }}'.includes(search.toLowerCase())"
                               class="flex items-center justify-between p-5 bg-white border border-gray-200 rounded-lg shadow hover:bg-gray-50 transition w-full">
                                <div>
                                    <h5 class="mb-1 text-xl font-bold tracking-tight text-gray-900">{{ $project->name }}</h5>
                                    <p class="font-normal text-sm text-gray-500 flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                        {{ $project->information->lokasi_project ?? 'Location not set' }}
                                    </p>
                                </div>
                                <div class="flex items-center text-indigo-600 text-sm font-semibold shrink-0">
                                    Manage Reports <span class="ml-2 text-lg">&rarr;</span>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-8 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                                <p class="text-gray-500 italic">No projects registered yet.</p>
                            </div>
                        @endforelse
                        
                        <!-- Empty state for search -->
                        <div x-show="search !== '' && !Array.from($el.parentElement.children).some(el => el.tagName === 'A' && el.style.display !== 'none')" 
                             style="display: none;"
                             class="text-center py-8 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                            <p class="text-gray-500 italic">No projects match the search '<span x-text="search" class="font-semibold"></span>'.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
