{{-- EVE Partner --}}
@php
    $partnerCode = 'MATTFALAHE';
@endphp

@push('head')
<style>
    /* The badge is white and orange on transparent, so it sits on its own
       dark strip rather than on whatever the card behind it is. */
    .mining-manager-wrapper .partner-card { border-color: rgba(245, 128, 18, 0.45); }
    .mining-manager-wrapper .partner-strip { background: #0b0f16; border-radius: 8px; padding: 14px 18px; margin-bottom: 16px; }
    .mining-manager-wrapper .partner-strip img { display: block; max-width: 100%; height: auto; }
    .mining-manager-wrapper .partner-card h3 i,
    .mining-manager-wrapper .partner-card p a { color: #f58012; }
    .mining-manager-wrapper .partner-code { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .mining-manager-wrapper .partner-card .partner-code code { font-size: 1.1rem; letter-spacing: 0.06em; padding: 5px 12px; color: #f58012 !important; user-select: all; }
    .mining-manager-wrapper .partner-code small { color: #9ca3af; }
</style>
@endpush

<div class="help-card partner-card">
    <div class="partner-strip">
        <img src="{{ asset('vendor/mining-manager/img/eve-partner.png') }}" alt="EVE Online Partner" width="330" height="48">
    </div>
    <h3><i class="fas fa-heart"></i> {{ trans('mining-manager::help.partner_title') }}</h3>
    <p>{!! trans('mining-manager::help.partner_desc') !!}</p>
    <div class="partner-code">
        <code>{{ $partnerCode }}</code>
        <button type="button" class="btn btn-sm btn-mm-secondary" data-copy="{{ $partnerCode }}">
            <i class="fas fa-copy"></i> {{ trans('mining-manager::help.partner_copy') }}
        </button>
        <small>{{ trans('mining-manager::help.partner_case') }}</small>
    </div>
</div>

@push('javascript')
<script>
$(function() {
    // The clipboard API needs a secure context, so over plain http the code
    // is selected instead and the reader copies it themselves.
    $('.partner-code').on('click', 'button[data-copy]', function() {
        const $btn = $(this);
        const code = String($btn.data('copy'));
        const selectCode = function() {
            const range = document.createRange();
            range.selectNodeContents($btn.siblings('code')[0]);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        };
        if (!navigator.clipboard || !window.isSecureContext) {
            selectCode();
            return;
        }
        navigator.clipboard.writeText(code).then(function() {
            $btn.html('<i class="fas fa-check"></i> ' + @json(trans('mining-manager::help.partner_copied')));
        }, selectCode);
    });
});
</script>
@endpush
