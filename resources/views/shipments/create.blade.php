@extends('layouts.app')

@section('title', 'New shipment')
@section('page_title', 'Create shipment')
@section('breadcrumb', 'Shipments / New')

@section('content')
    <div class="page-head">
        <div>
            <h1>New shipment</h1>
            <div class="sub">Register a consignment, then move it through pickup, transit and delivery on its detail page.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('shipments.store') }}">
        @csrf
        @include('shipments._form', ['isCreate' => true])
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const table = document.getElementById('items-table');
            const template = document.getElementById('item-template');
            if (!table || !template) return;

            let index = table.querySelectorAll('tbody tr').length;

            document.getElementById('add-item').addEventListener('click', function () {
                const html = template.innerHTML.replace(/__INDEX__/g, index++);
                const tbody = table.querySelector('tbody');
                tbody.insertAdjacentHTML('beforeend', html);
            });

            table.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-item')) {
                    const rows = table.querySelectorAll('tbody tr');
                    if (rows.length > 1) {
                        event.target.closest('tr').remove();
                    }
                }
            });
        })();
    </script>
@endpush
