@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('breadcrumb', 'Your CargoTrace inbox')

@section('content')
    <div class="page-head">
        <div>
            <h1>Notifications</h1>
            <div class="sub">Status changes, delays and resolved exceptions from across the network.</div>
        </div>
        <div class="page-actions">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="btn btn--ghost" type="submit">Mark all as read</button>
                </form>
            @endif
        </div>
    </div>

    <div class="chips mb-16">
        <a class="chip {{ $filter !== 'unread' ? 'is-active' : '' }}" href="{{ route('notifications.index') }}">All</a>
        <a class="chip {{ $filter === 'unread' ? 'is-active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">
            Unread <b>{{ $unreadCount }}</b>
        </a>
    </div>

    <div class="card">
        <ul class="notif-list">
            @forelse ($notifications as $notification)
                <li class="notif-item {{ $notification->read_at === null ? 'is-unread' : '' }}">
                    <span class="notif-item__dot">
                        @include('partials.icon', ['name' => $notification->shipment_id ? 'box' : 'bell'])
                    </span>
                    <div class="notif-item__body">
                        <div class="notif-item__title">{{ $notification->title }}</div>
                        <div class="notif-item__msg">{{ $notification->message }}</div>
                        <div class="notif-item__meta">
                            {{ $notification->created_at?->format('d M Y H:i') }}
                            &middot; {{ $notification->created_at?->diffForHumans() }}
                            @if ($notification->shipment)
                                &middot; {{ $notification->shipment->shipment_number }}
                            @endif
                        </div>
                    </div>
                    <div class="notif-item__side">
                        @if ($notification->read_at === null)
                            <a class="btn btn--sm btn--subtle" href="{{ route('notifications.read', $notification) }}">
                                Mark read
                            </a>
                        @else
                            <span class="pill pill--slate">Read</span>
                        @endif
                        @if ($notification->shipment)
                            <a class="tiny" href="{{ route('shipments.show', $notification->shipment_id) }}">Open shipment</a>
                        @endif
                    </div>
                </li>
            @empty
                <li>
                    <div class="empty-state">
                        @include('partials.icon', ['name' => 'bell'])
                        <div class="empty-state__title">Nothing here yet</div>
                        <div class="small">{{ $filter === 'unread' ? 'You have read every notification.' : 'Notifications appear when your shipments move or hit an exception.' }}</div>
                    </div>
                </li>
            @endforelse
        </ul>

        {{ $notifications->links('partials.pagination') }}
    </div>
@endsection
