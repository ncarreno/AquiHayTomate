<?php

namespace App\Support;

use App\Enums\CardIntensity;

class BlockThreeCatalog
{
    /**
     * @return list<array{slug: string, decks: list<array{slug: string, name: string, description: string, sort_order: int}>, prompts: array<string, array<string, list<array{body: string, limit_tags: list<string>}>>>}>
     */
    public function games(): array
    {
        return [
            [
                'slug' => DeckEngine::ROLE_SWAP_SLUG,
                'decks' => [
                    $this->deck('propuestas', 'Propuestas', 'Quien suele llevar la iniciativa la cede. Cada propuesta se puede saltar.', 1),
                ],
                'prompts' => [
                    'propuestas' => $this->roleSwapPrompts(),
                ],
            ],
            [
                'slug' => DeckEngine::SOFT_ORDERS_SLUG,
                'decks' => [
                    $this->deck('ordenes', 'Órdenes', 'Indicaciones suaves entre adultos. La palabra de seguridad para en cualquier momento.', 1),
                ],
                'prompts' => [
                    'ordenes' => $this->softOrderPrompts(),
                ],
            ],
            [
                'slug' => DeckEngine::SHORT_SCENES_SLUG,
                'decks' => [
                    $this->deck('desconocidos', 'Desconocidos', 'Guion original: os encontráis como si no os conocierais. Sois adultos que consienten.', 1),
                    $this->deck('reencuentro', 'Reencuentro', 'Guion original: volvéis a veros después de un tiempo, con calma y permiso.', 2),
                    $this->deck('masaje', 'Masaje profesional ficticio', 'Guion original de masaje ficticio entre adultos. No es un servicio real.', 3),
                ],
                'prompts' => [
                    'desconocidos' => $this->strangersScene(),
                    'reencuentro' => $this->reunionScene(),
                    'masaje' => $this->massageScene(),
                ],
            ],
            [
                'slug' => DeckEngine::PAIRED_READING_SLUG,
                'decks' => [
                    $this->deck('fragmentos', 'Fragmentos', 'Textos originales para leer en voz alta y acompañar con caricias, si hay acuerdo.', 1),
                ],
                'prompts' => [
                    'fragmentos' => $this->readingFragments(),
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
    private function roleSwapPrompts(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Quien ahora lleva la iniciativa propone un abrazo largo. El otro puede aceptar, suavizar o saltar.', ['roles', 'besos']),
                $this->prompt('Pedid un masaje corto de manos. Quien cedió la iniciativa solo recibe y marca el ritmo.', ['roles', 'masaje']),
                $this->prompt('La persona que ahora propone elige una canción y pide bailar pegados, si ambos queréis.', ['roles', 'besos']),
                $this->prompt('Preguntad en voz baja qué caricia sencilla apetece ahora. Cumplidla solo si hay un sí.', ['roles', 'conversacion']),
                $this->prompt('Quien suele seguir ahora guía un paseo corto por la casa, de la mano o del brazo.', ['roles']),
                $this->prompt('Proponed besar frente, mejillas y manos. Parad cuando alguien lo pida.', ['roles', 'besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Quien ahora propone pide un masaje de hombros y espalda. Preguntad la presión antes de seguir.', ['roles', 'masaje']),
                $this->prompt('La persona que cedió la iniciativa espera. La otra elige el rincón y el ritmo de los besos.', ['roles', 'besos']),
                $this->prompt('Pedid permiso para besar el cuello despacio. Un no o un salto cierran esta propuesta.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Quien ahora lleva la iniciativa susurra qué le apetece. Solo se hace la parte aceptada.', ['roles', 'conversacion']),
                $this->prompt('Guiad las manos de quien suele proponer hasta la cintura, si hay acuerdo.', ['roles', 'besos']),
                $this->prompt('Proponed quedaros cerca un minuto, sin prisa por el siguiente paso.', ['roles', 'besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Quien ahora propone nombra una caricia más lenta. Se hace solo si ambos decís que sí.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Dejad que quien suele seguir marque el ritmo de los besos durante dos minutos.', ['roles', 'besos']),
                $this->prompt('Pedid una zona ya aceptada y masajeadla sin prisa por pasar a otra.', ['roles', 'masaje']),
                $this->prompt('Susurrad un deseo. Cumplid únicamente lo que los dos aceptéis hoy.', ['roles', 'conversacion']),
                $this->prompt('Quien ahora propone puede pedir piel con piel. Nadie tiene que continuar.', ['roles', 'besos']),
                $this->prompt('Cerrad esta propuesta preguntando qué os apetece ahora y respetad la respuesta.', ['roles', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function softOrderPrompts(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Acércate un paso y mírame. Si no quieres, dilo o usa la palabra de seguridad.', ['ordenes', 'conversacion']),
                $this->prompt('Dame la mano y quédate cerca. Puedes soltarla cuando quieras.', ['ordenes', 'besos']),
                $this->prompt('Siéntate a mi lado y deja que te acaricie el pelo, solo si te apetece.', ['ordenes', 'besos']),
                $this->prompt('Respira conmigo tres veces. Nadie tiene que seguir después.', ['ordenes', 'conversacion']),
                $this->prompt('Dime una cosa sencilla que te guste oír. Si prefieres callar, se salta.', ['ordenes', 'conversacion']),
                $this->prompt('Quédate quieto o quieta mientras te beso la mano. Puedes parar ahora mismo.', ['ordenes', 'besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Ven aquí y deja que te bese el cuello despacio. La palabra de seguridad para al instante.', ['ordenes', 'besos']),
                $this->prompt('Cierra los ojos un momento, solo si ambos lo aceptáis. Puedes abrirlos cuando quieras.', ['ordenes', 'venda']),
                $this->prompt('Masajea mis hombros un minuto. Si pido parar, paras.', ['ordenes', 'masaje']),
                $this->prompt('Susúrrame qué ritmo prefieres. Yo solo sigo si hay acuerdo.', ['ordenes', 'conversacion']),
                $this->prompt('Acércate y quédate pecho con pecho. Puedes alejarte sin dar explicaciones.', ['ordenes', 'besos']),
                $this->prompt('Pide en voz baja una caricia. Yo la hago solo si digo que sí.', ['ordenes', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Marca tú el ritmo de los besos. Yo puedo decir la palabra de seguridad en cualquier momento.', ['ordenes', 'besos']),
                $this->prompt('Pide una zona ya aceptada y recórrela despacio. Un no cierra la orden.', ['ordenes', 'besos', 'conversacion']),
                $this->prompt('Quédate piel con piel un rato, sin objetivo más que estar. Se puede parar ahora.', ['ordenes', 'besos']),
                $this->prompt('Dime un deseo. Solo se cumple la parte que los dos aceptemos hoy.', ['ordenes', 'conversacion']),
                $this->prompt('Masajea una zona acordada y pregunta antes de cambiar. La palabra de seguridad manda.', ['ordenes', 'masaje']),
                $this->prompt('Para cuando yo lo pida, aunque el deseo siga alto. El juego espera.', ['ordenes', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function strangersScene(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Escena de desconocidos, unos cinco minutos. Acordad dos nombres ficticios de adultos. Nadie finge ser otra edad.', ['roles', 'conversacion']),
                $this->prompt('Elegid un rincón de la casa como si os cruzarais por primera vez. Saludaos con cortesía, sin tocaros todavía.', ['roles', 'conversacion']),
                $this->prompt('Haced una pregunta sencilla: de dónde venís esta noche, qué os apetece beber. Podéis inventar la respuesta.', ['roles', 'conversacion']),
                $this->prompt('Pedid permiso para sentaros más cerca. Si alguien dice que no, la escena se queda en conversación.', ['roles', 'conversacion']),
                $this->prompt('Cerrad la escena: dejad los nombres ficticios, volved a ser vosotros y preguntaos cómo estáis.', ['roles', 'conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Escena de desconocidos, unos siete minutos. Recordad que sois la misma pareja adulta jugando un papel.', ['roles', 'conversacion']),
                $this->prompt('Uno propone un brindis. El otro puede aceptar, bromear o cortar la escena.', ['roles', 'conversacion']),
                $this->prompt('Si hay acuerdo, acercaos como quien se atreve a un primer roce de manos.', ['roles', 'besos']),
                $this->prompt('Pedid un beso corto, como si fuera el primero de la noche. Solo ocurre si hay un sí.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Salid del papel, bebed agua y decid qué parte de la escena os gustó.', ['roles', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Escena de desconocidos, hasta diez minutos. La palabra de seguridad corta el papel al instante.', ['roles', 'conversacion']),
                $this->prompt('Jugad a miraros como si el deseo acabara de aparecer. Nadie está obligado a seguir el guion.', ['roles', 'conversacion']),
                $this->prompt('Pedid permiso para besar con más calma. Se puede saltar este paso y pasar al cierre.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Si ambos queréis, quedaos cerca un minuto más. Cualquiera puede decir basta.', ['roles', 'besos']),
                $this->prompt('Cerrad: nombres reales, un abrazo si apetece, y confirmad que el papel ha terminado.', ['roles', 'besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function reunionScene(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Escena de reencuentro, unos cinco minutos. Imaginad que lleváis días sin veros. Sois adultos que se eligen ahora.', ['roles', 'conversacion']),
                $this->prompt('Uno espera en la puerta. El otro llega y pregunta si puede entrar. Un no se respeta.', ['roles', 'conversacion']),
                $this->prompt('Contaos en una frase cómo ha ido el tiempo separados, aunque sea inventado.', ['roles', 'conversacion']),
                $this->prompt('Pedid un abrazo de reencuentro. Si no apetece, quedaos cerca sin tocaros.', ['roles', 'besos']),
                $this->prompt('Cerrad el reencuentro preguntando qué necesitáis ahora: agua, manta o un rato de silencio.', ['roles', 'conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Escena de reencuentro, unos siete minutos. Acordad que el deseo de volver a veros no obliga a nada.', ['roles', 'conversacion']),
                $this->prompt('Al llegar, pedid permiso para besar. El beso puede ser corto o no ocurrir.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Sentaos y recorred manos o espalda, como quien recupera un gesto conocido.', ['roles', 'besos', 'masaje']),
                $this->prompt('Decid una cosa que echasteis de menos. Cumplidla solo si los dos queréis ahora.', ['roles', 'conversacion']),
                $this->prompt('Salid de la escena y preguntad si el ritmo de hoy pide seguir o bajar.', ['roles', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Escena de reencuentro, hasta diez minutos. La palabra de seguridad termina el papel en el acto.', ['roles', 'conversacion']),
                $this->prompt('Recibid al otro con calma. Pedid permiso antes de cada caricia nueva.', ['roles', 'besos', 'conversacion']),
                $this->prompt('Si ambos queréis, besos más lentos, como quien no tiene prisa por recuperar el tiempo.', ['roles', 'besos']),
                $this->prompt('Preguntad qué os apetece de este reencuentro. Haced solo lo aceptado.', ['roles', 'conversacion']),
                $this->prompt('Cerrad: volved a la noche real, ofreced cuidado y dejad claro que se puede parar aquí.', ['roles', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function massageScene(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Masaje profesional ficticio, unos cinco minutos. Es un papel entre vosotros, no un servicio real. Acordad quién recibe.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Quien hace de profesional pregunta qué zona está bien hoy: manos, hombros o espalda alta.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Pedid permiso antes de empezar. Si la zona no se acepta, se elige otra o se cierra la escena.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Masajead con calma la zona aceptada. Preguntad la presión a mitad del paso.', ['roles', 'masaje']),
                $this->prompt('Cerrad el papel: agradeced, ofreced agua y confirmad que ya no hay consulta ficticia.', ['roles', 'conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Masaje profesional ficticio, unos siete minutos. Recordad que podéis salir del papel cuando queráis.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('La consulta ficticia pregunta si hay aceite o crema y si esa zona sigue estando bien.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Masajead espalda o nuca, solo con un sí de esa zona. Un no cambia el plan.', ['roles', 'masaje']),
                $this->prompt('Preguntad si el ritmo va bien. Bajar la presión o parar es una respuesta válida.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Salid del papel y preguntad cómo está el cuerpo, sin continuar el masaje si no se pide.', ['roles', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Masaje profesional ficticio, hasta diez minutos. La palabra de seguridad termina la consulta al instante.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Acordad las zonas permitidas antes de tocar. Lo que no esté en esa lista no se hace.', ['roles', 'masaje', 'conversacion']),
                $this->prompt('Masajead despacio una zona aceptada. Preguntad antes de pasar a otra.', ['roles', 'masaje']),
                $this->prompt('Si ambos queréis, el masaje puede acercarse a una caricia. Sigue haciendo falta un sí.', ['roles', 'masaje', 'besos']),
                $this->prompt('Cerrad la escena: cubríos si queréis, bebed agua y dejad el papel de profesional.', ['roles', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function readingFragments(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Lee despacio: «Me gusta cuando bajas la voz y la casa se queda pequeña. No hace falta prisa. Con tu mano en la mía ya estoy en casa.» Quien escucha puede acariciar esa mano.', ['conversacion', 'besos']),
                $this->prompt('Lee: «Hoy no quiero un plan. Quiero el sofá, tu hombro y el tiempo de una respiración larga.» Si hay acuerdo, quedaos así un momento.', ['conversacion', 'besos']),
                $this->prompt('Lee: «Cuando me miras sin pedir nada, se me olvida el día. Si te apetece, acércate. Si no, me basta con oírte.»', ['conversacion']),
                $this->prompt('Lee: «Guardo el gesto de cuando me apartas el pelo. Es pequeño y me desarma.» Quien escucha puede repetir el gesto, si quiere.', ['conversacion', 'besos']),
                $this->prompt('Lee: «Esta noche el deseo puede ser tierno. Un beso en la frente también cuenta.» Parad la lectura cuando alguien lo pida.', ['conversacion', 'besos']),
                $this->prompt('Lee: «Si me abrazas por detrás mientras termino esta frase, ya he ganado la noche.» El abrazo solo ocurre si hay un sí.', ['conversacion', 'besos']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Lee despacio: «Quiero tu boca cerca del oído, no para pedir de más, sino para notar que estás aquí.» Quien escucha puede acercarse, si ambos queréis.', ['conversacion', 'besos']),
                $this->prompt('Lee: «El masaje empieza en los hombros y se queda ahí hasta que yo diga otra cosa.» Hacedlo solo si la zona está aceptada.', ['conversacion', 'masaje']),
                $this->prompt('Lee: «Me pone que preguntes antes de bajar por el cuello. Ese permiso me enciende más que la prisa.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Apaga un poco la luz. Quiero seguir tu voz y, si me dejas, tu cintura por encima de la ropa.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Si te pido un beso más lento, no es un examen. Es que quiero quedarme en ese minuto.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Puedes parar la lectura y pedir agua. El texto espera. Yo también.»', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Lee despacio: «Esta noche quiero decirte dónde me gusta que te quedes, y quiero oír tu sí o tu todavía no.» Acompañad solo lo aceptado.', ['conversacion', 'besos']),
                $this->prompt('Lee: «Piel con piel, sin objetivo más que el calor. Si la palabra de seguridad aparece, el fragmento se acaba.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Marca tú el ritmo un rato. Yo te sigo mientras pueda decir basta sin romper nada entre nosotros.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Hay un deseo que me da vértigo nombrar. Lo dejo en el aire. Solo bajamos a tierra lo que los dos aceptemos hoy.»', ['conversacion']),
                $this->prompt('Lee: «Besos lentos, pausas largas, y tu mano preguntando antes de cambiar de sitio.»', ['conversacion', 'besos']),
                $this->prompt('Lee: «Cuando cerremos el libro, quiero que me preguntes cómo estoy. El cuidado también es parte del deseo.»', ['conversacion']),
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
