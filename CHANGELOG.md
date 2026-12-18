# O que mudou

## Dezembro de 2026: nota a prazo vai para a aba Empresas do Fin Pro

- A nota paga **A prazo** (ou a parte a prazo de uma nota paga em mais de uma forma) vai sozinha para o Fin Pro e entra no fechamento do cliente, na aba **Empresas**, com o material, a quantidade, o valor, a NF, o pedido e o PDF.
- Cliente que ainda não está cadastrado em Empresas é cadastrado sozinho (com o CNPJ, se a ordem tiver).
- A mesma NF não entra duas vezes. Nota corrigida na Operações atualiza a linha enquanto nada foi recebido. Nota já lançada pelo bot ou à mão, ou com algum recebimento, fica como está.
- As notas a prazo lançadas **antes** desta versão não vão sozinhas. Se quiser alguma no fechamento, use **Reenviar ao Fin Pro** na ficha.

### Ao publicar esta versão
1. Primeiro toque em **Implantar** no Fin Pro ("fin"). Sem ele, o Fin Pro recusa a nota a prazo e a ficha mostra "Esperando envio ao Fin Pro" até ele ser implantado.
2. Depois toque em **Implantar** na Operações ("operacoes"). Pode ser com o turno rodando. O banco não muda, e os tablets não precisam de app novo.
3. Pode parar de mandar as notas a prazo para o bot do Telegram. Ele continua servindo para cheques e comprovantes.

## Dezembro de 2026: baixar do estoque as notas de fora do sistema (XML)

- Na tela do **Estoque**, o administrativo escolhe os XMLs de várias notas de uma vez (até 300), confere a lista e confirma: o material com estoque de cada nota sai da pilha, na data da emissão.
- A lista mostra por que uma nota não baixa: repetida, já baixada, já está no sistema como ordem, unidade que não é t nem m³ ou material sem estoque.
- Em **Notas baixadas**, **Desfazer** devolve o material à pilha.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a lista das notas baixadas.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Dezembro de 2026: carga do Estoque ou da Bica

- Ao iniciar a carga de um material com estoque (Brita 01, Pedrisco...), o operador escolhe **Iniciar na Bica** ou **Iniciar no Estoque**, no pátio ou na tela de iniciar.
- A carga do Estoque, quando finalizada, sai da pilha sozinha: a quantidade da nota (ou da viagem, no fracionado). Nota em toneladas vira m³ pela densidade de 1,45 t/m³.
- O Estoque mostra o que entrou e o que saiu hoje. A ficha da ordem mostra de onde a carga saiu. Carga cancelada depois de sair volta para a pilha.
- Material sem estoque continua com o botão **Iniciar carregamento** (sai da bica).

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar da origem da carga; as cargas antigas contam como bica e não mexem no estoque.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Dezembro de 2026: anexo nos problemas das máquinas

- Na ficha da máquina, em **Registrar problema**, entrou o campo **Anexo (opcional)**: o PDF ou a foto da NF ou de uma anotação. O texto do problema continua como antes.
- O problema com anexo mostra **Ver o anexo**, que abre o PDF ou a foto, também depois de resolvido.
- Num problema aberto, **Anexar PDF ou foto** guarda o arquivo depois (por exemplo, quando a NF do conserto chega), e **Trocar o anexo** substitui.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar do anexo; os problemas antigos ficam sem anexo.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Dezembro de 2026: relatório do horímetro por dia, semana e mês

- Em **Manutenção**, o botão **Relatório do horímetro** mostra qualquer dia, semana (segunda a domingo) ou mês: as horas de cada máquina, as horas de cada pessoa e todos os turnos, com o horímetro de entrada e de saída, o horário e como a máquina ficou.
- Vale para tudo o que já foi gravado: os turnos antigos também aparecem.
- Na aba **Período**, escolha **De** e **Até** (por exemplo, de 15/01/2022 a 15/05/2022), até 1 ano por vez.
- Em **Equipamentos**, marque só as máquinas que quer ver: uma pá, a escavadeira, alguns caminhões... Sem nenhuma marcada, aparecem todas.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco não muda.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Dezembro de 2026: outras atividades da escavadeira (abertura de estrada...)

- Na tela da escavadeira, na Lavra, embaixo de **Iniciar limpeza da lavra**, entrou **Outra atividade**: **Abertura de estrada** ou **Outra**, em que o operador escreve qual é.
- Funciona igual à limpeza: os motoristas, o Painel e o Monitor veem o que a escavadeira está fazendo, e a espera dos caminhões nesse tempo não pesa no tempo médio do Pusch. O total do dia aparece como **Limpeza e outras**.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar do nome da atividade; as limpezas antigas continuam como "Limpeza da lavra".
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Dezembro de 2026: nota com mais de um material, cada material numa viagem

- Quando a nota tem dois materiais (ou mais) e o caminhão leva **cada material numa viagem**, marque **Carregamento fracionado** junto com os materiais. Antes, o sistema não deixava.
- A viagem 1 leva só o primeiro material. O operador finaliza sem digitar a quantidade (o material sai inteiro), e a viagem do próximo material fica em **Saldo a buscar** até o cliente voltar.
- A nota, o valor e o envio ao Fin Pro continuam uma vez só, com todos os materiais. A ficha mostra os materiais da nota e qual viagem levou cada um.
- Nessa nota não dá para corrigir a quantidade carregada nem cancelar uma viagem que já saiu.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco não muda.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.
## Dezembro de 2026: nota em dinheiro vai para o caixa do Fin Pro

- A nota paga em **Dinheiro** (ou a parte em dinheiro de uma nota paga em mais de uma forma) passa a ir sozinha para o Fin Pro, como já acontecia com Pix e Transferência. Lá ela vira uma **Venda no caixa**.
- A nota em dinheiro precisa do valor. Sem ele, a ficha mostra o motivo, e a nota vai quando o valor for preenchido.
- As notas em dinheiro lançadas antes desta versão não vão sozinhas. Se quiser alguma no caixa, abra a ficha e toque em **Reenviar ao Fin Pro**.

