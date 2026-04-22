<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ScraperController;

Route::get('/', [ScraperController::class, 'index'])->name('scraper.index');
Route::post('/scrape', [ScraperController::class, 'scrape'])->name('scraper.scrape');
