<?php

namespace App\Http\Controllers\Admin;

use App\Models\SmsLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsLogController
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q'));

        $logs = SmsLog::query()
            ->with('booking.client')
            ->when(in_array($status, ['sent', 'failed'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(fn ($inner) => $inner
                    ->whereRaw("LOWER(COALESCE(recipient, '')) LIKE ?", [$needle])
                    ->orWhereRaw('LOWER(message) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(event, '')) LIKE ?", [$needle])
                    ->orWhereHas('booking', fn ($booking) => $booking
                        ->whereRaw('LOWER(booking_reference) LIKE ?', [$needle])
                        ->orWhereHas('client', fn ($client) => $client
                            ->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle])
                            ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$needle]))));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.sms-logs._table', compact('logs'));
        }

        $stats = [
            'total' => SmsLog::query()->count(),
            'sent' => SmsLog::query()->where('status', 'sent')->count(),
            'failed' => SmsLog::query()->where('status', 'failed')->count(),
        ];

        return view('admin.sms-logs.index', compact('logs', 'status', 'search', 'stats'));
    }
}
