<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\BuildingManagementController;
use App\Http\Controllers\WimsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function(){
    Route::get('/login',[AuthController::class,'show'])->name('login');
    Route::post('/login',[AuthController::class,'login']);
    Route::get('/forgot-password',[AuthController::class,'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password',[AuthController::class,'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}',[AuthController::class,'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password',[AuthController::class,'resetPassword'])->name('password.update');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function(){
    Route::get('/no-access', fn () => view('no-access'))->name('no-access');
    Route::get('/announcements',[AnnouncementController::class,'index'])->middleware('module:announcements')->name('announcements.index');
    Route::post('/announcements',[AnnouncementController::class,'store'])->middleware(['module:announcements','role:admin,president'])->name('announcements.store');
    Route::get('/buildings',[BuildingManagementController::class,'index'])->middleware(['module:building_management','role:admin,president'])->name('buildings.index');
    Route::post('/buildings',[BuildingManagementController::class,'storeBuilding'])->middleware(['module:building_management','role:admin'])->name('buildings.store');
    Route::patch('/buildings/{id}/president',[BuildingManagementController::class,'updatePresident'])->middleware(['module:building_management','role:admin'])->name('buildings.president.update');
    Route::post('/buildings/floors',[BuildingManagementController::class,'storeFloor'])->middleware(['module:building_management','role:admin,president'])->name('buildings.floors.store');
    Route::post('/buildings/rooms',[BuildingManagementController::class,'storeRoom'])->middleware(['module:building_management','role:admin,president'])->name('buildings.rooms.store');
    Route::get('/change-password',[AuthController::class,'showChangePasswordForm'])->name('password.change');
    Route::post('/change-password',[AuthController::class,'changePassword'])->name('password.change.update');
    Route::get('/',[WimsController::class,'dashboard'])->middleware('module:dashboard')->name('dashboard');
    Route::get('/complaints',[WimsController::class,'complaints'])->middleware('module:maintenance_complaints')->name('complaints.index');
    Route::post('/complaints',[WimsController::class,'storeComplaint'])->middleware('module:maintenance_complaints')->name('complaints.store');
    Route::patch('/complaints/{id}',[WimsController::class,'reviewComplaint'])->middleware(['module:maintenance_complaints','role:admin,president'])->name('complaints.review');
    Route::get('/neighbourhood-complaints',[WimsController::class,'neighbourhoodComplaints'])->middleware('module:neighbourhood_complaint')->name('neighbourhood-complaints.index');
    Route::post('/neighbourhood-complaints',[WimsController::class,'storeNeighbourhoodComplaint'])->middleware('module:neighbourhood_complaint')->name('neighbourhood-complaints.store');
    Route::patch('/neighbourhood-complaints/{id}',[WimsController::class,'reviewNeighbourhoodComplaint'])->middleware(['module:neighbourhood_complaint','role:admin,president'])->name('neighbourhood-complaints.review');
    Route::patch('/neighbourhood-complaints/{id}/complete',[WimsController::class,'completeNeighbourhoodComplaint'])->middleware(['module:neighbourhood_complaint','role:president'])->name('neighbourhood-complaints.complete');
    Route::get('/jobs',[WimsController::class,'jobs'])->middleware('module:job_order')->name('jobs.index');
    Route::post('/jobs',[WimsController::class,'storeJob'])->middleware(['module:job_order','role:admin,president'])->name('jobs.store');
    Route::patch('/jobs/{id}',[WimsController::class,'updateJob'])->middleware(['module:job_order','role:admin,president,maintenance'])->name('jobs.update');
    Route::patch('/jobs/{id}/complete',[WimsController::class,'completeJob'])->middleware(['module:job_order','role:maintenance'])->name('jobs.complete');
    Route::get('/evidence/{id}',[WimsController::class,'showEvidence'])->whereNumber('id')->name('evidence.show');
    Route::get('/inventory',[WimsController::class,'inventory'])->middleware('module:inventory')->name('inventory.index');
    Route::get('/inventory/items/{id}/history',[WimsController::class,'inventoryHistory'])->middleware('module:inventory')->name('inventory.items.history');
    Route::post('/inventory/items',[WimsController::class,'storeItem'])->middleware(['module:inventory','role:admin,inventory'])->name('inventory.items.store');
    Route::get('/inventory/stock', fn () => redirect()->route('inventory.index'))->middleware(['module:inventory','role:admin,inventory']);
    Route::post('/inventory/stock',[WimsController::class,'stock'])->middleware(['module:inventory','role:admin,inventory'])->name('inventory.stock');
    Route::get('/reports',[WimsController::class,'reports'])->middleware('module:reports')->name('reports.index');
    Route::get('/reports/export/{format}',[WimsController::class,'exportInventoryReport'])->middleware('module:reports')->whereIn('format',['pdf','excel'])->name('reports.export');
    Route::get('/users',[WimsController::class,'users'])->middleware('module:user_management')->name('users.index');
    Route::get('/users/create',[WimsController::class,'createUser'])->middleware('module:user_management')->name('users.create');
    Route::post('/users',[WimsController::class,'storeUser'])->middleware('module:user_management')->name('users.store');
    Route::get('/users/{user}/edit',[WimsController::class,'editUser'])->middleware('module:user_management')->name('users.edit');
    Route::patch('/users/{user}',[WimsController::class,'updateUser'])->middleware('module:user_management')->name('users.update');
    Route::patch('/users/{user}/access',[WimsController::class,'updateUserAccess'])->middleware('module:user_management')->name('users.access.update');
    Route::get('/monthly-fees',[WimsController::class,'monthlyFees'])->middleware('module:monthly_fee')->name('monthly-fees.index');
    Route::post('/monthly-fees',[WimsController::class,'storeMonthlyFee'])->middleware(['module:monthly_fee','role:admin,president'])->name('monthly-fees.store');
    Route::patch('/monthly-fees/{id}',[WimsController::class,'updateMonthlyFee'])->middleware(['module:monthly_fee','role:admin,president'])->name('monthly-fees.update');
    Route::post('/monthly-fees/{id}/payment',[WimsController::class,'submitFeePayment'])->middleware(['module:monthly_fee','role:homeowner'])->name('monthly-fees.payment');
    Route::post('/monthly-fees/{id}/approve',[WimsController::class,'approveFeePayment'])->middleware(['module:monthly_fee','role:president'])->name('monthly-fees.approve');
    Route::post('/president/activities',[WimsController::class,'storePresidentActivity'])->middleware(['module:dashboard','role:president'])->name('president.activities.store');
});
