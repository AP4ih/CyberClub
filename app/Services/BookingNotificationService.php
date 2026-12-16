<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\CyberClubDatabaseNotification;

class BookingNotificationService
{
    public function bookingCreated(Booking $booking): void
    {
        $booking->loadMissing(['user', 'computer']);
        $context = $this->context($booking);

        $this->notifyClient($booking, 'booking_created', 'Бронирование создано',
            'Ваше бронирование ' . $context . ' успешно создано.', route('account'));

        $this->notifyAdmins('booking_created', 'Новое бронирование',
            'Поступила новая заявка: ' . $context . '.', route('admin.bookings', ['q' => $booking->id]), $booking->id);
    }

    public function adminBookingCreated(Booking $booking): void
    {
        $booking->loadMissing(['user', 'computer']);
        $context = $this->context($booking);
        $this->notifyAdmins('booking_created', 'Новое бронирование',
            'Демо клиент ' . ($booking->user?->name ?? '') . ': ' . $context . '.',
            route('admin.bookings', ['q' => $booking->id]), $booking->id);
    }

    /** Ensure every administrator has one unread booking alert for this booking. */
    public function ensureAdminBookingNotification(Booking $booking): int
    {
        $booking->loadMissing(['user', 'computer']);
        $context = $this->context($booking);
        $created = 0;

        User::query()->where('role', 'admin')->get()->each(function (User $admin) use ($booking, $context, &$created) {
            $alreadyNotified = $admin->notifications()
                ->where('data->kind', 'booking_created')
                ->where('data->booking_id', (int) $booking->id)
                ->exists();

            if ($alreadyNotified) {
                return;
            }

            $admin->notify(new CyberClubDatabaseNotification([
                'kind' => 'booking_created',
                'title' => 'Новое бронирование',
                'message' => 'Клиент ' . ($booking->user?->name ?? '') . ': ' . $context . '.',
                'booking_id' => (int) $booking->id,
                'url' => route('admin.bookings', ['q' => $booking->id]),
            ]));
            $created++;
        });

        return $created;
    }

    public function bookingCancelled(Booking $booking, bool $byAdministrator = false): void
    {
        $booking->loadMissing(['user', 'computer']);
        $context = $this->context($booking);

        $this->notifyClient($booking, 'booking_cancelled', 'Бронирование отменено',
            'Бронирование ' . $context . ' отменено.' , route('account'));

        if (!$byAdministrator) {
            $this->notifyAdmins('booking_cancelled', 'Бронирование отменено',
                'Клиент отменил заявку: ' . $context . '. Игровое место освободилось.',
                route('admin.bookings', ['q' => $booking->id]), $booking->id);
        }
    }

    public function bookingRescheduled(Booking $booking): void
    {
        $booking->loadMissing(['user', 'computer']);
        $this->notifyClient($booking, 'booking_rescheduled', 'Бронирование перенесено',
            'Новое время: ' . $this->context($booking) . '.', route('account'));
    }

    public function bookingExtended(Booking $booking): void
    {
        $booking->loadMissing(['user', 'computer']);
        $this->notifyClient($booking, 'booking_extended', 'Бронирование продлено',
            'Время окончания бронирования ' . $this->pcLabel($booking) . ' изменено на ' . $booking->ends_at->format('d.m.Y H:i')
            . '. Новая расчётная стоимость: ' . number_format((float) $booking->total_price, 2, ',', ' ') . ' ₽.',
            route('account'));
    }

    public function bookingStatusChanged(Booking $booking, string $oldStatus, string $newStatus): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $booking->loadMissing(['user', 'computer']);
        $labels = [
            'confirmed' => 'Подтверждено',
            'in_progress' => 'Сеанс начался',
            'completed' => 'Завершено',
            'cancelled' => 'Отменено',
        ];
        $label = $labels[$newStatus] ?? $newStatus;

        $this->notifyClient($booking, 'booking_status_changed', 'Изменён статус бронирования',
            'Статус бронирования #' . $booking->id . ' (' . $this->pcLabel($booking) . ') изменён: ' . $label . '.',
            route('account'));
    }

    public function bookingReminder(Booking $booking): void
    {
        $booking->loadMissing(['user', 'computer']);
        $this->notifyClient($booking, 'booking_reminder', 'Скоро начнётся игровой сеанс',
            'Напоминание: бронирование ' . $this->context($booking) . ' начнётся менее чем через час.',
            route('account'));
    }

    private function notifyClient(Booking $booking, string $type, string $title, string $message, string $url): void
    {
        if (!$booking->user) {
            return;
        }

        $booking->user->notify(new CyberClubDatabaseNotification([
            'kind' => $type,
            'title' => $title,
            'message' => $message,
            'booking_id' => (int) $booking->id,
            'url' => $url,
        ]));
    }

    private function notifyAdmins(string $type, string $title, string $message, string $url, int $bookingId): void
    {
        User::query()->where('role', 'admin')->get()->each(function (User $admin) use ($type, $title, $message, $url, $bookingId) {
            $admin->notify(new CyberClubDatabaseNotification([
                'kind' => $type,
                'title' => $title,
                'message' => $message,
                'booking_id' => $bookingId,
                'url' => $url,
            ]));
        });
    }

    private function context(Booking $booking): string
    {
        return '#' . $booking->id . ' / ' . $this->pcLabel($booking) . ' на '
            . $booking->starts_at->format('d.m.Y') . ' с ' . $booking->starts_at->format('H:i')
            . ' до ' . $booking->ends_at->format('H:i');
    }

    private function pcLabel(Booking $booking): string
    {
        $number = $booking->computer?->number;
        return $number !== null ? 'PC-' . str_pad((string) $number, 2, '0', STR_PAD_LEFT) : 'компьютер';
    }
}
