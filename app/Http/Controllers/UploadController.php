<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadCsvRequest;
use App\Http\Resources\FileUploadResource;
use App\Jobs\ProcessCsvImport;
use App\Models\FileUpload;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    /**
     * Display the upload page with list of uploads
     */
    public function index()
    {
        $uploads = FileUpload::latest()->get();

        return view('uploads.index', compact('uploads'));
    }

    /**
     * Handle the CSV file upload
     */
    public function store(UploadCsvRequest $request)
    {
        // Get the uploaded file
        $file = $request->file('csv_file');

        // Generate a unique filename
        $fileName = time() . '_' . $file->getClientOriginalName();

        // Store the file in storage/app/uploads
        $filePath = $file->storeAs('uploads', $fileName);

        // Create the file upload record
        $fileUpload = FileUpload::create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        // Dispatch the job to process the CSV
        ProcessCsvImport::dispatch($fileUpload->id);

        return redirect()
            ->route('uploads.index')
            ->with('success', 'File uploaded successfully! Processing in background...');
    }

    /**
     * Return uploads as JSON for polling
     */
    public function apiIndex()
    {
        $uploads = FileUpload::latest()->get();

        return FileUploadResource::collection($uploads);
    }
}
