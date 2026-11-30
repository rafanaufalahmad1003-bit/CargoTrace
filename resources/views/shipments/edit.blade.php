@extends('layouts.app')

@section('title', 'Edit ' . $shipment->shipment_number)
@section('page_title', 'Edit shipment')
@section('breadcrumb', $shipment->shipment_number . ' / Edit')

@section('content')
    <div class="page-head">
        <div>
            <h1>Edit {{ $shipment->shipment_number }}</h1>
            <div class="sub">
                Routing, schedule and estimate changes are audited. Moving the status happens from the shipment detail page
                so the lifecycle rules stay enforced.
            </div>
        </div>
        <div class="page-actions">
            <a class="btn btn--ghost" href="{{ route('shipments.show', $shipment) }}">Back to shipment</a>
        </div>
    </div>

    <form method="POST" action="{{ route('shipments.update', $shipment) }}">
        @csrf
        @method('PUT')
        @include('shipments._form', ['isCreate' => false])
    </form>

    @if ($shipment->items->isNotEmpty())
        <div class="card mt-24">
            <div class="card__head"><h2>Line items</h2><span class="tag">Read-only</span></div>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr><th>Description</th><th>Qty</th><th>Weight</th><th>Volume</th><th>HS code</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($shipment->items as $item)
                            <tr>
                                <td>{{ $item->description }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ number_format((float) $item->weight_kg, 1) }} kg</td>
                                <td>{{ number_format((float) $item->volume_m3, 2) }} m&sup3;</td>
                                <td>{{ $item->hs_code ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
