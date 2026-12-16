<?php

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookCopyController;
use App\Http\Controllers\Admin\BorrowerController;
use App\Http\Controllers\Admin\BorrowingController as AdminBorrowingController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Borrower\BookReviewController;
use App\Http\Controllers\Borrower\BorrowingController;
use App\Http\Controllers\Borrower\CatalogController;
use App\Http\Controllers\Borrower\FineController;
use App\Http\Controllers\Borrower\ReservationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('catalog/{book}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::post('catalog/{book}/borrow', [BorrowingController::class, 'store'])->name('catalog.borrow');
    Route::post('catalog/{book}/reviews', [BookReviewController::class, 'store'])->name('catalog.reviews.store');
    Route::put('catalog/{book}/reviews/{review}', [BookReviewController::class, 'update'])->name('catalog.reviews.update');
    Route::delete('catalog/{book}/reviews/{review}', [BookReviewController::class, 'destroy'])->name('catalog.reviews.destroy');
    Route::post('catalog/{book}/reserve', [ReservationController::class, 'store'])->name('catalog.reserve');

    Route::get('my-borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
    Route::post('my-borrowings/{transaction}/cancel', [BorrowingController::class, 'cancel'])->name('borrowings.cancel');
    Route::post('my-borrowings/{transaction}/renew', [BorrowingController::class, 'renew'])->name('borrowings.renew');

    Route::get('my-reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('my-reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    Route::get('my-fines', [FineController::class, 'index'])->name('fines.index');
    Route::get('my-fines/{fine}/receipt', [FineController::class, 'receipt'])->name('fines.receipt');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

Route::middleware(['auth', 'active', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('books', BookController::class);
        Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('copies.store');
        Route::patch('copies/{copy}', [BookCopyController::class, 'update'])->name('copies.update');
        Route::delete('copies/{copy}', [BookCopyController::class, 'destroy'])->name('copies.destroy');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('borrowers', [BorrowerController::class, 'index'])->name('borrowers.index');
        Route::get('borrowers/{borrower}', [BorrowerController::class, 'show'])->name('borrowers.show');
        Route::patch('borrowers/{borrower}', [BorrowerController::class, 'update'])->name('borrowers.update');
        Route::post('borrowers/{borrower}/toggle', [BorrowerController::class, 'toggle'])->name('borrowers.toggle');

        Route::get('borrowings', [AdminBorrowingController::class, 'index'])->name('borrowings.index');
        Route::post('borrowings/{transaction}/approve', [AdminBorrowingController::class, 'approve'])->name('borrowings.approve');
        Route::post('borrowings/{transaction}/reject', [AdminBorrowingController::class, 'reject'])->name('borrowings.reject');
        Route::post('borrowings/{transaction}/return', [AdminBorrowingController::class, 'returnBook'])->name('borrowings.return');
        Route::post('borrowings/{transaction}/renewal/approve', [AdminBorrowingController::class, 'approveRenewal'])->name('borrowings.renewal.approve');
        Route::post('borrowings/{transaction}/renewal/reject', [AdminBorrowingController::class, 'rejectRenewal'])->name('borrowings.renewal.reject');

        Route::get('reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::post('reservations/{reservation}/approve', [AdminReservationController::class, 'approve'])->name('reservations.approve');
        Route::post('reservations/{reservation}/pickup', [AdminReservationController::class, 'pickup'])->name('reservations.pickup');
        Route::post('reservations/{reservation}/reject', [AdminReservationController::class, 'reject'])->name('reservations.reject');

        Route::get('fines', [AdminFineController::class, 'index'])->name('fines.index');
        Route::get('fines/{fine}/receipt', [AdminFineController::class, 'receipt'])->name('fines.receipt');
        Route::post('fines/{fine}/pay', [AdminFineController::class, 'pay'])->name('fines.pay');
        Route::post('fines/{fine}/waive', [AdminFineController::class, 'waive'])->name('fines.waive');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