### Ao publicar esta versão
1. **Confira que o Fin Pro já está com o controle do caixa** (versão de 10/12/2026). Se não estiver, toque em **Implantar** no serviço "fin" primeiro.
2. Depois, toque em **Implantar** na Operações ("operacoes"). Pode ser com o turno rodando. O banco não muda e os tablets não precisam de app novo.

## Novembro de 2026: PDF da nota no modelo novo (IBS/CBS)

- O PDF da nota mudou de desenho com a reforma tributária (colunas de IBS/CBS). O sistema voltou a achar o material, a quantidade e a unidade nesse PDF, inclusive quando o quadro do produto sai em escada e com pontilhado (como na nota 7302). As notas no modelo antigo continuam sendo lidas.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco não muda.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Outubro de 2026: venda com empenho (nota emitida depois)

- Para a venda com empenho (a prefeitura manda o empenho, a carga sai e a nota é emitida um ou dois dias depois), marque **Nota fiscal sai depois (empenho)** na Nova ordem. O número da nota fica opcional, a forma de pagamento já vem como Transferência, e dá para anexar o **PDF ou a foto do empenho**.
- A ordem é liberada e carregada normalmente. A fila e o tablet mostram "NF a emitir (empenho)".
- A ficha mostra **Aguardando nota fiscal**. Quando a nota chegar, leia o PDF ou o XML ali mesmo (ou preencha à mão), toque em +15 ou +30 dias para o pagamento previsto e em **Lançar a nota fiscal**.
- O **Painel** lista as vendas que ainda esperam a nota, para ninguém esquecer.
- O vendido conta no dia da nota. A nota só vai para o Fin Pro depois de lançada, e lá aparece como A prazo.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar do empenho; as ordens que já existem não mudam.
2. No Easypanel, toque em **Implantar** só na Operações ("operacoes"). O Fin Pro não muda. Os tablets não precisam de app novo.

## Outubro de 2026: venda paga depois (prefeitura)

- Para a venda paga depois (a prefeitura paga por transferência em 15 ou 30 dias), a ordem tem o campo **Pagamento previsto para**. Os botões **+15 dias** e **+30 dias** contam a partir do dia da nota. Vazio quer dizer pago na hora, como sempre.
- Lendo o XML, "Depósito bancário" vira **Transferência (TED/DOC)**, e o vencimento da nota preenche o dia previsto.
- A ficha mostra o dia previsto. Para corrigir, use o quadro do valor na ficha. O Monitor continua contando a venda no dia da nota.
- No Fin Pro, a nota aparece como **A prazo** até o dia previsto, separada das que deveriam ter sido pagas na hora. Passado o dia sem pagamento, aparece como **Atrasada**, com a contagem no alto da tela.

### Ao publicar esta versão
1. **Publique antes o Fin Pro** (serviço "fin"), que entende o dia previsto. Depois, a Operações.
2. Pode publicar com o turno rodando. O banco ganha sozinho o lugar do dia previsto; as notas que já existem continuam como pagas na hora.
3. No Easypanel, toque em **Implantar** nos dois serviços. Os tablets não precisam de app novo.

## Outubro de 2026: nota paga em mais de uma forma

- A nota pode ser paga em **mais de uma forma** (até 4), com o valor de cada uma: por exemplo, Pix R$ 1.000,00 e Cartão R$ 905,60. No formulário, toque em **+ Outra forma de pagamento**. A soma precisa bater com o valor da nota. Lendo o XML, as formas e os valores já vêm preenchidos.
- A ficha mostra todas as formas, e o Monitor da TV conta cada parte do vendido na sua forma.
- A nota com alguma parte em Pix ou Transferência vai para o Fin Pro com as partes. Lá, só a parte em Pix ou Transferência espera o comprovante, e dá para guardar a foto do comprovante do cartão.

### Ao publicar esta versão
1. **Publique antes o Fin Pro** (serviço "fin"), que entende as partes do pagamento. Depois, a Operações.
2. Pode publicar com o turno rodando. O banco ganha sozinho o lugar das formas; as notas que já existem continuam com uma forma.
3. No Easypanel, toque em **Implantar** nos dois serviços. Os tablets não precisam de app novo.

## Outubro de 2026: carga com mais de um material

- A ordem aceita **mais de um material na mesma carga** (até 5), cada um com a sua quantidade: no formulário, toque em **+ Outro material nesta carga**. **Ler a nota fiscal** já preenche todos os materiais da nota.
- A carga com mais de um material sai inteira, numa viagem só (não pode ser fracionada). O operador da pá vê todos os materiais no cartão e inicia e finaliza uma vez só.
- A ficha, a fila, o Controle, o Monitor da TV e "Meus trabalhos" mostram todos os materiais. O Controle soma as quantidades. A nota vai ao Fin Pro com os materiais juntos.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar dos outros materiais; as ordens que já existem continuam com um material.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.

## Outubro de 2026: troca registrada pelo operador, avisos de manutenção e várias fotos na peça

- O **operador registra a troca** (óleo, filtros...) no tablet, em **Manutenção**, na máquina que está com ele. Na primeira vez de cada serviço, ele diz de quantas em quantas horas é a troca; depois é só escolher na lista. A troca fica com o horímetro atual da máquina.
- **Avisos de manutenção** quando faltam **100, 50, 25 e 8 horas**: aparecem no tablet de quem está com a máquina e no **Painel** do administrativo, mais fortes conforme as horas acabam (amarelo, laranja, vermelho). Não aparecem na TV. Antes, o selo "Próxima" só aparecia com 50 h.
- Cada **peça** pode ter **até 5 fotos** (por exemplo, a peça e a etiqueta com o código). Dá para apagar uma foto sozinha. O link do pedido para o Compras mostra todas. As fotos que as peças já tinham continuam lá.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar das fotos das peças, e a foto de cada peça passa para lá.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.

## Outubro de 2026: garagem, médias do pátio, troca de nome e CNPJ com letras

