<?php

namespace App\Jobs;

use App\Models\FileUpload;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpParser\Node\Expr\Cast\Void_;

class ProcessCsvImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes max
    public $tries = 2; // Retry once if it fails

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $fileUploadId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $fileUpload = FileUpload::findOrFail($this->fileUploadId);

        try {
            // Mark as processing
            $fileUpload->markAsProcessing();

            // Get file contents
            $fileContents = Storage::get($fileUpload->file_path);

            // Clean non-UTF-8 characters
            $fileContents = mb_convert_encoding($fileContents, 'UTF-8', 'UTF-8');

            // Parse CSV
            $rows = $this->parseCsv($fileContents);

            if (empty($rows)) {
                throw new \Exception('CSV file is empty or invalid.');
            }

            // Get headers from first row
            $headers = array_shift($rows);
            $headers = array_map('trim', $headers);

            // Set total rows
            $fileUpload->update(['total_rows' => count($rows)]);

            $processedCount = 0;
            $failedCount = 0;

            // Process each row
            foreach ($rows as $index => $row) {
                try {
                    $data = array_combine($headers, $row);

                    if (!$data || !isset($data["UNIQUE_KEY"])) {
                        $failedCount++;
                        continue;
                    }

                    // Prepare the main product data
                    $productData = [
                        'unique_key' => trim($data['UNIQUE_KEY']),
                        'product_title' => $data['PRODUCT_TITLE'] ?? null,
                        'product_description' => $data['PRODUCT_DESCRIPTION'] ?? null,
                        'style_number' => $data['STYLE#'] ?? null,
                        'sanmar_mainframe_color' => $data['SANMAR_MAINFRAME_COLOR'] ?? null,
                        'size' => $data['SIZE'] ?? null,
                        'color_name' => $data['COLOR_NAME'] ?? null,
                        'piece_price' => isset($data['PIECE_PRICE']) ? (float) $data['PIECE_PRICE'] : null,
                    ];

                    // Store extra columns as JSON
                    $extraData = array_diff_key($data, array_flip([
                        'UNIQUE_KEY',
                        'PRODUCT_TITLE',
                        'PRODUCT_DESCRIPTION',
                        'STYLE#',
                        'SANMAR_MAINFRAME_COLOR',
                        'SIZE',
                        'COLOR_NAME',
                        'PIECE_PRICE',
                    ]));

                    $productData['extra_data'] = !empty($extraData) ? $extraData : null;

                    // Upsert the product (update if exists, insert if new)
                    Product::updateOrCreate(
                        ['unique_key' => $productData['unique_key']],
                        $productData
                    );

                    $processedCount++;

                    // Update progress every 10 rows
                    if ($processedCount % 10 === 0) {
                        $fileUpload->update(['processed_rows' => $processedCount]);
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::warning("Failed to process row {$index}: {$e->getMessage()}");
                }
            }

            // Final update
            $fileUpload->update([
                'processed_rows' => $processedCount,
                'failed_rows' => $failedCount,
            ]);

            // Mark as completed
            $fileUpload->markAsCompleted();

            Log::info("CSV import completed: {$processedCount} processed, {$failedCount} failed.");
        } catch (\Exception $e) {
            // Mark as failed
            $fileUpload->markAsFailed($e->getMessage());

            Log::error("CSV import failed: {$e->getMessage()}");

            // Re-throw to trigger job failure
            throw $e;
        }
    }

    /**
     * Parse CSV content into an array of rows.
     */
    protected function parseCsv(string $content): array
    {
        $rows = [];
        $lines = explode("\n", $content);

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue; // Skip empty lines
            }
            // Use str_getcsv to properly handle quotes and commas
            $rows[] = str_getcsv($line);
        }

        return $rows;
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        $fileUpload = FileUpload::find($this->fileUploadId);

        if ($fileUpload) {
            $fileUpload->markAsFailed($exception->getMessage());
        }
    }
}
