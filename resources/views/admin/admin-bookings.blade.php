@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">BOOKING MANAGEMENT</p><h1>Bookings</h1><p>Monitor bookings from all Pet Owner accounts.</p></div></div><div class="admin-toolbar"><input class="admin-input" id="bookingSearch" placeholder="Search pet, booking ID, sitter, owner, contact..."><select class="admin-select" id="bookingFilter"><option>All</option><option>Upcoming</option><option>Active</option><option>Completed</option><option>Cancelled</option><option>Refund</option></select></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking ID</th><th>Pet</th><th>Service</th><th>Pet Sitter</th><th>Pet Owner / Kontak</th><th>Schedule</th><th>Status</th><th>Amount</th></tr></thead><tbody id="bookingsRows"></tbody></table></div></section><p class="admin-note">Pet sitter assignment is automatic. Admin monitors booking records and does not manually choose a sitter.</p></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

