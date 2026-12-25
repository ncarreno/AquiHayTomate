@extends('layouts.app')

@section('title', 'Privacidad')

@section('content')
    <h1 class="text-3xl font-semibold">Privacidad</h1>
    <div class="mt-4 flex flex-col gap-4 text-sm leading-6 text-cream/75">
        <p>Última actualización: 25 de diciembre de 2026.</p>
        @include('legal.partials.operator')
        <p>
            Tratamos datos personales conforme al Reglamento (UE) 2016/679 (RGPD)
            y a la Ley Orgánica 3/2018 de protección de datos personales.
        </p>
        <h2 class="text-lg font-semibold text-cream">Qué guardamos</h2>
        <p>
            Guardamos el pase de acceso (en forma de huella irreversible del token),
            su importe, la moneda, la fecha de pago y la caducidad.
            Si lo indicas, guardamos un email solo para recuperar el pase.
            No pedimos crear una cuenta.
        </p>
        <p>
            La confirmación de mayoría de edad, los límites, la intensidad máxima,
            la palabra de seguridad y el estado de la partida viven en la sesión
            o en la sala en vivo. No guardamos las cartas jugadas, las respuestas,
            las fantasías escritas ni el detalle íntimo de lo que hacéis.
        </p>
        <p>
            El procesador de pago, cuando esté activo, trata los datos de cobro
            según su propia política. Nosotros no almacenamos el número de tarjeta.
        </p>
        <h2 class="text-lg font-semibold text-cream">Para qué y con qué base</h2>
        <p>
            Usamos estos datos para activar y reanudar el pase (ejecución del contrato),
            para impedir el acceso a menores (interés legítimo y obligación de diligencia)
            y para atender derechos o incidencias de pago (obligación legal y contrato).
            No usamos el email para publicidad.
        </p>
        <h2 class="text-lg font-semibold text-cream">Conservación</h2>
        <p>
            El pase caduca a las {{ $hours }} horas. Conservamos el registro mínimo del cobro
            el tiempo exigido por la normativa fiscal y de consumo.
            El email, si existe, se conserva mientras haga falta para recuperar o acreditar el pase.
        </p>
        <h2 class="text-lg font-semibold text-cream">Tus derechos</h2>
        <p>
            Puedes solicitar acceso, rectificación, supresión, oposición, limitación y portabilidad,
            y presentar una reclamación ante la Agencia Española de Protección de Datos.
            Como no hay cuenta, identifícate con el email del pase o con el justificante de pago.
        </p>
        <p>
            Más detalle sobre cookies en
            <a href="{{ route('legal.cookies') }}" class="underline">la política de cookies</a>.
        </p>
    </div>
@endsection
