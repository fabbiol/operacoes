# Testes automáticos

Tudo roda com um comando, em qualquer sessão da nuvem (ou no seu computador), sem tocar no banco de verdade nem em produção.

```sh
sh tests/preparar.sh        # uma vez por contêiner novo: instala o que falta, liga o MariaDB e cria o usuário de teste
sh tests/rodar.sh rapido    # sintaxe + testes PHP sem banco (segundos; não precisa de MariaDB nem de navegador)
sh tests/rodar.sh           # tudo: rápido + integração (banco temporário) + telas (navegador)
```

Para rodar só uma parte: `sh tests/rodar.sh integracao`, `sh tests/rodar.sh telas`, ou o nome (ou pedaço do nome) de um teste,
com ou sem o grupo na frente: `sh tests/rodar.sh telas patio`, `sh tests/rodar.sh fracionado valor`.
`sh tests/rodar.sh limpar` apaga restos de uma rodada interrompida à força (bancos `op_t_*`, servidores nas portas 8170–8199, pastas temporárias). Ele apaga **todos** esses recursos, inclusive os de outra rodada que esteja rodando ao mesmo tempo, e sempre olha a faixa 8170–8199, mesmo com `TESTE_PORTA_INICIO`/`TESTE_PORTA_FIM`: só use quando nenhuma rodada estiver em andamento.

## O que o `rodar.sh` mostra

Cada teste sai como **OK**, **FALHA** ou **PULADO**; no PULADO vem o motivo (por exemplo, "MariaDB não responde em 127.0.0.1:3307 — rode sh tests/preparar.sh").
No fim há um resumo com as falhas e os pulados. Teste pulado **não conta como passou**: aparece no resumo e o fecho diz "passou, mas com suites PULADAS". Uma parte pulada dentro de um teste que passou (por exemplo, o caso da fila que atravessou a noite, que só roda depois das 07h) aparece em "PARTES PULADAS" e o fecho diz "passou, mas com partes PULADAS dentro de testes".
O código de saída é 1 se algo FALHOU. Com `TESTE_ESTRITO=1`, teste ou parte pulada também vira erro (para usar em automação).
Falhou? As linhas `FALHA` e o fim da saída aparecem na hora. Para ver a saída inteira dos que passaram: `TESTE_VERBOSO=1 sh tests/rodar.sh telas patio`.

## Pré-requisitos

| Preciso de | Para | Como resolver |
| --- | --- | --- |
| PHP 8.3, git | tudo | já vêm na nuvem |
| Node 18+ | sintaxe de JS, testes HTTP e de tela | já vem na nuvem |
| MariaDB em 127.0.0.1:3307 + usuário `operacoes_teste` | integração e telas | `sh tests/preparar.sh` |
| curl | integração e telas | `sh tests/preparar.sh` |
| `pdftotext` (poppler-utils) | leitura do PDF da nota | `sh tests/preparar.sh` |
| extensão `gd` do PHP | teste de fotos (sem ela, fica PULADO) | `apt-get install php-gd` |
| Playwright + Chromium | telas | na nuvem: `/opt/node-tools/node_modules/playwright` e `/opt/pw-browsers`. Fora dela: `npm i -g playwright && npx playwright install chromium` |

O Playwright é procurado como `require('playwright')` (respeita `NODE_PATH`), depois em `/opt/node-tools/node_modules/playwright`; `TESTE_PLAYWRIGHT` aponta outro lugar.
O `preparar.sh` pode rodar várias vezes: o que já está pronto não muda. Só instala pacotes (apt-get) se for root; sem root, diz o que instalar. Ele **não** instala navegador.

## Variáveis de ambiente

| Variável | Para que serve | Padrão |
| --- | --- | --- |
| `NOTA_REAL_DIR` | pasta com a nota real de um cliente (`nota.pdf` e `real.xml`) para o teste `telas/nota_real`. **Nunca** coloque essas notas no repositório. Sem ela, esse teste fica PULADO | — |
| `TESTE_DB_HOST`, `TESTE_DB_PORTA` | onde está o MariaDB de teste | `127.0.0.1`, `3307` |
| `TESTE_DB_USUARIO`, `TESTE_DB_SENHA` | usuário de teste (senha falsa, só deste banco local) | `operacoes_teste`, `teste_local` |
| `TESTE_DB_ADMIN` | (só `preparar.sh`) comando do cliente com acesso de administrador | `mysql -uroot` |
| `TESTE_SEM_APT=1` | (só `preparar.sh`) não instala nada, só mostra o que faria | — |
| `TESTE_ESTRITO=1` | teste ou parte PULADA também faz o `rodar.sh` sair com erro | — |
| `TESTE_VERBOSO=1` | mostra a saída completa dos testes que passaram | — |
| `TESTE_TEMPO_MAXIMO` | segundos que cada teste pode levar | `420` |
| `TESTE_CAPTURAS` | pasta onde os testes de tela salvam capturas de tela (PNG). Sem ela, não salvam | — |
| `TESTE_PORTA_INICIO`, `TESTE_PORTA_FIM` | faixa de portas dos servidores temporários | `8170`, `8199` |

