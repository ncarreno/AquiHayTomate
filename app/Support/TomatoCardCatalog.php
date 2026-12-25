<?php

namespace App\Support;

use App\Enums\CardIntensity;

class TomatoCardCatalog
{
    /**
     * @return list<array{slug: string, name: string, description: string, sort_order: int}>
     */
    public function decks(): array
    {
        return [
            [
                'slug' => 'clasico',
                'name' => 'Clásico',
                'description' => 'Mazo base de Cartas de Tomate, de la mirada al deseo.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'previos',
                'name' => 'Previos',
                'description' => 'Calentar el ambiente con juego ligero y anticipación.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'masaje',
                'name' => 'Masaje',
                'description' => 'Caricias lentas y masaje, zona a zona, si ambos lo aceptáis.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'deseo',
                'name' => 'Deseo',
                'description' => 'Cartas para decir y jugar lo que os apetece esta noche.',
                'sort_order' => 4,
            ],
            [
                'slug' => 'cierre',
                'name' => 'Cierre',
                'description' => 'Bajar el ritmo, agradecer y quedaros cerca.',
                'sort_order' => 5,
            ],
        ];
    }

    /**
     * @return array<string, array<string, list<array{body: string, limit_tags: list<string>}>>>
     */
    public function cardsByDeck(): array
    {
        return [
            'clasico' => $this->classicCards(),
            'previos' => $this->previosCards(),
            'masaje' => $this->masajeCards(),
            'deseo' => $this->deseoCards(),
            'cierre' => $this->cierreCards(),
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function classicCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->card('Miraros a los ojos durante un minuto, sin hablar. Después, cada uno dice una cosa que le gusta del otro.', ['conversacion']),
                $this->card('Dad un masaje lento en las manos, con calma, como si no hubiera prisa.', ['masaje']),
                $this->card('Susurrad al oído un recuerdo bonito de los dos.', ['conversacion']),
                $this->card('Elegid una canción y bailad pegados, aunque no sepáis bailar.', ['besos']),
                $this->card('Besad solo la frente, las mejillas y las manos. Nada más, de momento.', ['besos']),
                $this->card('Contad qué os pone de buen humor cuando estáis juntos.', ['conversacion']),
                $this->card('Acariciad el pelo o la nuca de la otra persona durante un minuto.', ['besos']),
                $this->card('Decid en voz alta un deseo sencillo para esta noche.', ['conversacion']),
                $this->card('Compartid una manta y quedaos abrazados un minuto, sin prisa.', ['besos']),
                $this->card('Dibujad con el dedo una línea lenta por el antebrazo de vuestra pareja.', ['besos']),
                $this->card('Decid tres detalles que os gustan de cómo os habla el otro.', ['conversacion']),
                $this->card('Preparad juntos una bebida caliente y brindaos por esta noche.', ['conversacion']),
                $this->card('Sentaos frente a frente y describid, con calma, la mirada del otro.', ['conversacion']),
                $this->card('Dad un beso en la sien y quedaos un momento así.', ['besos']),
                $this->card('Contad un plan sencillo que os apetezca hacer juntos esta semana.', ['conversacion']),
                $this->card('Acariciad las mejillas con el dorso de la mano, muy despacio.', ['besos']),
                $this->card('Elegid una palabra bonita y repetidla al oído.', ['conversacion']),
                $this->card('Caminad descalzos por la casa cogidos de la mano.', ['besos']),
                $this->card('Recordad la primera vez que os reísteis juntos de verdad.', ['conversacion']),
                $this->card('Ofreced un vaso de agua y un beso corto en la mano.', ['besos']),
                $this->card('Masajead los hombros por encima de la ropa durante un minuto.', ['masaje']),
                $this->card('Decid qué os hace sentir en casa cuando estáis a solas.', ['conversacion']),
                $this->card('Intercambiad un cumplido concreto, sin prisa por responder.', ['conversacion']),
                $this->card('Escuchad juntos un minuto de silencio, solo respirando cerca.', ['conversacion']),
                $this->card('Acariciad la palma con el pulgar mientras os miráis.', ['besos']),
                $this->card('Proponed un apodo cariñoso para esta noche y usadlo.', ['conversacion']),
                $this->card('Besad la frente y preguntad cómo se siente el otro ahora.', ['besos', 'conversacion']),
                $this->card('Contad una cosa pequeña que el otro hizo y os alegró.', ['conversacion']),
                $this->card('Sentaos espalda con espalda y notad la respiración del otro.', []),
                $this->card('Elegid una luz más suave y quedaos cerca un minuto.', []),
                $this->card('Dad las gracias por una cosa cotidiana que el otro hace.', ['conversacion']),
                $this->card('Acariciad el cabello desde la sien hasta la nuca.', ['besos']),
                $this->card('Susurrad qué os apetece hacer después, aunque sea descansar.', ['conversacion']),
                $this->card('Tararead bajito una canción y dejad que el otro la adivine.', ['conversacion']),
                $this->card('Besad las dos manos y sonreíd sin hablar.', ['besos']),
                $this->card('Contad qué olor o sabor os recuerda a estar juntos.', ['conversacion']),
                $this->card('Acariciad los brazos desde el codo hasta la muñeca.', ['besos']),
                $this->card('Decid una cosa que os gustaría oír más a menudo.', ['conversacion']),
                $this->card('Quedaos frente a frente y sincronizad la respiración.', []),
                $this->card('Cerrad esta carta con un abrazo corto y un “seguimos cuando queráis”.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->card('Besaros despacio durante un minuto, sin pasar a nada más hasta que acabe el tiempo.', ['besos']),
                $this->card('Vendad los ojos a vuestra pareja y guiadla solo con caricias en brazos y espalda.', ['venda', 'besos']),
                $this->card('Quitad una prenda de ropa, la que elija quien recibe la carta.', []),
                $this->card('Describid, con detalle y sin prisa, qué os gustaría que os hicieran ahora.', ['conversacion']),
                $this->card('Dejad un rastro de besos desde la muñeca hasta el hombro.', ['besos']),
                $this->card('Jugad a piedra, papel o tijera: quien pierde cumple un beso donde pida quien gana.', ['besos']),
                $this->card('Tumbaros cerca y hablar en voz baja de lo que más os enciende, sin actuar todavía.', ['conversacion']),
                $this->card('Masajead la espalda con aceite o crema durante tres minutos.', ['masaje']),
                $this->card('Besad el cuello con calma, parando si alguien pide un ritmo más lento.', ['besos']),
                $this->card('Guiad las manos del otro por vuestra cintura, solo hasta donde ambos queráis.', ['besos']),
                $this->card('Contad una fantasía suave y preguntad si apetece acercaros a ella.', ['conversacion']),
                $this->card('Quitad los zapatos o los calcetines del otro y masajead los pies un minuto.', ['masaje']),
                $this->card('Jugad a no besaros durante treinta segundos, solo mirándoos muy cerca.', ['besos']),
                $this->card('Susurrad al oído qué caricia os apetece recibir ahora.', ['conversacion']),
                $this->card('Acariciad la espalda por debajo de la camiseta, despacio, si ambos lo aceptáis.', ['besos']),
                $this->card('Elegid una zona segura —brazo, hombro o espalda— y besadla tres veces.', ['besos']),
                $this->card('Dejad que el otro os peine el pelo con los dedos mientras os besáis.', ['besos']),
                $this->card('Decid un límite de esta noche y confirmad que sigue en pie.', ['conversacion']),
                $this->card('Bailad una canción lenta y acercaos un poco más en cada estribillo.', ['besos']),
                $this->card('Masajead el cuello y la nuca con movimientos lentos.', ['masaje']),
                $this->card('Pedid un beso concreto y dejad que el otro lo suavice si quiere.', ['besos', 'conversacion']),
                $this->card('Tumbaros de lado, frente a frente, y hablaros al oído un minuto.', ['conversacion']),
                $this->card('Recorred con los labios la línea de la mandíbula, sin prisa.', ['besos']),
                $this->card('Intercambiad una prenda: cada uno elige qué se quita el otro.', []),
                $this->card('Vendad los ojos un momento y ofreced a oler o tocar algo cotidiano, como una tela o una fruta.', ['venda']),
                $this->card('Acariciad el vientre por encima de la ropa, preguntando si se puede seguir.', ['besos']),
                $this->card('Contad qué os gustó de la última vez que os besasteis con calma.', ['conversacion']),
                $this->card('Jugad a las estatuas: quien se mueve primero da un beso donde pida el otro.', ['besos']),
                $this->card('Dejad un beso en cada hombro y esperad a que el otro responda.', ['besos']),
                $this->card('Describid el ritmo que os apetece ahora: más lento o un poco más intenso.', ['conversacion']),
                $this->card('Masajead las manos y las muñecas con crema, sin hablar.', ['masaje']),
                $this->card('Sentaos a horcajadas, vestidos, y besaos sin pasar a nada más.', ['besos']),
                $this->card('Elegid una luz tenue y quedaos cerca, solo con caricias en brazos y espalda.', ['besos']),
                $this->card('Decid una petición atrevida de intensidad media. Se puede aceptar, suavizar o decir que no.', ['conversacion']),
                $this->card('Acariciad el interior del brazo con los labios, muy despacio.', ['besos']),
                $this->card('Jugad a adivinar, con los ojos cerrados, dónde os van a besar a continuación.', ['besos']),
                $this->card('Quitad una prenda del otro solo si esa persona dice que sí.', []),
                $this->card('Hablad de una zona que os gusta que os acaricien y mostrad cómo, con suavidad.', ['conversacion', 'besos']),
                $this->card('Besaros de pie, contra la pared, y parad cuando acabe un minuto.', ['besos']),
                $this->card('Cerrad esta carta preguntando: ¿seguimos, suavizamos o paramos?', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->card('Preguntad qué límite no se cruza hoy. Respetadlo y seguid solo con lo que ambos queráis.', ['conversacion']),
                $this->card('Elegid una fantasía suave y representadla durante unos minutos, parando si alguien lo pide.', ['conversacion']),
                $this->card('Dejad que vuestra pareja os guíe: vosotros solo seguís sus indicaciones, con consentimiento.', ['ordenes']),
                $this->card('Probad un cambio de ritmo: primero muy lento, luego más intenso, siempre preguntando.', []),
                $this->card('Decid una petición atrevida. La otra persona puede aceptarla, suavizarla o decir que no.', ['conversacion']),
                $this->card('Jugad a las órdenes cortas: un beso, una caricia, un cambio de postura. Siempre se puede parar.', ['ordenes', 'besos']),
                $this->card('Apagad la luz principal y quedaos solo con una luz tenue. Continuad el juego sin prisa.', []),
                $this->card('Cerrad la partida con un abrazo largo y una frase de lo que más os ha gustado.', ['besos']),
                $this->card('Acordad una palabra extra, además de la de seguridad, para bajar el ritmo al momento.', ['conversacion']),
                $this->card('Vendad los ojos y dejad que el otro os guíe solo con la voz y las manos, en zonas que ambos aceptéis.', ['venda', 'ordenes']),
                $this->card('Pedid, con detalle, cómo os gusta que os besen ahora. El otro puede adaptarlo.', ['conversacion', 'besos']),
                $this->card('Jugad a roles de un minuto: uno propone y el otro sigue, luego cambiáis. Nadie está obligado.', ['roles']),
                $this->card('Quitad una prenda más, solo si ambos estáis de acuerdo en ese momento.', []),
                $this->card('Describid una escena corta entre adultos y preguntad qué parte os apetece probar.', ['conversacion', 'roles']),
                $this->card('Besaros con más intención durante un minuto, parando si alguien lo pide.', ['besos']),
                $this->card('Dejad que el otro elija el ritmo de las caricias durante dos minutos.', ['ordenes', 'besos']),
                $this->card('Masajead una zona que el otro elija, con aceite, y preguntad antes de cambiar de zona.', ['masaje']),
                $this->card('Decid en voz alta qué os apetece y qué no os apetece ahora mismo.', ['conversacion']),
                $this->card('Jugad a las órdenes suaves: tres indicaciones cortas, cada una se puede rechazar.', ['ordenes']),
                $this->card('Tumbaros y explorad con besos solo las zonas que el otro nombre en voz alta.', ['besos', 'conversacion']),
                $this->card('Proponed un juego de miradas: no se puede besar hasta que ambos digáis “ahora”.', ['besos']),
                $this->card('Contad una fantasía de esta noche. El otro puede acercarse a ella o dejarla para otro día.', ['conversacion']),
                $this->card('Cambiad de rol: quien suele esperar, ahora pide. Quien suele pedir, ahora escucha.', ['roles']),
                $this->card('Acariciad el cuerpo del otro siguiendo un mapa que esa persona va diciendo.', ['besos', 'conversacion']),
                $this->card('Vendad los ojos y ofreced tres texturas distintas sobre brazos o espalda. El otro adivina.', ['venda']),
                $this->card('Pedid un cambio de postura y comprobad que ambos estáis cómodos antes de seguir.', []),
                $this->card('Susurrad una orden suave. Si no apetece, se cambia por un abrazo.', ['ordenes', 'besos']),
                $this->card('Jugad a “sí, no o más despacio”: cada caricia nueva se nombra antes de hacerla.', ['conversacion', 'besos']),
                $this->card('Dejad las luces bajas y recorred con las manos la espalda y la cintura, preguntando.', ['besos']),
                $this->card('Elegid juntos un reto atrevido de esta noche y ponedle un límite claro.', ['conversacion']),
                $this->card('Besad el cuello y los hombros con más intensidad, y parad en cuanto alguien lo pida.', ['besos']),
                $this->card('Guiad al otro con la voz: más cerca, más lento, ahora un beso. Siempre se puede parar.', ['ordenes']),
                $this->card('Representad un reencuentro entre adultos durante dos minutos, con el tono que ambos elijáis.', ['roles']),
                $this->card('Decid qué os enciende de la otra persona ahora mismo, sin prisa y sin actuar todavía.', ['conversacion']),
                $this->card('Masajead muslos o espalda, según elija quien recibe, y preguntad antes de seguir.', ['masaje']),
                $this->card('Probad a llevar la iniciativa por turnos de un minuto. Quien recibe puede suavizar.', ['roles', 'ordenes']),
                $this->card('Acercaos mucho y quedaos así, sin besar, hasta que ambos digáis que sí.', ['besos']),
                $this->card('Nombrad una zona prohibida de esta noche y otra que sí se puede explorar.', ['conversacion']),
                $this->card('Jugad a cumplir una petición atrevida, o a cambiarla por una más suave, sin explicaciones.', ['conversacion']),
                $this->card('Antes de seguir, miraros y confirmad: ¿seguimos, suavizamos o paramos?', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function previosCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->card('Apagad pantallas y quedaos un minuto solo mirándoos, sin hablar.', ['conversacion']),
                $this->card('Preparad juntos el espacio: una luz suave, una manta y un vaso de agua.', []),
                $this->card('Decid qué os apetece de esta noche y qué preferís dejar para otro día.', ['conversacion']),
                $this->card('Acariciad las manos del otro como si fuera la primera vez.', ['besos']),
                $this->card('Susurrad un recuerdo de cuando os estabais conociendo.', ['conversacion']),
                $this->card('Besad la frente y preguntad cómo llega el otro a este momento.', ['besos', 'conversacion']),
                $this->card('Elegid una canción lenta y escuchadla pegados, sin bailar todavía.', []),
                $this->card('Contad una cosa que os pone nerviosos de buen modo cuando estáis a solas.', ['conversacion']),
                $this->card('Acariciad la nuca con las yemas, muy despacio.', ['besos']),
                $this->card('Proponed un ritmo para empezar: lento, más lento, o solo conversación.', ['conversacion']),
                $this->card('Ofreced un masaje corto en las manos mientras habláis.', ['masaje']),
                $this->card('Cerrad esta carta con un beso corto y un “cuando quieras”.', ['besos']),
            ],
            CardIntensity::Medio->value => [
                $this->card('Besaros despacio, sin manos, durante treinta segundos.', ['besos']),
                $this->card('Dejad un rastro de besos desde la oreja hasta el hombro.', ['besos']),
                $this->card('Describid qué caricia os apetece recibir para empezar.', ['conversacion']),
                $this->card('Quitad una prenda ligera, solo si el otro dice que sí.', []),
                $this->card('Jugad a acercaros sin besaros hasta que ambos digáis “ahora”.', ['besos']),
                $this->card('Masajead la espalda por encima de la ropa durante dos minutos.', ['masaje']),
                $this->card('Susurrad al oído qué os está gustando de este comienzo.', ['conversacion']),
                $this->card('Acariciad la cintura por encima de la ropa y preguntad si se puede seguir.', ['besos']),
                $this->card('Vendad los ojos un momento y guiad al otro solo con un beso en la mano.', ['venda', 'besos']),
                $this->card('Elegid una zona —brazo, cuello o espalda— y dedicadle un minuto de besos.', ['besos']),
                $this->card('Contad una fantasía suave de previos y preguntad si apetece acercaros.', ['conversacion']),
                $this->card('Cerrad esta carta preguntando si subís un poco el ritmo o lo dejáis igual.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->card('Acordad cómo vais a avisar si queréis ir más despacio.', ['conversacion']),
                $this->card('Besaros con más intención, parando en cuanto alguien lo pida.', ['besos']),
                $this->card('Dejad que el otro marque el ritmo de los previos durante un minuto.', ['ordenes']),
                $this->card('Decid una petición atrevida para empezar. Se puede aceptar, suavizar o rechazar.', ['conversacion']),
                $this->card('Vendad los ojos y dejad que el otro os acerque solo con la voz.', ['venda', 'ordenes']),
                $this->card('Jugad a roles cortos de previos: uno propone, el otro sigue, luego cambiáis.', ['roles']),
                $this->card('Quitad una prenda más, solo con un sí claro de ambos.', []),
                $this->card('Acariciad el cuerpo siguiendo un mapa que el otro va nombrando.', ['besos', 'conversacion']),
                $this->card('Pedid un beso concreto y dejad espacio para un no o un más tarde.', ['besos', 'conversacion']),
                $this->card('Masajead una zona que el otro elija, preguntando antes de cambiar.', ['masaje']),
                $this->card('Quedaos muy cerca, sin besar, hasta que ambos confirméis que queréis seguir.', ['besos']),
                $this->card('Antes de pasar a otra cosa, confirmad: ¿seguimos, suavizamos o paramos?', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function masajeCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->card('Masajead las manos del otro durante un minuto, con calma.', ['masaje']),
                $this->card('Preguntad qué zona apetece hoy: manos, hombros o espalda.', ['masaje', 'conversacion']),
                $this->card('Acariciad los hombros por encima de la ropa, sin prisa.', ['masaje']),
                $this->card('Usad crema o aceite solo si ambos lo aceptáis. Si no, masaje en seco.', ['masaje']),
                $this->card('Masajead la nuca con movimientos lentos y preguntad si la presión está bien.', ['masaje', 'conversacion']),
                $this->card('Recorred los brazos desde el hombro hasta la muñeca.', ['masaje']),
                $this->card('Sentaos detrás del otro y masajead la espalda alta un minuto.', ['masaje']),
                $this->card('Masajead los pies solo si el otro dice que sí.', ['masaje']),
                $this->card('Contad qué tipo de masaje os relaja más.', ['masaje', 'conversacion']),
                $this->card('Cambiad de rol: ahora recibe quien estaba dando el masaje.', ['masaje']),
                $this->card('Masajead las sienes con mucha suavidad, si el otro lo acepta.', ['masaje']),
                $this->card('Cerrad el masaje con las manos quietas sobre los hombros y un gracias.', ['masaje']),
            ],
            CardIntensity::Medio->value => [
                $this->card('Masajead la espalda con aceite durante tres minutos, preguntando si la presión está bien.', ['masaje', 'conversacion']),
                $this->card('Preguntad si se puede masajear por debajo de la camiseta. Un no se respeta.', ['masaje', 'conversacion']),
                $this->card('Recorred la espalda con las palmas, de la nuca a la cintura.', ['masaje']),
                $this->card('Masajead el cuello y combinadlo con un beso en el hombro, si apetece.', ['masaje', 'besos']),
                $this->card('Pedid al otro que os diga “más suave” o “así está bien” mientras masajeáis.', ['masaje', 'conversacion']),
                $this->card('Masajead los muslos por encima de la ropa, solo si ambos lo aceptáis.', ['masaje']),
                $this->card('Vendad los ojos y masajead solo brazos y espalda, para que el otro se centre en el tacto.', ['masaje', 'venda']),
                $this->card('Cambiad de zona solo después de preguntar.', ['masaje', 'conversacion']),
                $this->card('Masajead el vientre por encima de la ropa, muy despacio.', ['masaje']),
                $this->card('Dejad que el otro os guíe: más arriba, más lento, ahora parad.', ['masaje', 'ordenes']),
                $this->card('Masajead las manos y luego los antebrazos, sin hablar.', ['masaje']),
                $this->card('Cerrad esta carta preguntando si el masaje sigue o preferís otra cosa.', ['masaje', 'conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->card('Acordad qué zonas entran en el masaje de ahora y cuáles no.', ['masaje', 'conversacion']),
                $this->card('Masajead con aceite la espalda y la cintura, preguntando antes de bajar o subir.', ['masaje']),
                $this->card('Dejad que quien recibe elija la presión y el ritmo durante dos minutos.', ['masaje', 'ordenes']),
                $this->card('Vendad los ojos y masajead solo las zonas que el otro nombre en voz alta.', ['masaje', 'venda', 'conversacion']),
                $this->card('Combinad masaje y besos en hombros y espalda, parando si alguien lo pide.', ['masaje', 'besos']),
                $this->card('Masajead muslos o caderas por encima de la ropa, solo con un sí claro.', ['masaje']),
                $this->card('Jugad a roles: uno da el masaje y el otro solo recibe, luego cambiáis.', ['masaje', 'roles']),
                $this->card('Pedid una zona nueva. El otro puede aceptarla, suavizarla o decir que no.', ['masaje', 'conversacion']),
                $this->card('Masajead más despacio durante un minuto y observad la respiración del otro.', ['masaje']),
                $this->card('Guiad las manos de quien masajea: aquí sí, aquí no, ahora más suave.', ['masaje', 'ordenes']),
                $this->card('Si el aceite o la zona no apetecen, cambiad a un masaje en seco en manos y brazos.', ['masaje']),
                $this->card('Antes de seguir, confirmad: ¿seguimos con el masaje, lo suavizamos o paramos?', ['masaje', 'conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function deseoCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->card('Decid un deseo sencillo para esta noche, aunque sea solo estar cerca.', ['conversacion']),
                $this->card('Contad qué os hace sentir deseados, sin tener que demostrarlo ahora.', ['conversacion']),
                $this->card('Miraros y decid una cosa que os atrae del otro hoy.', ['conversacion']),
                $this->card('Susurrad al oído qué os apetecería más tarde.', ['conversacion']),
                $this->card('Acariciad la mano del otro mientras decís un deseo pequeño.', ['besos', 'conversacion']),
                $this->card('Preguntad: ¿qué te gustaría que te dijera ahora?', ['conversacion']),
                $this->card('Compartid un deseo de conversación y otro de caricia suave.', ['conversacion', 'besos']),
                $this->card('Besad la frente y decid “me apetece estar contigo”.', ['besos']),
                $this->card('Elegid entre dos deseos suaves y dejad que el otro escoja.', ['conversacion']),
                $this->card('Contad qué ritmo os apetece esta noche: lento, medio o solo hablar.', ['conversacion']),
                $this->card('Decid un deseo que no implique prisa ni pasar a nada más.', ['conversacion']),
                $this->card('Cerrad esta carta guardando el deseo para más adelante, si ambos queréis.', ['conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->card('Describid, con detalle, qué os gustaría que os hicieran ahora.', ['conversacion']),
                $this->card('Decid una petición de besos y dejad que el otro la suavice si quiere.', ['besos', 'conversacion']),
                $this->card('Contad qué os enciende de cómo os mira el otro.', ['conversacion']),
                $this->card('Pedid una caricia concreta en una zona que ambos aceptéis.', ['besos', 'conversacion']),
                $this->card('Tumbaros cerca y hablad en voz baja de lo que más os apetece, sin actuar todavía.', ['conversacion']),
                $this->card('Elegid un deseo de esta noche y ponedle un límite claro.', ['conversacion']),
                $this->card('Susurrad una fantasía suave y preguntad si apetece acercaros.', ['conversacion']),
                $this->card('Besaros y, al parar, decid qué os gustaría que pasara después.', ['besos', 'conversacion']),
                $this->card('Jugad a “me apetece / no me apetece” con tres propuestas cortas.', ['conversacion']),
                $this->card('Decid qué prenda os gustaría que el otro se quitara, y esperad un sí o un no.', ['conversacion']),
                $this->card('Acariciad la espalda mientras el otro cuenta un deseo.', ['besos', 'conversacion']),
                $this->card('Cerrad esta carta eligiendo un deseo para la siguiente ronda.', ['conversacion']),
            ],
            CardIntensity::Intenso->value => [
                $this->card('Decid una petición atrevida. El otro puede aceptarla, suavizarla o decir que no.', ['conversacion']),
                $this->card('Contad una fantasía de esta noche y preguntad qué parte se puede probar.', ['conversacion']),
                $this->card('Nombrad qué os apetece y qué no os apetece ahora mismo.', ['conversacion']),
                $this->card('Pedid un cambio de ritmo y comprobad que ambos estáis de acuerdo.', ['conversacion']),
                $this->card('Jugad a roles de deseo: uno pide, el otro responde, luego cambiáis.', ['roles', 'conversacion']),
                $this->card('Dejad que el otro os guíe un minuto según un deseo que acabáis de decir.', ['ordenes', 'conversacion']),
                $this->card('Describid una escena corta entre adultos y elegid juntos si se representa o solo se habla.', ['roles', 'conversacion']),
                $this->card('Besaros con más intención y, al parar, decid si el deseo sigue en pie.', ['besos', 'conversacion']),
                $this->card('Vendad los ojos y dejad que el otro os diga al oído qué va a hacer, antes de hacerlo.', ['venda', 'conversacion']),
                $this->card('Proponed un reto atrevido y un límite para ese reto.', ['conversacion']),
                $this->card('Si un deseo no encaja hoy, cambiadlo por uno más suave sin tener que explicaros.', ['conversacion']),
                $this->card('Antes de cumplir nada, confirmad: ¿seguimos, suavizamos o paramos?', ['conversacion']),
            ],
        ];
    }

    /**
     * @return array<string, list<array{body: string, limit_tags: list<string>}>>
     */
    private function cierreCards(): array
    {
        return [
            CardIntensity::Suave->value => [
                $this->card('Abrazaos un minuto entero, sin hablar.', ['besos']),
                $this->card('Decid una cosa que os ha gustado de este rato juntos.', ['conversacion']),
                $this->card('Ofreced agua o una manta y preguntad si el otro está cómodo.', ['conversacion']),
                $this->card('Acariciad el pelo con calma, como para bajar el ritmo.', ['besos']),
                $this->card('Dad las gracias por una cosa concreta de esta noche.', ['conversacion']),
                $this->card('Sentaos cerca y respirad juntos, más despacio.', []),
                $this->card('Besad la frente, preguntad cómo está el otro y dejad que el silencio cierre el juego.', ['besos', 'conversacion']),
                $this->card('Contad qué os apetece hacer después: hablar, dormir o quedaros así.', ['conversacion']),
                $this->card('Masajead las manos un momento, solo para cerrar.', ['masaje']),
                $this->card('Decid una palabra que resuma cómo os sentís.', ['conversacion']),
                $this->card('Quedaos abrazados y dejad que el silencio también cuente.', ['besos']),
                $this->card('Cerrad con un “aquí estoy” y un beso corto.', ['besos', 'conversacion']),
            ],
            CardIntensity::Medio->value => [
                $this->card('Bajad el ritmo: menos juego y más caricias lentas en brazos y espalda.', ['besos']),
                $this->card('Preguntad qué necesita el otro ahora: agua, silencio, un abrazo o hablar.', ['conversacion']),
                $this->card('Besaros despacio, como despedida del juego, sin pasar a nada más.', ['besos']),
                $this->card('Contad qué momento de la noche os gustaría recordar.', ['conversacion']),
                $this->card('Masajead la espalda con suavidad durante dos minutos, para cerrar.', ['masaje']),
                $this->card('Tumbaros cerca y hablad en voz baja de cómo os sentís.', ['conversacion']),
                $this->card('Acariciad la nuca mientras el otro descansa.', ['besos']),
                $this->card('Decid si queréis otra ronda suave o preferís terminar aquí.', ['conversacion']),
                $this->card('Cubrid al otro con una manta y quedaos cerca.', ['besos']),
                $this->card('Dad las gracias por un límite que se respetó esta noche.', ['conversacion']),
                $this->card('Besad las manos y preguntad si hay algo que cuidar ahora.', ['besos', 'conversacion']),
                $this->card('Cerrad esta carta con un abrazo largo y sin prisa por levantaros.', ['besos']),
            ],
            CardIntensity::Intenso->value => [
                $this->card('Parad el juego y preguntad, con calma, cómo está el otro.', ['conversacion']),
                $this->card('Ofreced agua, una manta y un abrazo. Nadie tiene que seguir.', ['besos', 'conversacion']),
                $this->card('Hablad de lo que os gustó y de lo que preferís no repetir hoy.', ['conversacion']),
                $this->card('Acariciad con mucha suavidad, solo para bajar el ritmo.', ['besos']),
                $this->card('Si hubo órdenes o roles, salid de ellos en voz alta: “ya no estamos jugando a eso”.', ['roles', 'conversacion']),
                $this->card('Masajead hombros o espalda, despacio, si el otro lo acepta.', ['masaje']),
                $this->card('Confirmad que la palabra de seguridad ya no hace falta porque habéis parado.', ['conversacion']),
                $this->card('Besad la frente y quedaos cerca, sin pedir nada más.', ['besos']),
                $this->card('Preguntad si apetece hablar, dormir o simplemente estar.', ['conversacion']),
                $this->card('Reconoced en voz alta algo valiente o tierno que hizo el otro.', ['conversacion']),
                $this->card('Si alguien necesita espacio, dadlo. El cierre también puede ser tranquilo y separado un momento.', ['conversacion']),
                $this->card('Cerrad la noche con un abrazo y un “gracias por parar cuando hizo falta”.', ['besos', 'conversacion']),
            ],
        ];
    }

    /**
     * @param  list<string>  $limitTags
     * @return array{body: string, limit_tags: list<string>}
     */
    private function card(string $body, array $limitTags): array
    {
        return [
            'body' => $body,
            'limit_tags' => $limitTags,
        ];
    }
}
