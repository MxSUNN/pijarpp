@extends('layouts.portal')

@section('title', 'Notifikasi')

@section('content')
    <p class="eyebrow">NOTIFIKASI</p>
    <h1 class="title">Semua notifikasi</h1>

    <section class="panel">
        <form method="post" action="{{ route('portal.notifications.readall') }}" style="margin-bottom:12px">
            @csrf
            <button class="btn secondary">Tandai semua dibaca</button>
        </form>

        @forelse($items as $n)
            <a href="{{ route('portal.notifications.open', $n->id) }}"
               style="display:block;padding:12px 14px;border-bottom:1px solid #eef2ee;text-decoration:none;color:inherit;{{ $n->read_at ? '' : 'background:#f1f8f2;' }}">
                <strong>{{ $n->title }}</strong>
                @if(!$n->read_at)
                    <small style="color:var(--accent-dark,#c2410c);margin-left:6px">baru</small>
                @endif
                @if($n->body)
                    <div class="muted" style="margin-top:2px">{{ $n->body }}</div>
                @endif
                <small class="muted">{{ \Carbon\Carbon::parse($n->created_at)->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
            </a>
        @empty
            <p class="muted">Belum ada notifikasi.</p>
        @endforelse

        <div style="margin-top:14px">{{ $items->links() }}</div>
    </section>
@endsection
