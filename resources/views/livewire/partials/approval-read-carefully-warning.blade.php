<div class="rounded-xl border border-md-warning-outline bg-md-warning-container p-3.5 text-xs text-md-on-warning-container flex items-start gap-2.5">
    <svg aria-hidden="true" class="w-4 h-4 text-md-warning shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
    </svg>
    <div class="space-y-0.5 leading-relaxed">
        <p class="font-bold text-md-on-warning-container">
            {{ $title ?? 'Peringatan: Harap Baca Dengan Teliti Sebelum Menyetujui' }}
        </p>
        <p class="text-md-on-warning-container">
            {{ $message ?? 'Pastikan Anda telah membaca dan memeriksa seluruh rincian uraian, nominal anggaran, pos anggaran, dan lampiran dokumen dengan teliti sebelum memberikan persetujuan.' }}
        </p>
    </div>
</div>
