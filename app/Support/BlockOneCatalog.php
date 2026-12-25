<?php

namespace App\Support;

use App\Enums\CardIntensity;

class BlockOneCatalog
{
    /**
     * @return list<array{slug: string, decks: list<array{slug: string, name: string, description: string, sort_order: int}>, prompts: array<string, array<string, list<array{body: string, limit_tags: list<string>}>>>}>
     */
    public function games(): array
    {
        return [
            [
                'slug' => DeckEngine::TRUTH_OR_DARE_SLUG,
                'decks' => [
                    $this->deck('verdades', 'Verdades', 'Preguntas íntimas para responder con sinceridad.', 1),
                    $this->deck('retos', 'Retos', 'Retos físicos suaves, siempre se pueden saltar.', 2),
                ],
                'prompts' => [
                    'verdades' => $this->truths(),
                    'retos' => $this->dares(),
                ],
            ],
            [
                'slug' => DeckEngine::NEVER_HAVE_I_EVER_SLUG,
                'decks' => [
                    $this->deck('afirmaciones', 'Afirmaciones', 'Frases de yo nunca para revelar por turnos.', 1),
                    $this->deck('mini-retos', 'Mini-retos', 'Consecuencias cortas si alguien dice yo sí.', 2),
                ],
                'prompts' => [
                    'afirmaciones' => $this->neverStatements(),
                    'mini-retos' => $this->miniDares(),
                ],
            ],
            [
                'slug' => DeckEngine::TOMATO_DICE_SLUG,
                'decks' => [
                    $this->deck('accion', 'Acción', 'Qué hacer en esta tirada.', 1),
                    $this->deck('zona', 'Zona', 'Dónde hacerlo, si ambos lo aceptáis.', 2),
                    $this->deck('duracion', 'Duración', 'Cuánto tiempo dura la tirada.', 3),
                ],
                'prompts' => [
                    'accion' => $this->diceActions(),
                    'zona' => $this->diceZones(),
                    'duracion' => $this->diceDurations(),
                ],
            ],
            [
                'slug' => DeckEngine::DESIRE_ROULETTE_SLUG,
                'decks' => [
                    $this->deck('sectores', 'Sectores', 'Deseos de partida que la pareja puede editar en esta sesión.', 1),
                ],
                'prompts' => [
                    'sectores' => $this->rouletteSectors(),
                ],
            ],
            [
                'slug' => DeckEngine::COUNTDOWN_SLUG,
                'decks' => [
                    $this->deck('caricias', 'Caricias', 'Qué hacer mientras corre el tiempo.', 1),
                    $this->deck('limites', 'Límites', 'El límite acordado al terminar la cuenta atrás.', 2),
                ],
                'prompts' => [
                    'caricias' => $this->countdownCaresses(),
                    'limites' => $this->countdownLimits(),
                ],
            ],
            [
                'slug' => DeckEngine::TRAFFIC_LIGHT_SLUG,
                'decks' => [
                    $this->deck('verde', 'Verde', 'Seguid al ritmo acordado.', 1),
                    $this->deck('amarillo', 'Amarillo', 'Bajad el ritmo.', 2),
                    $this->deck('rojo', 'Rojo', 'Parad y comprobad cómo estáis.', 3),
                ],
                'prompts' => [
                    'verde' => $this->greenLights(),
                    'amarillo' => $this->yellowLights(),
                    'rojo' => $this->redLights(),
                ],
            ],
        ];
    }

