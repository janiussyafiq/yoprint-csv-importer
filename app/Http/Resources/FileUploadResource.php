<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FileUploadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_name' => $this->file_name,
            'status' => $this->status,

            // Maintain backward compatibility - keep fields at top level for existing JS
            'total_rows' => $this->total_rows ?? 0,
            'processed_rows' => $this->processed_rows ?? 0,
            'failed_rows' => $this->failed_rows ?? 0,

            // Enhanced fields
            'percentage' => $this->total_rows > 0
                ? round(($this->processed_rows / $this->total_rows) * 100, 2)
                : 0,
            'error_message' => $this->when($this->status === 'failed', $this->error_message),
            'created_at' => $this->created_at->toIso8601String(),
            'created_at_formatted' => $this->created_at->format('M d, Y \a\t g:i A') . ' (MYT)',
            'created_at_human' => $this->created_at->diffForHumans(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'is_processing' => $this->isProcessing(),
        ];
    }
}
