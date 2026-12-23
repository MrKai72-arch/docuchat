<?php

namespace App\Http\Controllers;
use App\Jobs\ProcessDocument;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $documents = $request->user()->documents()->latest()->get();

        return view('documents.index', compact('documents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'], // maks 20MB
        ]);

        $file = $request->file('pdf');

       $document = $request->user()->documents()->create([
            'title' => $file->getClientOriginalName(),
            'file_path' => $file->store('documents'),
        ]);

        ProcessDocument::dispatch($document);

        return redirect()->route('documents.index')
            ->with('status', 'Dokumen berjaya dimuat naik.');
    }
}