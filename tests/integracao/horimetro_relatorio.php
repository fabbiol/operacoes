<?php
// Relatório do horímetro (Horimetro::relatorio): turnos do dia, da semana (segunda a domingo) e do mês, horas por
// máquina e por pessoa; o turno conta no dia em que começou; dia inválido vira hoje.
require __DIR__ . '/../lib/cli.php';

$turno = function (string $tipo, int $maquina, string $usuario, float $entrada, float $saida, ?string $inicio, string $fim, ?int $ok = 1) use ($pdo): void {
    $pdo->prepare('INSERT INTO horimetro_turnos (tipo, maquina_id, usuario, entrada, saida, horas, maquina_ok, iniciado_em, encerrado_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$tipo, $maquina, $usuario, $entrada, $saida, $saida - $entrada, $ok, $inicio, $fim]);
};
// Quarta 09/12/2026: dois turnos; o da noite atravessa para quinta e conta na quarta.
$turno('pa', 1, 'Pedro', 100, 108, '2026-12-09 06:00:00', '2026-12-09 14:00:00');
$turno('retro', 1, 'Maria', 50, 56.5, '2026-12-09 22:00:00', '2026-12-10 04:30:00', 0);
// Segunda 07/12 (mesma semana), domingo 13/12 (mesma semana), segunda 14/12 (semana seguinte), 30/11 (outro mês).
$turno('pa', 1, 'Pedro', 90, 100, '2026-12-07 06:00:00', '2026-12-07 16:00:00');
$turno('caminhao', 1, 'Joao', 2000, 2009, '2026-12-13 06:00:00', '2026-12-13 15:00:00');
$turno('pa', 1, 'Pedro', 108, 112, '2026-12-14 06:00:00', '2026-12-14 10:00:00');
$turno('pa', 1, 'Pedro', 80, 90, '2026-11-30 06:00:00', '2026-11-30 16:00:00');
// Turno antigo sem o início: conta no dia em que terminou.
$turno('caminhao', 1, 'Joao', 1990, 1995, null, '2026-12-09 18:00:00', null);

$dia = Horimetro::relatorio('dia', '2026-12-09');
ok(count($dia['turnos']) === 3 && $dia['horas'] === 19.5, 'dia: os turnos que começaram no dia (inclusive o da noite e o sem início)', json_encode([count($dia['turnos']), $dia['horas']]));
ok($dia['anterior'] === '2026-12-08' && $dia['seguinte'] === '2026-12-10', 'dia: anterior e seguinte');
ok(array_column($dia['maquinas'], 'tipo') === ['Pá carregadeira', 'Escavadeira', 'Caminhão'], 'por máquina: pá, escavadeira e caminhão, nessa ordem', json_encode(array_column($dia['maquinas'], 'tipo')));

$semana = Horimetro::relatorio('semana', '2026-12-09');
ok($semana['inicio'] === '2026-12-07' && $semana['fim'] === '2026-12-13', 'semana de segunda a domingo', $semana['inicio'] . ' ' . $semana['fim']);
ok(count($semana['turnos']) === 5 && $semana['horas'] === 38.5, 'semana: cinco turnos, 38,5 h', json_encode([count($semana['turnos']), $semana['horas']]));
ok($semana['pessoas'][0]['nome'] === 'Pedro' && $semana['pessoas'][0]['horas'] === 18.0 && $semana['pessoas'][0]['turnos'] === 2, 'por pessoa: quem mais trabalhou primeiro', json_encode($semana['pessoas']));
ok($semana['anterior'] === '2026-11-30' && $semana['seguinte'] === '2026-12-14', 'semana: anterior e seguinte');
ok(Horimetro::relatorio('semana', '2026-12-13')['inicio'] === '2026-12-07', 'domingo fica na semana que começou na segunda');

$mes = Horimetro::relatorio('mes', '2026-12-20');
ok($mes['inicio'] === '2026-12-01' && $mes['fim'] === '2026-12-31' && count($mes['turnos']) === 6 && $mes['horas'] === 42.5, 'mês: dezembro inteiro, sem o 30/11', json_encode([$mes['inicio'], $mes['fim'], count($mes['turnos']), $mes['horas']]));
ok($mes['anterior'] === '2026-11-01' && $mes['seguinte'] === '2027-01-01', 'mês: anterior e seguinte');

$livre = Horimetro::relatorio('periodo', '2026-12-08', '2026-12-13');
ok($livre['inicio'] === '2026-12-08' && $livre['fim'] === '2026-12-13' && count($livre['turnos']) === 4 && $livre['horas'] === 28.5, 'período livre: de 08/12 a 13/12', json_encode([count($livre['turnos']), $livre['horas']]));
ok(Horimetro::relatorio('periodo', '2026-12-13', '2026-12-08')['inicio'] === '2026-12-08', 'datas trocadas: o relatório inverte');
$longo = Horimetro::relatorio('periodo', '2022-01-15', '2026-12-31');
ok($longo['cortado'] && $longo['fim'] === '2023-01-15', 'mais de um ano: corta em 366 dias e avisa', $longo['fim']);
ok(!Horimetro::relatorio('periodo', '2022-01-15', '2022-05-15')['cortado'], 'de 15/01/2022 a 15/05/2022: inteiro');
$soPa = Horimetro::relatorio('semana', '2026-12-09', '', ['pa:1']);
ok(count($soPa['turnos']) === 2 && $soPa['horas'] === 18.0 && count($soPa['maquinas']) === 1 && $soPa['escolhidos'] === ['pa:1'], 'só a pá escolhida: os turnos e as horas dela', json_encode([count($soPa['turnos']), $soPa['horas']]));
$duas = Horimetro::relatorio('semana', '2026-12-09', '', ['pa:1', 'caminhao:1']);
ok(count($duas['turnos']) === 4 && $duas['horas'] === 32.0, 'dois equipamentos escolhidos', json_encode([count($duas['turnos']), $duas['horas']]));
ok(count(Horimetro::relatorio('semana', '2026-12-09', '', ['pa:999', 'x'])['turnos']) === 5, 'equipamento que não existe: mostra todos');
ok(isset($semana['equipamentos']['Pá carregadeira']['pa:1']), 'a lista de equipamentos para escolher');
ok(Horimetro::relatorio('ano', 'ontem')['periodo'] === 'dia' && Horimetro::relatorio('dia', '2026-02-30')['dia'] === date('Y-m-d'), 'período ou dia inválido: o dia de hoje');
fim();
