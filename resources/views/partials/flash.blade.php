@if (session('success'))
    <div class="mb-4 flex items-start gap-2 rounded-2xl border-2 border-ink bg-brand-200 px-4 py-3 text-sm font-semibold text-ink shadow-pop-sm" role="status">
        <span aria-hidden="true">✅</span> <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-4 flex items-start gap-2 rounded-2xl border-2 border-ink bg-red-100 px-4 py-3 text-sm font-semibold text-red-900 shadow-pop-sm" role="alert">
        <span aria-hidden="true">⚠️</span> <span>{{ session('error') }}</span>
    </div>
@endif
