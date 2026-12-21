<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// One-off: center-crop Visual Report photos uploaded before the photo editor existed
Artisan::command('visuals:autocrop', function () {
    $cropper = app(\App\Services\VisualImageCropper::class);
    $visuals = \App\Models\WeeklyVisual::whereNull('original_path')->get();

    foreach ($visuals as $visual) {
        try {
            $cropper->recrop($visual);
        } catch (\Throwable $e) {
            $this->warn("Visual #{$visual->id} dilewati: {$e->getMessage()}");
        }
    }

    $this->info("{$visuals->count()} foto diproses.");
})->purpose('Auto center-crop old Visual Report photos to the 2:1 PDF box');