- Na lavra, o caminhão que foi **para a garagem** no britador não aparece mais como "Chegou" para a escavadeira.
- No relatório do pátio, a **ordem liberada num dia e carregada no outro** fica fora das médias de fila e de ciclo, como já acontece na lavra. A espera da noite não aumenta mais a média.
- **Trocar o nome de uma pessoa** agora leva junto também as entradas do estoque, as britagens terminadas por ela, os pedidos de peças e a entrada e saída da oficina. Trocar o nome também não mexe mais nos tempos das viagens da lavra.
- O campo **CNPJ/CPF do cliente** aceita o **CNPJ novo com letras** (ex.: 12.ABC.345/01DE-35), que a Receita começou a dar em julho de 2026. Antes ele era recusado, e na leitura da nota o número sumia.
- A **planilha antiga do estoque** entra uma vez só. Mesmo que o estoque seja zerado depois, ela não volta.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco não muda.
2. Publique junto a versão do Fin Pro que aceita o CNPJ com letras. Sem ela, uma nota com esse CNPJ não chega ao Fin Pro.
3. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.

## Outubro de 2026: quantidade com ponto e cancelamento no fracionado

- Na quantidade da ordem e no que foi carregado, **"1.500" agora é mil e quinhentos**. Antes virava 1,5 t sem aviso. Vírgula ou ponto com até 2 casas continuam valendo ("2,5" ou "2.5"); com mais casas, o sistema pede para corrigir em vez de arredondar escondido.
- Ao **cancelar uma viagem do fracionado que já saiu**, o que ela levou volta para o saldo da nota: a viagem em **Saldo a buscar** é ajustada, ou criada se não houver. Antes o saldo ficava errado e a nota podia aparecer como entregue.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco não muda.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.

## Outubro de 2026: CNPJ/CPF do cliente

- **Ler a nota fiscal** agora lê também o CNPJ ou CPF do cliente, no PDF e no XML. Se a nota não trouxer (ou os números não conferirem), a tela avisa.
- O formulário da ordem tem o campo **CNPJ/CPF do cliente**, para conferir ou corrigir. Pode digitar com ou sem pontos; número errado é recusado, e em branco também vale. A ficha mostra o número com pontos.
- O CNPJ/CPF vai junto com a nota para o Fin Pro.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho o lugar do CNPJ/CPF; as ordens antigas ficam sem ele.
2. Publique antes (ou junto) a versão do Fin Pro que recebe o CNPJ/CPF.
3. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.
4. Para mandar o CNPJ/CPF de uma nota Pix antiga, preencha na ficha e salve, ou toque em **Reenviar ao Fin Pro**.

## Outubro de 2026: notas por transferência vão para o Fin Pro

- Forma de pagamento nova: **Transferência (TED/DOC)**. No XML da nota, a transferência bancária já vem marcada.
- O PDF lido em **Ler a nota fiscal** fica guardado com a ordem. Na ficha, o link **PDF da nota** abre o arquivo.
- As notas pagas por **Pix** ou **Transferência** vão sozinhas para o Fin Pro ao lançar, ao corrigir a forma na ficha e pelo botão **Reenviar ao Fin Pro**. A ficha mostra se foi enviada ou o motivo da espera; se o Fin Pro não responder, o sistema tenta de novo enquanto o Monitor ou o Painel estiverem abertos.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a fila de envio e o lugar do PDF da nota.
2. No Easypanel, em **Ambiente**, acrescente `FINPRO_URL` (endereço do Fin Pro) e `FINPRO_TOKEN` (a mesma senha da `OPERACOES_TOKEN` do Fin Pro). Sem as duas, nada é enviado e a ficha diz "Fin Pro não configurado".
3. Toque em **Implantar**. Os tablets não precisam de app novo.
4. Só vão as notas lançadas ou corrigidas depois da publicação. Uma nota Pix antiga pode ser mandada pelo botão **Reenviar ao Fin Pro** na ficha.

## Outubro de 2026: previsão de vencimento da manutenção

- Em cada serviço de manutenção (troca de óleo, graxa...), a **Manutenção** e a ficha da máquina mostram o dia em que ele deve vencer: "vence por volta de quinta, 30/10". A conta usa a média de horas que a máquina trabalhou por dia nos turnos dos últimos 14 dias. Máquina sem turno nesse período fica sem previsão; serviço vencido continua com o selo **Vencida**.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.

## Outubro de 2026: máquina na oficina e ordem de serviço

- Na ficha de cada máquina, **Mandar para a oficina** com o motivo (e, se quiser, o problema avisado). Enquanto estiver na oficina, ninguém consegue assumir a máquina nem começar carga ou viagem com ela.
- **Liberar da oficina** grava a ordem de serviço: o que foi feito, quem fez, o pedido de peças, o custo e quanto tempo a máquina ficou parada. O problema ligado fica resolvido.
- A ficha e a Manutenção mostram o selo **Na oficina** e a **disponibilidade no mês**. O Monitor da TV mostra a pá na oficina no quadro dela e a escavadeira ou o caminhão num selo vermelho ao lado de "Máquinas em uso", na lavra.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a tabela da oficina.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.
3. A disponibilidade começa a contar a partir das máquinas mandadas para a oficina depois da publicação.

## Outubro de 2026: peças das máquinas e pedido ao Compras

- **Peças** na ficha de cada máquina: função, marca, código, quantidade e foto. Cada peça mostra a última troca (dia e horímetro).
- **Novo pedido de peças**: marque as peças, escolha com qual operador confirmou e toque em **Enviar para o Compras**. O WhatsApp abre com a mensagem pronta e um link com as fotos, que o Compras abre sem senha.
- O pedido fica no histórico como **Enviado**, **Trocado** ou **Cancelado**. Lista de todos em **Manutenção → Pedidos de peças**.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho as tabelas das peças e dos pedidos.
2. No Easypanel, toque em **Implantar**. Os tablets não precisam de app novo.
3. Cadastre as peças de cada máquina na ficha (Cadastros → a máquina → Peças).

