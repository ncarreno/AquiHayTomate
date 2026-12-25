<?php

namespace Database\Seeders;

use App\Enums\CardIntensity;
use App\Enums\PlayMode;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Database\Seeder;

class GameCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modes = [PlayMode::Shared->value, PlayMode::TwoDevices->value];

        foreach ($this->games($modes) as $gameData) {
            Game::query()->updateOrCreate(
                ['slug' => $gameData['slug']],
                $gameData,
            );
        }

        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();

        $deck = GameDeck::query()->updateOrCreate(
            [
                'game_id' => $game->id,
                'slug' => 'clasico',
            ],
            [
                'name' => 'Clásico',
                'description' => 'Mazo base de Cartas de Tomate.',
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        foreach ($this->tomatoCards() as $intensity => $prompts) {
            foreach ($prompts as $index => $prompt) {
                Prompt::query()->updateOrCreate(
                    [
                        'game_id' => $game->id,
                        'game_deck_id' => $deck->id,
                        'intensity' => $intensity,
                        'sort_order' => $index + 1,
                    ],
                    [
                        'body' => $prompt['body'],
                        'limit_tags' => $prompt['limit_tags'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * @param  list<string>  $modes
     * @return list<array<string, mixed>>
     */
    private function games(array $modes): array
    {
        return [
            [
                'slug' => 'cartas-de-tomate',
                'name' => 'Cartas de Tomate',
                'category' => 'cartas',
                'description' => 'Sacad cartas por intensidad. Se puede saltar, suavizar o parar cualquiera.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => 'games.cards',
                'is_available' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'verdad-o-reto',
                'name' => 'Verdad o reto',
                'category' => 'cartas',
                'description' => 'Verdad íntima o reto físico, con salto libre.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'elige-tu-carta',
                'name' => 'Elige tu carta',
                'category' => 'cartas',
                'description' => 'Tres cartas boca abajo; elegís una sin ver el texto.',
                'duration_minutes' => 15,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'dados-de-tomate',
                'name' => 'Dados de Tomate',
                'category' => 'azar',
                'description' => 'Acción, zona y duración.',
                'duration_minutes' => 15,
                'material' => 'dados',
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 4,
            ],
            [
                'slug' => 'ruleta-de-deseos',
                'name' => 'Ruleta de deseos',
                'category' => 'azar',
                'description' => 'Sectores que la pareja acuerda en esa sesión.',
                'duration_minutes' => 15,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 5,
            ],
            [
                'slug' => 'cuenta-atras',
                'name' => 'Cuenta atrás',
                'category' => 'tiempo',
                'description' => 'Caricias durante unos minutos, con un límite acordado.',
                'duration_minutes' => 10,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 6,
            ],
            [
                'slug' => 'semaforo',
                'name' => 'Semáforo',
                'category' => 'tiempo',
                'description' => 'Verde sigue, amarillo baja el ritmo, rojo para.',
                'duration_minutes' => 10,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 7,
            ],
            [
                'slug' => 'ojos-vendados',
                'name' => 'Ojos vendados',
                'category' => 'sentidos',
                'description' => 'Adivinar sabor, textura o zona, si ambos lo aceptáis.',
                'duration_minutes' => 20,
                'material' => 'venda',
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 8,
            ],
            [
                'slug' => 'masaje-guiado',
                'name' => 'Masaje guiado',
                'category' => 'sentidos',
                'description' => 'Pasos y minutos por zona, con consentimiento de cada una.',
                'duration_minutes' => 25,
                'material' => 'aceite',
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 9,
            ],
            [
                'slug' => 'cambio-de-roles',
                'name' => 'Cambio de roles',
                'category' => 'roles',
                'description' => 'Quien suele llevar la iniciativa la cede.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 10,
            ],
            [
                'slug' => 'ordenes-suaves',
                'name' => 'Órdenes suaves',
                'category' => 'roles',
                'description' => 'Líder y quien sigue, con palabra de seguridad.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 11,
            ],
            [
                'slug' => 'preguntas-que-acercan',
                'name' => 'Preguntas que acercan',
                'category' => 'conexion',
                'description' => 'Conversación progresiva, de complicidad a deseo.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 12,
            ],
            [
                'slug' => 'cita-en-casa',
                'name' => 'Cita en casa',
                'category' => 'conexion',
                'description' => 'Menú guiado de ambiente, conversación, juego y cierre.',
                'duration_minutes' => 60,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 13,
            ],
            [
                'slug' => 'sala-con-codigo',
                'name' => 'Sala con código',
                'category' => 'a-distancia',
                'description' => 'Cada uno ve su pantalla; la app sincroniza el turno.',
                'duration_minutes' => 30,
                'material' => null,
                'supported_modes' => [PlayMode::TwoDevices->value],
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 14,
            ],
            [
                'slug' => 'retos-secretos',
                'name' => 'Retos secretos',
                'category' => 'a-distancia',
                'description' => 'Uno recibe la instrucción y el otro no, hasta revelarla.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => [PlayMode::TwoDevices->value],
                'route_name' => null,
                'is_available' => false,
                'sort_order' => 15,
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function tomatoCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                [
                    'body' => 'Miraros a los ojos durante un minuto, sin hablar. Después, cada uno dice una cosa que le gusta del otro.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Dad un masaje lento en las manos, con calma, como si no hubiera prisa.',
                    'limit_tags' => ['masaje'],
                ],
                [
                    'body' => 'Susurrad al oído un recuerdo bonito de los dos.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Elegid una canción y bailad pegados, aunque no sepáis bailar.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Besad solo la frente, las mejillas y las manos. Nada más, de momento.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Contad qué os pone de buen humor cuando estáis juntos.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Acariciad el pelo o la nuca de la otra persona durante un minuto.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Decid en voz alta un deseo sencillo para esta noche.',
                    'limit_tags' => ['conversacion'],
                ],
            ],
            CardIntensity::Medio->value => [
                [
                    'body' => 'Besaros despacio durante un minuto, sin pasar a nada más hasta que acabe el tiempo.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Vendad los ojos a vuestra pareja y guiadla solo con caricias en brazos y espalda.',
                    'limit_tags' => ['venda', 'besos'],
                ],
                [
                    'body' => 'Quitad una prenda de ropa, la que elija quien recibe la carta.',
                    'limit_tags' => [],
                ],
                [
                    'body' => 'Describid, con detalle y sin prisa, qué os gustaría que os hicieran ahora.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Dejad un rastro de besos desde la muñeca hasta el hombro.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Jugad a piedra, papel o tijera: quien pierde cumple un beso donde pida quien gana.',
                    'limit_tags' => ['besos'],
                ],
                [
                    'body' => 'Tumbaros cerca y hablar en voz baja de lo que más os enciende, sin actuar todavía.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Masajead la espalda con aceite o crema durante tres minutos.',
                    'limit_tags' => ['masaje'],
                ],
            ],
            CardIntensity::Intenso->value => [
                [
                    'body' => 'Preguntad qué límite no se cruza hoy. Respetadlo y seguid solo con lo que ambos queráis.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Elegid una fantasía suave y representadla durante unos minutos, parando si alguien lo pide.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Dejad que vuestra pareja os guíe: vosotros solo seguís sus indicaciones, con consentimiento.',
                    'limit_tags' => ['ordenes'],
                ],
                [
                    'body' => 'Probad un cambio de ritmo: primero muy lento, luego más intenso, siempre preguntando.',
                    'limit_tags' => [],
                ],
                [
                    'body' => 'Decid una petición atrevida. La otra persona puede aceptarla, suavizarla o decir que no.',
                    'limit_tags' => ['conversacion'],
                ],
                [
                    'body' => 'Jugad a las órdenes cortas: un beso, una caricia, un cambio de postura. Siempre se puede parar.',
                    'limit_tags' => ['ordenes', 'besos'],
                ],
                [
                    'body' => 'Apagad la luz principal y quedaos solo con una luz tenue. Continuad el juego sin prisa.',
                    'limit_tags' => [],
                ],
                [
                    'body' => 'Cerrad la partida con un abrazo largo y una frase de lo que más os ha gustado.',
                    'limit_tags' => ['besos'],
                ],
            ],
        ];
    }
}
