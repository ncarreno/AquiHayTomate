<?php

namespace App\Support;

use App\Enums\CardIntensity;

class BlockTwoCatalog
{
    /**
     * @return list<array{slug: string, decks: list<array{slug: string, name: string, description: string, sort_order: int}>, prompts: array<string, array<string, list<array{body: string, limit_tags: list<string>}>>>}>
     */
    public function games(): array
    {
        return [
            [
                'slug' => DeckEngine::BLINDFOLD_SLUG,
                'decks' => [
                    $this->deck('retos', 'Retos', 'Adivinar sabor, textura o zona, con venda o con los ojos cerrados.', 1),
                ],
                'prompts' => [
                    'retos' => $this->blindfoldChallenges(),
                ],
            ],
            [
                'slug' => DeckEngine::BODY_MAP_SLUG,
                'decks' => [
                    $this->deck('zonas', 'Zonas', 'Zonas para explorar y marcar con un sonido. El mapa no se guarda.', 1),
                ],
                'prompts' => [
                    'zonas' => $this->bodyMapZones(),
                ],
            ],
            [
                'slug' => DeckEngine::FIND_THE_SPOT_SLUG,
                'decks' => [
                    $this->deck('pistas', 'Pistas', 'Búsqueda a ciegas guiada con sonidos y un temporizador.', 1),
                ],
                'prompts' => [
                    'pistas' => $this->findTheSpotHints(),
                ],
            ],
            [
                'slug' => DeckEngine::NO_HANDS_SLUG,
                'decks' => [
                    $this->deck('retos', 'Retos', 'Retos solo con labios o cuerpo, si ambos lo aceptáis.', 1),
                ],
                'prompts' => [
                    'retos' => $this->noHandsChallenges(),
                ],
            ],
            [
                'slug' => DeckEngine::GUIDED_MASSAGE_SLUG,
                'decks' => [
                    $this->deck('zonas', 'Zonas', 'Pasos y minutos por zona, con consentimiento de cada una.', 1),
                ],
                'prompts' => [
                    'zonas' => $this->massageZones(),
                ],
            ],
            [
                'slug' => DeckEngine::FANTASY_BOX_SLUG,
                'decks' => [
                    $this->deck('sugerencias', 'Sugerencias', 'Ideas de partida. Lo que escribáis vive solo en esta sesión.', 1),
                ],
                'prompts' => [
                    'sugerencias' => $this->fantasySuggestions(),
                ],
            ],
            [
                'slug' => DeckEngine::YES_LIST_SLUG,
                'decks' => [
                    $this->deck('deseos', 'Deseos', 'Deseos para marcar. Solo aparecen las coincidencias y se borran al terminar.', 1),
                ],
                'prompts' => [
                    'deseos' => $this->yesListDesires(),
                ],
            ],
            [
                'slug' => DeckEngine::HOME_DATE_SLUG,
                'decks' => [
                    $this->deck('ambiente', 'Ambiente', 'Cómo preparar la cita en casa.', 1),
                    $this->deck('conversacion', 'Conversación', 'Preguntas para acercaros.', 2),
                    $this->deck('juego', 'Juego', 'Un juego corto dentro de la cita.', 3),
                    $this->deck('cierre', 'Cierre', 'Cómo cerrar la cita con cuidado.', 4),
                ],
                'prompts' => [
                    'ambiente' => $this->homeDateAtmosphere(),
                    'conversacion' => $this->homeDateConversation(),
                    'juego' => $this->homeDatePlay(),
                    'cierre' => $this->homeDateClose(),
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
    private function blindfoldChallenges(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Con los ojos cerrados, adivinad qué fruta o alimento os acercan a los labios.', []),
                $this->prompt('Con los ojos cerrados, reconoced una tela: algodón, lana o seda, solo con las manos.', []),
                $this->prompt('Quien guía pasa un objeto cotidiano por la palma. Hay que adivinar qué es.', []),
                $this->prompt('Ojos cerrados: un beso corto en la mejilla, la frente o la mano. ¿Dónde fue?', ['besos']),
                $this->prompt('Si ambos aceptáis la venda, tapad los ojos y adivinad si os tocan con pluma, yema o tela.', ['venda']),
                $this->prompt('Ojos cerrados: seguid con el oído un susurro y señalad de dónde viene.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Vendad los ojos solo si los dos dijisteis que sí o quizá. Adivinad la zona de una caricia lenta.', ['venda', 'besos']),
                $this->prompt('Ojos cerrados: recorred el antebrazo y adivinad si fue con labios o con dedos.', ['besos']),
                $this->prompt('Con venda o con ojos cerrados, reconoced un aroma suave: café, cítrico o jabón.', ['venda']),
                $this->prompt('Quien no ve elige entre tres texturas y dice cuál le gusta más.', []),
                $this->prompt('Ojos cerrados: un masaje corto en manos o nuca. Decid cuándo parar.', ['masaje']),
                $this->prompt('Adivinad qué palabra os dibujan con el dedo en la espalda, por encima de la ropa.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Vendad los ojos si hay acuerdo. Quien ve propone una zona; quien no ve dice sí, más tarde o no.', ['venda', 'conversacion']),
                $this->prompt('Ojos cerrados: besos lentos en cuello o hombro. Parad en cuanto alguien lo pida.', ['besos']),
                $this->prompt('Con venda, adivinad el ritmo: lento, medio o casi quieto. Siempre se puede quitar la venda.', ['venda', 'besos']),
                $this->prompt('Ojos cerrados: acercaos, respirad cerca y decid si queréis un beso ahora.', ['besos', 'conversacion']),
                $this->prompt('Masaje a ciegas en una zona acordada. Preguntad antes de cambiar de sitio.', ['masaje', 'venda']),
                $this->prompt('Quien no ve describe qué siente; quien guía solo confirma o suaviza.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function bodyMapZones(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Manos: acariciad palma y dorso. Un sonido suave significa que gusta.', ['besos']),
                $this->prompt('Antebrazos: recorred despacio. Quien recibe marca con un sonido si quiere más.', ['besos']),
                $this->prompt('Hombros: un masaje corto. El mapa de esta zona se queda solo en esta partida.', ['masaje']),
                $this->prompt('Pelo y sien: caricia lenta. Un silencio también es una respuesta válida.', ['besos']),
                $this->prompt('Espalda alta, por encima de la ropa. Preguntad antes de seguir.', ['masaje']),
                $this->prompt('Mejilla y mandíbula: roce suave. Parad si el sonido pide menos.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Nuca: masaje lento. Quien recibe guía con sonidos, sin explicar de más.', ['masaje']),
                $this->prompt('Cintura, por encima de la ropa, solo si ambos lo aceptáis.', ['besos']),
                $this->prompt('Cuello: besos o caricias, según el sonido de quien recibe.', ['besos']),
                $this->prompt('Espalda media: círculos lentos. El mapa no se anota en ningún sitio.', ['masaje']),
                $this->prompt('Oreja: susurro o roce. Un sonido corto pide cambiar de zona.', ['besos', 'conversacion']),
                $this->prompt('Muslos, por encima de la ropa, y solo si hay un sí claro.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Pecho o torso, con ropa o sin ella, solo con consentimiento de esa zona.', ['besos', 'conversacion']),
                $this->prompt('Cadera: caricia lenta. Quien recibe marca más, así o menos con un sonido.', ['besos']),
                $this->prompt('Espalda completa: masaje sin prisa. Se puede saltar la zona en cualquier momento.', ['masaje']),
                $this->prompt('Interior de los brazos y costados, preguntando antes de cada cambio.', ['besos']),
                $this->prompt('Zona que quien recibe elija en voz baja. El mapa se borra al cerrar.', ['conversacion']),
                $this->prompt('Piel con piel en una zona acordada. Nadie tiene que continuar.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function findTheSpotHints(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Buscad a ciegas un punto en la mano. Un sonido más agudo significa más cerca.', []),
                $this->prompt('Ojos cerrados: encontrad la muñeca que el otro ha elegido. Parad cuando suene el tiempo.', []),
                $this->prompt('Si aceptáis la venda, buscad el hombro marcado con un roce previo.', ['venda']),
                $this->prompt('Guiad solo con sonidos: grave lejos, agudo cerca. Sin palabras.', ['conversacion']),
                $this->prompt('Encontrad el punto en el antebrazo. Quien busca puede saltar cuando quiera.', ['besos']),
                $this->prompt('Buscad la sien o la mejilla. Un silencio largo también pide pausa.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Vendad los ojos si hay acuerdo. Buscad la nuca guiándoos solo por sonidos.', ['venda', 'masaje']),
                $this->prompt('Ojos cerrados: encontrad el punto en el cuello. Preguntad con un sonido si podéis besar.', ['besos']),
                $this->prompt('Buscad la cintura por encima de la ropa. El temporizador se puede cortar.', ['besos']),
                $this->prompt('Quien guía cambia el ritmo del sonido; quien busca no puede usar las palabras.', ['conversacion']),
                $this->prompt('Encontrad un punto en la espalda. Si no hay acuerdo, se salta la ronda.', ['masaje']),
                $this->prompt('A ciegas, hallad la oreja y quedaos cerca solo si el sonido lo permite.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Con venda o con ojos cerrados, buscad una zona que quien recibe haya aceptado antes.', ['venda', 'conversacion']),
                $this->prompt('Guiad la búsqueda con la respiración y un sonido. Nadie está obligado a llegar al punto.', ['conversacion']),
                $this->prompt('Ojos cerrados: recorred el torso por encima de la ropa hasta oír el sí.', ['besos']),
                $this->prompt('Buscad el punto en la cadera. Se puede quitar la venda en cualquier momento.', ['venda', 'besos']),
                $this->prompt('Masaje a ciegas hasta encontrar el punto que más gusta. El tiempo lo marca la app.', ['masaje']),
                $this->prompt('Si ambos queréis, acercaos al punto y parad justo cuando suene el final.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function noHandsChallenges(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Sin usar las manos, acercaos y quedaos frente a frente un minuto.', []),
                $this->prompt('Solo con los labios, un beso corto en la mejilla, si ambos queréis.', ['besos']),
                $this->prompt('Guiad al otro caminando hombro con hombro, sin cogerle de la mano.', []),
                $this->prompt('Susurrad un cumplido al oído. Las manos se quedan quietas.', ['conversacion']),
                $this->prompt('Rozad la frente con la vuestra y respirad juntos, sin manos.', ['besos']),
                $this->prompt('Ofreced un sorbo acercando el vaso con cuidado, sin usar las manos para tocaros.', []),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Sin manos: besad el cuello despacio y parad cuando el otro lo pida.', ['besos']),
                $this->prompt('Recorred el hombro con los labios, por encima de la ropa.', ['besos']),
                $this->prompt('Bailad pegados. Las manos pueden ir a la espalda propia, no a la del otro.', ['besos']),
                $this->prompt('Sin manos, dibujad con la nariz una línea lenta por la mejilla.', ['besos']),
                $this->prompt('Pedid un beso en voz baja. Solo ocurre si hay un sí.', ['besos', 'conversacion']),
                $this->prompt('Quedaos pecho con pecho un minuto, sin usar las manos.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Sin manos: besos lentos donde ambos hayáis dicho que sí.', ['besos', 'conversacion']),
                $this->prompt('Dejad que el otro marque el ritmo de los besos. Las manos no intervienen.', ['besos']),
                $this->prompt('Recorred la espalda con los labios, preguntando si se puede seguir.', ['besos']),
                $this->prompt('Acercaos mucho, parad, y seguid solo si los dos lo pedís.', ['besos']),
                $this->prompt('Susurrad un deseo y cumplid solo la parte que no necesite manos, si hay acuerdo.', ['conversacion']),
                $this->prompt('Piel con piel un rato, sin manos y sin prisa. Se puede parar en cualquier momento.', ['besos']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function massageZones(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Manos: dos minutos. Círculos en la palma y cada dedo, preguntando la presión.', ['masaje']),
                $this->prompt('Antebrazos: dos minutos. Recorred de muñeca a codo, sin prisa.', ['masaje']),
                $this->prompt('Hombros: tres minutos. Presión suave por encima de la ropa.', ['masaje']),
                $this->prompt('Cuero cabelludo: dos minutos. Movimientos lentos, sin tirar del pelo.', ['masaje']),
                $this->prompt('Pies: dos minutos, si ambos aceptáis esta zona.', ['masaje']),
                $this->prompt('Espalda alta: tres minutos. Parad si alguien pide menos presión.', ['masaje']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Nuca: tres minutos. Preguntad antes de bajar hacia los hombros.', ['masaje']),
                $this->prompt('Espalda media: cuatro minutos, con aceite o con las manos.', ['masaje']),
                $this->prompt('Brazos enteros: tres minutos. Cambiad de brazo cuando el otro lo pida.', ['masaje']),
                $this->prompt('Sienes y mandíbula: dos minutos, con mucha suavidad.', ['masaje']),
                $this->prompt('Cintura, por encima de la ropa: tres minutos, solo con un sí de esa zona.', ['masaje', 'besos']),
                $this->prompt('Piernas, de rodilla a tobillo: cuatro minutos.', ['masaje']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Espalda completa: cinco minutos. Quien recibe marca el ritmo.', ['masaje']),
                $this->prompt('Muslos, con ropa o sin ella: cuatro minutos, solo si hay consentimiento de esa zona.', ['masaje', 'conversacion']),
                $this->prompt('Pecho o torso: tres minutos, preguntando antes de empezar.', ['masaje', 'besos']),
                $this->prompt('Cadera: tres minutos. Se puede saltar la zona sin dar explicaciones.', ['masaje']),
                $this->prompt('Masaje lento de cuerpo entero en zonas ya aceptadas. Nadie tiene que seguir.', ['masaje']),
                $this->prompt('Cerrad con un masaje suave en las manos y preguntad cómo estáis.', ['masaje', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function fantasySuggestions(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Una cena lenta en casa, sin pantallas.', ['conversacion']),
                $this->prompt('Bailar una canción en la cocina.', ['conversacion']),
                $this->prompt('Un masaje de manos con una crema que os guste.', ['masaje']),
                $this->prompt('Contaros un recuerdo tierno que casi se os olvidó.', ['conversacion']),
                $this->prompt('Quedaros abrazados sin plan de nada más.', ['besos']),
                $this->prompt('Escribiros una nota cariñosa y leerla en voz alta.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Apagar las luces y guiaros solo con la voz.', ['conversacion']),
                $this->prompt('Un masaje más largo, zona a zona, si ambos lo aceptáis.', ['masaje']),
                $this->prompt('Jugar a vendar los ojos un rato.', ['venda']),
                $this->prompt('Besaros en un rincón de la casa que casi no usáis.', ['besos']),
                $this->prompt('Decir en voz alta una caricia que os apetece pedir.', ['conversacion']),
                $this->prompt('Ducharos cerca y quedaros después sin prisa.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Una noche en la que uno propone y el otro puede decir que no en cualquier momento.', ['conversacion']),
                $this->prompt('Explorar despacio lo que ambos hayáis marcado como sí.', ['conversacion']),
                $this->prompt('Jugar a parar y volver a empezar porque los dos queréis.', ['besos']),
                $this->prompt('Dejar que el deseo vaya más lento de lo habitual.', ['besos']),
                $this->prompt('Contar una fantasía y cumplir solo lo que los dos aceptéis hoy.', ['conversacion']),
                $this->prompt('Cerrar la noche preguntando qué os gustaría repetir.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function yesListDesires(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Un abrazo largo al empezar.', ['besos']),
                $this->prompt('Cocinar o picar algo juntos.', ['conversacion']),
                $this->prompt('Masaje de manos.', ['masaje']),
                $this->prompt('Contaros cómo ha ido el día de verdad.', ['conversacion']),
                $this->prompt('Bailar una canción lenta.', ['besos']),
                $this->prompt('Quedaros en el sofá sin pantallas.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Masaje de espalda.', ['masaje']),
                $this->prompt('Besos lentos en el cuello.', ['besos']),
                $this->prompt('Jugar un rato con los ojos cerrados.', ['venda']),
                $this->prompt('Decir una cosa que os pone de buen humor en la cama o en el sofá.', ['conversacion']),
                $this->prompt('Ducha compartida, si ambos queréis.', ['besos']),
                $this->prompt('Elegir juntos una zona para acariciar.', ['besos', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Una noche más lenta y más intensa, si los dos decís que sí.', ['conversacion']),
                $this->prompt('Explorar una fantasía que ambos aceptéis ahora.', ['conversacion']),
                $this->prompt('Dejar que uno lleve la iniciativa un rato y el otro pueda parar cuando quiera.', ['conversacion']),
                $this->prompt('Piel con piel sin objetivo más que estar.', ['besos']),
                $this->prompt('Probar un juego nuevo de este catálogo.', ['conversacion']),
                $this->prompt('Cerrar preguntando qué límite sigue en pie.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function homeDateAtmosphere(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Bajad las luces, poned una música suave y dejad los móviles fuera de la mesa.', ['conversacion']),
                $this->prompt('Preparad una bebida caliente o un picoteo sencillo, sin prisa.', []),
                $this->prompt('Abrid una ventana o encended una vela, lo que os haga sentir en casa.', []),
                $this->prompt('Elegid un rincón cómodo y dejad a mano una manta.', []),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Preparad el ambiente con luz baja y una lista de canciones que os gusten a los dos.', ['conversacion']),
                $this->prompt('Dejad a mano aceite o crema por si luego aceptáis un masaje.', ['masaje']),
                $this->prompt('Poneos ropa cómoda y acordad que esta cita no tiene prisa.', ['conversacion']),
                $this->prompt('Cerrad la puerta, silenciad avisos y dejad claro que se puede parar cuando queráis.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Preparad la casa para una noche más íntima: luz, temperatura y agua cerca.', []),
                $this->prompt('Recordad la palabra de seguridad antes de empezar la cita.', ['conversacion']),
                $this->prompt('Dejad a mano lo que hayáis aceptado usar, y nada que alguien haya marcado como no.', ['conversacion']),
                $this->prompt('Acordad que la cita puede quedarse en ternura si el cuerpo pide bajar el ritmo.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function homeDateConversation(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('¿Qué os apetece de esta cita, aunque sea algo pequeño?', ['conversacion']),
                $this->prompt('Contad un momento de esta semana en el que os sentisteis cerca.', ['conversacion']),
                $this->prompt('¿Qué detalle del otro os sigue gustando como el primer día?', ['conversacion']),
                $this->prompt('¿Cómo os gustaría que os cuidaran esta noche?', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('¿Qué caricia os apetece pedir hoy, si hay acuerdo?', ['besos', 'conversacion']),
                $this->prompt('¿Hay algo que os dé un poco de vergüenza proponer y os gustaría decir igual?', ['conversacion']),
                $this->prompt('¿Qué ritmo preferís esta noche: lento, juguetón o una mezcla?', ['conversacion']),
                $this->prompt('¿Qué límite de hoy os tranquiliza tener claro?', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('¿Qué deseo de esta noche os apetece rozar, sin obligación de cumplirlo entero?', ['conversacion']),
                $this->prompt('¿Cómo queréis que el otro os pida más, si os apetece seguir?', ['conversacion']),
                $this->prompt('¿Qué os hace perder la noción del tiempo cuando estáis a solas?', ['conversacion']),
                $this->prompt('Decid una fantasía y preguntad qué parte se puede jugar hoy.', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function homeDatePlay(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Jugad a miraros un minuto y después decid una cosa que os gusta del otro.', ['conversacion']),
                $this->prompt('Masaje corto de manos, sin prisa.', ['masaje']),
                $this->prompt('Besad solo frente, mejillas y manos, si ambos queréis.', ['besos']),
                $this->prompt('Bailad pegados una canción, aunque no sepáis bailar.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Masaje de hombros y espalda, por encima o debajo de la ropa, si hay acuerdo.', ['masaje']),
                $this->prompt('Jugad a ojos cerrados: uno guía y el otro adivina una textura.', ['venda']),
                $this->prompt('Besos lentos y parad cuando alguien lo pida.', ['besos']),
                $this->prompt('Elegid un juego del lobby y jugad una ronda corta.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Dejad que el deseo marque el juego, siempre con opción de saltar o parar.', ['besos', 'conversacion']),
                $this->prompt('Masaje más largo en zonas ya aceptadas.', ['masaje']),
                $this->prompt('Si ambos queréis, jugad sin manos un rato.', ['besos']),
                $this->prompt('Proponed una caricia más atrevida y hacedla solo si hay un sí.', ['besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function homeDateClose(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Cerrad con un abrazo y un vaso de agua. Nadie tiene que seguir.', ['besos']),
                $this->prompt('Decid una cosa que os ha gustado de la cita.', ['conversacion']),
                $this->prompt('Quedaos un rato en silencio, cerca, sin plan.', ['besos']),
                $this->prompt('Preguntad si hace falta manta, luz o un poco de espacio.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Bajad el ritmo, cubríos si queréis y preguntad cómo estáis.', ['conversacion']),
                $this->prompt('Agradeceos algo concreto de esta noche.', ['conversacion']),
                $this->prompt('Masaje suave de cierre en manos o espalda, si aún apetece.', ['masaje']),
                $this->prompt('Acordad si queréis otra ronda o dar la cita por terminada.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Parad el juego, ofreced cuidado y preguntad si hace falta cerrar del todo.', ['conversacion']),
                $this->prompt('Decid qué os gustaría recordar de esta cita, sin guardar nada en la app.', ['conversacion']),
                $this->prompt('Quedaos piel con piel solo si ambos lo pedís ahora.', ['besos']),
                $this->prompt('Cerrad recordando que un no de mañana no borra el sí de hoy, y al revés.', ['conversacion']),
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