Para ver o que o `rodar.sh` faz quando o banco não está no ar, aponte para uma porta sem ninguém: `TESTE_DB_PORTA=3999 sh tests/rodar.sh` (os testes de banco saem PULADOS com o motivo; os rápidos passam).

## O que cada grupo cobre

**sintaxe** — `php -l` em todo `.php` versionado, `node --check` em todo `.js`, `sh -n` em todo `.sh` (a lista vem de `git ls-files`, mais os arquivos novos de `tests/`).

**unitarios** (`tests/unitarios/`, PHP puro, sem banco)
- `leitura_nota_xml` — regra de unidades e datas na leitura do XML da nota (soma só toneladas, nota com mais de um material, nota paga em mais de uma forma, depósito bancário e vencimento das duplicatas, unidade desconhecida, leiaute antigo só com a data).
- `documento_nota` — CNPJ/CPF do cliente: dígitos verificadores, formatação e leitura do destinatário no XML e no PDF das notas sintéticas (a parte do PDF precisa do `pdftotext`).
- `itens_nota_pdf` — material, quantidade e unidade no texto do DANFE em PDF: leiaute antigo e o leiaute com IBS/CBS (11/2026), em linhas fictícias.
- `quantidade` — quantidade digitada: "1.500" é milhar, vírgula ou ponto com até 2 casas, mais casas é recusado.

**integracao** (`tests/integracao/`, banco temporário; PHP direto no código ou HTTP puro)
- `lavra` — relatório da lavra: médias de fila, estrada, volta e ciclo; garagem, oficina, fila que atravessa a noite, desconto da limpeza da escavadeira.
- `medias_patio` — relatório do pátio: fila e carga que atravessam a meia-noite ficam fora das médias.
- `horimetro_relatorio` — relatório do horímetro: dia, semana (segunda a domingo), mês e período livre (datas trocadas, corte em 1 ano), horas por máquina e por pessoa, turno da noite no dia em que começou, turno antigo sem início, anterior/seguinte e dia inválido.
- `finalizar_corrigir_horimetro` — quem pode finalizar a carga, correção do carregado (soma das viagens do fracionado), cancelar viagem do fracionado que já saiu (o saldo é refeito), correção da entrada do horímetro.
- `posse` — posse das máquinas (pá, retro, caminhão): quem está com quê, liberação pelo administrativo, dois toques ao mesmo tempo, sessão antiga que vira posse no banco.
- `varrer_telas` — abre as telas principais com cada papel (administrativo, operadora, motorista, "ambos") e procura erro do PHP ou resposta 5xx.
- `trocar_nome` — trocar o nome de uma pessoa leva o histórico junto; pessoa de `APP_USUARIOS` não troca.
- `entrada_por_foto` — entrada pela foto no tablet autorizado, senha, limite de tentativas, tablet revogado, aparelho não autorizado.
- `varias_formas` — nota paga em mais de uma forma: valor de cada forma, soma igual ao valor da nota, mesma forma duas vezes, vendido por forma, envio ao Fin Pro (só com parte em Pix/Transferência), correção do valor sozinho bloqueada e correção das formas.
- `empenho` — venda com empenho: lança e libera sem a nota, Fin Pro só depois da nota, lista do Painel, lançar a nota (recusas, viagem 2 do fracionado, nota repetida, lançar de novo) e vendido no dia da nota.
- `pagamento_previsto` — venda paga depois: dia previsto gravado e enviado ao Fin Pro, recusa de data inválida, antes da nota ou mais de um ano depois, correção na ficha que troca, mantém e tira o dia.
- `material_por_viagem` — nota fracionada com três materiais: cada viagem leva um material inteiro, sem digitar a quantidade, e a seguinte nasce em Saldo a buscar; total, carregado, carregado do dia, Fin Pro com todos os materiais; corrigir e cancelar viagem que saiu recusados; fracionado de um material como antes.
- `varios_materiais` — carga com mais de um material: grava até 5, recusa o mesmo material duas vezes e linha incompleta; corrigir troca ou mantém os outros; soma no total e no carregado do dia; correção do carregado só na carga de um material; o Fin Pro recebe os materiais juntos.
- `troca_operador` — troca registrada pelo operador: serviço novo com o prazo dito na primeira vez, o mesmo serviço não se repete, avisos com 100, 50, 25 e 8 h, vencida, serviço de outra máquina e máquina sem horímetro.
- `fotos_pecas` — a foto única de antes vira a primeira foto da peça, uma vez só, e continua abrindo; a foto de uma peça não abre pela outra.
- `previsao_manutencao` — previsão de vencimento: média de horas por dia dos turnos dos últimos 14 dias, dia previsto do serviço, sem previsão para máquina sem turno e serviço vencido.
- `fotos` — envio de fotos: redução, giro pelo EXIF, PNG com fundo branco, arquivo quebrado, cache 304 (as imagens são geradas na hora).

