<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookCopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookCopyRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookCopyController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function store(BookCopyRequest $request, Book $book): RedirectResponse
    {
        $copy = $book->copies()->create($request->validated());

        $this->activity->log(
            $request->user(),
            'copy.created',
            "Added copy {$copy->copy_code} for \"{$book->title}\".",
            $copy,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Copy {$copy->copy_code} added.",
        ]);
    }

    public function update(BookCopyRequest $request, BookCopy $copy): RedirectResponse
    {
        $copy->update($request->validated());

        $this->activity->log(
            $request->user(),
            'copy.updated',
            "Updated copy {$copy->copy_code}.",
            $copy,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Copy {$copy->copy_code} updated.",
        ]);
    }

    public function destroy(Request $request, BookCopy $copy): RedirectResponse
    {
        $hasOpenTransactions = $copy->transactions()
            ->whereIn('status', ['pending', 'approved', 'overdue'])
            ->exists();

        if ($hasOpenTransactions || $copy->status === BookCopyStatus::Borrowed) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'This copy is tied to an open loan and cannot be deleted.',
            ]);
        }

        $code = $copy->copy_code;
        $copy->delete();

        $this->activity->log($request->user(), 'copy.deleted', "Removed copy {$code}.");

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Copy {$code} removed.",
        ]);
    }
}
