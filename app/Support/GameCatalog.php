<?php

namespace App\Support;

class GameCatalog
{
    /**
     * @return list<array{slug: string, label: string, games: list<array{slug: string, name: string, description: string, available: bool, route: string|null}>}>
     */
    public function categories(): array
    {
        return [
            [
                'slug' => 'cartas',
                'label' => 'Cartas',
                'games' => [
                    $this->available('cartas-de-tomate', 'Cartas de Tomate', 'Sacad cartas por intensidad. Se puede saltar cualquiera.', 'games.cards'),
                    $this->upcoming('verdad-o-reto', 'Verdad o reto', 'Verdad íntima o reto físico, con salto libre.'),
                    $this->upcoming('elige-tu-carta', 'Elige tu carta', 'Tres cartas boca abajo; elegís una sin ver el texto.'),
                ],
            ],
            [
                'slug' => 'azar',
                'label' => 'Azar',
                'games' => [
                    $this->upcoming('dados-de-tomate', 'Dados de Tomate', 'Acción, zona y duración.'),
                    $this->upcoming('ruleta-de-deseos', 'Ruleta de deseos', 'Sectores que la pareja acuerda en esa sesión.'),
                ],
            ],
            [
                'slug' => 'tiempo',
                'label' => 'Tiempo',
                'games' => [
                    $this->upcoming('cuenta-atras', 'Cuenta atrás', 'Caricias durante unos minutos, con un límite acordado.'),
                    $this->upcoming('semaforo', 'Semáforo', 'Verde sigue, amarillo baja el ritmo, rojo para.'),
                ],
            ],
            [
                'slug' => 'sentidos',
                'label' => 'Sentidos',
                'games' => [
                    $this->upcoming('ojos-vendados', 'Ojos vendados', 'Adivinar sabor, textura o zona, si ambos lo aceptáis.'),
                    $this->upcoming('masaje-guiado', 'Masaje guiado', 'Pasos y minutos por zona, con consentimiento de cada una.'),
                ],
            ],
            [
                'slug' => 'roles',
                'label' => 'Roles',
                'games' => [
                    $this->upcoming('cambio-de-roles', 'Cambio de roles', 'Quien suele llevar la iniciativa la cede.'),
                    $this->upcoming('ordenes-suaves', 'Órdenes suaves', 'Líder y quien sigue, con palabra de seguridad.'),
                ],
            ],
            [
                'slug' => 'conexion',
                'label' => 'Conexión',
                'games' => [
                    $this->upcoming('preguntas-que-acercan', 'Preguntas que acercan', 'Conversación progresiva, de complicidad a deseo.'),
                    $this->upcoming('cita-en-casa', 'Cita en casa', 'Menú guiado de ambiente, conversación, juego y cierre.'),
                ],
            ],
            [
                'slug' => 'a-distancia',
                'label' => 'A distancia',
                'games' => [
                    $this->upcoming('sala-con-codigo', 'Sala con código', 'Cada uno ve su pantalla; la app sincroniza el turno.'),
                    $this->upcoming('retos-secretos', 'Retos secretos', 'Uno recibe la instrucción y el otro no, hasta revelarla.'),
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
