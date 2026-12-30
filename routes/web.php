<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Download file lisensi ViewPoint (hanya user yang login)
Route::get('/admin/vp-licenses/{license}/download', function (\App\Models\VpLicense $license) {
    if (! auth()->check()) {
        return redirect(\Filament\Facades\Filament::getDefaultPanel()->getLoginUrl());
    }
    abort_unless($license->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($license->file_path), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->download(
        $license->file_path,
        $license->original_name ?: basename($license->file_path),
    );
})->middleware('web')->name('vp-license.download');
