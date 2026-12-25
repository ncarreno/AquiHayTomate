<?php

namespace Database\Seeders;

use App\Enums\PlayMode;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Support\BlockOneCatalog;
use App\Support\TomatoCardCatalog;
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
        $catalog = app(TomatoCardCatalog::class);
        $cardsByDeck = $catalog->cardsByDeck();

        foreach ($catalog->decks() as $deckData) {
            $deck = GameDeck::query()->updateOrCreate(
                [
                    'game_id' => $game->id,
                    'slug' => $deckData['slug'],
                ],
                [
                    'name' => $deckData['name'],
                    'description' => $deckData['description'],
                    'is_active' => true,
                    'sort_order' => $deckData['sort_order'],
                ],
            );

            foreach ($cardsByDeck[$deckData['slug']] as $intensity => $prompts) {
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

        $blockOne = app(BlockOneCatalog::class);

        foreach ($blockOne->games() as $gameCatalog) {
            $blockGame = Game::query()->where('slug', $gameCatalog['slug'])->firstOrFail();

            foreach ($gameCatalog['decks'] as $deckData) {
                $deck = GameDeck::query()->updateOrCreate(
                    [
                        'game_id' => $blockGame->id,
                        'slug' => $deckData['slug'],
                    ],
                    [
                        'name' => $deckData['name'],
                        'description' => $deckData['description'],
                        'is_active' => true,
                        'sort_order' => $deckData['sort_order'],
                    ],
                );

                foreach ($gameCatalog['prompts'][$deckData['slug']] as $intensity => $prompts) {
                    foreach ($prompts as $index => $prompt) {
                        Prompt::query()->updateOrCreate(
                            [
                                'game_id' => $blockGame->id,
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
                'description' => 'Sacad cartas por mazo e intensidad. Se puede saltar, suavizar o parar cualquiera.',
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
                'route_name' => 'games.truth-or-dare',
                'is_available' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'yo-nunca',
                'name' => 'Yo nunca',
                'category' => 'cartas',
                'description' => 'Revelaciones por turnos; quien dice yo sí elige mini-reto, sorbo o beso.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => 'games.never-have-i-ever',
                'is_available' => true,
                'sort_order' => 3,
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
                'sort_order' => 4,
            ],
            [
                'slug' => 'dados-de-tomate',
                'name' => 'Dados de Tomate',
                'category' => 'azar',
                'description' => 'Acción, zona y duración.',
                'duration_minutes' => 15,
                'material' => 'dados',
                'supported_modes' => $modes,
                'route_name' => 'games.dice',
                'is_available' => true,
                'sort_order' => 5,
            ],
            [
                'slug' => 'ruleta-de-deseos',
                'name' => 'Ruleta de deseos',
                'category' => 'azar',
                'description' => 'Sectores que la pareja acuerda en esa sesión.',
                'duration_minutes' => 15,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => 'games.roulette',
                'is_available' => true,
                'sort_order' => 6,
            ],
            [
                'slug' => 'cuenta-atras',
                'name' => 'Cuenta atrás',
                'category' => 'tiempo',
                'description' => 'Caricias durante unos minutos, con un límite acordado.',
                'duration_minutes' => 10,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => 'games.countdown',
                'is_available' => true,
                'sort_order' => 7,
            ],
            [
                'slug' => 'semaforo',
                'name' => 'Semáforo',
                'category' => 'tiempo',
                'description' => 'Verde sigue, amarillo baja el ritmo, rojo para.',
                'duration_minutes' => 10,
                'material' => null,
                'supported_modes' => $modes,
                'route_name' => 'games.traffic-light',
                'is_available' => true,
                'sort_order' => 8,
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
                'sort_order' => 9,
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
                'sort_order' => 10,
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
                'sort_order' => 11,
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
                'sort_order' => 12,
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
                'sort_order' => 13,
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
                'sort_order' => 14,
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
                'sort_order' => 15,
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
                'sort_order' => 16,
            ],
        ];
    }
}
