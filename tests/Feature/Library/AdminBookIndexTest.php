<?php

use App\Models\Book;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators see books sorted by title by default', function () {
    $admin = User::factory()->admin()->create();
    Book::factory()->create([
        'title' => 'Zebra Stories',
        'publication_year' => 2025,
    ]);
    Book::factory()->create([
        'title' => 'Atlas of Books',
        'publication_year' => 2020,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.books.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Books/Index')
            ->where('filters.sort', 'title')
            ->where('books.data.0.title', 'Atlas of Books')
            ->where('books.data.1.title', 'Zebra Stories'));
});

test('administrators can sort books by newest publication year', function () {
    $admin = User::factory()->admin()->create();
    Book::factory()->create([
        'title' => 'Older Story',
        'publication_year' => 2020,
    ]);
    Book::factory()->create([
        'title' => 'Newer Story',
        'publication_year' => 2025,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.books.index', ['sort' => 'year']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Books/Index')
            ->where('filters.sort', 'year')
            ->where('books.data.0.title', 'Newer Story')
            ->where('books.data.1.title', 'Older Story'));
});

test('administrators see twelve books per page', function () {
    $admin = User::factory()->admin()->create();
    Book::factory()->count(25)->create();

    $this->actingAs($admin)
        ->get(route('admin.books.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Books/Index')
            ->where('books.from', 1)
            ->where('books.to', 12)
            ->where('books.total', 25)
            ->where('books.per_page', 12));
});
