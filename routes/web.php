<?php
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\RevenueController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Revenue
    Route::prefix('revenue')->name('revenues.')->group(function () {
        Route::get('/', [RevenueController::class, 'index'])->name('index');
        Route::post('/', [RevenueController::class, 'store'])->name('store');
        Route::post('/{revenue}/post', [RevenueController::class, 'post'])->name('post');
        Route::delete('/{revenue}', [RevenueController::class, 'destroy'])->name('destroy');
    });

    // Expenses
    Route::prefix('expense')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/guide', [ExpenseController::class, 'guide'])->name('guide');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
        Route::post('/{expense}/post', [ExpenseController::class, 'post'])->name('post');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
    });

    // Petty Cash
    Route::prefix('petty-cash')->name('petty-cash.')->group(function () {
        Route::get('/', [ExpenseController::class, 'pettyCashIndex'])->name('index');
        Route::post('/', [ExpenseController::class, 'pettyCashStore'])->name('store');
        Route::post('/{pettyCash}/approve', [ExpenseController::class, 'pettyCashApprove'])->name('approve');
        Route::post('/{pettyCash}/reject', [ExpenseController::class, 'pettyCashReject'])->name('reject');
        Route::post('/{pettyCash}/disburse', [ExpenseController::class, 'pettyCashDisburse'])->name('disburse');
    });

    // HR
    Route::prefix('hr')->name('employees.')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('store');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('destroy');
    });

    // Payroll
    Route::prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/', [PayrollController::class, 'index'])->name('index');
        Route::post('/generate', [PayrollController::class, 'generate'])->name('generate');
        Route::get('/{payroll}', [PayrollController::class, 'show'])->name('show');
        Route::post('/{payroll}/finalize', [PayrollController::class, 'finalize'])->name('finalize');
        Route::get('/payslip/{payrollItem}/print', [PayrollController::class, 'printPayslip'])->name('payslip.print');
    });

    // Accounting
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('/coa', [AccountingController::class, 'coaIndex'])->name('coa');
        Route::get('/journals', [AccountingController::class, 'journalIndex'])->name('journals');
        Route::post('/journals', [AccountingController::class, 'storeJournal'])->name('journals.store');
        Route::put('/journals/{journalEntry}', [AccountingController::class, 'updateJournal'])->name('journals.update');
        Route::delete('/journals/{journalEntry}', [AccountingController::class, 'destroyJournal'])->name('journals.destroy');
        Route::get('/reports/balance-sheet', [AccountingController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/reports/balance-sheet/print', [AccountingController::class, 'printBalanceSheet'])->name('balance-sheet.print');
        Route::get('/reports/profit-loss', [AccountingController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/reports/profit-loss/print', [AccountingController::class, 'printProfitLoss'])->name('profit-loss.print');
        Route::get('/reports/trial-balance', [AccountingController::class, 'trialBalance'])->name('trial-balance');
        Route::get('/reports/phu', [AccountingController::class, 'phuReport'])->name('phu');
        Route::get('/reports/phu/print', [AccountingController::class, 'printPhu'])->name('phu.print');
        Route::get('/reports/expense-detail', [AccountingController::class, 'expenseDetail'])->name('expense-detail');
        Route::get('/reports/expense-detail/print', [AccountingController::class, 'printExpenseDetail'])->name('expense-detail.print');
        Route::get('/reports/unit-poly-analytics', [AnalyticsController::class, 'unitPolyAnalytics'])->name('reports.unit-poly-analytics');
        Route::get('/reports/unit-poly-analytics/print', [AnalyticsController::class, 'printUnitPolyAnalytics'])->name('reports.unit-poly-analytics.print');
    });

    // Master Data Service Units & Polyclinics
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/service-units', [\App\Http\Controllers\ServiceUnitController::class, 'index'])->name('service-units.index');
        Route::post('/service-units', [\App\Http\Controllers\ServiceUnitController::class, 'store'])->name('service-units.store');
        Route::put('/service-units/{serviceUnit}', [\App\Http\Controllers\ServiceUnitController::class, 'update'])->name('service-units.update');
        Route::delete('/service-units/{serviceUnit}', [\App\Http\Controllers\ServiceUnitController::class, 'destroy'])->name('service-units.destroy');
        Route::post('/service-units/{serviceUnit}/poly', [\App\Http\Controllers\ServiceUnitController::class, 'storePoly'])->name('service-units.store-poly');
        Route::put('/polyclinics/{polyclinic}', [\App\Http\Controllers\ServiceUnitController::class, 'updatePoly'])->name('polyclinics.update');
        Route::delete('/polyclinics/{polyclinic}', [\App\Http\Controllers\ServiceUnitController::class, 'destroyPoly'])->name('polyclinics.destroy');
    });

    // User Management & Approval
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [\App\Http\Controllers\UserController::class, 'index'])->name('index');
        Route::post('/{user}/approve', [\App\Http\Controllers\UserController::class, 'approve'])->name('approve');
        Route::post('/{user}/role', [\App\Http\Controllers\UserController::class, 'updateRole'])->name('update-role');
        Route::post('/{user}/reject', [\App\Http\Controllers\UserController::class, 'reject'])->name('reject');
        Route::delete('/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__ . '/auth.php';