## Outubro de 2026: Monitor sem as distâncias da estrada

- **Monitor**: saiu o quadro "Ida até o britador / Retorno até a lavra" (quilômetros). A pista mostra a ida e a volta sempre do mesmo tamanho.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar**.

## Outubro de 2026: máquina em uso em verde no Monitor

- **Monitor da TV**: a máquina que está sendo usada agora fica **verde**:
  - a pá carregando, no pátio;
  - a escavadeira carregando ou limpando a lavra;
  - o caminhão em viagem.
- As pás carregadeiras saíram da lista "Máquinas em uso" da lavra: aparecem só na coluna do pátio.
- **Vendido hoje** com o valor completo, com centavos (R$ 126.230,75), no total e em cada forma de pagamento. Antes arredondava para "R$ 126 mil".
- **Estoque**: a planilha antiga entra sozinha no primeiro acesso depois de publicar (veja os passos do estoque abaixo).

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar**. A TV muda sozinha em alguns segundos.

## Outubro de 2026: Monitor novo, Britador Secundário e forma de pagamento

- **Monitor da TV** redesenhado para quem olha de fora:
  - três números no topo: entregue aos clientes, viagens ao britador primário e **vendido hoje por forma de pagamento**;
  - três colunas: **Clientes · Pátio**, **Lavra → Britador Primário** e **Britador Secundário**;
  - os problemas das máquinas aparecem dentro da coluna de cada parte (sai a faixa vermelha do topo);
  - a lavra mostra as **máquinas em uso**, e os caminhões deslizam pela pista;
  - os gráficos por hora viraram uma frase no rodapé ("Melhor hora do pátio...");
  - o vendido agora aparece sempre: a opção de esconder saiu.
- **Britador secundário**: função nova no cadastro de Pessoas ("Operador do britador secundário"), com tela própria no tablet: iniciar a britagem, avisar problema (parou ou não), marcar resolvido e terminar.
- **Forma de pagamento da nota**: campo novo ao lançar a ordem (Pix, Dinheiro, Cartão, Cheque, Boleto, A prazo). É obrigatório para liberar. Pelo XML vem preenchido; pelo PDF, escolha na hora. Corrige-se no quadro do valor da ficha.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho as tabelas do britador e os campos novos.
2. No Easypanel, toque em **Implantar** se não começar sozinho. Os tablets não precisam de app novo.
3. Em **Pessoas**, cadastre o operador do britador secundário marcando só a função **Operador do britador secundário**.
4. As ordens que estão **aguardando autorização** na hora da publicação precisam da forma de pagamento antes de liberar: abra a ordem, escolha a forma e salve. As já liberadas continuam na fila normalmente.
5. Na TV, o Monitor muda sozinho em até 8 segundos (ou recarregue a página).

## Outubro de 2026: estoque das pilhas

- **Estoque** (Brita 01, Pedrisco...): substitui a planilha. O operador da pá toca em **Estoque** no pátio, escolhe o material, digita quantas conchas colocou na pilha e toca em **Lançar no estoque**. A pá é a do turno, e o sistema faz a conta: conchas × concha da pá = m³, e m³ × 1,45 = toneladas.
- A tela mostra o total de cada pilha em m³, toneladas e conchas, o que entrou hoje e os últimos lançamentos. O administrativo vê o estoque no menu **Estoque**.
- Só o administrativo corrige ou apaga um lançamento (**Corrigir**, na lista). Ele também pode lançar com data passada, escolhendo a pá.
- **Cadastros**: a pá ganha o campo **Concha** (m³) e o material ganha **Tem estoque**. Só os materiais marcados aparecem para o operador. Mudar a concha depois não altera o que já foi lançado.
- O estoque só soma o que entra. Os carregamentos dos clientes saem da bica e não descontam nada.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a tabela do estoque e os dois campos novos.
2. No Easypanel, toque em **Implantar** se não começar sozinho. Os tablets não precisam de app novo.
3. **A planilha entra sozinha** no primeiro acesso depois de publicar, dia por dia (de "até 05/10" a 21/10), com a concha da 656 em 3,3 m³ e a Brita 01 e o Pedrisco marcados com estoque. O total fica em 2.112 m³ de Brita 01 e 1.155 m³ de Pedrisco. Isso só acontece se o cadastro tiver uma pá com "656" no nome e os materiais "Brita 01" (ou "Brita 1") e "Pedrisco", e se o estoque ainda estiver vazio.
4. Confira em **Estoque**. Se os totais não aparecerem, os nomes do cadastro são outros: preencha a concha da 656 e marque **Tem estoque** nos dois materiais, e lance a planilha à mão (Brita 01 com 640 conchas e Pedrisco com 350, pá 656, data de 21/10/2026).
5. Se a planilha recebeu lançamentos depois de 21/10, lance esses no **Estoque**.

## Outubro de 2026: iniciar a carga com um toque

- **Tablet do pátio**: um toque em **Iniciar carregamento** no cartão já inicia a carga com a pá do turno. Antes abria uma segunda tela com outro botão "Iniciar carregamento". Se a carga foi cancelada ou já começou com outra pá nesse meio-tempo, o tablet mostra o motivo e o botão **Voltar ao pátio**.
- O administrativo continua passando pela tela de iniciar, onde escolhe o operador e a pá.
- A tela de iniciar não repete mais a mesma mensagem de erro duas vezes.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar** se não começar sozinho. Os tablets não precisam de app novo.

## Outubro de 2026: Monitor, banco e app 1.2

