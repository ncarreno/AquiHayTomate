<?php

namespace Database\Seeders;

use App\Enums\CardIntensity;
use App\Models\Card;
use Illuminate\Database\Seeder;

class CardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cards = [
            CardIntensity::Suave->value => [
                'Miraros a los ojos durante un minuto, sin hablar. Después, cada uno dice una cosa que le gusta del otro.',
                'Dad un masaje lento en las manos, con calma, como si no hubiera prisa.',
                'Susurrad al oído un recuerdo bonito de los dos.',
                'Elegid una canción y bailad pegados, aunque no sepáis bailar.',
                'Besad solo la frente, las mejillas y las manos. Nada más, de momento.',
                'Contad qué os pone de buen humor cuando estáis juntos.',
                'Acariciad el pelo o la nuca de la otra persona durante un minuto.',
                'Decid en voz alta un deseo sencillo para esta noche.',
            ],
            CardIntensity::Medio->value => [
                'Besaros despacio durante un minuto, sin pasar a nada más hasta que acabe el tiempo.',
                'Vendad los ojos a vuestra pareja y guiadla solo con caricias en brazos y espalda.',
                'Quitad una prenda de ropa, la que elija quien recibe la carta.',
                'Describid, con detalle y sin prisa, qué os gustaría que os hicieran ahora.',
                'Dejad un rastro de besos desde la muñeca hasta el hombro.',
                'Jugad a piedra, papel o tijera: quien pierde cumple un beso donde pida quien gana.',
                'Tumbaros cerca y hablar en voz baja de lo que más os enciende, sin actuar todavía.',
                'Masajead la espalda con aceite o crema durante tres minutos.',
            ],
            CardIntensity::Intenso->value => [
                'Preguntad qué límite no se cruza hoy. Respetadlo y seguid solo con lo que ambos queráis.',
                'Elegid una fantasía suave y representadla durante unos minutos, parando si alguien lo pide.',
                'Dejad que vuestra pareja os guíe: vosotros solo seguís sus indicaciones, con consentimiento.',
                'Probad un cambio de ritmo: primero muy lento, luego más intenso, siempre preguntando.',
                'Decid una petición atrevida. La otra persona puede aceptarla, suavizarla o decir que no.',
                'Jugad a las órdenes cortas: un beso, una caricia, un cambio de postura. Siempre se puede parar.',
                'Apagad la luz principal y quedaos solo con una luz tenue. Continuad el juego sin prisa.',
                'Cerrad la partida con un abrazo largo y una frase de lo que más os ha gustado.',
            ],
        ];

        foreach ($cards as $intensity => $bodies) {
            foreach ($bodies as $index => $body) {
                Card::query()->updateOrCreate(
                    [
                        'intensity' => $intensity,
                        'sort_order' => $index + 1,
                    ],
                    [
                        'body' => $body,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
