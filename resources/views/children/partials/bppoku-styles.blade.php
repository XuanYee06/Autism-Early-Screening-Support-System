{{-- Styles for the BPPOKU Bahagian A sections (child form and profile page). --}}
<style>
    .grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:0 16px}
    @media (max-width:640px){.grid3{grid-template-columns:1fr}}
    .card.bp{margin-top:16px}
    .bp-h{font-size:16px;color:var(--brand);border-bottom:2px solid #E3E8EF;padding-bottom:8px;margin-bottom:4px}
    .bp-h span{font-weight:normal;color:#6B7785;font-size:14px}
    .radios{display:flex;flex-wrap:wrap;gap:6px 22px;min-height:42px;align-items:center}
    .radios label,label.check{display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0}
    label.check{margin-top:14px}
    .radios input,label.check input{width:auto;min-height:0}
    table.kv th{width:36%;font-weight:bold;color:#4B5563;background:none;vertical-align:top}
    @media (max-width:640px){table.kv th{display:block;width:auto;padding:8px 0 0}}
    [hidden]{display:none !important}
    @media print{nav,header,.no-print,.foot,.alert{display:none !important} body{background:#fff} .card{box-shadow:none;border:1px solid #ccc;break-inside:avoid}}
</style>