- **Monitor da TV**: a tela cheia fica guardada no aparelho e volta sozinha depois da recarga das 3h (antes a TV voltava com o menu). Numa TV pequena, os problemas ocupam uma linha só, as limpezas das duas escavadeiras viram uma linha, as pás ficam lado a lado e a fila do pátio aparece. O "+ N na fila" não corta mais a última linha.
- **Som no tablet sem o app**: tenta tocar logo ao abrir o pátio (o Chrome deixa quando a pessoa tocou na tela anterior) e tem um segundo jeito de tocar.
- **Banco**: a marca da versão do banco fica no próprio banco (tabela `schema_versao`), não num arquivo do servidor. Banco novo ou zerado é montado de novo sozinho. O `/health` confere uma tabela do sistema, não só a conexão.
- **App 1.2**: no app, o campo **Ler a nota fiscal** abre os arquivos (PDF ou XML); antes só mostrava fotos.
- **Revisão final** (segurança e um dia de trabalho simulado): só quem iniciou a carga finaliza, também na gravação; a correção da quantidade não passa do total da nota nem mexe numa viagem que começou a carregar; a limpeza da lavra lê só o período do relatório (a TV não fica mais lenta com o tempo); o recado escrito logo embaixo da linha do sistema aparece no tablet; a viagem que volta para Saldo a buscar avisa o tablet ("Carga tirada da fila"); a TV de toque volta à tela toda no primeiro toque; viagem encerrada durante a carga não estica o tempo de carga da escavadeira.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a tabela `schema_versao`.
2. No Easypanel, toque em **Implantar** se não começar sozinho.
3. Atualize o app nos tablets onde o administrativo lê nota fiscal: abra `/app`, **Baixar o app** e instale por cima. Nos outros tablets a 1.1 continua funcionando.
4. Na TV: abra o Monitor e toque em **Tela cheia** uma vez; daí em diante ela volta sozinha.

## Outubro de 2026: revisão do pátio e do fracionado

- **Corrigir a quantidade carregada** na ficha de uma viagem finalizada (operador digitou errado ou esqueceram de marcar fracionado). O saldo da nota é refeito sozinho.
- **Encerrar saldo** também na viagem 1 e no Controle de carga. A viagem 1 não se cancela mais com saldo aberto (a nota sumia do vendido e o saldo ficava solto).
- **Cliente não veio**: a viagem liberada volta para Saldo a buscar sem ser cancelada.
- **Nota do PDF sem hora**: conta no vendido do dia da emissão (antes contava no dia do lançamento).
- **Tablet do pátio**: o cartão mostra a observação do administrativo; o aviso de carga alterada diz o que era antes; o **Ciente** fica sempre à vista; só quem iniciou a carga finaliza; **Enviadas hoje** e **Meus trabalhos** mostram o que saiu de verdade.
- **Correção perdida**: se a pá começa a carregar com o formulário de correção aberto, a tela avisa que nada foi alterado (antes dizia "Ordem atualizada").
- **Leitura da nota**: linhas do mesmo material em unidades diferentes não se somam; unidade desconhecida fica em branco para escolher.
- A viagem do fracionado liberada entra no fim da fila do pátio, não no começo.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a coluna `nf_emitida_data` em `fila_carregamentos` (preenchida nas notas que já têm a hora).
2. No Easypanel, toque em **Implantar** se não começar sozinho.

## Outubro de 2026: revisão das máquinas

- **Encerrar viagem vira aviso**: o motivo Oficina já registra o problema do caminhão; nos outros motivos, a opção **É problema no caminhão** registra o que foi escrito (ex.: pneu furou). Aparece na hora no Painel, na Manutenção e na TV.
- **Problema já avisado**: ao soltar, "Teve problema" com o texto em branco vale quando o problema já está aberto (não precisa escrever de novo nem marcar "Tudo certo").
- **Entrada errada**: o operador corrige a própria entrada na tela de soltar e não fica mais preso no tablet.
- **Horímetro com ponto de milhar**: "12.350" passa a ser lido como 12.350 h (antes virava 12,4 h).

## Outubro de 2026: revisão do tempo médio do Pusch e da limpeza

- **Limpeza intercalada com cargas**: a limpeza não termina mais ao carregar um caminhão. A escavadeira carrega e volta a limpar; os minutos de carga não contam como limpeza. Termina no botão, ao soltar a escavadeira ou, se esquecida, no fim do dia. O administrativo pode terminar pelo Painel.
- **Tempo médio do Pusch**: viagem encerrada sem voltar, viagem que foi para a garagem e etapa que atravessa a noite ficam fora das médias de estrada, volta e ciclo (continuam na produção).
- **Monitor**: o caminhão que chegou no britador aparece voltando vazio (cinza) depois de 3 minutos; caminhões no mesmo ponto ficam lado a lado.
- Relatórios de dias antigos mantêm o desconto da limpeza.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho a coluna `garagem` em `ciclos_lavra`.
2. No Easypanel, toque em **Implantar** se não começar sozinho.

## Outubro de 2026: problemas e limpeza no Monitor da TV

- **Problemas nas máquinas no Monitor**: faixa vermelha com a máquina, o problema, quem avisou e quando (ex.: "ABC1D23 Pneu furou"). Some sozinha quando o problema é resolvido na ficha da máquina.
- **Limpeza no Monitor**: o quadro "Caminhões na lavra" fica amarelo com "Retro 1 em limpeza", além da faixa na área da lavra.
- Tempos abaixo de 1 minuto aparecem em segundos (antes aparecia "0 min").

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar** se não começar sozinho. A TV pega a versão nova sozinha às 3h, ou na hora se recarregar o Monitor.

## Outubro de 2026: aviso no tablet da pá e limpeza da lavra

**Aviso no tablet do pátio**: quando o administrativo libera uma carga nova, altera ou cancela uma carga, o tablet do operador toca, vibra e mostra um quadro grande com o cliente e a carga, que só some no **Ciente**. O som repete até 3 vezes enquanto ninguém confirma.

- **App 1.1**: o som e a vibração passam a vir do Android, sem precisar de toque na tela. Atualize o app nos tablets do pátio: abra `/app`, **Baixar o app** e instale por cima (não precisa desinstalar nem autorizar de novo).

