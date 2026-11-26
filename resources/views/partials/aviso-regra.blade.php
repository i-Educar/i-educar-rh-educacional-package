{{-- Componente reutilizável para avisos de regras e impactos --}}
@php
    $cor = $cor ?? 'var(--cor)';
    $icone = $icone ?? 'fa-info-circle';
@endphp

<div style="padding:12px 14px;border-left:4px solid {{ $cor }};background:color-mix(in srgb, {{ $cor }} 8%, #fff);border-radius:8px;margin:0 0 16px">
    @if(isset($titulo))
        <h3 style="margin:0 0 8px;font-size:1rem;color:{{ $cor }};display:flex;align-items:center;gap:8px">
            <i class="fa {{ $icone }}"></i> {{ $titulo }}
        </h3>
    @endif
    
    @if(isset($texto))
        <p style="margin:0;color:var(--suave);line-height:1.5">{{ $texto }}</p>
    @endif
    
    @if(isset($impacto))
        <p style="margin:8px 0 0;color:var(--tinta);line-height:1.5">
            <strong>Impacto:</strong> {{ $impacto }}
        </p>
    @endif
    
    @if(isset($regra))
        <p style="margin:8px 0 0;color:var(--tinta);line-height:1.5">
            <strong>Regra:</strong> {{ $regra }}
        </p>
    @endif
    
    {{ $slot ?? '' }}
</div>
