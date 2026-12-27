<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{SiteController,MediaController};
Route::get('/',[SiteController::class,'home'])->name('cms.home');
Route::get('/search',[SiteController::class,'search'])->middleware('throttle:60,1')->name('cms.search');
Route::get('/sitemap.xml',[SiteController::class,'sitemap']);
Route::get('/robots.txt',[SiteController::class,'robots']);
Route::get('/media/{uuid}/{variant?}',MediaController::class)->whereUuid('uuid')->where('variant','original|[0-9]+')->name('cms.media');
Route::get('/forms/{key}',[\App\Http\Controllers\FormController::class,'show'])->where('key','[a-z0-9-]+')->name('cms.form');
Route::post('/forms/{key}',[\App\Http\Controllers\FormController::class,'submit'])->where('key','[a-z0-9-]+')->middleware('throttle:5,1')->name('cms.form.submit');
Route::get('/catalog/{type}',[SiteController::class,'catalog'])->where('type','[a-z0-9-]+')->middleware('throttle:60,1')->name('cms.catalog');
Route::get('/forgot-password',[\App\Http\Controllers\PasswordResetController::class,'requestForm'])->name('cms.forgot-password');
Route::post('/forgot-password',[\App\Http\Controllers\PasswordResetController::class,'sendLink'])->name('cms.forgot-password.send');
Route::get('/reset-password/{token}',[\App\Http\Controllers\PasswordResetController::class,'showResetForm'])->name('cms.reset-password');
Route::post('/reset-password',[\App\Http\Controllers\PasswordResetController::class,'reset'])->name('cms.reset-password.submit');
Route::get('/media-picker/search',[\App\Http\Controllers\MediaPickerController::class,'search'])->middleware(['auth','throttle:120,1'])->name('cms.media-picker.search');
Route::post('/media-picker/upload',[\App\Http\Controllers\MediaPickerController::class,'upload'])->middleware(['auth','throttle:30,1'])->name('cms.media-picker.upload');
Route::get('/preview/{token}',\App\Http\Controllers\ContentPreviewController::class)->where('token','[A-Za-z0-9]{16,80}')->middleware('throttle:30,1')->name('cms.preview');
Route::get('/{path}',[SiteController::class,'show'])->where('path','(?!(?:admin|api|storage|build|media|up|health|login|logout|install|livewire|filament|search|forms|catalog|preview)(?:/|$))[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*');
