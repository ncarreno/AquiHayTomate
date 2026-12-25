@extends('layouts.app')

@section('title', 'Aviso legal')

@section('content')
    <h1 class="text-3xl font-semibold">Aviso legal</h1>
    <div class="mt-4 flex flex-col gap-4 text-sm leading-6 text-cream/75">
        <p>Última actualización: 25 de diciembre de 2026.</p>
        @include('legal.partials.operator')
        <p>
            {{ config('app.name') }} es un servicio digital de juegos de intimidad para parejas.
            El acceso está reservado de forma exclusiva a personas de 18 años o más.
            Si no tienes la mayoría de edad, debes abandonar el sitio.
        </p>
        <p>
            El contenido es erótico y ficticio. Cada propuesta se puede saltar, suavizar o detener.
            Nadie está obligado a continuar. El servicio no organiza encuentros con terceros,
            no aloja perfiles públicos y no permite chat libre entre desconocidos.
        </p>
        <p>
            Queda prohibido usar el servicio para involucrar a menores, forzar a otra persona,
            difundir violencia real o realizar cualquier actividad ilegal.
            El titular puede suspender el acceso si detecta un uso contrario a estas reglas.
        </p>
        <p>
            El pase de juego cuesta {{ $priceEuros }} € y dura {{ $hours }} horas desde la activación.
            Las condiciones de contratación están en
            <a href="{{ route('legal.terms') }}" class="underline">condiciones del pase</a>.
        </p>
        <p>
            Los textos, nombres y diseño de {{ config('app.name') }} pertenecen a su titular.
            No está permitida la reproducción del catálogo de juego fuera del pase activo.
        </p>
        <p>
            Este sitio se dirige a personas usuarias en España y se interpreta según la legislación española.
            Para reclamaciones de consumo puedes acudir a las vías legales aplicables y, si procede,
            a la plataforma europea de resolución de litigios en línea.
        </p>
    </div>
@endsection
