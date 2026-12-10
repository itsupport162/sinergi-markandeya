<form method="GET" action="{{ route('admin.program-kerja.per-mahasiswa') }}" role="search" aria-label="Cari mahasiswa">
    <label for="cari-mahasiswa" class="block mb-2 text-sm font-medium text-gray-700">Cari berdasarkan nama atau NIM</label>
    <div class="flex flex-wrap items-center gap-2">
        <input id="cari-mahasiswa" name="q" type="search" value="{{ $search ?? '' }}" class="w-full sm:max-w-xs rounded-xl border-gray-300">
        <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 text-white font-medium hover:bg-primary-700">Cari</button>
        @if (isset($search) && $search !== '')
            <a href="{{ route('admin.program-kerja.per-mahasiswa') }}" class="px-4 py-2 text-sm font-medium text-primary-700 hover:underline">Hapus pencarian</a>
        @endif
    </div>
</form>
