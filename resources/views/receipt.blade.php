{{-- Rough CU / QR receipt block for signed moves. Include via: @include('vanadi-etims::receipt', ['move' => $move]) --}}
@php
    /** @var \Vanadi\Account\Models\Move $move */
@endphp
@if(($move->etims_state ?? null) === 'signed')
<section class="vanadi-etims-receipt" style="border-top:1px dashed #333;margin-top:1.5rem;padding-top:1rem;font-family:ui-monospace,monospace;font-size:12px;">
    <h3 style="margin:0 0 .5rem;font-size:14px;">KRA eTIMS</h3>
    <dl style="display:grid;grid-template-columns:auto 1fr;gap:.25rem .75rem;margin:0;">
        <dt>CU invoice</dt><dd style="margin:0;">{{ $move->etims_cu_invoice_no }}</dd>
        <dt>Receipt No</dt><dd style="margin:0;">{{ $move->etims_receipt_no }}</dd>
        <dt>Invc No</dt><dd style="margin:0;">{{ $move->etims_invc_no }}</dd>
        <dt>Signature</dt><dd style="margin:0;word-break:break-all;">{{ $move->etims_signature }}</dd>
        <dt>Internal data</dt><dd style="margin:0;word-break:break-all;">{{ $move->etims_internal_data }}</dd>
    </dl>
    @if($move->etims_qr)
        <p style="margin:.75rem 0 0;">
            <a href="{{ $move->etims_qr }}" target="_blank" rel="noopener">Verify on eTIMS</a>
        </p>
        <p style="margin:.25rem 0 0;word-break:break-all;color:#555;">{{ $move->etims_qr }}</p>
    @endif
</section>
@endif
