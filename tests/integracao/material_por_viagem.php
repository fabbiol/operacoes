<?php
// Nota fracionada com mais de um material: cada material vai inteiro numa viagem (Operacoes::finalizar cria a viagem do
// próximo material em Saldo a buscar). Total, carregado, carregado do dia, Fin Pro e as correções que não valem aqui.
require __DIR__ . '/../lib/cli.php';

$pdo->exec("INSERT INTO materiais (material) VALUES ('Areia')");
$id = fn (string $nome) => (int) $pdo->query("SELECT id FROM materiais WHERE material = " . $pdo->quote($nome))->fetchColumn();
$carregar = fn (int $ordem) => $pdo->exec("UPDATE fila_carregamentos SET status = 'carregando', inicio_carregamento = NOW() WHERE id = $ordem");
$viagens = fn (int $principal) => $pdo->query("SELECT CONCAT(f.viagem, ':', m.material, ':', f.quantidade_autorizada, ':', f.status) FROM fila_carregamentos f
    JOIN materiais m ON m.id = f.material_id WHERE f.id = $principal OR f.ordem_principal_id = $principal ORDER BY f.viagem")->fetchAll(PDO::FETCH_COLUMN);

$principal = Operacoes::criar(['data' => date('Y-m-d H:i'), 'cliente' => 'Obra Delta', 'pedido' => 'P-70', 'nf' => '7070', 'nf_valor' => '2.000,00', 'nf_pagamento' => 'boleto',
    'material_id' => $id('Brita 1'), 'quantidade_autorizada' => '10', 'unidade' => 't', 'tem_outros' => '1', 'tem_fracionado' => '1', 'fracionado' => '1', 'liberar' => '1',
    'outros' => [['material_id' => $id('Pó de pedra'), 'quantidade' => '5'], ['material_id' => $id('Areia'), 'quantidade' => '2,5']]], 'Fabio');
$ordem = Operacoes::buscar($principal);
ok(Operacoes::cadaMaterialNumaViagem($ordem) && outros_materiais($ordem) === [] && count(outros_materiais($ordem, true)) === 2,
    'fracionado com três materiais: lança, e a viagem 1 leva só o primeiro');
ok(Operacoes::viagensDe($principal)['total'] === 17.5, 'o total da nota soma os três materiais');

// Viagem 1: sai inteira, sem digitar a quantidade; a viagem 2 nasce com o segundo material, esperando o cliente.
$carregar($principal);
ok(erro(fn () => Operacoes::finalizar($principal, '', 'Fabio', null, null)) === '', 'finaliza a viagem 1 sem informar a quantidade');
ok($viagens($principal) === ['1:Brita 1:10.00:aguardando_conferencia', '2:Pó de pedra:5.00:saldo'], 'a viagem 2 leva o Pó de pedra, em Saldo a buscar', json_encode($viagens($principal)));
$grupo = Operacoes::viagensDe($principal);
ok($grupo['carregado'] === 10.0 && $grupo['saldo'] === 7.5, 'carregado e saldo contam só o que saiu', json_encode([$grupo['carregado'], $grupo['saldo']]));
ok(Operacoes::carregadoNoDia(date('Y-m-d'))['t'] === 10.0, 'o carregado do dia não soma os materiais que ainda não saíram', json_encode(Operacoes::carregadoNoDia(date('Y-m-d'))));
ok(str_contains(erro(fn () => Operacoes::corrigirCarregado($principal, '8', 'Fabio')), 'cada material'), 'corrigir o carregado: não vale nesta nota');

// Viagem 2 e 3: o cliente volta outro dia.
$segunda = (int) $pdo->query("SELECT id FROM fila_carregamentos WHERE ordem_principal_id = $principal AND viagem = 2")->fetchColumn();
ok(erro(fn () => Operacoes::liberar($segunda, 'Fabio')) === '', 'libera a viagem 2');
$carregar($segunda);
ok(erro(fn () => Operacoes::finalizar($segunda, '', 'Fabio', null, null)) === '', 'finaliza a viagem 2');
ok(array_slice($viagens($principal), -1) === ['3:Areia:2.50:saldo'], 'a viagem 3 leva a Areia', json_encode($viagens($principal)));
ok(str_contains(erro(fn () => Operacoes::cancelar($segunda, 'teste', 'Fabio')), 'cada material'), 'cancelar a viagem que já saiu: recusa');
$terceira = (int) $pdo->query("SELECT id FROM fila_carregamentos WHERE ordem_principal_id = $principal AND viagem = 3")->fetchColumn();
Operacoes::liberar($terceira, 'Fabio');
$carregar($terceira);
Operacoes::finalizar($terceira, '', 'Fabio', null, null);
$grupo = Operacoes::viagensDe($principal);
ok(count($viagens($principal)) === 3 && $grupo['saldo'] === 0.0 && $grupo['pendente'] === null, 'com o último material, a nota fica toda carregada', json_encode($viagens($principal)));
ok(Operacoes::carregadoNoDia(date('Y-m-d'))['t'] === 17.5, 'o carregado do dia soma as três viagens');

// Fin Pro: uma nota só, com todos os materiais.
$campos = (fn (array $o) => self::campos($o))->bindTo(null, FinPro::class);
ok($campos(Operacoes::buscar($principal))['material'] === 'Brita 1 (10,00 t) + Pó de pedra (5,00 t) + Areia (2,50 t)', 'o Fin Pro recebe todos os materiais da nota', $campos(Operacoes::buscar($principal))['material']);

// Fracionado de um material só continua pedindo a quantidade.
$um = Operacoes::criar(['data' => date('Y-m-d H:i'), 'cliente' => 'Obra Eco', 'pedido' => 'P-71', 'nf' => '7071', 'nf_pagamento' => 'boleto', 'material_id' => $id('Brita 1'),
    'quantidade_autorizada' => '10', 'unidade' => 't', 'tem_fracionado' => '1', 'fracionado' => '1', 'liberar' => '1'], 'Fabio');
$carregar($um);
ok(!Operacoes::cadaMaterialNumaViagem(Operacoes::buscar($um)) && str_contains(erro(fn () => Operacoes::finalizar($um, '', 'Fabio', null, null)), 'Informe quanto foi carregado'),
    'fracionado de um material: o operador informa quanto levou, como antes');
fim();
