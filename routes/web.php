<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicStoryPageController;
use App\Http\Controllers\StoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});
Route::get('/story-list', [PublicStoryPageController::class, 'index'])->name('public.stories.index');
Route::get('/story-list/{story}', [PublicStoryPageController::class, 'show'])->name('public.stories.show');
Route::get('/stories', [PublicStoryPageController::class, 'index'])->name('public.stories.index.legacy');
Route::get('/stories/{story}', [PublicStoryPageController::class, 'show'])->name('public.stories.show.legacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [StoryController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/uploads', [StoryController::class, 'upload'])->name('stories.upload');
    Route::resource('/dashboard/stories', StoryController::class)->except(['index', 'show']);
    Route::patch('/dashboard/stories/{story}/publish', [StoryController::class, 'publish'])->name('stories.publish');
});
