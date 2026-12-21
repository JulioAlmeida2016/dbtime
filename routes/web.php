<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompensationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TimeSessionController;
use App\Http\Controllers\CompanyController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('guest')->group(function () {
    Route::get('/senha/esqueci', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/senha/esqueci', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/senha/resetar/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/senha/resetar', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.reset.store');
});
Route::middleware('auth')->group(function () {
    Route::get('/senha', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/senha', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
});
Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/painel', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/relatorios/banco-de-horas', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/relatorios/banco-de-horas.csv', [\App\Http\Controllers\ReportController::class, 'csv'])->name('reports.csv');
    Route::get('/compensacoes', [CompensationController::class, 'index'])->name('compensations.index');
    Route::post('/compensacoes/{compensation}/decisao', [CompensationController::class, 'decide'])->name('compensations.decide');
    Route::post('/compensacoes/{compensation}/realizar', [CompensationController::class, 'complete'])->name('compensations.complete');
    Route::post('/compensacoes/{compensation}/cancelar', [CompensationController::class, 'cancel'])->name('compensations.cancel');
    Route::get('/colaboradores', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/colaboradores', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/colaboradores/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/colaboradores/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::get('/jornadas', [TimeSessionController::class, 'index'])->name('sessions.index');
    Route::post('/jornadas', [TimeSessionController::class, 'store'])->name('sessions.store');
    Route::put('/jornadas/{workSession}', [TimeSessionController::class, 'update'])->name('sessions.update');
    Route::delete('/jornadas/{workSession}', [TimeSessionController::class, 'destroy'])->name('sessions.destroy');
    Route::post('/compensacoes', [CompensationController::class, 'store'])->name('compensations.store');
});
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('/empresas', [CompanyController::class, 'store'])->name('companies.store');
    Route::post('/setores', [CompanyController::class, 'storeDepartment'])->name('departments.store');
    Route::put('/setores/{department}', [CompanyController::class, 'updateDepartment'])->name('departments.update');
    Route::get('/usuarios', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
    Route::post('/usuarios', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
    Route::put('/usuarios/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
    Route::patch('/usuarios/{user}/acesso', [\App\Http\Controllers\UserController::class, 'toggleAccess'])->name('users.toggle-access');
    Route::delete('/usuarios/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/feriados', [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('/feriados', [HolidayController::class, 'store'])->name('holidays.store');
    Route::put('/feriados/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
    Route::delete('/feriados/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
});
Route::middleware(['auth', 'role:employee'])->group(function () {
    Route::get('/meu-banco', [\App\Http\Controllers\EmployeePortalController::class, 'index'])->name('employee.portal');
    Route::get('/meu-relatorio', [EmployeeReportController::class, 'index'])->name('employee.reports.index');
    Route::get('/meu-relatorio.csv', [EmployeeReportController::class, 'csv'])->name('employee.reports.csv');
    Route::post('/meu-banco/jornadas', [TimeSessionController::class, 'store'])->name('employee.sessions.store');
    Route::put('/meu-banco/jornadas/{workSession}', [TimeSessionController::class, 'updateOwn'])->name('employee.sessions.update');
    Route::delete('/meu-banco/jornadas/{workSession}', [TimeSessionController::class, 'destroy'])->name('employee.sessions.destroy');
    Route::post('/meu-banco/compensacoes', [CompensationController::class, 'store'])->name('employee.compensations.store');
});