**Limpeza da lavra**: o operador da escavadeira toca em **Iniciar limpeza da lavra** quando para de carregar para limpar. O Painel, o Monitor e a tela dos caminhões mostram a limpeza. A espera dos caminhões na fila durante a limpeza sai do tempo médio de fila e de ciclo e aparece à parte como **Limpeza**. A limpeza termina no botão, ao iniciar uma carga ou ao soltar a escavadeira.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho, no primeiro acesso, a tabela `lavra_limpezas`.
2. No Easypanel, toque em **Implantar** se não começar sozinho.
3. Atualize o app nos tablets do pátio para a versão 1.1 (em `/app`).

## Outubro de 2026: problemas das máquinas ao soltar

Ao soltar qualquer máquina (pá carregadeira, escavadeira ou caminhão), o operador responde **Como ficou a máquina?**: **Tudo certo** ou **Teve problema**, e aí escreve qual foi (por exemplo, "quebrou o ar-condicionado").

- O administrativo vê os problemas abertos no **Painel** (quadro **Problemas nas máquinas**), na **Manutenção** e na **ficha da máquina**, onde marca como resolvido ou registra um problema avisado por telefone.
- Quem vai pegar a máquina vê o problema aberto na hora de escolher. Quem vai soltar vê o que já foi avisado.
- Os turnos mostram se a pessoa entregou a máquina tudo certo ou avisou problema.
- **Liberar máquina** também aceita o problema.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho, no primeiro acesso, a tabela `maquina_problemas` e a coluna `maquina_ok` em `horimetro_turnos`. Os turnos antigos ficam sem essa marca.
2. No Easypanel, toque em **Implantar** se não começar sozinho.
3. Quem estiver com uma máquina na hora da publicação vai responder a pergunta nova ao soltar.

## Outubro de 2026: valor da nota já concluída e Monitor menor

- **Nota sem valor**: no **Controle de carga**, a nota sem valor tem o campo para digitar o valor e **Salvar**, mesmo com o carregamento concluído. Na ficha da ordem também (**Salvar valor**, e **Corrigir valor** se estiver errado). O valor entra no vendido do dia na hora.
- **Monitor**: o quadro "Vendido hoje" avisa quantas notas estão sem valor. Letras menores na página e um pouco menores na tela cheia, para caber mais da fila.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. No Easypanel, toque em **Implantar** se não começar sozinho.
3. Depois, em **Fila › Controle**, digite o valor das notas de hoje que estão sem valor.

## Outubro de 2026: carregamento fracionado, controle de carga e Monitor novo

**Carregamento fracionado**: para o cliente que leva a nota em várias viagens (3 viagens de 0,5 m³, por exemplo). Marque **Carregamento fracionado** ao lançar a ordem. A nota é lançada uma vez, com o total.

- O operador informa, ao finalizar, quanto foi carregado naquela viagem (nunca mais que o saldo da nota).
- O que falta vira a próxima viagem (CAR-012-2...), em **Saldo a buscar**. Quando o cliente volta, o administrativo toca em **Liberar viagem** e ela vai para a fila do pátio.
- **Encerrar saldo** cancela só o que faltava buscar.

**Controle de carga** (Fila › Controle, só administrativo): o vendido do dia em R$, o carregado do dia (t e m³), as notas com saldo a buscar e todas as notas do dia com a situação de cada uma. Dá para ver dias anteriores.

- **Valor da nota**: lido sozinho do XML e do PDF, ou digitado na ordem.
- **Vendido do dia**: soma das notas emitidas no dia, cada nota uma vez (fracionada também). Aparece também no Painel.

**Monitor da TV** refeito para ler de longe: poucos números e grandes, tempo de espera de cada cliente da fila (amarelo a partir de 30 min, vermelho a partir de 1 h), relógios que contam sozinhos, aviso quando a TV fica sem internet, e o vendido do dia em R$ só se marcar a opção naquele aparelho.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha sozinho, no primeiro acesso, as colunas do fracionado e do valor da nota em `fila_carregamentos` (`nf_valor`, `fracionado`, `ordem_principal_id`, `viagem`, `quantidade_carregada`) e a situação **Saldo a buscar**. As ordens que já existem continuam iguais.
2. No Easypanel, se a publicação não começar sozinha, toque em **Implantar**.
3. Na TV, abra o Monitor de novo e toque em **Tela cheia**.
4. As notas lançadas antes desta versão não têm valor: o Controle avisa quantas estão "sem valor". Se quiser, digite o valor na ordem.

## Outubro de 2026: lançar o carregamento pela nota fiscal

Na **Nova ordem** tem o quadro **Ler a nota fiscal**: escolha o **XML** ou o **PDF** da nota e toque em **Ler nota**. O sistema preenche cliente, pedido, número da nota, material, quantidade, unidade e a **hora em que a nota foi emitida**. É só conferir e lançar.

- A tela diz o que leu e avisa o que precisa de atenção: pedido que não está na nota, material que não está no cadastro, nota com mais de um material, unidade diferente de t, m³ e un.
- A mesma nota não é lançada duas vezes: a tela avisa ao ler, e o sistema não deixa salvar.
- O campo **Nota emitida em** também aparece para lançar ou corrigir à mão.
- A ficha da ordem mostra a hora da nota e quanto tempo depois dela o carregamento começou. A hora do carregamento continua vindo do pátio.
- Lançar sem nota, digitando, continua igual.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. O banco ganha duas colunas sozinho no primeiro acesso (`nf_emitida_em` e `nf_chave` em `fila_carregamentos`).
2. No Easypanel, a imagem nova instala o leitor de PDF (`poppler-utils`): a publicação demora um pouco mais desta vez.
3. Na Hostinger (hospedagem compartilhada) só o XML pode ser lido.

## Outubro de 2026: app Android do tablet

Os tablets Positivo não oferecem "Instalar app" no Chrome, então o sistema ganhou um **app Android** de verdade: ícone da Próspera na tela inicial, tela cheia, sem a barra do Chrome. As telas continuam vindo do sistema, então as melhorias chegam sozinhas, sem instalar o app de novo.