    /**
     * @return array{slug: string, name: string, description: string, sort_order: int}
     */
    private function deck(string $slug, string $name, string $description, int $sortOrder): array
    {
        return [
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'sort_order' => $sortOrder,
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function truths(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('¿Qué gesto pequeño del otro te hace sentir en casa?', ['conversacion']),
                $this->prompt('¿Qué recuerdo de los dos te hace sonreír sin pensarlo?', ['conversacion']),
                $this->prompt('¿Dónde te gusta que te acaricien cuando solo queréis estar cerca?', ['besos', 'conversacion']),
                $this->prompt('¿Qué te apetece oír más a menudo de tu pareja?', ['conversacion']),
                $this->prompt('¿Cuál fue un momento tierno de esta semana que casi se os pasó?', ['conversacion']),
                $this->prompt('¿Qué plan sencillo os devolvería la calma esta noche?', ['conversacion']),
                $this->prompt('¿Qué detalle de cómo te mira el otro te gusta más?', ['conversacion']),
                $this->prompt('¿Qué canción pondrías ahora para bailar pegados?', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('¿Qué caricia te cuesta pedir y te gustaría recibir hoy?', ['besos', 'conversacion']),
                $this->prompt('¿Qué parte de un masaje lento te relaja más?', ['masaje', 'conversacion']),
                $this->prompt('¿Cuándo fue la última vez que el deseo os pilló de sorpresa?', ['conversacion']),
                $this->prompt('¿Qué te gustaría que el otro se atreviera a proponerte?', ['conversacion']),
                $this->prompt('¿Qué ritmo prefieres cuando ya hay confianza y ganas?', ['conversacion']),
                $this->prompt('¿Hay alguna zona que te guste más de lo que sueles decir?', ['besos', 'conversacion']),
                $this->prompt('¿Qué os pone de acuerdo cuando queréis subir un poco el tono?', ['conversacion']),
                $this->prompt('¿Qué te hace sentir deseado o deseada sin necesidad de prisa?', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('¿Qué deseo de esta noche te da un poco de vértigo decir en voz alta?', ['conversacion']),
                $this->prompt('¿Qué te gustaría probar juntos si ambos lo aceptáis ahora mismo?', ['conversacion']),
                $this->prompt('¿Dónde te gusta que el juego se vuelva más lento y más intenso?', ['besos', 'conversacion']),
                $this->prompt('¿Qué fantasía compartida os apetece rozar, sin obligación de cumplirla hoy?', ['conversacion']),
                $this->prompt('¿Qué te hace perder la noción del tiempo cuando estáis a solas?', ['conversacion']),
                $this->prompt('¿Cómo quieres que el otro te pida más, si te apetece seguir?', ['conversacion']),
                $this->prompt('¿Qué límite de esta noche te tranquiliza tener claro?', ['conversacion']),
                $this->prompt('¿Qué te gustaría recordar de esta partida mañana?', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function dares(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Miraros a los ojos un minuto y después decid una cosa que os gusta del otro.', ['conversacion']),
                $this->prompt('Dad un masaje lento en las manos, sin prisa.', ['masaje']),
                $this->prompt('Besad solo la frente, las mejillas y las manos.', ['besos']),
                $this->prompt('Susurrad al oído un recuerdo bonito de los dos.', ['conversacion']),
                $this->prompt('Acariciad el pelo o la nuca durante un minuto.', ['besos']),
                $this->prompt('Bailad pegados una canción, aunque no sepáis bailar.', ['besos']),
                $this->prompt('Dibujad con el dedo una línea lenta por el antebrazo.', ['besos']),
                $this->prompt('Quedaos abrazados un minuto, respirando cerca.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Masajead hombros y espalda por encima o debajo de la ropa, si ambos lo aceptáis.', ['masaje']),
                $this->prompt('Besad el cuello despacio y parad cuando el otro lo pida.', ['besos']),
                $this->prompt('Guiad la mano del otro hasta una zona que os apetezca acariciar.', ['besos']),
                $this->prompt('Sentaos uno detrás del otro y recorred los brazos con calma.', ['besos']),
                $this->prompt('Proponed un beso más largo y dejad que el otro marque el ritmo.', ['besos']),
                $this->prompt('Vendad los ojos un momento, solo si los dos dijisteis que sí o quizá.', ['venda']),
                $this->prompt('Elegid un rincón de la casa y quedaos allí besándoos un minuto.', ['besos']),
                $this->prompt('Decid en voz baja qué caricia queréis ahora y cumplidla si hay acuerdo.', ['besos', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Pedid una caricia más atrevida y hacedla solo si ambos decís que sí.', ['besos', 'conversacion']),
                $this->prompt('Dejad que el otro marque el ritmo de los besos durante dos minutos.', ['besos']),
                $this->prompt('Masajead una zona acordada con aceite o con las manos, sin prisa por pasar a otra.', ['masaje']),
                $this->prompt('Jugad a acercaros mucho y parar justo antes, si os apetece esa tensión.', ['besos']),
                $this->prompt('Susurrad un deseo y cumplid solo la parte que los dos aceptéis.', ['conversacion']),
                $this->prompt('Recorred la espalda con besos lentos, preguntando si se puede seguir.', ['besos']),
                $this->prompt('Quedaos piel con piel un rato, sin objetivo más que estar.', ['besos']),
                $this->prompt('Cerrad el reto preguntando qué os apetece ahora y respetad la respuesta.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function neverStatements(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Yo nunca he preparado una sorpresa pequeña solo para verte sonreír.', ['conversacion']),
                $this->prompt('Yo nunca he pedido un abrazo largo después de un día difícil.', ['besos', 'conversacion']),
                $this->prompt('Yo nunca he escrito un mensaje cariñoso y lo he borrado por vergüenza.', ['conversacion']),
                $this->prompt('Yo nunca he bailado en la cocina con alguien que me gusta.', ['conversacion']),
                $this->prompt('Yo nunca he guardado un detalle tonto de una cita.', ['conversacion']),
                $this->prompt('Yo nunca he fingido tener sueño para quedarme más rato abrazado.', ['besos', 'conversacion']),
                $this->prompt('Yo nunca he dicho “te quiero” en voz baja para probar cómo sonaba.', ['conversacion']),
                $this->prompt('Yo nunca he elegido un sitio de la casa solo porque allí estamos a gusto.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Yo nunca he pedido un masaje con una excusa cualquiera.', ['masaje', 'conversacion']),
                $this->prompt('Yo nunca he besado a alguien en un sitio donde casi nos ven.', ['besos', 'conversacion']),
                $this->prompt('Yo nunca he imaginado una noche entera solo de caricias lentas.', ['conversacion']),
                $this->prompt('Yo nunca he dicho en voz alta una zona que me gusta más.', ['conversacion']),
                $this->prompt('Yo nunca he propuesto apagar las luces para atrevernos un poco más.', ['conversacion']),
                $this->prompt('Yo nunca he dejado una caricia a medias para alargar el juego.', ['besos', 'conversacion']),
                $this->prompt('Yo nunca he pedido que me susurren algo al oído.', ['conversacion']),
                $this->prompt('Yo nunca he sentido deseo solo con una mirada sostenida.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Yo nunca he compartido un deseo que me daba vértigo decir.', ['conversacion']),
                $this->prompt('Yo nunca he pedido más cuando ya estábamos muy cerca.', ['conversacion']),
                $this->prompt('Yo nunca he jugado a parar y volver a empezar porque ambos queríamos.', ['conversacion']),
                $this->prompt('Yo nunca he dejado que el otro marcara el ritmo de toda una noche.', ['conversacion']),
                $this->prompt('Yo nunca he dicho exactamente cómo me gusta que me toquen.', ['conversacion']),
                $this->prompt('Yo nunca he propuesto un juego nuevo y he esperado el sí del otro.', ['conversacion']),
                $this->prompt('Yo nunca he sentido que el tiempo se paraba estando a solas.', ['conversacion']),
                $this->prompt('Yo nunca he cerrado una noche preguntando qué repetiríamos.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function miniDares(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Dad un beso corto en la mano.', ['besos']),
                $this->prompt('Acariciad la mejilla con el dorso de la mano.', ['besos']),
                $this->prompt('Decid un cumplido concreto, sin prisa.', ['conversacion']),
                $this->prompt('Quedaos cinco segundos frente a frente, sin hablar.', ['conversacion']),
                $this->prompt('Ofreced un sorbo de agua o de la bebida que tengáis cerca.', []),
                $this->prompt('Acariciad el pelo un momento.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Dad un beso lento en el cuello, si hay acuerdo.', ['besos']),
                $this->prompt('Masajead los hombros durante treinta segundos.', ['masaje']),
                $this->prompt('Susurrad qué os apetece ahora.', ['conversacion']),
                $this->prompt('Guiad las manos del otro hasta la cintura.', ['besos']),
                $this->prompt('Besad la comisura de los labios y esperad.', ['besos']),
                $this->prompt('Ofreced un sorbo y un beso corto, si ambos queréis.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Pedid una caricia y hacedla solo si el otro dice que sí.', ['besos', 'conversacion']),
                $this->prompt('Besad despacio y dejad que el otro marque cuándo parar.', ['besos']),
                $this->prompt('Masajead una zona acordada durante un minuto.', ['masaje']),
                $this->prompt('Acercaos mucho y quedaos así, sin prisa por el siguiente paso.', ['besos']),
                $this->prompt('Decid un deseo en voz baja y preguntad si se puede rozar hoy.', ['conversacion']),
                $this->prompt('Recorred la espalda con las manos, preguntando si se puede seguir.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function diceActions(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Acariciad', ['besos']),
                $this->prompt('Besad', ['besos']),
                $this->prompt('Masajead', ['masaje']),
                $this->prompt('Soplad o susurrad cerca de', ['conversacion']),
                $this->prompt('Dibujad círculos lentos en', ['besos']),
                $this->prompt('Calentad con las manos', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Besad despacio', ['besos']),
                $this->prompt('Masajead con más intención', ['masaje']),
                $this->prompt('Recorred con los labios', ['besos']),
                $this->prompt('Acariciad sin prisa', ['besos']),
                $this->prompt('Presionad con suavidad', ['masaje']),
                $this->prompt('Jugad a acercaros y parar en', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Besad con calma y sin prisa por terminar', ['besos']),
                $this->prompt('Masajead a fondo, preguntando si se puede seguir', ['masaje']),
                $this->prompt('Recorred muy despacio', ['besos']),
                $this->prompt('Dejad que el otro guíe la caricia en', ['besos']),
                $this->prompt('Quedaos piel con piel sobre', ['besos']),
                $this->prompt('Pedid permiso y, si hay sí, explorad', ['besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function diceZones(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('las manos', ['besos']),
                $this->prompt('los hombros', ['masaje']),
                $this->prompt('la nuca', ['besos']),
                $this->prompt('las mejillas', ['besos']),
                $this->prompt('los antebrazos', ['besos']),
                $this->prompt('la espalda alta', ['masaje']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('el cuello', ['besos']),
                $this->prompt('la espalda', ['masaje']),
                $this->prompt('la cintura', ['besos']),
                $this->prompt('el interior de los brazos', ['besos']),
                $this->prompt('las clavículas', ['besos']),
                $this->prompt('los muslos, por encima de la ropa si hace falta', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('la espalda baja', ['masaje']),
                $this->prompt('el vientre, solo si ambos lo aceptáis', ['besos']),
                $this->prompt('la cadera', ['besos']),
                $this->prompt('el pecho, con permiso explícito', ['besos', 'conversacion']),
                $this->prompt('los muslos', ['besos']),
                $this->prompt('una zona que el otro elija ahora', ['besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function diceDurations(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('30 segundos', []),
                $this->prompt('1 minuto', []),
                $this->prompt('90 segundos', []),
                $this->prompt('2 minutos', []),
                $this->prompt('el tiempo de tres respiraciones lentas', []),
                $this->prompt('hasta que el otro sonría', []),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('2 minutos', []),
                $this->prompt('3 minutos', []),
                $this->prompt('4 minutos', []),
                $this->prompt('5 minutos', []),
                $this->prompt('hasta que cambie la canción', []),
                $this->prompt('el tiempo de un masaje corto', ['masaje']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('5 minutos', []),
                $this->prompt('7 minutos', []),
                $this->prompt('8 minutos', []),
                $this->prompt('10 minutos', []),
                $this->prompt('hasta que alguien pida una pausa', []),
                $this->prompt('el tiempo que ambos acordéis ahora', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function rouletteSectors(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Un abrazo largo', ['besos']),
                $this->prompt('Un masaje de manos', ['masaje']),
                $this->prompt('Un recuerdo bonito', ['conversacion']),
                $this->prompt('Bailar pegados', ['besos']),
                $this->prompt('Un beso en la frente', ['besos']),
                $this->prompt('Elegir una canción juntos', ['conversacion']),
                $this->prompt('Acariciar el pelo', ['besos']),
                $this->prompt('Decir un deseo sencillo', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Un masaje de espalda', ['masaje']),
                $this->prompt('Besos en el cuello', ['besos']),
                $this->prompt('Un reto de miradas', ['conversacion']),
                $this->prompt('Susurrar qué apetece', ['conversacion']),
                $this->prompt('Caricias en la cintura', ['besos']),
                $this->prompt('Elegir el siguiente rincón', ['conversacion']),
                $this->prompt('Un minuto de silencio cerca', ['conversacion']),
                $this->prompt('Guiar las manos del otro', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Un deseo dicho en voz alta', ['conversacion']),
                $this->prompt('Masaje lento con permiso', ['masaje']),
                $this->prompt('Besos sin prisa', ['besos']),
                $this->prompt('Parar y volver a empezar', ['conversacion']),
                $this->prompt('Piel con piel un rato', ['besos']),
                $this->prompt('Que el otro marque el ritmo', ['conversacion']),
                $this->prompt('Explorar una zona acordada', ['besos']),
                $this->prompt('Preguntar qué repetiríais', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function countdownCaresses(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Acariciad manos, brazos y hombros con calma.', ['besos']),
                $this->prompt('Masajead la espalda alta despacio, sin cambiar de zona si no hace falta.', ['masaje']),
                $this->prompt('Quedaos abrazados y recorred el pelo o la nuca.', ['besos']),
                $this->prompt('Besad frente, mejillas y manos, sin prisa por ir más allá.', ['besos']),
                $this->prompt('Sentaos cerca y sincronizad la respiración mientras os acariciáis las manos.', ['besos']),
                $this->prompt('Dad un masaje corto en los pies o las manos, como prefiráis.', ['masaje']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Masajead espalda y hombros con más intención, preguntando si el ritmo va bien.', ['masaje']),
                $this->prompt('Besad el cuello y las clavículas, y parad si alguien lo pide.', ['besos']),
                $this->prompt('Recorred cintura y espalda con las manos, sin objetivo más que estar.', ['besos']),
                $this->prompt('Jugad a caricias lentas y dejad que el otro marque cuándo cambiar de zona.', ['besos']),
                $this->prompt('Quedaos cerca, con besos largos y pausas para miraros.', ['besos']),
                $this->prompt('Masajead con aceite o con las manos una zona que ambos aceptéis.', ['masaje']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Durante el tiempo acordado, explorad con caricias lentas solo lo que ambos aceptéis.', ['besos', 'conversacion']),
                $this->prompt('Dejad que una persona marque el ritmo de las caricias y la otra pueda parar cuando quiera.', ['besos']),
                $this->prompt('Masajead a fondo una zona acordada y preguntad antes de pasar a otra.', ['masaje', 'conversacion']),
                $this->prompt('Besad y acariciad sin prisa, alargando cada pausa.', ['besos']),
                $this->prompt('Quedaos piel con piel y moved el ritmo solo si los dos lo pedís.', ['besos']),
                $this->prompt('Susurrad qué os gusta mientras las caricias siguen, y respetad cualquier no.', ['besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function countdownLimits(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Al terminar, parad en un abrazo. Nadie tiene que seguir.', ['besos']),
                $this->prompt('Al terminar, preguntad cómo está el otro y ofreced agua.', ['conversacion']),
                $this->prompt('Al terminar, quedaos un minuto quietos, sin pedir nada más.', ['conversacion']),
                $this->prompt('Al terminar, dad las gracias por una caricia que os gustó.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Al terminar, bajad el ritmo y preguntad si apetece seguir o parar.', ['conversacion']),
                $this->prompt('Al terminar, masajead solo hombros y dejad que el cuerpo baje.', ['masaje']),
                $this->prompt('Al terminar, confirmad en voz alta que cualquiera puede cerrar aquí.', ['conversacion']),
                $this->prompt('Al terminar, un beso corto y una pausa para respirar.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Al terminar, parad de verdad. El límite es el final de esta cuenta atrás.', ['conversacion']),
                $this->prompt('Al terminar, preguntad qué os gustó y qué preferís no repetir hoy.', ['conversacion']),
                $this->prompt('Al terminar, ofreced manta, agua y un abrazo, sin continuar el juego.', ['besos', 'conversacion']),
                $this->prompt('Al terminar, recordad la palabra de seguridad y dejad espacio si hace falta.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function greenLights(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Verde: seguid con caricias suaves en manos, brazos o pelo.', ['besos']),
                $this->prompt('Verde: besos cortos y miradas, al ritmo que ya tenéis.', ['besos']),
                $this->prompt('Verde: masaje lento en hombros, sin prisa.', ['masaje']),
                $this->prompt('Verde: quedaos cerca y hablad bajito mientras os acariciáis.', ['besos', 'conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Verde: seguid con besos y caricias en cuello o espalda, si hay acuerdo.', ['besos']),
                $this->prompt('Verde: masajead con más intención la zona que hayáis elegido.', ['masaje']),
                $this->prompt('Verde: dejad que el deseo suba un poco, sin saltaros ningún no.', ['besos']),
                $this->prompt('Verde: acercaos más y mantened el ritmo que ambos marquéis.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Verde: seguid con el juego acordado, preguntando de vez en cuando si va bien.', ['conversacion']),
                $this->prompt('Verde: caricias más lentas e intensas, solo donde ambos dijisteis que sí.', ['besos']),
                $this->prompt('Verde: dejad que una persona guíe y la otra pueda parar cuando quiera.', ['besos']),
                $this->prompt('Verde: mantened la cercanía y el ritmo, sin prisa por terminar.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function yellowLights(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Amarillo: bajad el ritmo. Solo manos, pelo o un abrazo.', ['besos']),
                $this->prompt('Amarillo: menos besos, más respiración compartida.', ['conversacion']),
                $this->prompt('Amarillo: masaje muy suave y pausas para miraros.', ['masaje']),
                $this->prompt('Amarillo: preguntad si el ritmo sigue siendo cómodo.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Amarillo: bajad el ritmo. Volved a hombros, espalda o manos.', ['masaje']),
                $this->prompt('Amarillo: besos más cortos y más espacio para hablar.', ['besos', 'conversacion']),
                $this->prompt('Amarillo: parad de subir el tono y quedaos en caricias lentas.', ['besos']),
                $this->prompt('Amarillo: confirmad límites antes de seguir.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Amarillo: bajad el ritmo aunque el deseo siga alto.', ['conversacion']),
                $this->prompt('Amarillo: volved a una zona más neutra y respirad juntos.', ['besos']),
                $this->prompt('Amarillo: preguntad en voz alta qué sigue estando bien.', ['conversacion']),
                $this->prompt('Amarillo: menos intensidad, más cuidado.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function redLights(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Rojo: parad. Un abrazo o un poco de espacio, lo que pida el cuerpo.', ['conversacion']),
                $this->prompt('Rojo: parad y ofreced agua. Nadie tiene que continuar.', ['conversacion']),
                $this->prompt('Rojo: parad y preguntad cómo estáis, sin prisa por retomar.', ['conversacion']),
                $this->prompt('Rojo: parad. El juego espera.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Rojo: parad del todo. Las caricias se detienen ahora.', ['conversacion']),
                $this->prompt('Rojo: parad, cubríos si queréis y comprobad cómo está el otro.', ['conversacion']),
                $this->prompt('Rojo: parad. Podéis seguir más tarde solo si ambos lo pedís.', ['conversacion']),
                $this->prompt('Rojo: parad y recordad la palabra de seguridad.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Rojo: parad ahora. El deseo no obliga a continuar.', ['conversacion']),
                $this->prompt('Rojo: parad, respirad y preguntad si hace falta cerrar la partida.', ['conversacion']),
                $this->prompt('Rojo: parad. Ofreced cuidado, agua y tiempo.', ['conversacion']),
                $this->prompt('Rojo: parad. Solo se retoma si los dos decís que sí.', ['conversacion']),
            ],
        ];
    }

    /**
     * @param  list<string>  $limitTags
     * @return array{body: string, limit_tags: list<string>}
     */
    private function prompt(string $body, array $limitTags): array
    {
        return [
            'body' => $body,
            'limit_tags' => $limitTags,
        ];
    }
}
