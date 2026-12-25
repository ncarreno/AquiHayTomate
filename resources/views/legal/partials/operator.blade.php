@php
    $hasIdentity = filled($operatorName) || filled($taxId) || filled($address) || filled($email);
@endphp

@if ($hasIdentity)
    <p>
        Titular: {{ $operatorName !== '' ? $operatorName : config('app.name') }}.
        @if ($taxId !== '')
            NIF/CIF: {{ $taxId }}.
        @endif
        @if ($address !== '')
            Domicilio: {{ $address }}.
        @endif
        @if ($email !== '')
            Contacto: {{ $email }}.
        @endif
        @if ($registry !== '')
            {{ $registry }}
        @endif
    </p>
@else
    <p>
        El titular del servicio es quien explota {{ config('app.name') }}.
        Los datos identificativos (nombre o razón social, NIF, domicilio y correo)
        se publican aquí en cuanto estén configurados en el entorno de producción,
        conforme a la Ley 34/2002 de servicios de la sociedad de la información.
        Mientras tanto, cualquier solicitud de derechos o de consumo puede dirigirse
        al canal de contacto que figure en el justificante de pago.
    </p>
@endif
