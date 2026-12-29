<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\EventCategoryController;
use App\Http\Controllers\EventSubCategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\ExpenseCategoryController;

// Public Privacy Notice (PDPA s.11 & Schedule V — English & Sinhala)
Route::view('privacy-policy', 'privacy-policy')->name('privacy.policy');

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.post');
});
Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Authenticated Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Users Management & System Administration (Admin Only)
    Route::middleware('role:Admin')->group(function () {
        Route::resource('users', UserController::class);

        // Audit Logs (Admin Only — contains IP addresses & activity trail)
        Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/{auditLog}', [\App\Http\Controllers\AuditLogController::class, 'show'])->name('audit-logs.show');

        // PDPA Data Subject Rights (Admin Only — Access Export s.13, Withdrawal s.14, Erasure s.16, DSR Register s.17)
        Route::get('admin/customers/{customer}/export-data', [\App\Http\Controllers\PrivacyRightsController::class, 'exportCustomerData'])->name('admin.customers.export-data');
        Route::post('admin/customers/{customer}/withdraw-consent', [\App\Http\Controllers\PrivacyRightsController::class, 'withdrawCustomerConsent'])->name('admin.customers.withdraw-consent');
        Route::post('admin/customers/{customer}/erase', [\App\Http\Controllers\PrivacyRightsController::class, 'eraseCustomerData'])->name('admin.customers.erase');
        Route::get('admin/users/{user}/export-data', [\App\Http\Controllers\PrivacyRightsController::class, 'exportUserData'])->name('admin.users.export-data');
        Route::get('admin/data-subject-requests', [\App\Http\Controllers\PrivacyRightsController::class, 'indexDsr'])->name('admin.dsr.index');
        Route::post('admin/data-subject-requests', [\App\Http\Controllers\PrivacyRightsController::class, 'storeDsr'])->name('admin.dsr.store');
        Route::patch('admin/data-subject-requests/{dsr}', [\App\Http\Controllers\PrivacyRightsController::class, 'updateDsr'])->name('admin.dsr.update');

        // Cache Clearing Route (Admin Only)
        Route::get('/clear-cache', function () {
            $outputs = [];
            foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $cmd) {
                Artisan::call($cmd);
                $outputs[] = trim(Artisan::output()) ?: "{$cmd} completed.";
            }
            try {
                Artisan::call('cache:clear');
                $outputs[] = trim(Artisan::output()) ?: 'cache:clear completed.';
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Manual cache:clear failed: ' . $e->getMessage());
                $outputs[] = 'Application cache skipped (check server logs).';
            }
            return '<h2>Clear Cache Status</h2><pre>' . e(implode("\n", $outputs)) . '</pre>';
        })->name('admin.clear-cache');

        // Run Pending Database Migrations (Admin Only — for shared hosting without SSH)
        Route::get('/admin/run-migrations', function () {
            try {
                Artisan::call('migrate', ['--force' => true]);
                $migrateOutput = trim(Artisan::output()) ?: 'Migrations completed.';

                foreach (['config:clear', 'route:clear', 'view:clear'] as $cmd) {
                    Artisan::call($cmd);
                }

                \App\Services\AuditLogger::log('migrations_run', 'System', 'Database Migrations', 'Executed pending database migrations via admin route');

                return '<h2>Migration Status</h2><pre>' . e($migrateOutput) . '</pre>'
                    . '<p>Next step: <a href="' . e(route('admin.encrypt-existing-nics')) . '">Encrypt existing plaintext customer NICs</a></p>';
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Admin run-migrations failed: ' . $e->getMessage());
                return response('<h2>Migration Failed</h2><p>Check <code>storage/logs/</code> for details.</p>', 500);
            }
        })->name('admin.run-migrations');

        // Backfill Encryption & Blind Index for Legacy Plaintext Customer NICs (Admin Only, Idempotent)
        Route::get('/admin/encrypt-existing-nics', function () {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'nic_hash')) {
                return response(
                    '<h2>Migration Required First</h2><p>Column <code>customers.nic_hash</code> does not exist yet. '
                    . 'Run <a href="' . e(route('admin.run-migrations')) . '">/admin/run-migrations</a> first.</p>',
                    400
                );
            }

            $encrypted = 0;
            $alreadyEncrypted = 0;
            $hashesBackfilled = 0;

            \Illuminate\Support\Facades\DB::table('customers')
                ->whereNotNull('nic')
                ->where('nic', '!=', '')
                ->orderBy('id')
                ->chunk(100, function ($rows) use (&$encrypted, &$alreadyEncrypted, &$hashesBackfilled) {
                    foreach ($rows as $row) {
                        try {
                            $plain = \Illuminate\Support\Facades\Crypt::decryptString($row->nic);
                            $alreadyEncrypted++;

                            if (empty($row->nic_hash)) {
                                \Illuminate\Support\Facades\DB::table('customers')
                                    ->where('id', $row->id)
                                    ->update(['nic_hash' => \App\Models\Customer::hashNic($plain)]);
                                $hashesBackfilled++;
                            }
                        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                            $trimmed = trim((string) $row->nic);
                            \Illuminate\Support\Facades\DB::table('customers')
                                ->where('id', $row->id)
                                ->update([
                                    'nic' => \Illuminate\Support\Facades\Crypt::encryptString($trimmed),
                                    'nic_hash' => \App\Models\Customer::hashNic($trimmed),
                                ]);
                            $encrypted++;
                        }
                    }
                });

            \App\Services\AuditLogger::log(
                'pdpa_nic_backfill',
                'System',
                'Customer NIC Encryption',
                "NIC encryption backfill completed: {$encrypted} encrypted, {$alreadyEncrypted} already encrypted, {$hashesBackfilled} hashes backfilled"
            );

            return '<h2>Customer NIC Encryption Backfill Complete</h2>'
                . '<pre>' . e("Newly encrypted: {$encrypted}\nAlready encrypted: {$alreadyEncrypted}\nHashes backfilled: {$hashesBackfilled}") . '</pre>'
                . '<p>Safe to re-run (idempotent). No plaintext NICs were logged or displayed.</p>';
        })->name('admin.encrypt-existing-nics');
    });

    // Masters / Settings
    Route::middleware('role:Admin,Manager')->group(function () {
        Route::post('banks/quick-store', [BankController::class, 'quickStore'])->name('banks.quick-store');
        Route::resource('banks', BankController::class);
        Route::post('banks/{bank}/toggle-status', [BankController::class, 'toggleStatus'])->name('banks.toggle-status');
        Route::post('banks/{bank}/set-primary', [BankController::class, 'setPrimary'])->name('banks.set-primary');
    });
    Route::resource('services', ServiceController::class);
    Route::resource('event-categories', EventCategoryController::class);
    Route::resource('event-sub-categories', EventSubCategoryController::class);
    Route::resource('expense-categories', ExpenseCategoryController::class);
    Route::get('event-sub-categories/{subCategory}/services', [EventSubCategoryController::class, 'getServices'])->name('event-sub-categories.services');
    Route::get('api/sub-category/{id}', [EventSubCategoryController::class, 'apiGetSubCategory'])->name('api.sub-category');
    Route::get('api/sub-categories/{categoryId}', [EventSubCategoryController::class, 'apiGetByCategory'])->name('api.sub-categories');

    // Customers
    Route::resource('customers', CustomerController::class);
    Route::match(['patch', 'post'], 'customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
    Route::post('customers/quick-store', [CustomerController::class, 'quickStore'])->name('customers.quick-store');
    Route::get('api/customers/search', [CustomerController::class, 'search'])->name('api.customers.search');

    // Events
    Route::resource('events', EventController::class);
    Route::get('events/{event}/create-order', [EventController::class, 'createOrder'])->name('events.create-order');

    // Orders
    Route::resource('orders', OrderController::class);
    Route::get('orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');
    Route::get('api/orders/event/{eventId}', [OrderController::class, 'getByEvent'])->name('api.orders.event');
    Route::get('api/event/{eventId}/order-details', [OrderController::class, 'apiGetEventDetails'])->name('api.event.order-details');

    // Payments
    Route::resource('payments', PaymentController::class);
    Route::get('payments/{payment}/print', [PaymentController::class, 'printReceipt'])->name('payments.print');
    Route::get('payments/create/{orderId}', [PaymentController::class, 'createForOrder'])->name('payments.create-for-order');

    // Cheques Management
    Route::get('cheques', [ChequeController::class, 'index'])->name('cheques.index');
    Route::post('cheques/store-in', [ChequeController::class, 'storeIn'])->name('cheques.store-in');
    Route::post('cheques/store-out', [ChequeController::class, 'storeOut'])->name('cheques.store-out');
    Route::post('cheques/{cheque}/deposit', [ChequeController::class, 'deposit'])->name('cheques.deposit');
    Route::post('cheques/{cheque}/realize', [ChequeController::class, 'realize'])->name('cheques.realize');
    Route::post('cheques/{cheque}/return', [ChequeController::class, 'returnCheque'])->name('cheques.return');
    Route::delete('cheques/{cheque}', [ChequeController::class, 'destroy'])->name('cheques.destroy');

    // Quotations
    Route::resource('quotations', QuotationController::class);
    Route::get('quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
    Route::get('quotations/{quotation}/convert-to-event', [QuotationController::class, 'convertToEvent'])->name('quotations.convert-to-event');

    // Expenses
    Route::post('expenses/categories/quick-store', [ExpenseController::class, 'quickStoreCategory'])->name('expense-categories.quick-store');
    Route::post('expense-categories/quick-store', [ExpenseController::class, 'quickStoreCategory'])->name('expense-categories.quick-store-alias');
    Route::resource('expenses', ExpenseController::class);

    // Bank/Cash Book
    Route::resource('bank-transactions', BankTransactionController::class);
    Route::get('cash-book', [BankTransactionController::class, 'cashBook'])->name('cash-book');
    Route::get('bank-book', [BankTransactionController::class, 'bankBook'])->name('bank-book');

    // Calendar
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('api/calendar/events', [CalendarController::class, 'getEvents'])->name('api.calendar.events');

    // Reports & SMS Logs (Admin & Manager Only)
    Route::middleware('role:Admin,Manager')->group(function () {
        Route::get('reports/cheques', [ReportController::class, 'chequesReport'])->name('reports.cheques');
        Route::get('reports/payments', [ReportController::class, 'paymentsReport'])->name('reports.payments');
        Route::get('reports/expenses', [ReportController::class, 'expensesReport'])->name('reports.expenses');
        Route::get('reports/transactions', [ReportController::class, 'transactionsReport'])->name('reports.transactions');
        Route::get('reports/order-pl', [ReportController::class, 'orderPL'])->name('reports.order-pl');
        Route::get('reports/monthly-pl', [ReportController::class, 'monthlyPL'])->name('reports.monthly-pl');
        Route::get('reports/customer-credit', [ReportController::class, 'customerCredit'])->name('reports.customer-credit');
        Route::get('reports/order-history', [ReportController::class, 'orderHistory'])->name('reports.order-history');

        // Customer SMS Logs & Retries (Fit SMS Gateway)
        Route::get('sms-logs', [\App\Http\Controllers\SmsLogController::class, 'index'])->name('sms-logs.index');
        Route::post('sms-logs/{smsLog}/resend', [\App\Http\Controllers\SmsLogController::class, 'resend'])->name('sms-logs.resend');
    });

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
});
