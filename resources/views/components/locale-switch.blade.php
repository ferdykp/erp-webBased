{{-- ID/EN language switch; the choice is kept in the session (see SetLocale). --}}
<form method="POST" action="{{ route('locale.switch') }}" role="group" aria-label="{{ __('Language') }}" data-no-page-transition
    {{ $attributes->merge(['class' => 'inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1']) }}>
    @csrf
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        <button type="submit" name="locale" value="{{ $code }}" data-compact lang="{{ $code }}"
            aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}" title="{{ $code === 'id' ? 'Bahasa Indonesia' : 'English' }}"
            class="min-h-8 rounded-lg px-2.5 text-xs font-bold text-slate-500 hover:text-slate-900 aria-pressed:bg-white aria-pressed:text-blue-700 aria-pressed:shadow-sm">{{ $label }}</button>
    @endforeach
</form>