- **Baixar**: a página `/app` do sistema (por exemplo `https://operacoes.fabbiol.tech/app`) tem o botão **Baixar o app** e o passo a passo. Ela abre sem entrar no sistema.
- **Faixa nos tablets autorizados**: "Instale o app da Próspera neste tablet" agora leva para essa página (**Baixar o app**). Dentro do app a faixa não aparece.
- **Tela acesa**: dentro do app, quem mantém a tela acesa com máquina assumida é o próprio app.
- **Sem conexão**: o app mostra o aviso e tenta de novo a cada 10 segundos, também na primeira vez que abre.
- **Senhas**: o Android não oferece para guardar senhas digitadas no app.
- O código do app fica em `android/`, e o README explica como montar uma versão nova.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. Em cada tablet: abra `/app` no Chrome, baixe e instale o app, abra pelo ícone e **autorize o tablet de novo dentro do app** (Pessoas › Tablets).
3. Guarde o arquivo da chave do app (`prospera-app.jks`) e a senha dela num lugar seguro, fora do Git. Sem ela não dá para atualizar o app depois sem desinstalar.

## Outubro de 2026: entrada pela foto pede a senha

No tablet autorizado, tocar na foto não entra mais direto. A pessoa toca na foto dela, aparece a foto com o nome e o campo **Senha de (nome)**, e ela só entra com a senha dela (a mesma cadastrada em Pessoas). Assim ninguém entra no nome de outra pessoa.

- **Voltar · não sou (nome)** volta para as fotos, se tocou na foto errada.
- Senha errada avisa e continua na mesma pessoa. Cinco senhas erradas seguidas bloqueiam aquela pessoa por 15 minutos (o mesmo limite do usuário e senha).
- Quem entrou pela foto continua saindo sozinho se o tablet for revogado.
- O administrativo continua entrando com usuário e senha.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco. Quem já está dentro continua.
2. Combine a senha com cada pessoa da equipe (em Pessoas). Senhas de 4 números deixam a entrada rápida.
3. Em cada tablet, desligue no Chrome "Oferecer para salvar senhas" (o README mostra onde), para o tablet não guardar a senha de ninguém.

## Outubro de 2026: app do tablet

O sistema pode ser instalado no tablet como um app, com ícone da Próspera na tela inicial e tela cheia, sem a barra do Chrome. É o mesmo sistema: as mudanças chegam sozinhas, sem reinstalar. O passo a passo está no README, em "App do tablet".

- **Ícone e tela cheia**: nos tablets autorizados aparece a faixa "Instale o app da Próspera neste tablet", com o botão Instalar. "Agora não" esconde a faixa por 7 dias.
- **Tela acesa**: enquanto a pessoa está com uma máquina, a tela do tablet não apaga. Ao soltar a máquina, volta ao normal. O monitor da TV também fica aceso.
- **Tela "Sem conexão"**: se o Wi-Fi cai ou o sistema não responde, aparece um aviso da Próspera no lugar da página de erro do Chrome, e a tela volta sozinha quando o sinal volta. Nada fica guardado no tablet: as telas sempre vêm do sistema, com a situação de agora. Envio de formulário e atualização automática continuam indo direto ao sistema, como antes.
- **Travar o tablet no app**: guia da opção "Fixar app" do Android, no README.

### Ao publicar esta versão
1. Pode publicar com o turno rodando. Nada muda no banco.
2. O app só instala pelo endereço com https (o do Easypanel e o da Hostinger já são).
3. Depois de publicar, instale o app em cada tablet (uma vez) e, se quiser, fixe o app.

## Outubro de 2026: operador de pá e operador de escavadeira separados

Em Pessoas, a função deixou de ser "Motorista, Operador ou Ambos". Agora são três caixas para marcar uma ou mais: **Motorista**, **Operador de pá carregadeira** e **Operador de escavadeira hidráulica**.

- O operador de pá só vê e assume pá carregadeira, e abre o pátio.
- O operador de escavadeira só vê e assume escavadeira hidráulica, e abre a lavra para carregar os caminhões. Se não houver nenhuma pá cadastrada, ele também carrega no pátio com a escavadeira (como já era).
- No pátio, a lista de operadores do administrativo mostra só quem opera pá (ou só quem opera escavadeira, quando não há pá).
- "Retroescavadeira" passou a se chamar **Escavadeira hidráulica** em todas as telas, no cadastro de máquinas, no horímetro e no monitor da TV.

### Ao publicar esta versão
1. Quem hoje é "Operador" fica com as duas funções (pá e escavadeira), para ninguém perder acesso. Depois, em Pessoas, desmarque a função que a pessoa não faz.
2. O banco é atualizado sozinho no primeiro acesso (coluna nova `escavadeira` em `usuarios`). Pode publicar com o turno rodando.
3. Antes de tirar uma função de alguém, a pessoa precisa soltar a máquina daquela função (ou o administrativo liberar na ficha da máquina).

## Outubro de 2026: segunda leva de melhorias

Os itens que tinham ficado para a próxima leva. Cada item tem um commit próprio no Git com os detalhes.

### 1. Horímetro com conferência e correção
Uma leitura maior do que a máquina conseguiria rodar desde a última (horas passadas no relógio + 1 h de folga) é recusada, com a última leitura e a hora dela na mensagem. Assim um 12345 digitado no lugar de 1234,5 não trava a máquina. Na ficha da máquina, o administrativo anula uma leitura errada com um motivo; a leitura fica no histórico, riscada, e deixa de valer. Se a leitura anulada é a entrada de quem está com a máquina, dá para informar a leitura certa, e o turno da pessoa continua sendo somado. Um serviço de manutenção registrado sobre uma leitura anulada não trava o plano: o vencimento é recalculado e o serviço pode ser registrado de novo com o horímetro certo.

