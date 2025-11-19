@extends('layouts.app')

@section('content')
<!-- Upload Form Card -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
    <h2 class="text-lg font-semibold text-gray-900 mb-2">Upload CSV File</h2>
    <p class="text-sm text-gray-600 mb-6">Upload a CSV file containing product data. The file will be processed in the background.</p>

    <form action="{{ route('uploads.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
        @csrf

        <!-- File Upload Area -->
        <div class="border-2 border-dashed border-gray-300 rounded-lg p-12 text-center hover:border-gray-400 transition-colors">
            <div class="mb-4">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>

            <div class="mb-2">
                <label for="csv_file" class="cursor-pointer">
                    <span class="text-gray-700">Drag and drop your CSV file here, or click to browse</span>
                </label>
                <input type="file" name="csv_file" id="csv_file" accept=".csv,.txt" class="hidden">
            </div>

            <p class="text-sm text-gray-500 mb-4">Supported format: .csv</p>

            <label for="csv_file" class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-md hover:bg-gray-800 transition-colors cursor-pointer">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                Select File
            </label>
        </div>

        <!-- Selected File Name Display -->
        <div id="selectedFileName" class="mt-4 text-sm text-gray-600 hidden"></div>

        <!-- Submit Button (shown after file selection) -->
        <div id="submitButtonContainer" class="mt-4 hidden">
            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                Upload and Process
            </button>
        </div>
    </form>

    <!-- Expected Columns Info -->
    <div class="mt-6 pt-6 border-t border-gray-200">
        <p class="text-sm font-medium text-gray-700 mb-2">Expected CSV columns:</p>
        <p class="text-xs text-gray-500 font-mono bg-gray-50 p-3 rounded">
            UNIQUE_KEY, PRODUCT_TITLE, PRODUCT_DESCRIPTION, STYLE#, SANMAR_MAINFRAME_COLOR, SIZE, COLOR_NAME, PIECE_PRICE
        </p>
    </div>
</div>

<!-- Upload History Card -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-2">Upload History</h2>
    <p class="text-sm text-gray-600 mb-6">Recent file uploads and their processing status</p>

    @if($uploads->isEmpty())
    <div class="text-center py-12 text-gray-500">
        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <p>No uploads yet. Upload your first CSV file above.</p>
    </div>
    @else
    <div class="space-y-4" id="uploadsContainer">
        @foreach($uploads as $upload)
        @include('uploads.partials.upload-item', ['upload' => $upload])
        @endforeach
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Show selected filename and submit button
    document.getElementById('csv_file').addEventListener('change', function(e) {
        const fileName = e.target.files[0]?.name;
        const display = document.getElementById('selectedFileName');
        const submitContainer = document.getElementById('submitButtonContainer');

        if (fileName) {
            display.textContent = '✓ Selected: ' + fileName;
            display.classList.remove('hidden');
            submitContainer.classList.remove('hidden');
        } else {
            display.classList.add('hidden');
            submitContainer.classList.add('hidden');
        }
    });

    // Poll for upload status updates every 2 seconds
    let pollInterval;

    function startPolling() {
        pollInterval = setInterval(fetchUploadStatuses, 2000);
    }

    function fetchUploadStatuses() {
        // Check if there are any uploads in processing state
        const hasProcessing = document.querySelector('[data-status="processing"], [data-status="pending"]');

        if (!hasProcessing) {
            // Stop polling if nothing is processing
            clearInterval(pollInterval);
            return;
        }

        fetch('/api/uploads', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                updateUploadsList(data.data);
            })
            .catch(error => {
                console.error('Error fetching upload statuses:', error);
            });
    }

    function updateUploadsList(uploads) {
        const container = document.getElementById('uploadsContainer');

        if (!container || uploads.length === 0) return;

        // Update each upload item
        uploads.forEach(upload => {
            const existingItem = document.querySelector(`[data-upload-id="${upload.id}"]`);

            if (existingItem) {
                // Update existing item
                updateUploadItem(existingItem, upload);
            }
        });
    }

    function updateUploadItem(element, upload) {
        // Update status badge
        const statusBadge = element.querySelector('[data-status-badge]');
        if (statusBadge) {
            statusBadge.className = getStatusBadgeClass(upload.status);
            statusBadge.textContent = upload.status.charAt(0).toUpperCase() + upload.status.slice(1);
        }

        // Update progress text
        const progressText = element.querySelector('[data-progress-text]');
        if (progressText) {
            progressText.textContent = getProgressText(upload);
        }

        // Update progress bar
        const progressBar = element.querySelector('[data-progress-bar]');
        if (progressBar) {
            const percentage = upload.total_rows > 0 ?
                Math.round((upload.processed_rows / upload.total_rows) * 100) :
                0;
            progressBar.style.width = percentage + '%';
        }

        // Update timestamp (human-readable part)
        const timestamp = element.querySelector('[data-timestamp]');
        if (timestamp && upload.created_at_human) {
            // Update only the relative time part (keep the date intact)
            const spans = timestamp.querySelectorAll('span');
            if (spans.length >= 3) {
                spans[2].textContent = upload.created_at_human;
            }
        }

        // Update spinner visibility
        const spinner = element.querySelector('[data-spinner]');
        if (spinner) {
            spinner.classList.toggle('hidden', !['pending', 'processing'].includes(upload.status));
        }

        // Update data-status attribute
        element.setAttribute('data-status', upload.status);
    }

    function getStatusBadgeClass(status) {
        const baseClasses = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium';

        switch (status) {
            case 'pending':
                return baseClasses + ' bg-yellow-100 text-yellow-800';
            case 'processing':
                return baseClasses + ' bg-blue-100 text-blue-800';
            case 'completed':
                return baseClasses + ' bg-green-100 text-green-800';
            case 'failed':
                return baseClasses + ' bg-red-100 text-red-800';
            default:
                return baseClasses + ' bg-gray-100 text-gray-800';
        }
    }

    function getProgressText(upload) {
        if (upload.status === 'completed') {
            return `Completed • ${upload.processed_rows} rows processed`;
        } else if (upload.status === 'failed') {
            return `Failed • ${upload.failed_rows} rows failed`;
        } else if (upload.status === 'processing') {
            return `Processing rows... ${upload.processed_rows} / ${upload.total_rows || 0}`;
        } else {
            return 'Queued for processing...';
        }
    }

    // Start polling when page loads if there are active uploads
    document.addEventListener('DOMContentLoaded', function() {
        const hasProcessing = document.querySelector('[data-status="processing"], [data-status="pending"]');

        if (hasProcessing) {
            startPolling();
        }
    });
</script>
@endpush