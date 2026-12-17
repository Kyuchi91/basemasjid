<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\FirstAdminController;
use App\Http\Controllers\ReportAssistantController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequireAccountRole;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => to_route('login'));

Route::prefix('admin')->group(function () {
    Route::prefix('setup')->middleware('throttle:12,1')->group(function () {
        Route::get('/{token}', [FirstAdminController::class, 'accept'])->where('token', '[a-f0-9]{64}')->name('setup.accept');
        Route::get('/', [FirstAdminController::class, 'create'])->name('setup.create');
        Route::post('/', [FirstAdminController::class, 'store'])->name('setup.store');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:8,1')->name('login.submit');
    });

    Route::middleware(['auth', RequireAccountRole::class.':admin'])->group(function () {
        Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
        Route::get('/', [WorkspaceController::class, 'show'])->name('home');
        Route::get('/mobile', [WorkspaceController::class, 'show'])->name('home.mobile');
        Route::get('/ledger-overview', [AccountingController::class, 'overview'])->name('ledger.overview');
        Route::get('/workspace/data', [WorkspaceController::class, 'data'])->name('workspace.data');
        Route::get('/workspace/report', [WorkspaceController::class, 'report'])->name('workspace.report');
        Route::post('/backup', BackupController::class)->name('backup.download');
        Route::get('/workspace/treasury/{id}', [WorkspaceController::class, 'treasuryRecord'])->whereNumber('id')->name('workspace.treasury');
        Route::post('/workspace/{operation}', [WorkspaceController::class, 'write'])->name('workspace.write');
        Route::get('/invoices', [AccountingController::class, 'invoices'])->name('invoices');
        Route::post('/invoices', [AccountingController::class, 'issue'])->name('invoices.issue');
        Route::get('/invoices/{id}', [AccountingController::class, 'invoice'])->whereNumber('id')->name('invoices.show');
        Route::get('/suppliers', [AccountingController::class, 'suppliers'])->name('suppliers');
        Route::post('/suppliers', [AccountingController::class, 'owe'])->name('suppliers.owe');
        Route::get('/receipts/{id}', [AccountingController::class, 'receipt'])->whereNumber('id')->name('receipts.show');
        Route::get('/vouchers/{id}', [AccountingController::class, 'voucher'])->whereNumber('id')->name('vouchers.show');
        Route::post('/payments/{id}', [AccountingController::class, 'pay'])->whereNumber('id')->name('payments');
        Route::get('/journal', [AccountingController::class, 'journal'])->name('journal');
        Route::post('/journal/movement', [AccountingController::class, 'movement'])->name('journal.movement');
        Route::post('/journal', [AccountingController::class, 'manual'])->name('journal.post');
        Route::get('/journal.csv', [AccountingController::class, 'export'])->name('journal.export');
        Route::get('/accounts', [AccountingController::class, 'accounts'])->name('accounts');
        Route::post('/accounts', [AccountingController::class, 'addAccount'])->name('accounts.add');
        Route::get('/bank-accounts', [AccountingController::class, 'bankAccounts'])->name('bank-accounts');
        Route::post('/bank-accounts', [AccountingController::class, 'addBankAccount'])->name('bank-accounts.add');
        Route::patch('/bank-accounts/{code}', [AccountingController::class, 'renameBankAccount'])->whereNumber('code')->name('bank-accounts.rename');
        Route::get('/reports', [AccountingController::class, 'reports'])->name('reports');
        Route::get('/reports/annual-statement', [AccountingController::class, 'annualStatement'])->name('reports.annual-statement');
        Route::get('/reports/monthly-statement', [AccountingController::class, 'monthlyStatement'])->name('reports.monthly-statement');
        Route::get('/reports/income-statement', [AccountingController::class, 'incomeStatement'])->name('reports.income-statement');
        Route::get('/reports/expense-statement', [AccountingController::class, 'expenseStatement'])->name('reports.expense-statement');
        Route::get('/reports/friday-collections', [AccountingController::class, 'fridayStatement'])->name('reports.friday-statement');
        Route::post('/assistant', ReportAssistantController::class)->middleware('throttle:10,1')->name('assistant.ask');
        Route::get('/transactions', [AccountingController::class, 'transactions'])->name('transactions');
        Route::get('/settings', [AccountingController::class, 'settings'])->name('settings');
        Route::post('/settings', [AccountingController::class, 'saveSettings'])->name('settings.save');
        Route::get('/settings/ai', [AccountingController::class, 'aiSettings'])->name('settings.ai');
        Route::post('/settings/ai', [AccountingController::class, 'saveAiSettings'])->name('settings.ai.save');
        Route::post('/settings/ai/test', [AccountingController::class, 'testAiSettings'])->middleware('throttle:6,1')->name('settings.ai.test');
        Route::delete('/settings/ai', [AccountingController::class, 'clearAiSettings'])->name('settings.ai.clear');
        Route::get('/settings/statement-signatures', [AccountingController::class, 'statementSignatures'])->name('settings.statement-signatures');
        Route::post('/settings/statement-signatures', [AccountingController::class, 'saveStatementSignatures'])->name('settings.statement-signatures.save');
    });
});
