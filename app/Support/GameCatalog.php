<?php

namespace App\Support;

use App\Models\Game;

class GameCatalog
{
    /**
     * @return list<array{slug: string, label: string, games: list<array{slug: string, name: string, description: string, available: bool, route: string|null}>}>
     */
    public function categories(): array
    {
        $games = Game::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($games->isEmpty()) {
            return $this->fallbackCategories();
        }

        $grouped = $games->groupBy('category');
        $categories = [];

        foreach (config('game.categories', []) as $slug => $label) {
            $items = $grouped->get($slug, collect());

            if ($items->isEmpty()) {
                continue;
            }

            $categories[] = [
                'slug' => $slug,
                'label' => $label,
                'games' => $items
                    ->map(fn (Game $game): array => [
                        'slug' => $game->slug,
                        'name' => $game->name,
                        'description' => $game->description,
                        'available' => $game->is_available && is_string($game->route_name) && $game->route_name !== '',
                        'route' => $game->is_available ? $game->route_name : null,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return $categories;
    }

    /**
     * @return list<array{slug: string, label: string, games: list<array{slug: string, name: string, description: string, available: bool, route: string|null}>}>
     */
    private function fallbackCategories(): array
    {
        return [
            [
                'slug' => 'cartas',
                'label' => 'Cartas',
                'games' => [
                    $this->available('cartas-de-tomate', 'Cartas de Tomate', 'Sacad cartas por mazo e intensidad. Se puede saltar, suavizar o parar cualquiera.', 'games.cards'),
                    $this->available('verdad-o-reto', 'Verdad o reto', 'Verdad íntima o reto físico, con salto libre.', 'games.truth-or-dare'),
                    $this->available('yo-nunca', 'Yo nunca', 'Revelaciones por turnos; quien dice yo sí elige mini-reto, sorbo o beso.', 'games.never-have-i-ever'),
                    $this->upcoming('elige-tu-carta', 'Elige tu carta', 'Tres cartas boca abajo; elegís una sin ver el texto.'),
                    $this->available('caja-de-fantasias', 'Caja de fantasías', 'Cada uno escribe en el momento; solo se juega lo que ambos aceptan. El texto no se guarda.', 'games.fantasy-box'),
                ],
            ],
            [
                'slug' => 'azar',
                'label' => 'Azar',
                'games' => [
                    $this->available('dados-de-tomate', 'Dados de Tomate', 'Acción, zona y duración.', 'games.dice'),
                    $this->available('ruleta-de-deseos', 'Ruleta de deseos', 'Sectores que la pareja acuerda en esa sesión.', 'games.roulette'),
                ],
            ],
            [
                'slug' => 'tiempo',
                'label' => 'Tiempo',
                'games' => [
                    $this->available('cuenta-atras', 'Cuenta atrás', 'Caricias durante unos minutos, con un límite acordado.', 'games.countdown'),
                    $this->available('semaforo', 'Semáforo', 'Verde sigue, amarillo baja el ritmo, rojo para.', 'games.traffic-light'),
                ],
            ],
            [
                'slug' => 'sentidos',
                'label' => 'Sentidos',
                'games' => [
                    $this->available('ojos-vendados', 'Ojos vendados', 'Adivinar sabor, textura o zona, si ambos lo aceptáis.', 'games.blindfold'),
                    $this->available('mapa-del-cuerpo', 'Mapa del cuerpo', 'Explorar y marcar con sonidos qué gusta más. El mapa no se guarda.', 'games.body-map'),
                    $this->available('encuentra-el-punto', 'Encuentra el punto', 'Búsqueda a ciegas con temporizador.', 'games.find-the-spot'),
                    $this->available('sin-manos', 'Sin manos', 'Retos solo con labios o cuerpo, si ambos lo aceptan.', 'games.no-hands'),
                    $this->available('masaje-guiado', 'Masaje guiado', 'Pasos y minutos por zona, con consentimiento de cada una.', 'games.guided-massage'),
                ],
            ],
            [
                'slug' => 'roles',
                'label' => 'Roles',
                'games' => [
                    $this->available('cambio-de-roles', 'Cambio de roles', 'Quien suele llevar la iniciativa la cede.', 'games.role-swap'),
                    $this->available('ordenes-suaves', 'Órdenes suaves', 'Líder y quien sigue, con palabra de seguridad.', 'games.soft-orders'),
                    $this->available('escenas-cortas', 'Escenas cortas', 'Guiones originales de 5 a 10 minutos entre adultos que consienten.', 'games.short-scenes'),
                    $this->available('lectura-a-dos', 'Lectura a dos', 'Fragmentos eróticos originales para leer y acompañar.', 'games.paired-reading'),
                ],
            ],
            [
                'slug' => 'conexion',
                'label' => 'Conexión',
                'games' => [
                    $this->upcoming('preguntas-que-acercan', 'Preguntas que acercan', 'Conversación progresiva, de complicidad a deseo.'),
                    $this->available('lista-de-sies', 'Lista de síes', 'Ambos marcan deseos; solo aparecen las coincidencias. Se borra al terminar.', 'games.yes-list'),
                    $this->available('cita-en-casa', 'Cita en casa', 'Menú guiado de 45 a 90 minutos: ambiente, conversación, juego y cierre.', 'games.home-date'),
                ],
            ],
            [
                'slug' => 'a-distancia',
                'label' => 'A distancia',
                'games' => [
                    $this->available('sala-con-codigo', 'Sala con código', 'Cada uno ve su pantalla; la app sincroniza el turno.', 'rooms.lobby'),
                    $this->available('retos-secretos', 'Retos secretos', 'Uno recibe la instrucción y el otro no, hasta revelarla.', 'games.secret-challenges'),
                    $this->available('mensaje-sellado', 'Mensaje sellado', 'Se escribe un deseo y se abre cuando ambos pulsáis.', 'games.sealed-message'),
                    $this->available('videollamada-acompanada', 'Videollamada acompañada', 'La app solo marca tiempos y cartas; no graba nada.', 'games.accompanied-call'),
                ],
            ],
        ];
    }

    /**
     * @return array{slug: string, name: string, description: string, available: bool, route: string}
     */
    private function available(string $slug, string $name, string $description, string $route): array
    {
        return [
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'available' => true,
            'route' => $route,
        ];
    }

    /**
     * @return array{slug: string, name: string, description: string, available: bool, route: null}
     */
    private function upcoming(string $slug, string $name, string $description): array
    {
        return [
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'available' => false,
            'route' => null,
        ];
    }
}