**telas** (`tests/telas/`, Chromium pelo Playwright contra o servidor temporário)
- `patio` — pátio de ponta a ponta: nota só com data, correção do carregado (fracionado e saldo), observações, avisos no tablet, viagem que volta para Saldo a buscar.
- `fracionado` — nota em várias viagens: quanto levou em cada uma, saldo, vendido do dia, liberar viagem, encerrar saldo.
- `aviso_patio` — quadro de aviso no tablet da pá (nova, alterada, cancelada) e som/vibração no app.
- `limpeza_lavra` — (também abertura de estrada e outra atividade escrita pelo operador) limpeza da lavra: tempo fora da fila e do ciclo, Painel, Monitor, quem pode terminar.
- `problema_maquina` — "Como ficou a máquina?" ao soltar, Painel, Manutenção, ficha, resolver, liberar com problema, anexo do problema (PDF, trocar por foto, recusa, outra máquina, motorista).
- `lavra_encerrar_horimetro` — encerrar viagem como problema, Oficina, horímetro com ponto de milhar, entrada digitada errada.
- `varias_formas` — "+ Outra forma de pagamento": soma errada recusada sem perder o digitado, ficha com as formas e correção na ficha depois de carregar.
- `empenho` — "Nota fiscal sai depois (empenho)": Transferência já escolhida, PDF do empenho, fila e Painel com a venda sem nota, nota lida do XML na ficha e lançada com +30 dias.
- `pagamento_previsto` — "Pagamento previsto para": botão +15 dias no formulário, ficha com o dia, +30 dias contado do dia da nota no quadro da ficha.
- `varios_materiais` — nota com Brita 1 e Pó de pedra: "+ Outro material" no formulário, os dois no cartão do pátio, finalizar uma vez só, Controle com os dois e a soma.
- `troca` — manutenção pelo operador no tablet: primeira troca com o prazo, aviso no tablet e no Painel quando faltam 40 h, segunda troca só escolhendo na lista.
- `valor_nota` — nota sem valor no Monitor e no Controle; preencher e corrigir o valor.
- `nota_leitura`, `nota_m3`, `nota_unidade_desconhecida` — leitura de XML e PDF (notas **sintéticas** de `tests/notas/`), CNPJ/CPF do cliente, nota repetida, material fora do cadastro, m³, unidades desconhecidas.
- `nota_real` — a mesma leitura com a nota real do cliente (só com `NOTA_REAL_DIR`; nada dela está escrito nos testes).
- `tv_tela_cheia`, `tv_toque`, `tv_tamanhos` — Monitor da TV em tela cheia, com mouse e com toque, e em vários tamanhos de televisão.
- `tv_dia_cheio` — Monitor num dia movimentado (pás, pista, problemas, limpeza, escavadeira na oficina, britador, vendas por forma): cada aviso na coluna certa e nada cortado.
- `britador` — operador do britador secundário: cadastro, iniciar, problema, resolver, terminar e o que o Monitor recebe.
- `horimetro_relatorio` — o administrativo abre pela Manutenção; mês com os turnos por dia, abas Dia e Semana, ‹ volta uma semana, Período de uma data a outra; operador não abre.
- `forma_pagamento` — forma de pagamento obrigatória para liberar, corrigida na ficha e somada por forma no vendido.
- `finpro` — integração com o Fin Pro contra um servidor falso (Node, no próprio teste): nota lida do PDF e lançada com Pix vai na hora com o PDF e a chave Bearer; Dinheiro não vai; resposta 500 deixa esperando com o motivo e a consulta do Monitor tenta de novo na hora certa; Reenviar; forma corrigida para Transferência (formulário e quadro do valor); o PDF abre na ficha; CNPJ/CPF do cliente lido, recusado com dígito errado, mostrado formatado e enviado só com os números.
- `planilha_estoque` — a planilha do estoque entra uma vez, dia por dia, só com a pá 656, a Brita 01 e o Pedrisco no cadastro.
- `oficina` — máquina com alguém não vai para a oficina; na oficina, some da escolha de máquina e o servidor recusa assumir e iniciar carga com ela; Monitor e Manutenção mostram; liberar exige o que foi feito, grava a ordem de serviço com o custo e resolve o problema ligado; disponibilidade do mês; 403 para o operador.
- `pecas` — peças da máquina (até 5 fotos por peça, apagar uma foto, mais de 5 é recusado), pedido ao Compras confirmado com o operador, mensagem do WhatsApp, página pública sem login (e 404 sem código válido), 403 para o operador, trocado com horímetro e última troca, cópia do item no pedido.
- `previsao` — a Manutenção e a ficha mostram "vence por volta de <dia>, <dd/mm>" na máquina com turnos, e nada na máquina sem turno.
- `estoque` — estoque das pilhas: concha da pá, lançamento do operador, saldo da planilha, correção e exclusão; carga iniciada na Bica ou no Estoque (só a do Estoque baixa; cancelada volta; material sem estoque recusa); notas de fora pelo XML (conferir, baixar, não baixar de novo, desfazer).
- `som_aviso` — som do aviso sem AudioContext (não precisa de servidor).
- `app_android` — página /app, faixa "Baixar o app" no Chrome do tablet autorizado, e o pedido de tela acesa ao Android dentro do app.
- `app_tablet` — serviço do app no Chrome (manifesto), tela sempre acesa onde há máquina, tela "Sem conexão" sem sinal ou com o servidor fora, volta sozinha. Derruba e religa o servidor do ambiente.
- `app_atualizacao` — atualização automática da lavra direto no servidor, ação normal com o app e faixa de conexão ao cair o sinal.

