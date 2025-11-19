<div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors"
    data-upload-id="{{ $upload->id }}"
    data-status="{{ $upload->status }}">

    <div class="flex items-start justify-between">
        <!-- Left side: File info -->
        <div class="flex items-center space-x-3 flex-1">
            <!-- Spinner for processing uploads -->
            <div data-spinner class="{{ in_array($upload->status, ['pending', 'processing']) ? '' : 'hidden' }}">
                <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>

            <!-- File icon for completed/failed -->
            <div data-spinner class="{{ !in_array($upload->status, ['pending', 'processing']) ? '' : 'hidden' }}">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-center space-x-2">
                    <p class="text-sm font-medium text-gray-900 truncate">
                        {{ $upload->file_name }}
                    </p>
                    @if($upload->status === 'failed' && $upload->error_message)
                    <button type="button"
                        onclick="alert('{{ addslashes($upload->error_message) }}')"
                        class="text-red-600 hover:text-red-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </button>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-1" data-timestamp>
                    <span class="font-medium">{{ $upload->created_at->format('M d, Y \a\t g:i A') }} (MYT)</span>
                    <span class="text-gray-400">•</span>
                    <span>{{ $upload->created_at->diffForHumans() }}</span>
                </p>
            </div>
        </div>

        <!-- Right side: Status badge -->
        <div>
            <span data-status-badge class="
                inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                @if($upload->status === 'pending') bg-yellow-100 text-yellow-800
                @elseif($upload->status === 'processing') bg-blue-100 text-blue-800
                @elseif($upload->status === 'completed') bg-green-100 text-green-800
                @elseif($upload->status === 'failed') bg-red-100 text-red-800
                @endif
            ">
                {{ ucfirst($upload->status) }}
            </span>
        </div>
    </div>

    <!-- Progress info -->
    <div class="mt-3">
        <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
            <span data-progress-text>
                @if($upload->status === 'completed')
                Completed • {{ number_format($upload->processed_rows) }} rows processed
                @elseif($upload->status === 'failed')
                Failed • {{ number_format($upload->failed_rows) }} rows failed
                @elseif($upload->status === 'processing')
                Processing rows... {{ number_format($upload->processed_rows) }} / {{ number_format($upload->total_rows ?? 0) }}
                @else
                Queued for processing...
                @endif
            </span>
        </div>

        <!-- Progress bar -->
        @if(in_array($upload->status, ['processing', 'completed']))
        <div class="w-full bg-gray-200 rounded-full h-1.5">
            <div data-progress-bar class="bg-blue-600 h-1.5 rounded-full transition-all duration-300"
                style="width: {{ $upload->total_rows > 0 ? round(($upload->processed_rows / $upload->total_rows) * 100) : 0 }}%">
            </div>
        </div>
        @endif
    </div>
</div>