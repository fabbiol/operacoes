// Relatório do horímetro: o administrativo abre pela Manutenção e vê o mês, a semana e o dia, com as horas por
// máquina, por pessoa e cada turno.
const T = require('../lib/teste');
const { ok, sql, txt, BASE } = T;

T.executar(async () => {
  sql("INSERT INTO horimetro_turnos (tipo, maquina_id, usuario, entrada, saida, horas, maquina_ok, iniciado_em, encerrado_em) VALUES"
    + " ('pa', 1, 'Pedro', 100, 108, 8, 1, '2026-12-09 06:00:00', '2026-12-09 14:00:00'),"
    + " ('retro', 1, 'Maria', 50, 56.5, 6.5, 0, '2026-12-10 06:00:00', '2026-12-10 12:30:00')");
  const b = await T.abrir();
  const adm = await T.entrar(b, 'Fabio', 'senha-forte-123', { largura: 1280, altura: 1000 });
  await adm.goto(BASE + '/manutencao');
  await adm.click('a:has-text("Relatório do horímetro")');
  ok(/Relatório do horímetro/.test(await txt(adm)), 'a Manutenção abre o relatório');

  await adm.goto(BASE + '/manutencao/horimetro?periodo=mes&dia=2026-12-15');
  const mes = await txt(adm);
  ok(/Dezembro de 2026/.test(mes) && /Horas trabalhadas\s*14,5 h/.test(mes), 'mês: título e total de horas', mes.slice(0, 400));
  ok(/09\/12\/2026 · 8,0 h/.test(mes) && /10\/12\/2026 · 6,5 h/.test(mes), 'mês: os turnos separados por dia, com o total do dia');
  ok(/Pedro\s*1\s*8,0 h/.test(mes) && /Teve problema/.test(mes), 'por pessoa e como a máquina ficou');
  await T.capturar(adm, 'horimetro_relatorio_mes', { fullPage: true });

  await adm.click('nav.filtros a:has-text("Dia")');
  ok(/Dia 15\/12\/2026/.test(await txt(adm)) && /Nenhum turno neste período/.test(await txt(adm)), 'a aba Dia fica no mesmo dia, sem turnos');
  await adm.click('a[aria-label="Anterior"]');
  await adm.click('nav.filtros a:has-text("Semana")');
  ok(/Semana de 14\/12\/2026 a 20\/12\/2026/.test(await txt(adm)), 'a aba Semana pega a semana do dia escolhido (segunda a domingo)', (await txt(adm)).slice(0, 300));
  await adm.click('a[aria-label="Anterior"]');
  ok(/Semana de 07\/12\/2026 a 13\/12\/2026/.test(await txt(adm)) && /Horas trabalhadas\s*14,5 h/.test(await txt(adm)), '‹ volta uma semana inteira');

  // Período livre: de uma data a outra.
  await adm.click('nav.filtros a:has-text("Período")');
  await adm.fill('form.busca input[name=dia]', '2026-12-10');
  await adm.fill('form.busca input[name=ate]', '2026-12-31');
  await adm.click('form.busca button[type=submit]');
  ok(/De 10\/12\/2026 a 31\/12\/2026/.test(await txt(adm)) && /Horas trabalhadas\s*6,5 h/.test(await txt(adm)), 'período de uma data a outra', (await txt(adm)).slice(0, 300));

  // Escolher o equipamento: só a escavadeira, e a escolha continua ao trocar de aba.
  await adm.click('details.equipamentos summary');
  await adm.check('input[name="maq[]"][value="retro:1"]');
  await adm.click('form.busca button[type=submit]');
  await adm.click('nav.filtros a:has-text("Mês")');
  const soRetro = await txt(adm);
  ok(/Horas trabalhadas\s*6,5 h/.test(soRetro) && /Equipamentos: 1 escolhido/.test(soRetro) && !/Pedro/.test(soRetro), 'escolhendo a escavadeira, o mês mostra só ela', soRetro.slice(0, 400));
  ok(await adm.isChecked('input[name="maq[]"][value="retro:1"]'), 'a escolha continua marcada');

  // Só o administrativo.
  const pedro = await T.entrar(b, 'Pedro', 'pedro1234');
  const resposta = await pedro.request.get(BASE + '/manutencao/horimetro');
  ok(resposta.status() === 403 || !/Relatório do horímetro/.test(await resposta.text()), 'o operador não abre o relatório', String(resposta.status()));
  T.resumo();
});
