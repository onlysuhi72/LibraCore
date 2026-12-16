<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\LibraryNotification;

class AdminNotificationService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function notifyAdmins(
        string $type,
        string $title,
        string $message,
        string $url,
        array $meta = [],
    ): void {
        $admins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new LibraryNotification(
                type: $type,
                title: $title,
                message: $message,
                url: $url,
                meta: $meta,
            ));
        }
    }
}
