<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Public home page
Route::get('/', function () {
    return redirect()->route('students.index');
});

// Routes available only to guests (not logged-in users)
Route::middleware('guest')->group(function () {

    // Login routes
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login']);

    // Registration routes
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register']);

});

// Routes available only to authenticated users
Route::middleware('auth')->group(function () {

    // Logout route (POST request)
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Students CRUD routes
    Route::get('/students/data', [StudentController::class, 'data'])->name('students.data');

    Route::resource('students', StudentController::class);

    // Courses CRUD routes
    Route::get('/courses/search', [CourseController::class, 'search'])->name('courses.search');

    Route::resource('courses', CourseController::class);

});
