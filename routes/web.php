<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ScraperController;
use App\Http\Controllers\Auth\SocialiteController;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    // Sesuai dengan logika Project\Webscrape
    Route::get('/dashboard', [ScraperController::class, 'index'])->name('scraper.index');
    Route::match(['get', 'post'], '/scrape', [ScraperController::class, 'scrape'])->name('scraper.scrape');
    Route::post('/download', [ScraperController::class, 'download'])->name('scraper.download');
    
    Route::patch('/scraped-data/{scrapedData}', [ScraperController::class, 'update'])->name('scraper.update');
    Route::delete('/scraped-data/{scrapedData}', [ScraperController::class, 'destroy'])->name('scraper.destroy');
});

// Google OAuth Routes
Route::get('auth/google', [SocialiteController::class, 'redirect'])->name('google.login');
Route::get('auth/google/callback', [SocialiteController::class, 'callback']);

// PIN Routes
Route::get('auth/pin/setup', [\App\Http\Controllers\Auth\PinController::class, 'showSetupForm'])->name('pin.setup');
Route::post('auth/pin/setup', [\App\Http\Controllers\Auth\PinController::class, 'storePin']);
Route::get('auth/pin/verify', [\App\Http\Controllers\Auth\PinController::class, 'showVerifyForm'])->name('pin.verify');
Route::post('auth/pin/verify', [\App\Http\Controllers\Auth\PinController::class, 'verifyPin']);

require __DIR__.'/auth.php';
