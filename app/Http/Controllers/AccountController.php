<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Computer;
use App\Services\BookingNotificationService;
use App\Services\BookingPricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $now = now();

        // Update the state of individual bookings. No booking group or wait-list logic is used.
        Booking::where('status', 'confirmed')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->update(['status' => 'in_progress']);

        Booking::where('status', 'in_progress')
            ->where('ends_at', '<=', $now)
            ->update(['status' => 'completed']);

        // Every row is one independent booking for one computer, including older rows
        // that were previously created as part of a group.
        $bookings = $user->bookings()
            ->with(['computer', 'tariff'])
            ->latest('starts_at')
            ->get();

        $tracked = $bookings->whereIn('status', ['completed', 'in_progress']);
        $stats = [
            'visits' => $tracked->count(),
            'minutes' => (int) $tracked->sum(fn ($booking) => (int) ($booking->duration_minutes ?: $booking->duration_hours * 60)),
            'spent' => (float) $bookings->whereIn('status', ['confirmed', 'in_progress', 'completed'])->sum('total_price'),
        ];

        return view('account.index', compact('user', 'bookings', 'stats'));
    }

    /**
     * Extend the current session. The computer row is locked first, matching
     * the lock order used when a customer creates a new booking.
     */
    public function extend(Request $request, Booking $booking, BookingNotificationService $notifications, BookingPricingService $pricing)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'extension_minutes' => ['required', 'integer', 'in:60,120'],
        ]);
        $extensionMinutes = (int) $data['extension_minutes'];

        DB::transaction(function () use ($booking, $request, $extensionMinutes, $pricing) {
            // Serialize extension requests with new bookings for the same PC.
            $computer = Computer::whereKey($booking->computer_id)->lockForUpdate()->firstOrFail();

            $locked = Booking::with('tariff')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($locked->user_id === $request->user()->id, 404);

            $now = now();
            $isUpcoming = $locked->status === 'confirmed' && $locked->starts_at->gt($now);
            $isRunning = $locked->status === 'in_progress'
                && $locked->starts_at->lte($now)
                && $locked->ends_at->gt($now);

            if (!$isUpcoming && !$isRunning) {
                throw ValidationException::withMessages([
                    'booking' => 'Дополнительное время можно купить только для будущей или текущей брони.',
                ]);
            }

            $currentDuration = (int) ($locked->duration_minutes ?: ($locked->duration_hours * 60));
            $newDuration = $currentDuration + $extensionMinutes;

            if ($newDuration > 720) {
                throw ValidationException::withMessages([
                    'booking' => 'Общая продолжительность бронирования не может превышать 12 часов.',
                ]);
            }

            $oldEnd = $locked->ends_at->copy();
            $newEnd = $oldEnd->copy()->addMinutes($extensionMinutes);

            // Check only the added part [oldEnd, newEnd). A booking that starts
            // exactly at oldEnd is a conflict and prevents buying more time.
            $conflict = Booking::query()
                ->where('computer_id', $locked->computer_id)
                ->whereIn('status', ['confirmed', 'in_progress'])
                ->where('starts_at', '<', $newEnd)
                ->where('ends_at', '>', $oldEnd)
                ->where('id', '!=', $locked->id)
                ->orderBy('starts_at')
                ->first(['id', 'starts_at', 'ends_at']);

            if ($conflict) {
                $label = 'PC-' . str_pad((string) $computer->number, 2, '0', STR_PAD_LEFT);

                throw ValidationException::withMessages([
                    'booking' => $label . ' уже забронирован с '
                        . $conflict->starts_at->format('H:i') . ' до '
                        . $conflict->ends_at->format('H:i')
                        . '. Дополнительное время купить нельзя.',
                ]);
            }

            $hourlyRate = $locked->hourly_rate;
            if ($hourlyRate === null && $locked->tariff) {
                $hourlyRate = $locked->tariff->price_per_hour;
            }

            if ($hourlyRate === null) {
                throw ValidationException::withMessages([
                    'booking' => 'Не удалось определить стоимость часа. Обратитесь к администратору.',
                ]);
            }

            $billableMinutes = max(0, $newDuration - (int) $locked->bonus_minutes);
            $quote = $pricing->quote((float) $hourlyRate, $locked->starts_at, $billableMinutes, $this->percentagePromo($locked->promo_code));

            $locked->update([
                'ends_at' => $newEnd,
                'duration_minutes' => $newDuration,
                'duration_hours' => (int) ceil($newDuration / 60),
                'hourly_rate' => $hourlyRate,
                'total_price' => $quote['total_price'],
                'discount_amount' => $quote['discount_amount'],
                'day_discount_amount' => $quote['day_discount_amount'],
            ]);
        }, 3);

        $notifications->bookingExtended($booking->fresh());

        $hours = $extensionMinutes / 60;
        return back()->with('success', 'К бронированию добавлено ' . $hours . ' ч. Стоимость обновлена.');
    }

    /**
     * Move a future booking to another date/time without changing the PC
     * or its duration.
     */
    public function reschedule(Request $request, Booking $booking, BookingNotificationService $notifications, BookingPricingService $pricing)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:now'],
        ]);

        $newStart = Carbon::createFromFormat('Y-m-d\\TH:i', $data['starts_at'], config('app.timezone'));
        if (!in_array((int) $newStart->format('i'), [0, 30], true)) {
            throw ValidationException::withMessages([
                'starts_at' => 'Выбери время с шагом 30 минут.',
            ]);
        }

        if ($newStart->lt(now()) || $newStart->gte(now()->startOfDay()->addDays(7))) {
            throw ValidationException::withMessages([
                'starts_at' => 'Перенести бронь можно только на ближайшие 7 календарных дней.',
            ]);
        }

        DB::transaction(function () use ($booking, $request, $newStart, $pricing) {
            $computer = Computer::whereKey($booking->computer_id)->lockForUpdate()->firstOrFail();

            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->user_id === $request->user()->id, 404);

            if ($locked->status !== 'confirmed' || !$locked->starts_at->gt(now())) {
                throw ValidationException::withMessages([
                    'booking' => 'Переносить можно только будущие подтверждённые бронирования.',
                ]);
            }

            if ($computer->status !== 'active') {
                throw ValidationException::withMessages([
                    'booking' => 'Компьютер находится на обслуживании. Перенос недоступен.',
                ]);
            }

            $duration = (int) ($locked->duration_minutes ?: ($locked->duration_hours * 60));
            $newEnd = $newStart->copy()->addMinutes($duration);

            $conflict = Booking::query()
                ->where('computer_id', $locked->computer_id)
                ->whereIn('status', ['confirmed', 'in_progress'])
                ->where('starts_at', '<', $newEnd)
                ->where('ends_at', '>', $newStart)
                ->where('id', '!=', $locked->id)
                ->orderBy('starts_at')
                ->first(['id', 'starts_at', 'ends_at']);

            if ($conflict) {
                throw ValidationException::withMessages([
                    'booking' => 'На это время компьютер уже забронирован с '
                        . $conflict->starts_at->format('d.m H:i') . ' до '
                        . $conflict->ends_at->format('H:i') . '. Выбери другой интервал.',
                ]);
            }

            $hourlyRate = (float) ($locked->hourly_rate ?? $locked->tariff?->price_per_hour ?? 0);
            $billableMinutes = max(0, $duration - (int) $locked->bonus_minutes);
            $quote = $pricing->quote($hourlyRate, $newStart, $billableMinutes, $this->percentagePromo($locked->promo_code));

            $locked->update([
                'starts_at' => $newStart,
                'ends_at' => $newEnd,
                'total_price' => $quote['total_price'],
                'discount_amount' => $quote['discount_amount'],
                'day_discount_amount' => $quote['day_discount_amount'],
                'reminder_sent_at' => null,
            ]);
        }, 3);

        $notifications->bookingRescheduled($booking->fresh());

        return back()->with('success', 'Время бронирования успешно изменено.');
    }

    /**
     * Reuse the computer and duration from a previous booking, but let the
     * customer choose a fresh date and time on the normal booking page.
     */
    public function repeat(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $booking->load(['computer', 'tariff']);
        if (!$booking->computer || $booking->computer->status !== 'active') {
            return back()->withErrors([
                'booking' => 'Этот компьютер сейчас недоступен. Выбери другое место.',
            ]);
        }

        if (!$booking->tariff || !$booking->tariff->is_active) {
            return back()->withErrors([
                'booking' => 'Тариф этого компьютера отключён. Выбери другое место.',
            ]);
        }

        $durationMinutes = (int) ($booking->duration_minutes ?: ($booking->duration_hours * 60));
        $durationMinutes = max(30, min(720, (int) (floor($durationMinutes / 30) * 30)));

        return redirect()
            ->route('booking.create', [
                'computer_id' => $booking->computer_id,
                'duration_minutes' => $durationMinutes,
            ])
            ->with('success', 'Компьютер и продолжительность перенесены в новую форму. Выбери дату и время.');
    }


    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email,' . $user->id],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $updates = [
            'name' => trim($data['name']),
            'email' => mb_strtolower($data['email']),
        ];

        if (!empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }

        $user->update($updates);

        return back()->with('success', 'Данные профиля сохранены.');
    }

    public function printBooking(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $booking->load(['computer', 'tariff', 'user']);

        return view('account.booking-ticket', compact('booking'));
    }

    private function percentagePromo(?string $code): ?array
    {
        return match (strtoupper((string) $code)) {
            'START5' => ['type' => 'percent', 'value' => 5],
            'NIGHT10' => ['type' => 'percent', 'value' => 10],
            default => null,
        };
    }


}
