<?php

use App\Http\Controllers\ReportExportController;
use App\Livewire\Activity\Index as ActivityIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\Devices\Form as DeviceForm;
use App\Livewire\Devices\Index as DeviceIndex;
use App\Livewire\Farms\Form as FarmForm;
use App\Livewire\Farms\Index as FarmIndex;
use App\Livewire\Farms\Show as FarmShow;
use App\Livewire\History\Index as HistoryIndex;
use App\Livewire\History\Show as HistoryShow;
use App\Livewire\Lab\DatabaseLab;
use App\Livewire\Lab\DataStructureIndex;
use App\Livewire\Lab\GraphLab;
use App\Livewire\Lab\LinkedListLab;
use App\Livewire\Lab\QueueLab;
use App\Livewire\Lab\RecursionLab;
use App\Livewire\Lab\StackLab;
use App\Livewire\Lab\TreeLab;
use App\Livewire\Ponds\Form as PondForm;
use App\Livewire\Ponds\Index as PondIndex;
use App\Livewire\Ponds\Show as PondShow;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Reports\Index as ReportIndex;
use App\Livewire\Schedules\Form as ScheduleForm;
use App\Livewire\Schedules\Index as ScheduleIndex;
use App\Livewire\Simulation\Index as SimulationIndex;
use App\Livewire\Users\Index as UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // Peternakan
    Route::get('/farms', FarmIndex::class)->name('farms.index');
    Route::get('/farms/create', FarmForm::class)->name('farms.create');
    Route::get('/farms/{farm}', FarmShow::class)->name('farms.show');
    Route::get('/farms/{farm}/edit', FarmForm::class)->name('farms.edit');

    // Kolam
    Route::get('/ponds', PondIndex::class)->name('ponds.index');
    Route::get('/ponds/create', PondForm::class)->name('ponds.create');
    Route::get('/ponds/{pond}', PondShow::class)->name('ponds.show');
    Route::get('/ponds/{pond}/edit', PondForm::class)->name('ponds.edit');

    // Perangkat
    Route::get('/devices', DeviceIndex::class)->name('devices.index');
    Route::get('/devices/create', DeviceForm::class)->name('devices.create');
    Route::get('/devices/{device}/edit', DeviceForm::class)->name('devices.edit');

    // Jadwal pakan
    Route::get('/schedules', ScheduleIndex::class)->name('schedules.index');
    Route::get('/schedules/create', ScheduleForm::class)->name('schedules.create');
    Route::get('/schedules/{schedule}/edit', ScheduleForm::class)->name('schedules.edit');

    // Simulasi & riwayat
    Route::get('/simulation', SimulationIndex::class)->name('simulation.index');
    Route::get('/history', HistoryIndex::class)->name('history.index');
    Route::get('/history/{log}', HistoryShow::class)->name('history.show');

    // Laporan
    Route::get('/reports', ReportIndex::class)->name('reports.index');
    Route::get('/reports/export', ReportExportController::class)->name('reports.export');

    // Profil
    Route::get('/profile', ProfileEdit::class)->name('profile.edit');

    // Data Structure Laboratory
    Route::get('/lab', DataStructureIndex::class)->name('lab.index');
    Route::get('/lab/stack', StackLab::class)->name('lab.stack');
    Route::get('/lab/queue', QueueLab::class)->name('lab.queue');
    Route::get('/lab/linked-list', LinkedListLab::class)->name('lab.linked-list');
    Route::get('/lab/recursion', RecursionLab::class)->name('lab.recursion');
    Route::get('/lab/tree', TreeLab::class)->name('lab.tree');
    Route::get('/lab/graph', GraphLab::class)->name('lab.graph');
    Route::get('/lab/database', DatabaseLab::class)->name('lab.database');

    // Administrasi
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', UserIndex::class)->name('users.index');
        Route::get('/activity', ActivityIndex::class)->name('activity.index');
    });
});
