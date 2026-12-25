<?php

namespace App\Support;

use App\Enums\CardIntensity;

class TwoDevicesCatalog
{
    /**
     * @return list<array{slug: string, decks: list<array{slug: string, name: string, description: string, sort_order: int}>, prompts: array<string, array<string, list<array{body: string, limit_tags: list<string>}>>>}>
     */
    public function games(): array
    {
        return [
            [
                'slug' => DeckEngine::SECRET_CHALLENGES_SLUG,
                'decks' => [
                    $this->deck('retos', 'Retos', 'Uno recibe la instrucción y el otro no, hasta revelarla.', 1),
                ],
                'prompts' => [
                    'retos' => $this->secretChallenges(),
                ],
            ],
            [
                'slug' => DeckEngine::ACCOMPANIED_CALL_SLUG,
                'decks' => [
                    $this->deck('cartas', 'Cartas', 'Cartas para acompañar una videollamada. La app no graba nada.', 1),
                ],
                'prompts' => [
                    'cartas' => $this->callCards(),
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
    private function secretChallenges(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Susurra un cumplido al oído y espera a que lo adivine. Si no hay oído cerca, dilo en voz baja.', ['conversacion', 'distancia']),
                $this->prompt('Propón un abrazo de diez segundos. Solo ocurre si hay un sí.', ['besos', 'distancia']),
                $this->prompt('Pide que te describa, con los ojos cerrados, cómo te imagina ahora.', ['conversacion', 'distancia']),
                $this->prompt('Elige una canción y pide bailar pegados, si ambos queréis.', ['besos', 'distancia']),
                $this->prompt('Cuenta en una frase qué te apetece de esta noche. Se puede saltar.', ['conversacion', 'distancia']),
                $this->prompt('Pide un beso en la mano o en la mejilla. Un no cierra el reto.', ['besos', 'distancia']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Pide permiso para besar el cuello despacio. La otra persona puede aceptar, suavizar o saltar.', ['besos', 'conversacion', 'distancia']),
                $this->prompt('Propón un masaje corto de hombros y pregunta la presión a mitad.', ['masaje', 'distancia']),
                $this->prompt('Susurra qué ritmo prefieres ahora. Solo se sigue si hay acuerdo.', ['conversacion', 'distancia']),
                $this->prompt('Pide quedaros cerca un minuto, sin prisa por el siguiente paso.', ['besos', 'distancia']),
                $this->prompt('Describe una caricia sencilla. Se hace solo la parte aceptada.', ['besos', 'conversacion', 'distancia']),
                $this->prompt('Pide que te mire sin hablar hasta que alguien sonría o pida parar.', ['conversacion', 'distancia']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Nombra una caricia más lenta. Se hace solo si ambos decís que sí.', ['besos', 'conversacion', 'distancia']),
                $this->prompt('Pide una zona ya aceptada y recórrela despacio. Un no cierra el reto.', ['besos', 'distancia']),
                $this->prompt('Susurra un deseo. Cumplid únicamente lo que los dos aceptéis hoy.', ['conversacion', 'distancia']),
                $this->prompt('Pide piel con piel un rato, sin objetivo más que estar. Se puede parar ahora.', ['besos', 'distancia']),
                $this->prompt('Propón que la otra persona marque el ritmo de los besos durante un minuto.', ['besos', 'distancia']),
                $this->prompt('Cierra el reto preguntando cómo estáis. El cuidado también cuenta.', ['conversacion', 'distancia']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function callCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->prompt('Miraros a cámara y decid, por turnos, una cosa que os gusta de esta llamada.', ['conversacion', 'distancia']),
                $this->prompt('Contad en una frase cómo ha ido el día. Podéis inventar un detalle tierno.', ['conversacion', 'distancia']),
                $this->prompt('Elegid juntos una canción y dejadla sonar un minuto, si os apetece.', ['distancia']),
                $this->prompt('Preguntad qué bebida o manta os acompaña ahora. No hace falta más.', ['conversacion', 'distancia']),
                $this->prompt('Decid un cumplido sencillo. Se puede saltar esta carta.', ['conversacion', 'distancia']),
                $this->prompt('Quedaos en silencio mirándoos hasta que alguien sonría.', ['conversacion', 'distancia']),
            ],
            CardIntensity::Medio->value => [
                $this->prompt('Susurrad qué os apetece de esta llamada. Solo se sigue lo aceptado.', ['conversacion', 'distancia']),
                $this->prompt('Pedid que la otra persona se acerque un poco más a la cámara, si quiere.', ['distancia']),
                $this->prompt('Describid una caricia que os gustaría daros cuando estéis juntos.', ['besos', 'conversacion', 'distancia']),
                $this->prompt('Jugad a mantener la mirada veinte segundos. Quien ría elige la siguiente carta.', ['conversacion', 'distancia']),
                $this->prompt('Contad un recuerdo de un beso. Podéis parar la historia cuando queráis.', ['besos', 'conversacion', 'distancia']),
                $this->prompt('Preguntad el ritmo de ahora: seguir, bajar o parar. Cualquier respuesta vale.', ['conversacion', 'distancia']),
            ],
            CardIntensity::Intenso->value => [
                $this->prompt('Nombrad un deseo para cuando os veáis. Solo se habla de lo que ambos aceptéis.', ['conversacion', 'distancia']),
                $this->prompt('Pedid permiso antes de bajar la voz o acercaros más. Un no se respeta.', ['conversacion', 'distancia']),
                $this->prompt('Describid, sin prisa, qué os gustaría hacer después de colgar, si hay ganas.', ['conversacion', 'distancia']),
                $this->prompt('Dejad que una persona marque el ritmo un minuto. La otra puede parar cuando quiera.', ['distancia']),
                $this->prompt('Decid en voz baja qué os enciende de oír a la otra persona ahora.', ['conversacion', 'distancia']),
                $this->prompt('Cerrad la carta preguntando cómo estáis. Esta llamada no se graba.', ['conversacion', 'distancia']),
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