### 2. Quem está com cada máquina fica gravado no banco
A máquina assumida e o horímetro de entrada do turno ficam no banco, não mais só na sessão do tablet. A pessoa continua com a máquina se a sessão cair ou se entrar por outro tablet, e duas pessoas não pegam a mesma máquina. A tela de escolher máquina mostra quais estão com outras pessoas. Na ficha da máquina, o administrativo vê com quem ela está e pode **Liberar máquina** de quem foi embora sem soltar (com a leitura do painel, o turno da pessoa é gravado). O administrativo não inicia carga com máquina que está com outra pessoa, nem para um operador que está com outra máquina. Enquanto a máquina não for solta ou liberada, nem ela nem a pessoa que está com ela podem ser desativadas, e a pessoa não troca para uma função que não usa essa máquina.

### 3. Toneladas gravadas na viagem
A viagem guarda a capacidade do caminhão na hora em que sai carregado. Corrigir a capacidade no cadastro não muda mais a produção dos dias anteriores. Viagens de caminhão que estava sem capacidade passam a contar com a primeira capacidade preenchida e ficam com ela. A atualização do banco também ficou protegida na publicação: o código novo sempre cria as próprias colunas, mesmo que um pedido chegue no meio do envio dos arquivos.

### 4. Fotos leves
A foto enviada é reduzida no servidor (máquinas até 960 px, pessoas até 640 px, em JPG) e sai de pé mesmo tirada com o aparelho deitado. Fotos antigas grandes são reduzidas na primeira vez que alguém as abre. O tablet guarda as fotos por uma hora sem pedir de novo, e depois só confere se mudaram. O limite de envio passou para 10 MB; foto acima de 50 megapixels é recusada.

### 5. Trocar o nome de uma pessoa
Ao trocar o usuário em Pessoas, o histórico vai junto (viagens, cargas, horímetro, turnos, manutenções, a máquina que ela está usando), e quem estiver com o tablet aberto continua trabalhando, já com o nome novo. Quem vem de `APP_USUARIOS` tem o nome trocado no servidor.

### Ao publicar esta versão
1. Pode publicar com o turno rodando: ninguém precisa entrar de novo, e quem estiver com máquina continua com ela e com o horímetro de entrada. A publicação foi simulada arquivo por arquivo sobre uma cópia da versão anterior, com tablets e TV usando o sistema, sem erro.
2. O banco é atualizado sozinho no primeiro acesso depois da publicação (tabela `maquina_posse` e colunas novas em `horimetros` e `ciclos_lavra`).
3. Nas primeiras horas depois de publicar, evite trocar o nome de quem está com o tablet aberto: a sessão aberta antes desta versão ainda guarda só o nome e cai (como já acontecia antes). Depois do primeiro acesso de cada tablet, a troca de nome não derruba mais ninguém.
4. Para quem mexer no código: ao criar ou mudar uma função `garantir*()` em `src/Db.php`, troque o valor de `Db::MIGRACOES` (o README explica).

## Outubro de 2026: primeira leva de melhorias

Melhorias pensadas para o tablet de campo (Positivo Vision Tab 7: Android 14 Go, tela de 7", só Wi-Fi 2,4 GHz, sem 4G). Cada item tem um commit próprio no Git com os detalhes e a lista de arquivos.

### 1. Sessão dura o turno
As sessões ficam em `storage/sessoes` e valem 14 horas. Antes o servidor apagava a sessão depois de 24 minutos parada, e o tablet deslogava sozinho no meio do turno. Formulário enviado com a sessão vencida volta para a tela com aviso, em vez da página em branco 419.

### 2. Entrada pela foto só nos tablets autorizados
A tela de entrada só mostra as fotos e só aceita entrar com um toque nos tablets autorizados em Pessoas › Tablets. Em qualquer outro aparelho, só usuário e senha. Revogar um tablet derruba quem entrou nele. Senhas erradas ficam registradas no banco: 5 erros do mesmo usuário bloqueiam por 15 minutos. A senha do administrativo precisa ter pelo menos 8 caracteres.

### 3. Toque duplo não registra duas vezes
O botão vira "Enviando…" depois do toque. Um toque repetido logo depois de uma ação é ignorado, com o aviso "Toque repetido ignorado". Se a tela estava desatualizada, nada é gravado e aparece a etapa atual do caminhão. Duas ordens não são mais lançadas com clique duplo.

### 4. Aviso de sem conexão
Uma faixa vermelha no topo avisa "SEM CONEXÃO", "O servidor não responde", "A sessão terminou" ou "A tela mudou". Sem sinal, a ação não sai do tablet. Os cronômetros contam pelo relógio do servidor.

### 5. Regras do pátio e da lavra
No pátio, o operador carrega sempre no próprio nome; o administrativo escolhe numa lista. A mesma pá não inicia duas ordens, e o mesmo operador não carrega duas ao mesmo tempo. Máquina em trabalho não pode ser desativada no cadastro.

### 6. Telas cabem no tablet de 7"
A ação do momento aparece sem rolar, com o tablet em pé ou deitado. "Encerrar viagem" foi para o fim do cartão, em contorno, e "Garagem" ficou afastada de "Chegou na lavra".

### 7. Publicação mais segura
O `deploy.ps1` envia os arquivos numa ordem que mantém o site no ar e confere que a pasta de sessões está fechada para a web.

### Ao publicar esta versão
1. Publique entre turnos: todos precisam entrar de novo, e quem estiver com máquina assumida perde o horímetro de entrada daquele turno.
2. Autorize cada tablet uma vez: entre nele com o usuário e a senha do administrativo, abra Pessoas › Tablets, toque em Autorizar este aparelho e depois em Sair.
3. Confira no fim do `deploy.ps1` a linha "Pasta de sessões no domínio principal: HTTP 403".
4. Se a senha do administrativo tiver menos de 8 caracteres, troque em Pessoas.

### Ficou para a próxima leva
- Gravar no banco quem está com cada máquina e o horímetro de entrada do turno (hoje ficam só na sessão).
- Recusar leitura de horímetro absurda e deixar o administrativo anular uma leitura errada.
- Gravar as toneladas na viagem, para a produção de dias anteriores não mudar quando a capacidade do caminhão é editada.
- Reduzir as fotos no envio, para não pesar no Wi-Fi do tablet.
- Ao renomear uma pessoa, levar o nome novo para o histórico.
