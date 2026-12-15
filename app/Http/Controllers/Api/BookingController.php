<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\SitterProfile;
use App\Models\User;
use App\Notifications\PetCareNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => Booking::with(['owner', 'sitter', 'pet', 'payment.refund'])->latest()->get(),
        ]);
    }

    public function availableSitters()
    {
        $sitters = User::query()
            ->join('sitter_profiles', 'sitter_profiles.user_id', '=', 'users.id')
            ->where('users.role', 'pet_sitter')
            ->where('users.is_active', true)
            ->where('sitter_profiles.is_available', true)
            ->orderBy('users.name')
            ->select([
                'users.id', 'users.name', 'users.photo',
                'sitter_profiles.bio', 'sitter_profiles.city',
                'sitter_profiles.price_per_day', 'sitter_profiles.rating',
            ])
            ->selectSub(
                DB::table('bookings')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('bookings.sitter_id', 'users.id')
                    ->whereNotNull('bookings.rating'),
                'ratings_count'
            )
            ->get()
            ->map(fn (User $sitter) => [
                'id' => $sitter->id,
                'name' => $sitter->name,
                'photo_url' => $sitter->photo ? '/storage/' . $sitter->photo : null,
                'bio' => $sitter->bio,
                'city' => $sitter->city,
                'price_per_day' => $sitter->price_per_day,
                'rating' => $sitter->rating,
                'ratings_count' => (int) $sitter->ratings_count,
            ]);

        return response()->json(['data' => $sitters]);
    }

    public function sitterBookings(Request $request)
    {
        $bookings = $request->user()->sitterBookings()
            ->with(['owner', 'pet', 'payment'])
            ->latest()
            ->get();

        $bookings->each(fn (Booking $booking) => $booking->setAttribute('status', $booking->effectiveStatus()));

        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function ownerBookings(Request $request)
    {
        $bookings = $request->user()->bookings()
            ->with(['sitter', 'pet', 'payment.refund'])
            ->latest()
            ->get();

        $bookings->each(fn (Booking $booking) => $booking->setAttribute('status', $booking->effectiveStatus()));

        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function store(Request $request)
    {
        $owner = $request->user();
        $data = $request->validate([
            'sitter_id' => ['required', 'integer', 'exists:users,id'],
            'pet_id' => ['required', 'integer', Rule::exists('pets', 'id')->where('user_id', $owner->id)],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'service' => ['required', 'string', Rule::exists('services', 'name')->where('is_active', true)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'min:1', 'max:240'],
            'day_units' => ['required', 'integer', 'min:0', 'max:120'],
            'night_units' => ['required', 'integer', 'min:0', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $sitter = User::query()
            ->join('sitter_profiles', 'sitter_profiles.user_id', '=', 'users.id')
            ->where('users.id', $data['sitter_id'])
            ->where('users.role', 'pet_sitter')
            ->where('users.is_active', true)
            ->where('sitter_profiles.is_available', true)
            ->first(['users.id', 'users.name']);

        if (!$sitter) {
            throw ValidationException::withMessages(['sitter_id' => ['Pet Sitter ini tidak tersedia. Silakan pilih jadwal atau sitter lain.']]);
        }

        $start = CarbonImmutable::parse($data['start_date'] . ' ' . $data['start_time'], 'Asia/Jakarta');
        $end = CarbonImmutable::parse($data['end_date'] . ' ' . $data['end_time'], 'Asia/Jakarta');
        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['end_time' => ['Waktu selesai harus setelah waktu mulai.']]);
        }

        $pet = Pet::where('user_id', $owner->id)->findOrFail($data['pet_id']);
        $service = DB::table('services')->where('name', $data['service'])->where('is_active', true)->first();
        $isHouse = str_contains(strtolower($service->name), 'pet care house');

        $activeBookings = Booking::query()
            ->whereNotIn('status', ['Cancelled', 'Expired', 'Completed', 'Complete', 'Refund In Progress', 'Refund Approved', 'Refund Returned'])
            ->where('start_date', '<=', $data['end_date'])
            ->where('end_date', '>=', $data['start_date'])
            ->get(['sitter_id', 'service', 'status', 'start_date', 'start_time', 'end_date', 'end_time'])
            ->filter(function (Booking $booking) use ($start, $end) {
                $existingStart = CarbonImmutable::parse($booking->start_date . ' ' . $booking->start_time, 'Asia/Jakarta');
                $existingEnd = CarbonImmutable::parse($booking->end_date . ' ' . $booking->end_time, 'Asia/Jakarta');
                return $start->lessThan($existingEnd) && $end->greaterThan($existingStart);
            });

        if ($isHouse) {
            // A House booking represents one pet. Several pets may stay at once,
            // including with the same sitter, until the shared house capacity is reached.
            $houseBookings = $activeBookings->filter(fn (Booking $booking) =>
                str_contains(strtolower((string) $booking->service), 'pet care house')
            );
            $capacitySetting = DB::table('petcare_settings')->where('key', 'house_capacity')->first();
            $capacity = max(1, (int) ($capacitySetting?->value ?? 12));

            if ($houseBookings->count() >= $capacity) {
                throw ValidationException::withMessages(['service' => ["Kapasitas Pet Care House penuh untuk jadwal ini ({$capacity} hewan)."]]);
            }

            $sitterConflict = $activeBookings->contains(fn (Booking $booking) =>
                (int) $booking->sitter_id === (int) $sitter->id
                && !str_contains(strtolower((string) $booking->service), 'pet care house')
            );
        } else {
            $sitterConflict = $activeBookings->contains(fn (Booking $booking) =>
                (int) $booking->sitter_id === (int) $sitter->id
            );
        }

        if ($sitterConflict) {
            throw ValidationException::withMessages(['sitter_id' => ['Pet Sitter sudah memiliki booking pada jadwal tersebut. Silakan pilih jadwal lain.']]);
        }

        $amount = $isHouse
            ? ((int) $service->price * $data['day_units']) + (((int) $service->price + 25000) * $data['night_units'])
            : (int) $service->price * $data['duration'];

        if ($amount <= 0) {
            throw ValidationException::withMessages(['service' => ['Jadwal booking tidak menghasilkan total biaya yang valid.']]);
        }

        $booking = DB::transaction(function () use ($data, $owner, $pet, $sitter, $amount) {
            $booking = Booking::create([
                'owner_id' => $owner->id,
                'sitter_id' => $sitter->id,
                'pet_id' => $pet->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'service' => $data['service'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => 'Upcoming',
                'total_price' => $amount,
                'notes' => $data['notes'] ?? null,
            ]);

            $booking->payment()->create([
                'transaction_code' => 'PC-' . $booking->id . '-' . now()->format('YmdHis'),
                'method' => 'QR Demo',
                'amount' => $amount,
                'status' => 'Menunggu Pembayaran',
            ]);

            return $booking->load(['owner', 'sitter', 'pet', 'payment']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibuat.',
            'data' => $booking,
        ], 201);
    }

    public function simulatePayment(Request $request, Booking $booking)
    {
        abort_unless($booking->owner_id === $request->user()->id, 404);

        [$payment, $wasAwaitingPayment] = DB::transaction(function () use ($booking) {
            $payment = Payment::where('booking_id', $booking->id)->lockForUpdate()->firstOrFail();
            $wasAwaitingPayment = $payment->status === 'Menunggu Pembayaran';
            if ($wasAwaitingPayment) {
                $payment->update([
                    'status' => 'Paid (Demo)',
                    'paid_at' => now(),
                    'gateway_response' => ['provider' => 'PetCare Simulation', 'demo' => true],
                ]);
            }
            return [$payment->fresh(), $wasAwaitingPayment];
        });

        if ($wasAwaitingPayment && preg_match('/^paid\b/i', (string) $payment->status)) {
            $booking->load(['sitter', 'pet']);
            $petName = $booking->pet?->name ?? 'hewan';
            $booking->sitter?->notify(new PetCareNotification(
                'booking_paid',
                'Booking baru dikonfirmasi',
                "Pembayaran demo untuk {$petName} sudah tercatat. Periksa jadwal booking Anda.",
                '/sitter/bookings'
            ));
            $request->user()->notify(new PetCareNotification(
                'payment_paid',
                'Pembayaran berhasil',
                "Pembayaran demo untuk booking {$petName} sudah tercatat.",
                '/my-booking#bookings'
            ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment demo berhasil dicatat.',
            'data' => $payment,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:Upcoming,Active,Completed,Complete,Cancelled']);
        $booking = Booking::where('sitter_id', $request->user()->id)->findOrFail($id);
        $newStatus = $request->status === 'Complete' ? 'Completed' : $request->status;
        $changed = $booking->status !== $newStatus;
        $booking->status = $newStatus;
        if ($newStatus === 'Completed' && !$booking->completed_at) {
            $booking->completed_at = now();
        } elseif ($newStatus !== 'Completed') {
            $booking->completed_at = null;
        }
        $booking->save();
        if ($changed) {
            $booking->load(['owner', 'pet']);
            $booking->owner?->notify(new PetCareNotification(
                'booking_status',
                'Status booking diperbarui',
                'Status perawatan ' . ($booking->pet?->name ?? 'hewan Anda') . " berubah menjadi {$newStatus}.",
                '/my-booking#bookings'
            ));
        }
        return response()->json(['success' => true, 'message' => 'Status berhasil diperbarui', 'data' => $booking]);
    }

    public function rateSitter(Request $request, $id)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = Booking::where('owner_id', $request->user()->id)->findOrFail($id);
        abort_unless($booking->effectiveStatus() === 'Completed', 409, 'Rating bisa diberikan setelah booking selesai.');
        if ($booking->rating !== null) {
            throw ValidationException::withMessages(['rating' => ['Rating untuk booking ini sudah dikirim.']]);
        }

        $completedAt = $booking->completed_at
            ? CarbonImmutable::parse($booking->completed_at)
            : CarbonImmutable::parse($booking->end_date . ' ' . $booking->end_time, 'Asia/Jakarta');
        if (now()->greaterThan($completedAt->addHours(24))) {
            throw ValidationException::withMessages(['rating' => ['Batas waktu rating 24 jam setelah booking selesai sudah lewat.']]);
        }

        $booking = DB::transaction(function () use ($booking, $data) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->rating !== null) {
                throw ValidationException::withMessages(['rating' => ['Rating untuk booking ini sudah dikirim.']]);
            }

            $locked->rating = $data['rating'];
            $locked->review = trim((string) ($data['review'] ?? '')) ?: null;
            $locked->rated_at = now();
            $locked->save();

            $average = Booking::where('sitter_id', $locked->sitter_id)->whereNotNull('rating')->avg('rating');
            SitterProfile::where('user_id', $locked->sitter_id)->update(['rating' => round((float) $average, 2)]);

            return $locked->fresh(['sitter', 'pet', 'payment']);
        });

        return response()->json(['success' => true, 'message' => 'Rating berhasil disimpan.', 'data' => $booking]);
    }

    public function updateNotes(Request $request, $id)
    {
        $request->validate(['notes' => 'required|string']);
        $booking = Booking::where('sitter_id', $request->user()->id)->findOrFail($id);
        $newNote = '[' . now()->format('H:i') . '] ' . $request->notes;
        $booking->notes = $booking->notes ? $booking->notes . "\n\n" . $newNote : $newNote;
        $booking->save();
        return response()->json(['success' => true, 'message' => 'Catatan disimpan']);
    }

    public function show(Request $request, $id)
    {
        $booking = Booking::with(['owner', 'sitter', 'pet', 'payment'])->findOrFail($id);
        abort_unless(
            $request->user()->role === 'admin'
                || $booking->owner_id === $request->user()->id
                || $booking->sitter_id === $request->user()->id,
            404
        );

        $sitterProfile = SitterProfile::where('user_id', $booking->sitter_id)->first();
        $data = $booking->toArray();
        $data['status'] = $booking->effectiveStatus();
        $data['sitter_profile'] = [
            'bio' => $sitterProfile?->bio,
            'city' => $sitterProfile?->city,
            'price_per_day' => $sitterProfile?->price_per_day,
            'rating' => $sitterProfile?->rating ?? 0,
            'is_available' => $sitterProfile?->is_available ?? false,
            'photo_url' => $booking->sitter?->photo ? '/storage/' . $booking->sitter->photo : null,
        ];
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $booking->update($request->all());
        return response()->json(['success' => true, 'message' => 'Booking diperbarui', 'data' => $booking]);
    }

    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();
        return response()->json(['success' => true, 'message' => 'Booking dihapus']);
    }
}
