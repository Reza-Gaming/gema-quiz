@extends('layouts.app', ['title' => 'Notifikasi'])

@section('content')
<div class="space-y-5">
    <section class="page-header">
        <div>
            <p class="page-header-eyebrow">Pusat informasi</p>
            <h1 class="page-header-title">Notifikasi</h1>
            <p class="page-header-desc">Pemberitahuan kuis baru, pembaruan nilai, dan informasi penting lainnya.</p>
        </div>
        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-secondary">Tandai semua dibaca</button>
            </form>
        @endif
    </section>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('notifications.index') }}" class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-secondary' }} !px-3.5 !py-1.5 !text-[11px]">Semua</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn {{ $filter === 'unread' ? 'btn-primary' : 'btn-secondary' }} !px-3.5 !py-1.5 !text-[11px]">
            Belum dibaca
            @if($unreadCount > 0)
                <span class="ml-1 rounded-full bg-white/20 px-1.5 text-[10px] font-bold">{{ $unreadCount }}</span>
            @endif
        </a>
    </div>

    <div class="card overflow-hidden !rounded-xl">
        @if($notifications->isEmpty())
            <div class="empty-state">
                <p class="font-semibold text-slate-600">Belum ada notifikasi.</p>
                <p class="max-w-md text-xs text-slate-400">
                    {{ $filter === 'unread' ? 'Semua notifikasi sudah Anda baca.' : 'Anda akan menerima pemberitahuan saat ada informasi baru.' }}
                </p>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                        $tone = match ($notification->type) {
                            'quiz' => 'bg-[#e5f1e7] text-[#17664e]',
                            'grade' => 'bg-amber-100 text-amber-700',
                            'account' => 'bg-sky-100 text-sky-700',
                            default => 'bg-slate-100 text-slate-600',
                        };
                    @endphp
                    <li class="{{ $isUnread ? 'bg-[#f7fbf8]' : '' }}">
                        <div class="flex items-start gap-3 px-4 py-4 sm:px-5">
                            <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
                                @if($notification->type === 'quiz')
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>
                                @elseif($notification->type === 'grade')
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 5-6"/></svg>
                                @else
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('notifications.open', $notification) }}" class="text-sm font-bold text-slate-800 hover:text-[#17664e]">
                                        {{ $notification->title }}
                                    </a>
                                    @if($isUnread)
                                        <span class="badge badge-green !text-[9px]">Baru</span>
                                    @endif
                                </div>
                                @if($notification->body)
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $notification->body }}</p>
                                @endif
                                <p class="mt-1.5 text-[10px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>
                            @if($isUnread)
                                <form action="{{ route('notifications.read', $notification) }}" method="POST" class="shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-secondary !px-2.5 !py-1 !text-[10px]">Tandai</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if($notifications->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $notifications->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
