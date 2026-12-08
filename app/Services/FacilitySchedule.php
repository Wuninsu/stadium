<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class FacilitySchedule
{
    public function assertAvailable(
        Facility $facility,
        string $date,
        string $startTime,
        string $endTime,
        string $facilityField,
        string $scheduleField,
        ?int $ignoreBookingId = null,
        ?int $ignoreEventId = null,
    ): void {
        if ($facility->status === 'maintenance') {
            throw ValidationException::withMessages([
                $facilityField => 'This facility is under maintenance and cannot be scheduled.',
            ]);
        }

        $startTime = Carbon::parse($startTime)->format('H:i:s');
        $endTime = Carbon::parse($endTime)->format('H:i:s');

        $bookingConflict = Booking::query()
            ->where('facility_id', $facility->id)
            ->whereDate('date', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->exists();

        $eventConflict = Event::query()
            ->where('facility_id', $facility->id)
            ->whereDate('date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreEventId, fn ($query) => $query->whereKeyNot($ignoreEventId))
            ->exists();

        if ($bookingConflict || $eventConflict) {
            throw ValidationException::withMessages([
                $scheduleField => 'This facility already has a booking or event during that time.',
            ]);
        }
    }
}
