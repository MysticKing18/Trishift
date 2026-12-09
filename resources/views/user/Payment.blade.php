@extends('layouts.user')
@php($activePage = 'payments')
@section('document-title', 'Payments')
@section('page-title', 'Payments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Payments</h2>
        <p>View your payment records and rental history.</p>
    </div>

    <x-user.period-filter label="Payment date" target="payments" :selected="request('period', 'today')" />

    <section class="ts-user-card ts-user-payment-history" aria-labelledby="payment-history-heading">
        <div class="ts-user-card-heading">
            <h3 id="payment-history-heading">Payment History</h3>
            <button class="ts-user-export-button" type="button" data-export-payments>Export CSV</button>
        </div>
        <x-user.payment-table :payments="$payments ?? collect()" />
        <p class="ts-user-card-footnote">View your recorded rental payments in one place.</p>
    </section>
@endsection