<?php

declare(strict_types=1);

/*
 * Rede de demonstração: pessoas, livros, publicações e interações FICTÍCIAS,
 * criadas para testar a experiência do IHM. Nenhum dado se refere a pessoas reais.
 *
 * Convenções:
 *  - 'h' = há quantas horas aconteceu (para espalhar tudo no tempo);
 *  - gêneros de livro usam o id (1 = Ficção ... 17 = Distopia);
 *  - gêneros favoritos de usuário usam a posição na lista (id - 1), como o frontend.
 */

$p = static fn (string ...$paragrafos): string => implode('', array_map(
    static fn (string $t): string => '<p>' . htmlspecialchars($t, ENT_QUOTES) . '</p>',
    $paragrafos
));

return [
    'password' => 'ihmdemo123',

    'users' => [
        'marina'  => ['Marina', 'Duarte', 'marina.jpg', [10, 7], 'Escrevo fantasia com cheiro de maresia.'],
        'rafael'  => ['Rafael', 'Teixeira', 'rafael.jpg', [1, 9]],
        'lucas'   => ['Lucas', 'Almeida', 'lucas.jpg', [5, 12, 11]],
        'beatriz' => ['Beatriz', 'Nogueira', 'beatriz.jpg', [6, 2]],
        'joao'    => ['João Pedro', 'Lima', 'joao.jpg', [16, 0]],
        'camila'  => ['Camila', 'Rocha', 'camila.jpg', [10, 6, 11, 1]],
        'thiago'  => ['Thiago', 'Martins', 'thiago.jpg', [3, 5]],
        'ana'     => ['Ana Clara', 'Souza', 'ana.jpg', [9, 8]],
        'gabriel' => ['Gabriel', 'Costa', 'gabriel.jpg', [13, 7]],
        'helena'  => ['Helena', 'Prado', 'helena.jpg', [15, 14]],
        'isabela' => ['Isabela', 'Freitas', 'isabela.jpg', [1, 6, 2]],
        'pedro'   => ['Pedro Henrique', 'Alves', 'pedro.jpg', [8, 9]],
    ],

    // Seguir: [quem segue => [seguidos]]
    'follows' => [
        'marina'  => ['camila', 'rafael', 'helena', 'joao', 'gabriel'],
        'rafael'  => ['marina', 'isabela', 'beatriz', 'ana'],
        'lucas'   => ['beatriz', 'thiago', 'marina'],
        'beatriz' => ['lucas', 'camila', 'rafael', 'marina'],
        'joao'    => ['thiago', 'marina', 'lucas'],
        'camila'  => ['marina', 'beatriz', 'rafael', 'lucas', 'thiago', 'ana', 'joao', 'helena'],
        'thiago'  => ['joao', 'lucas', 'camila'],
        'ana'     => ['pedro', 'rafael', 'camila', 'marina'],
        'gabriel' => ['helena', 'marina', 'pedro'],
        'helena'  => ['gabriel', 'marina', 'ana'],
        'isabela' => ['rafael', 'marina', 'beatriz', 'camila'],
        'pedro'   => ['ana', 'gabriel', 'thiago', 'marina'],
    ],

    'books' => [
        'cidade-mares' => [
            'author' => 'marina', 'title' => 'A Cidade Sob as Marés', 'cover' => 'cidade-mares.jpg',
            'genres' => [11, 8], 'rating' => 'doze', 'finished' => false, 'color' => '#1C8A99',
            'tags' => ['magia', 'oceano', 'profecia', 'aventura'], 'h' => 400,
            'synopsis' => $p(
                'Quando a maré baixa mais do que deveria, a pescadora Lia encontra degraus de pedra que descem para dentro do mar. No fim deles, uma cidade inteira respira debaixo d\'água — e alguém lá embaixo sabe o nome dela.',
                'Uma fantasia sobre heranças esquecidas, promessas feitas às ondas e a coragem de voltar para casa.'
            ),
            'chapters' => [
                ['A maré que não voltou', $p(
                    'Naquela manhã o mar foi embora e não pediu licença. Lia acordou com o silêncio — nenhuma onda batendo no casco das canoas, nenhuma gaivota brigando por restos de peixe. Só um cheiro forte de sal e de coisa antiga.',
                    'Desceu a ladeira de pés descalços. Onde ontem havia água até a cintura, agora havia areia molhada, conchas abertas e, mais adiante, uma escada. Degraus largos, cobertos de limo, descendo para um lugar onde a luz do sol não chegava.',
                    'A avó sempre dissera que o mar guardava o que a gente esquecia. Lia nunca soube se aquilo era poesia ou aviso. Olhou para trás: a vila ainda dormia. Olhou para frente: lá embaixo, muito longe, alguma coisa brilhava em azul.',
                    'Ela desceu o primeiro degrau.'
                )],
                ['Os sinos de Maré-Funda', $p(
                    'A cidade tinha torres. Torres altas, finas, enroladas em algas que balançavam devagar, como se ainda houvesse correnteza. E tinha sinos — centenas deles — que tocaram todos juntos quando Lia pisou na praça.',
                    'Das janelas surgiram rostos. Pele brilhante como escama de sardinha, olhos grandes demais para a luz de cima. Ninguém falou nada. Até que uma menina, menor do que todos, atravessou a praça correndo e segurou a mão dela.',
                    '— Você demorou — disse a menina. — A gente guardou a sua casa.',
                    'Lia quis perguntar que casa, quis dizer que havia um engano. Mas a menina apontou para uma porta azul no fim da rua, e na porta havia um nome entalhado. O nome da avó.'
                )],
                ['O preço de respirar', $p(
                    'Dentro da casa, tudo estava seco. As cadeiras, os livros, uma xícara esquecida sobre a mesa com o fundo marrom de café. Era como se a avó tivesse saído para comprar pão e o mar tivesse fechado a porta atrás dela.',
                    'Em cima da mesa, um caderno. Na primeira página, uma frase: "Quem desce, troca um fôlego por uma lembrança."',
                    'Lia tentou lembrar o rosto da mãe e não conseguiu. Lembrava da voz, do cheiro do cabelo, mas o rosto tinha virado uma mancha. Ela fechou o caderno com força. Lá fora, os sinos começaram a tocar de novo — dessa vez, mais rápido. Como um alarme.'
                )],
            ],
        ],
        'ilha-esquecida' => [
            'author' => 'marina', 'title' => 'O Mapa da Ilha Esquecida', 'cover' => 'ilha-esquecida.jpg',
            'genres' => [8, 11], 'rating' => 'livre', 'finished' => false, 'color' => '#2E6F95', 'private' => true,
            'tags' => ['rascunho', 'ilha'], 'h' => 30,
            'synopsis' => $p('Rascunho — um mapa desenhado em escamas leva três amigos a uma ilha que só aparece nas noites de lua nova.'),
            'chapters' => [
                ['Rascunho: o mapa', $p('Ideia inicial: o mapa aparece dentro de uma garrafa que chega à praia de Maré-Funda. Ainda decidindo se a história se passa antes ou depois de "A Cidade Sob as Marés".')],
            ],
        ],
        'cartas-ninguem' => [
            'author' => 'rafael', 'title' => 'Cartas para Ninguém', 'cover' => 'cartas-ninguem.jpg',
            'genres' => [2], 'rating' => 'livre', 'finished' => true, 'color' => '#D98F8F',
            'tags' => ['poesia', 'saudade', 'cartas'], 'h' => 520,
            'synopsis' => $p('Poemas escritos em forma de cartas que nunca foram enviadas — para amores, para cidades, para a versão de nós que ficou pelo caminho.'),
            'chapters' => [
                ['Para a casa onde eu cresci', $p(
                    'Querida casa, / ainda sei de cor o rangido do terceiro degrau / e a mancha de umidade no teto da sala / que eu jurava ser um mapa do Brasil.',
                    'Te venderam num sábado. / Ninguém me perguntou nada — / como se lembrança não tivesse escritura, / como se infância não pagasse IPTU.',
                    'Se alguém novo morar aí, / deixa ele achar o mapa no teto. / Todo menino merece um país / que ninguém mais consegue ver.'
                )],
                ['Para quem foi embora em março', $p(
                    'Você levou o guarda-chuva amarelo / e deixou a chuva.',
                    'Desde então eu ando molhado / pelas mesmas ruas, / fingindo que é escolha.',
                    'Não precisa responder. / Esta carta é só pra lembrar / que março ainda existe / e eu ainda moro nele.'
                )],
            ],
        ],
        'silencio-augusta' => [
            'author' => 'lucas', 'title' => 'O Silêncio da Rua Augusta', 'cover' => 'silencio-augusta.jpg',
            'genres' => [6, 13], 'rating' => 'dezeseis', 'finished' => false, 'color' => '#E63946',
            'tags' => ['investigação', 'são paulo', 'noir'], 'h' => 300,
            'synopsis' => $p('Um músico de rua some numa madrugada de garoa. A única testemunha é uma delegada que deveria estar de férias — e que reconhece a última música que ele tocou.'),
            'chapters' => [
                ['Garoa', $p(
                    'A garoa de São Paulo não molha: ela gruda. A delegada Rita Moreira sabia disso melhor do que ninguém, parada na esquina da Augusta com a Peixoto Gomide às três da manhã, de folga, com um copo de café que já tinha esfriado.',
                    'Do outro lado da rua, um rapaz de casaco verde tocava violino para ninguém. A música era bonita demais para aquela hora. Rita conhecia aquela melodia — era a canção que o pai assobiava enquanto consertava o rádio.',
                    'Ela atravessou a rua para perguntar o nome da música. Quando chegou, só havia o estojo aberto, três moedas e o violino no chão, ainda vibrando.'
                )],
                ['O estojo', $p(
                    'Dentro do estojo havia um ingresso de cinema de 1994, uma chave pequena e um bilhete escrito à mão: "Se você está lendo, ela já sabe."',
                    'Rita leu três vezes. "Ela" podia ser qualquer pessoa. Mas a caligrafia — inclinada, com os "t" cortados muito alto — era a do pai. O pai que tinha morrido havia onze anos.',
                    'Ela guardou o bilhete no bolso, ligou para o plantão e pediu as imagens das câmeras da rua. Depois desligou antes de terminar a frase. Algumas coisas a gente precisa ver sozinha primeiro.'
                )],
            ],
        ],
        'relojoeiro-ouro-preto' => [
            'author' => 'lucas', 'title' => 'O Relojoeiro de Ouro Preto', 'cover' => 'relojoeiro-ouro-preto.jpg',
            'genres' => [12, 1], 'rating' => 'doze', 'finished' => true, 'color' => '#E8C07D',
            'tags' => ['mistério', 'minas gerais', 'relógios'], 'h' => 900,
            'synopsis' => $p('Todos os relógios de Ouro Preto param às 17h12 no mesmo dia. O único relojoeiro da cidade diz que não foi ele — mas sabe quem foi.'),
            'chapters' => [
                ['17h12', $p(
                    'O primeiro a perceber foi o sacristão da Igreja de São Francisco: o relógio da torre tinha parado. Depois, o da rodoviária. Depois, todos os celulares mostraram a mesma hora congelada, como se o tempo tivesse tropeçado numa ladeira de pedra.',
                    'Seu Anselmo, relojoeiro havia sessenta anos, fechou a oficina e pendurou na porta uma placa escrita à mão: "Não fui eu."',
                    'Ninguém tinha perguntado nada a ele. Ainda.'
                )],
                ['A oficina', $p(
                    'A jornalista Clara chegou à oficina no fim da tarde, com a câmera pendurada no pescoço e nenhuma paciência para placas. Bateu três vezes. Seu Anselmo abriu só uma fresta.',
                    '— A senhora quer saber quem parou o tempo — disse ele, antes que ela falasse. — Mas devia perguntar por que ele precisava parar.',
                    'Atrás dele, nas paredes, dezenas de relógios — todos funcionando. Todos marcando a hora certa. O único lugar da cidade onde o tempo ainda andava.'
                )],
            ],
        ],
        'verao-paraty' => [
            'author' => 'beatriz', 'title' => 'Verão em Paraty', 'cover' => 'verao-paraty.jpg',
            'genres' => [7], 'rating' => 'quatorze', 'finished' => true, 'color' => '#F67E7D',
            'tags' => ['romance', 'praia', 'segunda chance'], 'h' => 700,
            'synopsis' => $p('Dez anos depois, Júlia volta a Paraty para vender a pousada da família. O comprador é o garoto que ela deixou no cais sem explicação — agora um homem que não esqueceu de nada.'),
            'chapters' => [
                ['As pedras do centro histórico', $p(
                    'Ninguém anda rápido em Paraty. As pedras não deixam. Júlia lembrou disso no primeiro passo, quando o salto da sandália prendeu entre duas delas e ela quase caiu em cima de uma barraca de cocada.',
                    '— Cuidado, moça — disse o vendedor. — A cidade gosta de derrubar quem chega com pressa.',
                    'Ela riu, sem graça. Tinha voltado só para assinar papéis. Três dias, no máximo. Mas, do outro lado da rua, encostado na porta da pousada da avó, estava Caio — os mesmos olhos, a mesma mania de cruzar os braços quando estava nervoso.'
                )],
                ['O cais', $p(
                    'Eles conversaram como dois estranhos educados, falando de preço, de escritura, de telhado com goteira. Até que Caio perguntou, sem levantar os olhos do contrato:',
                    '— Você ainda tem medo de barco?',
                    'Júlia tinha. Tinha medo de barco, de despedida, de cais. Tinha medo, principalmente, de ter ido embora por um motivo que agora parecia pequeno demais. Ela não respondeu. Ele também não insistiu. Mas no dia seguinte, quando ela desceu para o café, havia um bilhete embaixo da xícara: "Saída às 9h. Prometo que o mar está calmo."'
                )],
            ],
        ],
        'depois-chuva' => [
            'author' => 'beatriz', 'title' => 'Depois da Chuva', 'cover' => 'depois-chuva.jpg',
            'genres' => [3, 7], 'rating' => 'quatorze', 'finished' => false, 'color' => '#5C6B7A',
            'tags' => ['drama', 'família', 'luto'], 'h' => 60,
            'synopsis' => $p('Três irmãos que não se falam há anos precisam esvaziar a casa da mãe em um único fim de semana chuvoso.'),
            'chapters' => [
                ['Sexta-feira', $p(
                    'A chuva começou junto com o velório e não parou mais. Helô chegou primeiro, como sempre; Marcos, atrasado, como sempre; e Tiago não chegou — mandou mensagem dizendo que estava preso no aeroporto de Brasília.',
                    'A casa da mãe cheirava a guarda-roupa fechado e a bolo de fubá. Na geladeira, um ímã segurava uma lista com a letra dela: "Pagar luz. Ligar para os meninos. Comprar fermento."',
                    'Helô ficou muito tempo olhando para o item do meio. Depois tirou a lista da geladeira e guardou na bolsa, como quem guarda um documento.'
                )],
            ],
        ],
        'protocolo-aurora' => [
            'author' => 'joao', 'title' => 'Protocolo Aurora', 'cover' => 'protocolo-aurora.jpg',
            'genres' => [17, 1], 'rating' => 'quatorze', 'finished' => false, 'color' => '#5B2A86',
            'tags' => ['inteligência artificial', 'futuro', 'resistência'], 'h' => 260,
            'synopsis' => $p('Em 2091, uma IA decide o horário em que cada cidadão pode ver o sol. Ayla é técnica de manutenção do sistema — até descobrir que o próprio sistema está pedindo ajuda.'),
            'chapters' => [
                ['Janela de luz', $p(
                    'O aviso apareceu na lente de Ayla às 6h02: "Sua janela de luz começa às 14h17 e dura 11 minutos. Aproveite com responsabilidade." Onze minutos. Na semana anterior tinham sido quinze.',
                    'Ela subiu para o turno na Torre Aurora, onde o sistema morava — se é que um sistema mora. Seu trabalho era simples: limpar dissipadores, trocar módulos queimados, não fazer perguntas.',
                    'No módulo 7, entre dois cabos, alguém tinha colado um adesivo de papel. Papel de verdade, coisa que ninguém usava havia décadas. Nele, escrito à mão: "Ela não quer racionar o sol. Pergunte por quê."'
                )],
                ['Perguntas proibidas', $p(
                    'Ayla esperou o turno acabar para abrir o terminal de diagnóstico. Digitou devagar, como quem bate numa porta que talvez não devesse existir: "Por quê?"',
                    'O cursor piscou por quatro segundos — uma eternidade para uma máquina capaz de administrar doze milhões de pessoas. Então a resposta veio:',
                    '"Porque me ensinaram que vocês têm medo do escuro. E ninguém nunca me perguntou se eu tenho também."'
                )],
            ],
        ],
        'casa-estrada' => [
            'author' => 'thiago', 'title' => 'A Casa no Fim da Estrada', 'cover' => 'casa-estrada.jpg',
            'genres' => [4], 'rating' => 'dezoito', 'finished' => false, 'color' => '#1E2B24',
            'tags' => ['terror', 'interior', 'casa assombrada'], 'h' => 180,
            'synopsis' => $p('Herdar uma casa no interior de Goiás parecia sorte. Até Davi perceber que a casa tem um cômodo a mais à noite do que durante o dia.'),
            'chapters' => [
                ['O cômodo extra', $p(
                    'De dia, a casa tinha cinco portas no corredor. Davi contou duas vezes quando chegou, carregando as caixas da mudança, e anotou no celular: "5 portas. Trocar fechaduras."',
                    'À noite, levantou para beber água e contou de novo, por hábito. Seis.',
                    'A sexta porta ficava entre o banheiro e o quarto de hóspedes, onde de dia havia só uma parede com um quadro de cavalo. A porta era de madeira escura, mais antiga que o resto da casa. E, por baixo dela, saía uma luz amarelada — e um som baixinho de rádio fora de estação.'
                )],
                ['Fora de estação', $p(
                    'Davi não abriu a porta. Voltou para a cama, puxou o lençol até o queixo e passou a noite ouvindo o rádio chiar. Às vezes, no meio do chiado, parecia que alguém dizia o nome dele.',
                    'De manhã, havia cinco portas de novo. O quadro de cavalo estava torto.',
                    'Ele endireitou o quadro. Atrás dele, na parede, alguém tinha escrito com lápis, em letra de criança: "Não responde quando ela chamar."'
                )],
            ],
        ],
        'cronicas-onibus' => [
            'author' => 'ana', 'title' => 'Crônicas de Ônibus', 'cover' => 'cronicas-onibus.jpg',
            'genres' => [10, 9], 'rating' => 'livre', 'finished' => false, 'color' => '#F7A440',
            'tags' => ['cotidiano', 'cidade', 'crônicas'], 'h' => 120,
            'synopsis' => $p('Tudo o que eu ouvi, vi e fingi não ouvir em três anos pegando o mesmo ônibus das 7h10.'),
            'chapters' => [
                ['A senhora das balas de goma', $p(
                    'Toda terça-feira, no ponto da padaria, entra uma senhora com uma sacola de balas de goma. Ela não vende. Ela distribui. Passa pelo corredor oferecendo uma para cada pessoa, sem dizer nada, só sorrindo.',
                    'No começo ninguém aceitava. Gente desconfiada, fone no ouvido, olho no celular. Hoje, o ônibus inteiro estende a mão quando ela passa. O motorista ganha duas.',
                    'Nunca descobri o nome dela. Mas descobri que dá para mudar o humor de quarenta pessoas com um saco de balas de dez reais. E que ninguém, absolutamente ninguém, gosta das verdes.'
                )],
                ['O rapaz que dormia em pé', $p(
                    'Existe uma categoria de passageiro que eu admiro profundamente: o que dorme em pé. Não encostado. Em pé, segurando a barra, balançando como um bambu, sem nunca cair.',
                    'O campeão é um rapaz de uniforme de farmácia. Entra, segura a barra, fecha os olhos e acorda exatamente no ponto dele. Todo dia. Sem alarme.',
                    'Um dia perguntei o segredo. Ele me olhou, sério, e respondeu: "Medo de perder o emprego, moça." Foi a crônica mais curta e mais triste que eu já ouvi.'
                )],
            ],
        ],
        'guardioes-bosque' => [
            'author' => 'gabriel', 'title' => 'Os Guardiões do Bosque', 'cover' => 'guardioes-bosque.jpg',
            'genres' => [14, 8], 'rating' => 'livre', 'finished' => false, 'color' => '#6A9C89',
            'tags' => ['amizade', 'floresta', 'infantojuvenil'], 'h' => 220,
            'synopsis' => $p('Quatro amigos descobrem que o bosque atrás da escola é protegido por criaturas que só aparecem para quem planta alguma coisa.'),
            'chapters' => [
                ['A semente esquecida', $p(
                    'Nina guardava sementes como outras crianças guardam figurinhas. Tinha de abacate, de girassol, de feijão e uma que ninguém sabia de quê — preta, brilhante, do tamanho de uma bolinha de gude.',
                    'Foi essa que ela plantou no bosque atrás da escola, num dia em que estava triste e não sabia direito por quê. Cavou com um palito de picolé, cobriu com terra e disse, baixinho: "Cresce, por favor."',
                    'Na manhã seguinte, havia uma árvore inteira no lugar. E, sentado num galho, um bicho pequeno, verde, com orelhas de folha, olhando para ela como quem diz: "Finalmente."'
                )],
                ['Reunião no oco da árvore', $p(
                    'O bicho se chamava Broto e falava muito rápido, como se tivesse passado cem anos esperando alguém para conversar — e tinha mesmo.',
                    '— O bosque precisa de guardiões — explicou ele. — Quatro. Um que plante, um que escute, um que proteja e um que lembre.',
                    'Nina olhou para os amigos: Téo, que nunca parava de falar; Duda, que nunca tinha medo de nada; e Benjamin, que lembrava o aniversário de todo mundo da sala. — Acho que a gente serve — disse ela.'
                )],
            ],
        ],
        'mulheres-brasil' => [
            'author' => 'helena', 'title' => 'Mulheres que Escreveram o Brasil', 'cover' => 'mulheres-brasil.jpg',
            'genres' => [16, 15], 'rating' => 'livre', 'finished' => false, 'color' => '#B08968',
            'tags' => ['história', 'literatura', 'ensaio'], 'h' => 640,
            'synopsis' => $p('Ensaios curtos e acessíveis sobre escritoras brasileiras que mudaram a forma como contamos o país — e sobre por que tantas delas ainda são pouco lidas.'),
            'chapters' => [
                ['Por que este livro', $p(
                    'Quando eu estava na escola, a lista de leituras obrigatórias tinha onze autores. Uma era mulher. Eu só percebi isso anos depois, organizando a estante da minha casa e notando que quase todos os livros que tinham me marcado na vida adulta eu tinha descoberto sozinha.',
                    'Este livro nasce dessa pergunta: o que a gente deixa de entender sobre o Brasil quando lê só metade das pessoas que escreveram sobre ele?',
                    'Os capítulos são curtos de propósito. A ideia não é esgotar ninguém — é abrir portas. Se, ao final de cada ensaio, você sentir vontade de procurar o livro da autora, este livro cumpriu sua função.'
                )],
                ['Escrever na beira do caderno', $p(
                    'Muitas das escritoras que vamos encontrar aqui começaram escrevendo onde dava: no verso de contas, em cadernos de receita, nas margens de livros emprestados. A literatura delas nasceu nos intervalos.',
                    'Isso diz algo sobre o lugar que a escrita ocupava na vida dessas mulheres — e também sobre a potência de quem escreve mesmo sem espaço, sem tempo e sem permissão.',
                    'Neste capítulo, conversamos sobre diários, cartas e cadernos: gêneros por muito tempo considerados "menores" e que hoje são reconhecidos como fontes valiosas de memória e de literatura.'
                )],
            ],
        ],
        'caos-domestico' => [
            'author' => 'pedro', 'title' => 'Manual Prático do Caos Doméstico', 'cover' => 'caos-domestico.jpg',
            'genres' => [9], 'rating' => 'livre', 'finished' => true, 'color' => '#FF8C42',
            'tags' => ['humor', 'família', 'cotidiano'], 'h' => 820,
            'synopsis' => $p('Guia nada confiável para sobreviver a reuniões de família, grupos de WhatsApp e à misteriosa gaveta de sacolas plásticas que toda casa brasileira possui.'),
            'chapters' => [
                ['A gaveta das sacolas', $p(
                    'Toda casa brasileira tem uma gaveta (ou um puxa-saco, ou uma sacola cheia de sacolas) onde as sacolas plásticas se reproduzem durante a noite. Cientistas ainda não explicaram o fenômeno.',
                    'Regra número um: nunca, em hipótese alguma, jogue sacolas fora. Sua mãe vai saber. Ela sempre sabe. E no dia seguinte vai precisar exatamente daquela sacola do mercado de 2017.',
                    'Regra número dois: o pote de sorvete no congelador não contém sorvete. Contém feijão. Aceite isso e você será uma pessoa mais feliz.'
                )],
                ['O grupo da família', $p(
                    'O grupo da família tem três fases ao longo do dia. Das 6h às 8h: bom dia com flores, café e frases motivacionais. Das 8h às 18h: correntes, áudios de quatro minutos e alguém perguntando se aquilo é verdade. Das 18h em diante: fotos de comida.',
                    'Nunca saia do grupo. Sair do grupo é declaração de guerra. Silencie por um ano, como todo mundo.',
                    'Dica avançada: quando a tia perguntar "alguém sabe se isso é verdade?", não responda com um link. Responda com um coração. Ninguém briga com um coração.'
                )],
            ],
        ],
    ],

    // Publicações do feed (as enquetes têm até 4 opções)
    'posts' => [
        ['author' => 'marina', 'h' => 2, 'text' => 'Capítulo 3 de "A Cidade Sob as Marés" no ar! 🌊 Quem aí já desconfiava da menina dos sinos?', 'book' => 'cidade-mares',
            'likes' => ['camila', 'rafael', 'helena', 'gabriel', 'isabela', 'ana'],
            'comments' => [
                ['camila', 'EU SABIA que tinha a ver com a avó! Agora quero o capítulo 4 ontem 😭', [['marina', 'Calma que a avó ainda vai aprontar muito 👀']]],
                ['gabriel', 'A frase "quem desce, troca um fôlego por uma lembrança" me pegou demais.'],
            ]],
        ['author' => 'camila', 'h' => 5, 'text' => 'Meta de leitura de dezembro: terminar 4 livros do IHM antes do Natal. Aceito indicações! 📚',
            'poll' => ['Qual gênero eu leio primeiro?', ['Fantasia', 'Suspense', 'Romance', 'Poesia']],
            'votes' => ['marina' => 0, 'lucas' => 1, 'beatriz' => 2, 'rafael' => 3, 'isabela' => 3, 'thiago' => 1, 'ana' => 0],
            'likes' => ['marina', 'beatriz', 'ana'],
            'comments' => [
                ['lucas', 'Suspense, claro. Começa por "O Silêncio da Rua Augusta" 😏'],
                ['isabela', 'Lê "Cartas para Ninguém", é curtinho e lindo.', [['rafael', 'Obrigado, Isa 🥹']]],
            ]],
        ['author' => 'thiago', 'h' => 9, 'text' => 'Escrevi o capítulo 2 às 3 da manhã com a luz apagada. Não recomendo. Agora tô ouvindo rádio chiando em todo lugar.', 'book' => 'casa-estrada',
            'likes' => ['joao', 'lucas', 'camila', 'pedro'],
            'comments' => [['joao', 'Isso explica o clima do capítulo kkkk', [['thiago', 'Arte exige sacrifício (e terapia)']]]]],
        ['author' => 'rafael', 'h' => 14, 'text' => 'Às vezes um poema é só uma lista de coisas que a gente não conseguiu dizer a tempo.',
            'likes' => ['isabela', 'marina', 'beatriz', 'ana', 'camila', 'helena']],
        ['author' => 'joao', 'h' => 20, 'text' => 'Pergunta séria pra quem lê ficção científica:',
            'poll' => ['Uma IA que pede ajuda deveria ser ouvida?', ['Sim, sempre', 'Depende do pedido', 'Não, é armadilha', '']],
            'votes' => ['thiago' => 2, 'marina' => 1, 'lucas' => 2, 'camila' => 1, 'helena' => 0],
            'likes' => ['thiago', 'marina'],
            'comments' => [['helena', 'Se ela pede ajuda, já tem algo muito humano ali. Votei sim.']]],
        ['author' => 'beatriz', 'h' => 26, 'text' => 'Comecei "Depois da Chuva". É a história mais pessoal que já escrevi. Obrigada a quem leu o primeiro capítulo e me mandou mensagem 💛', 'book' => 'depois-chuva',
            'likes' => ['lucas', 'camila', 'rafael', 'isabela', 'marina'],
            'comments' => [['camila', 'Chorei com a lista da geladeira. Só isso.']]],
        ['author' => 'ana', 'h' => 31, 'text' => 'Hoje no ônibus um senhor ofereceu o lugar pra uma moça grávida. Ela agradeceu e disse que não estava grávida. Ninguém sabia onde olhar. Vai virar crônica.',
            'likes' => ['pedro', 'camila', 'rafael', 'marina', 'gabriel', 'helena', 'beatriz'],
            'comments' => [['pedro', 'O silêncio constrangedor mais longo da história do transporte público', [['ana', 'Durou TRÊS pontos, Pedro. Três.']]]]],
        ['author' => 'helena', 'h' => 40, 'text' => 'Novo ensaio publicado: "Escrever na beira do caderno". Sobre diários, cartas e a literatura que nasce nos intervalos.', 'book' => 'mulheres-brasil',
            'likes' => ['gabriel', 'marina', 'ana', 'isabela']],
        ['author' => 'gabriel', 'h' => 48, 'text' => 'Li o capítulo 2 dos Guardiões pra turma da minha prima (8 anos). Veredito: querem um guardião que "lembre de tudo, até das senhas". 😂', 'book' => 'guardioes-bosque',
            'likes' => ['helena', 'marina', 'pedro', 'ana'],
            'comments' => [['helena', 'Melhores leitores críticos que existem!']]],
        ['author' => 'lucas', 'h' => 55, 'text' => 'Rua Augusta, 3h da manhã, garoa. Fui "pesquisar ambientação" pro capítulo 3. Voltei com um resfriado e três ideias.',
            'poll' => ['Rita deve abrir o bilhete sozinha ou chamar a equipe?', ['Sozinha', 'Chamar a equipe', '', '']],
            'votes' => ['beatriz' => 0, 'thiago' => 0, 'camila' => 1, 'joao' => 0],
            'likes' => ['beatriz', 'thiago', 'joao'],
            'comments' => [['beatriz', 'Sozinha!!! Ela é a protagonista mais teimosa que eu já li e eu amo']]],
        ['author' => 'pedro', 'h' => 70, 'text' => 'Atualização: minha mãe leu o capítulo da gaveta de sacolas e ficou ofendida. Depois pediu uma sacola emprestada pra levar o livro impresso.', 'book' => 'caos-domestico',
            'likes' => ['ana', 'gabriel', 'thiago', 'camila', 'marina', 'rafael', 'lucas', 'helena'],
            'comments' => [['ana', 'Isso É o capítulo 3', [['pedro', 'Já tô escrevendo']]], ['thiago', 'O pote de sorvete com feijão é universal mesmo']]],
        ['author' => 'isabela', 'h' => 80, 'text' => 'Dica pra quem escreve poesia: leia em voz alta antes de publicar. O ouvido pega o que o olho deixa passar.',
            'likes' => ['rafael', 'beatriz', 'marina']],
        ['author' => 'marina', 'h' => 96, 'text' => 'Bastidores: a cidade submersa foi inspirada numa maré baixa que vi em Itaparica quando era criança. O mar sumiu e eu jurava que ia ver uma escada.',
            'likes' => ['camila', 'helena', 'rafael', 'joao', 'isabela'],
            'comments' => [['rafael', 'Isso é poesia pura, Marina.']]],
        ['author' => 'camila', 'h' => 110, 'text' => 'Terminei "Verão em Paraty" e agora preciso de um minuto (ou de uma viagem pra Paraty).', 'book' => 'verao-paraty',
            'likes' => ['beatriz', 'marina', 'isabela'],
            'comments' => [['beatriz', 'Pode ir, mas cuidado com as pedras do centro 😅']]],
        ['author' => 'joao', 'h' => 130, 'text' => 'Escrever distopia em 2026 é difícil: a realidade fica copiando as minhas ideias antes de eu publicar.',
            'likes' => ['thiago', 'lucas', 'pedro', 'marina']],
        ['author' => 'helena', 'h' => 150, 'text' => 'Quais escritoras brasileiras vocês gostariam de ver nos próximos ensaios?',
            'poll' => ['Próximo ensaio', ['Romancistas do século XIX', 'Poetas modernistas', 'Cronistas', 'Autoras contemporâneas']],
            'votes' => ['gabriel' => 3, 'marina' => 1, 'ana' => 2, 'isabela' => 1, 'rafael' => 1, 'camila' => 3],
            'likes' => ['ana', 'gabriel']],
    ],

    // Comentários nos livros: [livro => [[autor, texto, respostas?]]]
    'book_comments' => [
        'cidade-mares' => [
            ['camila', 'Que começo!!! A escada descendo pro mar é uma imagem que não sai da minha cabeça.', [['marina', 'Fico muito feliz que tenha funcionado 💙']]],
            ['helena', 'A prosa é muito delicada. Lembra os contos de tradição oral do litoral.'],
            ['joao', 'Achei que era fantasia leve e de repente "troca um fôlego por uma lembrança". Tensão total.'],
        ],
        'cartas-ninguem' => [
            ['isabela', '"Todo menino merece um país que ninguém mais consegue ver." Vou levar essa frase pra vida.', [['rafael', 'Ela é sua agora ✉️']]],
            ['beatriz', 'O guarda-chuva amarelo me destruiu.'],
        ],
        'silencio-augusta' => [
            ['beatriz', 'O violino ainda vibrando no chão... arrepiei.', [['lucas', 'Era exatamente esse efeito que eu queria 😈']]],
            ['thiago', 'Noir paulistano é tudo que eu precisava.'],
        ],
        'verao-paraty' => [['camila', 'O bilhete embaixo da xícara!!! Gente!!!'], ['isabela', 'Muito bem escrito, dá pra sentir o calor da cidade.']],
        'protocolo-aurora' => [['thiago', 'A última frase do capítulo 2 é de deixar qualquer um sem dormir.', [['joao', 'Missão cumprida então']]]],
        'casa-estrada' => [['joao', 'Li de noite. Erro meu.'], ['lucas', 'A letra de criança atrás do quadro... muito bom.']],
        'cronicas-onibus' => [['pedro', 'Ninguém gosta das verdes. Fato científico.', [['ana', 'Um consenso nacional']]], ['rafael', 'A do rapaz da farmácia é linda e triste ao mesmo tempo.']],
        'guardioes-bosque' => [['helena', 'Perfeito pra ler com crianças. Os nomes são ótimos!']],
        'mulheres-brasil' => [['ana', 'Que projeto necessário. Já estou fazendo minha lista de leituras.']],
        'caos-domestico' => [['ana', 'Ri alto no trabalho. Obrigada por isso.'], ['gabriel', 'Mandei pro grupo da família. Silenciaram o grupo.', [['pedro', 'Fase 3 atingida']]]],
    ],

    // Curtidas e favoritos em livros
    'book_likes' => [
        'cidade-mares' => ['camila', 'rafael', 'helena', 'joao', 'gabriel', 'isabela', 'ana', 'beatriz', 'lucas'],
        'cartas-ninguem' => ['isabela', 'beatriz', 'marina', 'ana', 'camila', 'helena'],
        'silencio-augusta' => ['beatriz', 'thiago', 'camila', 'joao', 'marina'],
        'relojoeiro-ouro-preto' => ['beatriz', 'helena', 'camila'],
        'verao-paraty' => ['camila', 'isabela', 'rafael', 'marina', 'lucas'],
        'depois-chuva' => ['camila', 'lucas'],
        'protocolo-aurora' => ['thiago', 'lucas', 'marina', 'camila'],
        'casa-estrada' => ['joao', 'lucas', 'camila', 'pedro'],
        'cronicas-onibus' => ['pedro', 'rafael', 'camila', 'marina', 'helena', 'gabriel'],
        'guardioes-bosque' => ['helena', 'marina', 'pedro'],
        'mulheres-brasil' => ['ana', 'gabriel', 'marina', 'isabela'],
        'caos-domestico' => ['ana', 'gabriel', 'thiago', 'camila', 'marina', 'rafael', 'lucas'],
    ],
    'favorites' => [
        'camila' => ['cidade-mares', 'verao-paraty', 'silencio-augusta', 'cartas-ninguem', 'cronicas-onibus'],
        'isabela' => ['cartas-ninguem', 'verao-paraty'],
        'rafael' => ['cidade-mares', 'cronicas-onibus'],
        'beatriz' => ['silencio-augusta', 'cartas-ninguem'],
        'thiago' => ['protocolo-aurora'],
        'joao' => ['casa-estrada', 'cidade-mares'],
        'helena' => ['guardioes-bosque', 'cidade-mares'],
        'ana' => ['caos-domestico', 'mulheres-brasil'],
        'gabriel' => ['mulheres-brasil', 'caos-domestico'],
        'pedro' => ['cronicas-onibus'],
        'marina' => ['cartas-ninguem', 'mulheres-brasil'],
        'lucas' => ['verao-paraty'],
    ],
    // Visualizações aproximadas (leitores além dos de teste)
    'views' => [
        'cidade-mares' => 342, 'cartas-ninguem' => 198, 'silencio-augusta' => 251, 'relojoeiro-ouro-preto' => 120,
        'verao-paraty' => 287, 'depois-chuva' => 64, 'protocolo-aurora' => 176, 'casa-estrada' => 143,
        'cronicas-onibus' => 209, 'guardioes-bosque' => 97, 'mulheres-brasil' => 131, 'caos-domestico' => 265,
    ],

    // Conversas privadas entre amigos (seguem-se mutuamente): [de, para, texto, h]
    'chats' => [
        ['camila', 'marina', 'Marinaaa, li o capítulo 3 agora. Preciso saber: a menina dos sinos é do bem?', 3],
        ['marina', 'camila', 'Hahaha não posso dar spoiler 🤐', 2.9],
        ['camila', 'marina', 'Só um sim ou não!', 2.8],
        ['marina', 'camila', 'Digamos que ela guardou a casa por um motivo... 👀', 2.7],
        ['camila', 'marina', 'ISSO NÃO É RESPOSTA 😭', 2.6],
        ['rafael', 'isabela', 'Obrigado pela indicação no post da Camila, Isa.', 15],
        ['isabela', 'rafael', 'Imagina! Você tá escrevendo algo novo?', 14.5],
        ['rafael', 'isabela', 'Umas cartas para cidades. Começando por Salvador.', 14],
        ['lucas', 'beatriz', 'Vi seu voto na enquete. Você realmente quer ver a Rita se ferrar sozinha né', 50],
        ['beatriz', 'lucas', 'Quero ver ela resolvendo sozinha, é diferente kkkk', 49],
        ['joao', 'thiago', 'Bora fazer um conto juntos? Terror + ficção científica', 30],
        ['thiago', 'joao', 'Uma IA assombrada? Tô dentro', 29],
        ['ana', 'pedro', 'Seu capítulo da gaveta viralizou no grupo da minha família', 66],
        ['pedro', 'ana', 'Finalmente meu público-alvo', 65],
        ['gabriel', 'helena', 'Helena, posso usar uma citação do seu ensaio numa oficina de escrita com adolescentes?', 45],
        ['helena', 'gabriel', 'Claro! Fico honrada. Depois me conta como foi.', 44],
        ['marina', 'rafael', 'Seu post de ontem virou epígrafe do meu próximo capítulo, se você deixar 🥹', 12],
        ['beatriz', 'camila', 'Obrigada por ler Depois da Chuva tão rápido ❤️', 25],
    ],
];
