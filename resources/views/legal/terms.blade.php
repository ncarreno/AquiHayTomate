@extends('layouts.app')

@section('title', 'Condiciones del pase')

@section('content')
    <h1 class="text-3xl font-semibold">Condiciones del pase</h1>
    <div class="mt-4 flex flex-col gap-4 text-sm leading-6 text-cream/75">
        <p>Última actualización: 25 de diciembre de 2026.</p>
        @include('legal.partials.operator')
        <p>
            Estas condiciones regulan la compra del pase de {{ config('app.name') }}.
            Al activarlo confirmas que tienes 18 años o más y que el juego se usará
            solo entre personas adultas que consienten.
        </p>
        <h2 class="text-lg font-semibold text-cream">Qué incluye</h2>
        <p>
            Un pago de {{ $priceEuros }} € abre todo el catálogo durante {{ $hours }} horas
            desde la activación. El pase vale en el dispositivo donde se activa
            y puede reabrirse con el enlace de recuperación mientras siga vigente.
            No hay renovación automática.
        </p>
        <h2 class="text-lg font-semibold text-cream">Pago</h2>
        <p>
            En desarrollo el pase puede activarse en modo de prueba, sin cargo.
            En producción el cobro lo realizará un procesador especializado en contenido adulto,
            no Stripe. El precio se muestra en euros e incluye los impuestos aplicables
            cuando el procesador los desglose en su página de pago.
        </p>
        <h2 class="text-lg font-semibold text-cream">Desistimiento</h2>
        <p>
            El pase es un contenido digital de acceso inmediato.
            Al marcar la casilla de aceptación y activar el pase, pides que el servicio
            empiece en ese momento y reconoces que, una vez iniciado el acceso,
            pierdes el derecho de desistimiento de 14 días previsto para contratos a distancia,
            conforme al artículo 103.m del Real Decreto Legislativo 1/2007.
            Si el cobro no llega a activar el pase, no se considera iniciado el servicio.
        </p>
        <h2 class="text-lg font-semibold text-cream">Uso correcto</h2>
        <p>
            Puedes saltar cualquier carta o reto y cerrar la sesión cuando quieras.
            No está permitido compartir el pase de forma masiva, intentar acceder al panel interno
            ni usar el servicio con menores o sin consentimiento.
        </p>
        <h2 class="text-lg font-semibold text-cream">Privacidad</h2>
        <p>
            El detalle de lo jugado no se guarda.
            Consulta la
            <a href="{{ route('legal.privacy') }}" class="underline">política de privacidad</a>
            y la
            <a href="{{ route('legal.cookies') }}" class="underline">política de cookies</a>.
        </p>
    </div>
@endsection
