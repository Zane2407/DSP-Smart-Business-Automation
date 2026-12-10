@extends('layouts.app')
@section('title', 'Notifications')
@section('heading', 'In-app notifications')
@section('content')
<form method="POST" action="{{ route('notifications.read-all') }}" class="mb-5 text-right">@csrf @method('PUT')<button class="text-sm font-semibold text-cyan-700">Mark all as read</button></form>
<div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 bg-white">
    @forelse($notifications as $notification)
        <a href="{{ $notification->data['url'] ?? route('dashboard') }}" class="block px-5 py-4 hover:bg-slate-50">
            <div class="flex items-start justify-between gap-4"><div><div class="font-medium">{{ $notification->data['title'] ?? 'Notification' }}</div><p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p></div><span class="whitespace-nowrap text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span></div>
            @if(! $notification->read_at)<span class="mt-2 inline-block rounded-full bg-cyan-100 px-2 py-0.5 text-xs text-cyan-800">New</span>@endif
        </a>
    @empty
        <p class="px-5 py-10 text-center text-sm text-slate-500">You are all caught up.</p>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
