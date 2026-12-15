<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSegment;
use App\Models\MaintenanceRecord;
use App\Models\RentalCollection;
use App\Models\RentalPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private static function driverFor($user)
    {
        return $user?->driver;
    }

    private static function recordsFor($driver, bool $badgeOnly = false): array
    {
        if (! $driver) return [collect(), collect(), collect(), collect()];

        $cacheKey = 'notification.records.'.$driver->id;
        if (request()->attributes->has($cacheKey)) {
            return request()->attributes->get($cacheKey);
        }
        // Only the notification list needs full history and related display data.
        $cutoff = now()->subDay();
        $segments = AssignmentSegment::query()
            ->when($badgeOnly, fn ($q) => $q->whereRaw('COALESCE(created_at, starts_at) > ?', [$cutoff]),
                fn ($q) => $q->with(['assignment', 'unit']))
            ->where('driver_id', $driver->id)->latest('created_at')->get();
        $payments = RentalPayment::query()
            ->when($badgeOnly, fn ($q) => $q->whereRaw('COALESCE(created_at, received_at) > ?', [$cutoff]),
                fn ($q) => $q->with(['collection', 'unit']))
            ->where('status', 'recorded')
            ->where('driver_id', $driver->id)
            ->latest('created_at')->get();
        $unitIds = AssignmentSegment::where('driver_id', $driver->id)->select('unit_id');
        $maintenance = MaintenanceRecord::query()
            ->when($badgeOnly, fn ($q) => $q->whereRaw('COALESCE(updated_at, service_date) > ?', [$cutoff]),
                fn ($q) => $q->with('unit'))
            ->whereIn('unit_id', $unitIds)
            ->latest('updated_at')->get();
        $collections = RentalCollection::query()->with('payments')
            ->when($badgeOnly, fn ($q) => $q->whereRaw('COALESCE(created_at, due_on) > ?', [$cutoff]),
                fn ($q) => $q->with('assignment.unit'))
            ->where('status', 'open')
            ->whereHas('assignment', fn ($query) => $query->where('original_driver_id', $driver->id))
            ->latest('due_on')->get()
            ->filter(fn ($collection) => (float) $collection->expected_amount > (float) $collection->payments->where('status', 'recorded')->sum('amount_received'));

        $records = [$segments, $payments, $maintenance, $collections];
        if (! $badgeOnly) {
            request()->attributes->set($cacheKey, $records);
        }

        return $records;
    }

    private static function readState(): array
    {
        $cutoff = now()->subDay();
        $keys = DB::table('notification_reads')->where('user_id', Auth::id())
            ->where('read_at', '>=', $cutoff)->pluck('event_key')->all();

        return [$cutoff, $keys];
    }

    public static function unreadCountFor($user): int
    {
        $driver = self::driverFor($user);
        if (! $driver) return 0;
        [$segments, $payments, $maintenance, $collections] = self::recordsFor($driver, true);
        [$cutoff, $readKeys] = self::readState();

        return $segments->filter(fn ($segment) => ($segment->created_at ?? $segment->starts_at)->greaterThan($cutoff)
            && ! in_array('assignment_'.$segment->id, $readKeys, true))->count()
            + $payments->filter(fn ($payment) => ($payment->created_at ?? $payment->received_at)->greaterThan($cutoff)
                && ! in_array('payment_'.$payment->id, $readKeys, true))->count()
            + $maintenance->filter(fn ($record) => ($record->updated_at ?? $record->service_date)->greaterThan($cutoff)
                && ! in_array('maintenance_'.$record->id, $readKeys, true))->count()
            + $collections->filter(fn ($collection) => ($collection->created_at ?? $collection->due_on)->greaterThan($cutoff)
                && ! in_array('collection_'.$collection->id, $readKeys, true))->count();
    }

    public function index(): View
    {
        $driver = self::driverFor(Auth::user());
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        [$segments, $payments, $maintenance, $collections] = self::recordsFor($driver);
        [$cutoff, $readKeys] = self::readState();

        $assignmentItems = $segments->map(function ($segment) use ($cutoff, $readKeys) {
            $unit = $segment->unit?->unit_number ?? '—';
            $date = $segment->starts_at->timezone('Asia/Manila')->format('j F Y');
            $timestamp = $segment->created_at ?? $segment->starts_at;
            $key = 'assignment_'.$segment->id;
            return [
                'key' => $key, 'type' => 'assignments', 'title' => 'Assignment updated',
                'summary' => "Your shift for unit {$unit} is scheduled on {$date}.",
                'message' => "Your recorded operating period for unit {$unit} is {$segment->starts_at->timezone('Asia/Manila')->format('g:i A')} to {$segment->ends_at->timezone('Asia/Manila')->format('g:i A')} on {$date}.",
                'timestamp' => $timestamp,
                'is_unread' => $timestamp->greaterThan($cutoff) && ! in_array($key, $readKeys, true),
            ];
        });

        $paymentItems = $payments->map(function ($payment) use ($cutoff, $readKeys) {
            $unit = $payment->unit?->unit_number ?? '—';
            $amount = number_format((float) $payment->amount_received, 2);
            $date = $payment->received_at->timezone('Asia/Manila')->format('j F Y');
            $timestamp = $payment->created_at ?? $payment->received_at;
            $key = 'payment_'.$payment->id;
            return [
                'key' => $key, 'type' => 'wallet', 'title' => 'Payment recorded',
                'summary' => 'A rental payment has been recorded for your account.',
                'message' => "A payment of ₱{$amount} for unit {$unit} was recorded on {$date}.",
                'timestamp' => $timestamp,
                'is_unread' => $timestamp->greaterThan($cutoff) && ! in_array($key, $readKeys, true),
            ];
        });

        $maintenanceItems = $maintenance->map(function ($record) use ($cutoff, $readKeys) {
            $unit = $record->unit?->unit_number ?? '—';
            $timestamp = $record->updated_at ?? $record->service_date->toImmutable();
            $key = 'maintenance_'.$record->id;
            return [
                'key' => $key, 'type' => 'maintenance', 'title' => 'Unit service update',
                'summary' => "A service record was updated for unit {$unit}.",
                'message' => "{$record->service_type} was recorded for unit {$unit} on {$record->service_date->format('j F Y')}. {$record->description}",
                'timestamp' => $timestamp,
                'is_unread' => $timestamp->greaterThan($cutoff) && ! in_array($key, $readKeys, true),
            ];
        });

        $collectionItems = $collections->map(function ($collection) use ($cutoff, $readKeys) {
            $unit = $collection->assignment?->unit?->unit_number ?? '—';
            $paid = (float) $collection->payments->where('status', 'recorded')->sum('amount_received');
            $balance = max(0, (float) $collection->expected_amount - $paid);
            $date = $collection->due_on->format('j F Y');
            $timestamp = $collection->created_at ?? $collection->due_on->toImmutable();
            $key = 'collection_'.$collection->id;
            return [
                'key' => $key, 'type' => 'wallet', 'title' => 'Rental payment reminder',
                'summary' => "A balance of ₱".number_format($balance, 2)." is due for unit {$unit}.",
                'message' => "Your recorded rental balance of ₱".number_format($balance, 2)." for unit {$unit} is due on {$date}.",
                'timestamp' => $timestamp,
                'is_unread' => $timestamp->greaterThan($cutoff) && ! in_array($key, $readKeys, true),
            ];
        });

        $today = now('Asia/Manila');
        $groupedNotifications = $assignmentItems->concat($paymentItems)->concat($maintenanceItems)->concat($collectionItems)->sortByDesc('timestamp')->values()
            ->groupBy(function ($item) use ($today) {
                $local = $item['timestamp']->timezone('Asia/Manila');

                return $local->isSameDay($today) ? 'Today'
                    : ($local->isSameDay($today->subDay()) ? 'Yesterday' : $local->format('j F Y'));
            });

        return view('user.Notification', compact('groupedNotifications'));
    }

    public function markRead(Request $request): JsonResponse
    {
        $driver = self::driverFor(Auth::user());
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        [$segments, $payments, $maintenance, $collections] = self::recordsFor($driver);
        $readKeys = [];

        if ($request->filled('key')) {
            $data = $request->validate(['key' => ['required', 'string', 'regex:/^(assignment|payment|maintenance|collection)_\d+$/']]);
            [$type, $id] = explode('_', $data['key'], 2);
            $records = match ($type) {
                'assignment' => $segments,
                'payment' => $payments,
                'maintenance' => $maintenance,
                'collection' => $collections,
            };
            $exists = $records->contains('id', (int) $id);
            abort_unless($exists, 404);
            $readKeys[] = $data['key'];
        } else {
            $readKeys = array_merge($readKeys,
                $segments->map(fn ($segment) => 'assignment_'.$segment->id)->all(),
                $payments->map(fn ($payment) => 'payment_'.$payment->id)->all(),
                $maintenance->map(fn ($record) => 'maintenance_'.$record->id)->all(),
                $collections->map(fn ($collection) => 'collection_'.$collection->id)->all());
        }

        DB::transaction(function () use ($readKeys) {
            foreach (array_chunk($readKeys, 250) as $keys) {
                DB::table('notification_reads')->upsert(array_map(fn ($key) => [
                    'user_id' => Auth::id(), 'event_key' => $key, 'read_at' => now(),
                ], $keys), ['user_id', 'event_key'], ['read_at']);
            }
        });

        return response()->json(['status' => 'ok', 'unread_count' => self::unreadCountFor(Auth::user())]);
    }
}
