<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Computer;
use App\Models\Tariff;
use App\Models\User;
use App\Services\BookingNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        $stats = [
            'computers' => Computer::where('status', 'active')->count(),
            'users' => User::where('role', 'client')->count(),
            'bookings' => Booking::count(),
            'revenue' => Booking::whereIn('status', ['confirmed', 'in_progress', 'completed'])->sum('total_price'),
        ];
        $computers = Computer::with(['tariff'])->withCount('bookings')->orderBy('number')->get();
        $tariffs = Tariff::withCount('computers')->orderBy('price_per_hour')->get();
        $bookings = Booking::with(['user', 'computer', 'tariff'])->latest()->limit(15)->get();
        $recentUsers = User::where('role', 'client')->latest()->limit(12)->get();

        return view('admin.index', compact('stats', 'computers', 'tariffs', 'bookings', 'recentUsers'));
    }

    public function bookings(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:confirmed,in_progress,cancelled,completed'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = Booking::query()->with(['user', 'computer', 'tariff']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('starts_at', $filters['date']);
        }

        if (!empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function ($builder) use ($term) {
                if (ctype_digit($term)) {
                    $builder->orWhere('id', (int) $term)
                        ->orWhereHas('computer', function ($computerQuery) use ($term) {
                            $computerQuery->where('number', (int) $term);
                        });
                }

                $builder->orWhereHas('user', function ($userQuery) use ($term) {
                    $userQuery->where('name', 'like', '%' . $term . '%')
                        ->orWhere('email', 'like', '%' . $term . '%');
                })->orWhereHas('computer', function ($computerQuery) use ($term) {
                    $computerQuery->where('name', 'like', '%' . $term . '%');
                });
            });
        }

        $bookings = $query->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Booking::count(),
            'today' => Booking::whereDate('starts_at', today())->count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
        ];

        return view('admin.bookings', compact('bookings', 'filters', 'summary'));
    }

    public function storeComputer(Request $request)
    {
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:999', 'unique:computers,number'],
            'name' => ['required', 'string', 'max:100'],
            'zone' => ['required', 'string', 'max:60'],
            'tariff_id' => ['required', 'integer', 'exists:tariffs,id'],
            'cpu' => ['nullable', 'string', 'max:120'],
            'gpu' => ['nullable', 'string', 'max:120'],
            'ram' => ['nullable', 'string', 'max:40'],
            'monitor' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:active,maintenance'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        Computer::create($data);
        return back()->with('success', 'Компьютер добавлен.');
    }

    public function updateComputer(Request $request, Computer $computer)
    {
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:999', 'unique:computers,number,'.$computer->id],
            'name' => ['required', 'string', 'max:100'],
            'zone' => ['required', 'string', 'max:60'],
            'tariff_id' => ['required', 'integer', 'exists:tariffs,id'],
            'cpu' => ['nullable', 'string', 'max:120'],
            'gpu' => ['nullable', 'string', 'max:120'],
            'ram' => ['nullable', 'string', 'max:40'],
            'monitor' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:active,maintenance'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $computer->update($data);
        return back()->with('success', 'Данные компьютера обновлены.');
    }

    public function destroyComputer(Computer $computer)
    {
        if ($computer->bookings()->exists()) {
            return back()->withErrors(['computer' => 'Нельзя удалить компьютер, у которого есть история бронирований. Можно перевести его на обслуживание.']);
        }
        $computer->delete();
        return back()->with('success', 'Компьютер удалён.');
    }

    public function storeTariff(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_per_hour' => ['required', 'numeric', 'min:1', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        Tariff::create($data);
        return back()->with('success', 'Класс оборудования добавлен.');
    }

    public function updateTariff(Request $request, Tariff $tariff)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_per_hour' => ['required', 'numeric', 'min:1', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $tariff->update($data);
        return back()->with('success', 'Класс оборудования обновлён.');
    }

    public function destroyTariff(Tariff $tariff)
    {
        if ($tariff->bookings()->exists() || $tariff->computers()->exists()) {
            return back()->withErrors(['tariff' => 'Этот класс назначен компьютерам или использовался в бронированиях. Отключите его вместо удаления.']);
        }
        $tariff->delete();
        return back()->with('success', 'Класс оборудования удалён.');
    }

    public function updateBooking(Request $request, Booking $booking, BookingNotificationService $notifications)
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,in_progress,cancelled,completed']]);

        $oldStatus = null;
        $changed = false;
        DB::transaction(function () use ($booking, $data, &$oldStatus, &$changed) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;

            if (in_array($data['status'], ['confirmed', 'in_progress'], true)) {
                // Use the same per-computer lock as customer bookings.
                Computer::whereKey($locked->computer_id)->lockForUpdate()->firstOrFail();

                $conflict = Booking::query()
                    ->where('computer_id', $locked->computer_id)
                    ->whereIn('status', ['confirmed', 'in_progress'])
                    ->where('starts_at', '<', $locked->ends_at)
                    ->where('ends_at', '>', $locked->starts_at)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                if ($conflict) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'booking' => 'Нельзя подтвердить бронь: этот компьютер уже занят в выбранное время.',
                    ]);
                }
            }

            if ($oldStatus !== $data['status']) {
                $locked->update(['status' => $data['status']]);
                $changed = true;
            }
        }, 3);

        if ($changed) {
            $notifications->bookingStatusChanged($booking->fresh(), (string) $oldStatus, $data['status']);
        }

        return back()->with('success', $changed ? 'Статус бронирования обновлён.' : 'Статус не изменился. Новое уведомление не создавалось.');
    }

}
