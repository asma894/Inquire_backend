@extends('layouts.app')

@section('title', $title)

@section('content')
<div x-data="{
    deleteId: null,
    deleteModal: false,
    confirmDelete(id) {
        this.deleteId = id;
        this.deleteModal = true;
    }
}">

    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div>
            <h1 class="text-lg font-semibold text-white tracking-tight">Dataset Management</h1>
            <p class="text-sm text-gray-400 mt-0.5">Upload CSV or Excel files to make them available for mobile app users.</p>
        </div>
        <div class="flex items-center gap-2 text-xs text-gray-500">
            <span class="px-2 py-1 rounded-md bg-gray-800 border border-gray-700">CSV</span>
            <span class="px-2 py-1 rounded-md bg-gray-800 border border-gray-700">XLSX</span>
            <span class="px-2 py-1 rounded-md bg-gray-800 border border-gray-700">XLS</span>
            <span class="text-gray-600">· Max 50MB</span>
        </div>
    </div>

    {{-- ── Flash ───────────────────────────────────────────────────────────── --}}
    @if(session('success'))
    <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-lg bg-green-500/10 border border-green-500/20 text-green-400 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400 text-sm space-y-1">
        @foreach($errors->all() as $error)
        <p>{{ $error }}</p>
        @endforeach
    </div>
    @endif

    {{-- ── Upload Panel ─────────────────────────────────────────────────────── --}}
    <div class="rounded-xl border border-gray-700/60 bg-gray-800/50 p-5 mb-5">
        <p class="text-xs font-semibold tracking-widest uppercase text-gray-500 mb-4">Upload New Dataset</p>

        <form method="POST"
              action="{{ route('datasets.upload') }}"
              enctype="multipart/form-data"
              id="upload-form">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">

                {{-- Dataset name --}}
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">
                        Dataset Name
                        <span class="text-gray-600 font-normal ml-1 text-xs">optional</span>
                    </label>
                    <input type="text"
                           name="name"
                           value="{{ old('name') }}"
                           placeholder="e.g. Q1 Sales Report"
                           class="w-full px-3 py-2 rounded-lg bg-gray-900/60 border border-gray-700 text-white text-sm placeholder-gray-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/30 transition-colors">
                </div>

                {{-- File input (plain — no Alpine DOM manipulation) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">File</label>
                    <div class="relative">
                        <input type="file"
                               name="file"
                               id="file-input"
                               accept=".csv,.xlsx,.xls"
                               required
                               onchange="updateFileLabel(this)"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                        <div id="file-label"
                             class="flex items-center gap-2 w-full px-3 py-2 rounded-lg border border-dashed border-gray-700 bg-gray-900/40 text-gray-500 text-sm pointer-events-none">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                            </svg>
                            <span id="file-label-text">Choose or drop file…</span>
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <div>
                    <button type="submit"
                            id="upload-btn"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                        </svg>
                        Save & Upload
                    </button>
                </div>

            </div>
        </form>
    </div>

    {{-- ── Dataset List ──────────────────────────────────────────────────────── --}}
    <div>
        <p class="text-xs font-semibold tracking-widest uppercase text-gray-500 mb-3">
            Your Datasets
            <span class="ml-2 text-gray-600 font-normal normal-case tracking-normal">{{ $datasets->count() }} total</span>
        </p>

        @if($datasets->isEmpty())
        <div class="rounded-xl border border-gray-700/60 bg-gray-800/50 flex flex-col items-center justify-center py-14 px-6 text-center">
            <div class="w-14 h-14 rounded-xl bg-gray-700/50 flex items-center justify-center mb-4">
                <svg class="w-7 h-7 text-gray-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375"/>
                </svg>
            </div>
            <p class="text-sm font-medium text-gray-400">No datasets uploaded yet</p>
            <p class="text-xs text-gray-600 mt-1">Upload a CSV or Excel file above to get started</p>
        </div>
        @else
        <div class="rounded-xl border border-gray-700/60 bg-gray-800/50 overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/60">
                        <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Name</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Type</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Records</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Uploaded</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/40">
                    @foreach($datasets as $dataset)
                    @php
                        $typeColors = [
                            'csv'          => ['bg' => 'bg-emerald-500/10', 'text' => 'text-emerald-400', 'border' => 'border-emerald-500/20'],
                            'excel'        => ['bg' => 'bg-green-500/10',   'text' => 'text-green-400',   'border' => 'border-green-500/20'],
                            'google_sheets'=> ['bg' => 'bg-blue-500/10',    'text' => 'text-blue-400',     'border' => 'border-blue-500/20'],
                            'mysql'        => ['bg' => 'bg-orange-500/10',  'text' => 'text-orange-400',   'border' => 'border-orange-500/20'],
                        ];
                        $tc = $typeColors[$dataset->type] ?? ['bg' => 'bg-gray-700/50', 'text' => 'text-gray-400', 'border' => 'border-gray-700'];
                    @endphp
                    <tr class="hover:bg-gray-700/20 transition-colors group">
                        <td class="px-5 py-3.5 font-medium text-white">{{ $dataset->name }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center text-xs font-semibold px-2 py-0.5 rounded-full {{ $tc['bg'] }} {{ $tc['text'] }} border {{ $tc['border'] }} uppercase">
                                {{ $dataset->type }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-400">{{ number_format($dataset->records) }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2 py-0.5 rounded-full
                                {{ $dataset->status === 'active'
                                    ? 'bg-green-500/10 text-green-400 border border-green-500/20'
                                    : 'bg-gray-700/50 text-gray-500 border border-gray-700' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dataset->status === 'active' ? 'bg-green-400' : 'bg-gray-500' }}"></span>
                                {{ ucfirst($dataset->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-500 text-xs">{{ $dataset->created_at->diffForHumans() }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <button @click="confirmDelete({{ $dataset->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:text-red-400 hover:bg-red-500/10 border border-transparent hover:border-red-500/20 transition-all opacity-0 group-hover:opacity-100">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                </svg>
                                Delete
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- ── Delete Confirm Modal ──────────────────────────────────────────────── --}}
    <div x-show="deleteModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="display:none">

        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"
             @click="deleteModal = false"
             x-show="deleteModal"
             x-transition:enter="transition duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
        </div>

        <div class="relative w-full max-w-sm bg-gray-800 border border-gray-700 rounded-2xl shadow-2xl z-10 p-6"
             x-show="deleteModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">

            <div class="w-12 h-12 rounded-xl bg-red-500/10 border border-red-500/20 flex items-center justify-center mb-4 mx-auto">
                <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
            </div>

            <h3 class="text-base font-semibold text-white text-center mb-1">Delete Dataset?</h3>
            <p class="text-sm text-gray-400 text-center mb-6">This will permanently delete the file and all its data. This cannot be undone.</p>

            <div class="flex gap-3">
                <button @click="deleteModal = false"
                        class="flex-1 px-4 py-2 rounded-lg text-sm font-medium text-gray-400 bg-gray-700/50 hover:bg-gray-700 border border-gray-700/50 transition-colors">
                    Cancel
                </button>
                <form :action="`/datasets/${deleteId}`" method="POST" class="flex-1">
                    @csrf @method('DELETE')
                    <button type="submit"
                            class="w-full px-4 py-2 rounded-lg text-sm font-semibold text-white bg-red-600 hover:bg-red-500 transition-colors active:scale-95">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function updateFileLabel(input) {
    const label = document.getElementById('file-label');
    const text  = document.getElementById('file-label-text');
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const ext  = file.name.split('.').pop().toUpperCase();
        const size = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        text.textContent = file.name + ' (' + ext + ' · ' + size + ')';
        label.classList.remove('border-gray-700', 'text-gray-500');
        label.classList.add('border-green-500/50', 'text-green-400', 'bg-green-500/5');
    }
}
</script>
@endpush