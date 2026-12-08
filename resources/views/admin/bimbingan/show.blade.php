@extends('layouts.admin')

@section('title', 'Detail Bimbingan')

@section('content')
<div class="space-y-6">
    <a class="dash-link" href="{{ request('dari') === 'dashboard'
        ? route('admin.bimbingan.dashboard')
        : route('admin.bimbingan.laporan', request()->only('nim', 'nama', 'ta', 'kegiatan', 'status', 'tanggal_mulai', 'tanggal_selesai')) }}">
        Kembali ke {{ request('dari') === 'dashboard' ? 'Monitoring Bimbingan' : 'Laporan Bimbingan' }}
    </a>

    <section class="dash-card">
        <div class="dash-card-heading">
            <h2 class="break-words">{{ $bimbingan->topik }}</h2>
        </div>
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="font-semibold">Mahasiswa</dt>
                <dd>{{ $bimbingan->mahasiswa?->nama ?? '—' }} ({{ $bimbingan->nim }})</dd>
            </div>
            <div>
                <dt class="font-semibold">Dosen Pembimbing</dt>
                <dd>{{ $bimbingan->dosenPembimbing?->dosen?->nama ?? '—' }}</dd>
            </div>
            <div>
                <dt class="font-semibold">Tanggal Bimbingan</dt>
                <dd>{{ $bimbingan->tanggal_bimbingan?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="font-semibold">Status</dt>
                <dd>{{ ucfirst(str_replace('_', ' ', $bimbingan->status ?? '—')) }}</dd>
            </div>
        </dl>
    </section>

    <section class="dash-card">
        <div class="dash-card-heading"><h2>Isian Mahasiswa</h2></div>
        <p class="whitespace-pre-wrap break-words">{{ $bimbingan->deskripsi ?? '—' }}</p>

        @if(filled($bimbingan->materi_terlampir))
            <div class="mt-4">
                @if(preg_match('/^https?:\/\//i', $bimbingan->materi_terlampir))
                    <a class="dash-link" href="{{ $bimbingan->materi_terlampir }}" target="_blank" rel="noopener noreferrer">Buka Tautan Lampiran</a>
                @else
                    <a class="dash-link" href="{{ route('bimbingan.berkas', $bimbingan) }}">Unduh Lampiran</a>
                @endif
            </div>
        @endif
    </section>

    <section class="dash-card">
        <div class="dash-card-heading"><h2>Catatan Dosen</h2></div>
        <p class="whitespace-pre-wrap break-words">{{ filled($bimbingan->catatan_dosen) ? $bimbingan->catatan_dosen : 'Belum ada catatan dosen.' }}</p>
    </section>
</div>
@endsection
