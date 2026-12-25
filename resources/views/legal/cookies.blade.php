@extends('layouts.app')

@section('title', 'Cookies')

@section('content')
    <h1 class="text-3xl font-semibold">Cookies</h1>
    <div class="mt-4 flex flex-col gap-4 text-sm leading-6 text-cream/75">
        <p>Última actualización: 25 de diciembre de 2026.</p>
        @include('legal.partials.operator')
        <p>
            {{ config('app.name') }} usa solo cookies y almacenamiento técnico necesarios
            para que el servicio funcione. No usamos cookies de publicidad ni de analítica de terceros.
        </p>
        <h2 class="text-lg font-semibold text-cream">Cookies técnicas</h2>
        <ul class="flex list-disc flex-col gap-2 pl-5">
            <li>Sesión de Laravel: mantiene la confirmación de mayoría de edad y el estado de la partida en este navegador.</li>
            <li>Cookie XSRF-TOKEN: protege los formularios frente a envíos falsificados.</li>
            <li>Cookie {{ config('game.cookie_name') }}: recuerda el pase activo en este dispositivo hasta que caduca.</li>
        </ul>
        <h2 class="text-lg font-semibold text-cream">Almacenamiento local</h2>
        <p>
            Si activas la vibración, esa preferencia se guarda en el propio navegador
            (`localStorage`) y no se envía al servidor.
            La aplicación instalable puede guardar en caché solo recursos estáticos
            (iconos, estilos y la página de inicio). No guarda el contenido de las partidas.
        </p>
        <p>
            Puedes borrar cookies y datos del sitio desde el navegador.
            Si lo haces, tendrás que confirmar la edad otra vez y reabrir el pase con el enlace de recuperación.
        </p>
        <p>
            Más información en
            <a href="{{ route('legal.privacy') }}" class="underline">privacidad</a>.
        </p>
    </div>
@endsection