## Garantias de isolamento

- Cada teste de integração ou de tela roda no **próprio ambiente**: pasta temporária (`op-teste-*`) com cópia de `public/`, `src/`, `views/` e `database/` e um `storage/` vazio; banco novo `op_t_<nome>_<sorteio>` com os dados de `tests/lib/seed.sql`; servidor `php -S` numa porta livre de 8170 a 8199.
- Os testes usam só o usuário `operacoes_teste`, que existe só em `127.0.0.1` e só enxerga bancos que começam com `op_t_`. Eles não conseguem tocar o banco real nem outro `op_*`. Nenhum teste fala com produção.
- Ao terminar (bem, mal ou com Ctrl+C), o runner mata o servidor, apaga o banco e remove a pasta. Rodar duas vezes seguidas não deixa `op_t_*`, servidor nas portas 8170–8199 nem pastas temporárias.
- As pessoas e senhas dos testes (`Fabio`, `Maria`, `Pedro`, `Joao`, `Ana`) são falsas e só existem nesses servidores temporários. As notas de `tests/notas/` são sintéticas (CNPJ e CPF fictícios; o destinatário da nota1 tem CNPJ válido, o da nota2 CPF válido e o da nota3 CNPJ com dígito errado; `gerar.py` as recria com `brazilfiscalreport`). Nota real de cliente nunca entra aqui.

## Detalhes que pegam desprevenido

- O app recusa envio de formulário rápido demais: os testes esperam 1,3 s antes de enviar. Não tire essa pausa.
- O app grava horas em Cuiaba (UTC-4) e o cliente `mysql` usa UTC. O runner abre toda conexão de teste com `SET time_zone='-04:00'`; no SQL do teste, `NOW()` já vem no horário do app.
- O horímetro recusa horas que não cabem no tempo passado: os testes "envelhecem" a leitura de entrada em 12 h (`envelhecer` em `lib/teste.js`).
- Teste novo: um arquivo em `tests/integracao/` (`.php` ou `.js`) ou `tests/telas/` (`.js`) já entra no runner. Use `lib/cli.php` (PHP) ou `lib/teste.js` e `lib/http.js` (Node). Saída `OK ...`/`FALHA ...` e código de saída diferente de 0 se falhar; saia com 77 (`T.pular('motivo')`) para pular. Se o teste não precisa de servidor nem banco, ponha `@sem-ambiente` nas primeiras linhas.

## Não portados

- `escavadeira` (fases A, B e C, das sessões antigas): testa a migração das funções (pá, escavadeira, motorista) entre duas versões do código: roda o código antigo, guarda as sessões e depois roda o novo sobre o mesmo banco. Não cabe no modelo de um ambiente novo por teste; só faria sentido numa próxima migração, com a versão antiga tirada do Git.
- `janela` e as capturas de tela soltas (`foto`, `rostos`, `instalar`, `semconexao`): só tiravam fotos de tela para olhar, sem conferência automática. As capturas dos testes de tela agora saem com `TESTE_CAPTURAS`.
- `real_apache` (a mesma conferência da nota real contra o Apache do Docker): este runner só usa o servidor embutido do PHP.
- Em `tv_tamanhos` (antes `foto.js`) a conferência "tudo cabe na tela, sem rolagem" é nova: o script antigo só imprimia as medidas e guardava capturas.
