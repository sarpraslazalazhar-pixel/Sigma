<?php

namespace App\Livewire\Components;

use App\Services\PendingActionCounter;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class NotificationBell extends Component
{
    public int $unreadCount = 0;

    public int $pendingActionCount = 0;

    public bool $showDropdown = false;

    public bool $onlyUnread = false;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('notification-sent')]
    #[On('refresh-notifications')]
    public function refreshCount(): void
    {
        $user = Auth::user();
        if (! $user) {
            $this->unreadCount = 0;
            $this->pendingActionCount = 0;

            return;
        }

        $this->unreadCount = $user->unreadNotifications()->count();

        $counter = app(PendingActionCounter::class);
        $counter->clearCache();
        $this->pendingActionCount = $counter->forUser($user)['total'];

        $this->dispatch('sigma-badge-updated', unread: $this->unreadCount, pending: $this->pendingActionCount);
    }

    public function toggleDropdown(): void
    {
        $this->showDropdown = ! $this->showDropdown;
        if ($this->showDropdown) {
            $this->refreshCount();
        }
    }

    public function closeDropdown(): void
    {
        $this->showDropdown = false;
    }

    public function markAsRead(string $id)
    {
        $notification = Auth::user()?->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
            $this->refreshCount();

            $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
            if (! empty($data['url'])) {
                $this->showDropdown = false;

                return redirect($data['url']);
            }
        }
    }

    public function markAllAsRead(): void
    {
        Auth::user()?->unreadNotifications()->update(['read_at' => now()]);
        $this->refreshCount();
    }

    public function setOnlyUnread(bool $onlyUnread): void
    {
        $this->onlyUnread = $onlyUnread;
    }

    public function render()
    {
        $user = Auth::user();
        $notifications = $this->showDropdown && $user
            ? ($this->onlyUnread
                ? $user->unreadNotifications()->latest()->take(20)->get()
                : $user->notifications()->latest()->take(20)->get())
            : collect();

        return view('livewire.components.notification-bell', [
            'notifications' => $notifications,
        ]);
    }
}
