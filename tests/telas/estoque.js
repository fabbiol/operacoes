// Estoque das pilhas: o administrativo marca o material e a concha da pá; o operador da pá lança as conchas
// com a pá do turno; o total aparece em m³ e toneladas (1,45 t/m³) e o que entrou hoje; só o administrativo
// lança com data passada, corrige e apaga; motorista não vê o estoque.
const path = require('path');
const T = require('../lib/teste');
const { ok, sql, txt, enviar, BASE } = T;
T.executar(async () => {
  const b = await T.abrir();
  const adm = await T.entrar(b, 'Fabio', 'senha-forte-123', { largura: 1280, altura: 1000 });

  // Sem material marcado, o estoque avisa onde marcar.
  await adm.goto(BASE + '/estoque');
  ok(/Nenhum material marcado com estoque/.test(await txt(adm)), 'sem material marcado, o estoque avisa');

  await adm.goto(BASE + '/cadastros/materiais/1');
  await adm.check('input[name=estoque]');
  await enviar(adm, 'form.formulario button[type=submit]');
  ok(sql('SELECT estoque FROM materiais WHERE id=1') === '1', 'material marcado com "Tem estoque"');

  await adm.goto(BASE + '/cadastros/pas/1');
  await adm.fill('input[name=concha]', 'abc');
  await enviar(adm, 'form.formulario button[type=submit]');
  ok(/A concha precisa ser um número/.test(await txt(adm)), 'concha inválida é recusada');
  await adm.fill('input[name=concha]', '3,3');
  await enviar(adm, 'form.formulario button[type=submit]');
  ok(sql('SELECT concha_m3 FROM pas_carregadeiras WHERE id=1') === '3.30', 'concha da Pá 1 gravada: 3,30 m³');

  // O operador da pá lança 12 conchas com a pá do turno.
  const maria = await T.entrar(b, 'Maria', 'maria1234');
  await T.assumir(maria, 'pa:1', '100', { envelhecer: true });
  await maria.goto(BASE + '/patio');
  await Promise.all([maria.waitForNavigation(), maria.click('.cabeca a:has-text("Estoque")')]);
  ok(/\/estoque$/.test(maria.url()) && /Pá 1 · concha de 3,30 m³/.test(await txt(maria)), 'pátio leva ao estoque, com a pá e a concha do turno', maria.url());
  ok(await maria.locator('input[name=colocado_em], select[name=pa_carregadeira_id]').count() === 0, 'operador não escolhe pá nem data');
  await maria.fill('input[name=conchas]', '12');
  await enviar(maria, 'form.formulario button[type=submit]');
  ok(sql("SELECT CONCAT(material_id,'|',pa_carregadeira_id,'|',conchas,'|',concha_m3,'|',usuario) FROM estoque_entradas") === '1|1|12|3.30|Maria', 'lançamento gravado com a concha da hora');
  const pagina = await txt(maria);
  ok(/Lançado no estoque/.test(pagina) && /39,60 m³/.test(pagina) && /57,42 t/.test(pagina), '12 conchas = 39,60 m³ = 57,42 t', pagina.slice(0, 400));
  await T.capturar(maria, 'estoque_operador', { fullPage: true });
  ok(await maria.locator('a:has-text("Corrigir")').count() === 0, 'operador não vê Corrigir');
  const idMaria = sql('SELECT id FROM estoque_entradas');
  ok((await maria.goto(BASE + '/estoque/' + idMaria)).status() === 403, 'operador não abre a correção');

  // Motorista não tem estoque.
  const joao = await T.entrar(b, 'Joao', 'joao1234');
  await T.assumir(joao, 'caminhao:1', '100', { envelhecer: true });
  ok((await joao.goto(BASE + '/estoque')).status() === 403, 'motorista não abre o estoque');

  // Saldo da planilha: o administrativo lança 640 conchas com data de ontem.
  await adm.goto(BASE + '/estoque');
  await adm.check('input[name=material_id][value="1"]', { force: true });
  await adm.fill('input[name=conchas]', '640');
  await adm.selectOption('select[name=pa_carregadeira_id]', '1');
  await adm.fill('input[name=colocado_em]', T.hoje(-1) + 'T18:00');
  await adm.fill('input[name=observacoes]', 'saldo da planilha');
  await enviar(adm, 'form.formulario button[type=submit]');
  let tela = await txt(adm);
  ok(/2\.151,60 m³/.test(tela) && /3\.119,82 t/.test(tela) && /652 conchas/.test(tela), 'total: 652 conchas = 2.151,60 m³ = 3.119,82 t', tela.slice(0, 400));
  ok(/Entrou hoje\s*39,60 m³/.test(tela), 'hoje continua 39,60 m³ (o saldo foi ontem)', tela.slice(0, 400));

  // Data no futuro é recusada.
  await adm.check('input[name=material_id][value="1"]', { force: true });
  await adm.fill('input[name=conchas]', '5');
  await adm.selectOption('select[name=pa_carregadeira_id]', '1');
  await adm.fill('input[name=colocado_em]', T.hoje(2) + 'T08:00');
  await enviar(adm, 'form.formulario button[type=submit]');
  ok(/não pode ficar no futuro/.test(await txt(adm)) && sql('SELECT COUNT(*) FROM estoque_entradas') === '2', 'data no futuro é recusada');

  // Mudar a concha depois não muda o que já entrou.
  sql('UPDATE pas_carregadeiras SET concha_m3 = 4 WHERE id = 1');
  await adm.goto(BASE + '/estoque');
  ok(/2\.151,60 m³/.test(await txt(adm)), 'concha nova não altera os lançamentos antigos');

  // Correção e exclusão pelo administrativo.
  await adm.goto(BASE + '/estoque/' + idMaria);
  await adm.fill('input[name=conchas]', '10');
  await enviar(adm, 'form.formulario button[type=submit]');
  ok(sql(`SELECT conchas FROM estoque_entradas WHERE id=${idMaria}`) === '10' && /2\.145,00 m³/.test(await txt(adm)), 'correção para 10 conchas: 2.145,00 m³');
  await adm.goto(BASE + '/estoque/' + idMaria);
  await enviar(adm, 'button:has-text("Apagar lançamento")');
  tela = await txt(adm);
  ok(sql('SELECT COUNT(*) FROM estoque_entradas') === '1' && /2\.112,00 m³/.test(tela) && /3\.062,40 t/.test(tela), 'apagado: fica o saldo da planilha, 2.112,00 m³ = 3.062,40 t', tela.slice(0, 400));
  await T.capturar(adm, 'estoque_admin', { fullPage: true });

  // Carga do cliente: a operadora escolhe Bica ou Estoque ao iniciar; só a do Estoque baixa da pilha.
  const F = 'form[action$="/ordens/nova"]';
  const novaOrdem = async (nf) => {
    await adm.goto(BASE + '/ordens/nova');
    await adm.fill(F + ' [name=cliente]', 'Cliente ' + nf);
    await adm.fill(F + ' [name=pedido]', 'P-' + nf);
    await adm.fill(F + ' [name=nf]', nf);
    await adm.fill(F + ' [name=nf_valor]', '100,00');
    await adm.selectOption(F + ' select[name=material_id]', '1');
    await adm.fill(F + ' [name=quantidade_autorizada]', '10');
    await adm.selectOption(F + ' select[name=unidade]', 't');
    await adm.selectOption(F + ' [name=nf_pagamento]', 'pix');
    await adm.check(F + ' [name=liberar]');
    await enviar(adm, F + ' button[type=submit]');
    return sql(`SELECT id FROM fila_carregamentos WHERE nf='${nf}'`);
  };
  const carregar = async (id, origem) => {
    await maria.goto(BASE + `/carregamentos/${id}/iniciar`);
    await enviar(maria, `form[action$="/carregamentos/${id}/iniciar"] button[name=origem][value=${origem}]`);
    await maria.goto(BASE + `/carregamentos/${id}/finalizar`);
    await enviar(maria, `form[action$="/carregamentos/${id}/finalizar"] button[type=submit]`);
  };
  const daBica = await novaOrdem('9001');
  await maria.goto(BASE + `/carregamentos/${daBica}/iniciar`);
  ok(await maria.locator('button:has-text("Iniciar na Bica")').count() === 1 && await maria.locator('button:has-text("Iniciar no Estoque")').count() === 1, 'material com estoque: Iniciar na Bica ou no Estoque');
  await T.capturar(maria, 'estoque_iniciar', { fullPage: true });
  await carregar(daBica, 'bica');
  ok(sql(`SELECT CONCAT(origem,'|',status) FROM fila_carregamentos WHERE id=${daBica}`) === 'bica|aguardando_conferencia', 'carga da Bica gravada');
  await adm.goto(BASE + '/estoque');
  ok(/2\.112,00 m³/.test(await txt(adm)), 'carga da Bica não mexe no estoque');
  const doEstoque = await novaOrdem('9002');
  await carregar(doEstoque, 'estoque');
  await adm.goto(BASE + '/estoque');
  tela = await txt(adm);
  ok(/2\.105,10 m³/.test(tela) && /3\.052,40 t/.test(tela) && /saíram 6,90 m³ · 10,00 t/.test(tela), 'carga de 10 t do Estoque: a pilha cai 6,90 m³ (10 t)', tela.slice(0, 500));
  await adm.goto(BASE + '/ordens/' + doEstoque);
  ok(/Carregado\s*No Estoque/.test(await txt(adm)), 'a ficha da ordem mostra que saiu do Estoque');
  // Cancelada depois de sair, a carga volta para a pilha.
  sql(`UPDATE fila_carregamentos SET status='cancelado' WHERE id=${doEstoque}`);
  await adm.goto(BASE + '/estoque');
  ok(/2\.112,00 m³/.test(await txt(adm)), 'carga cancelada não baixa');

  // Notas de fora do sistema: o administrativo lê vários XMLs, confere e baixa.
  await adm.setInputFiles('#notas input[name="xmls[]"]', [path.join(T.NOTAS, 'nota1.xml'), path.join(T.NOTAS, 'nota2.xml'), path.join(T.NOTAS, 'texto.txt')]);
  await enviar(adm, '#notas form[action$="/estoque/notas"] button[type=submit]');
  tela = await txt(adm);
  ok(/12345[\s\S]*32,50 t · Brita 1[\s\S]*Vai baixar/.test(tela) && /12346[\s\S]*Não baixa: material sem estoque/.test(tela) && /Não baixa: não é o XML/.test(tela), 'a lista mostra o que vai baixar e o motivo das outras', tela.slice(tela.indexOf('Notas de fora'), tela.indexOf('Notas de fora') + 700));
  ok(/2\.112,00 m³/.test(tela), 'antes de confirmar, nada sai');
  await T.capturar(adm, 'estoque_notas_conferir', { fullPage: true });
  await enviar(adm, '#notas form[action$="/confirmar"] button');
  tela = await txt(adm);
  ok(/1 nota baixada do estoque/.test(tela) && /2\.089,59 m³/.test(tela) && /3\.029,90 t/.test(tela), 'nota de 32,5 t de Brita 1 baixada: 22,41 m³ a menos', tela.slice(0, 500));
  ok(sql("SELECT CONCAT(material_id,'|',quantidade,'|',unidade,'|',nf) FROM estoque_saidas") === '1|32.50|t|12345', 'saída gravada com a nota');
  // A mesma nota de novo não baixa duas vezes.
  await adm.setInputFiles('#notas input[name="xmls[]"]', [path.join(T.NOTAS, 'nota1.xml')]);
  await enviar(adm, '#notas form[action$="/estoque/notas"] button[type=submit]');
  ok(/já foi baixada/.test(await txt(adm)) && await adm.locator('#notas form[action$="/confirmar"]').count() === 0, 'nota já baixada: não baixa de novo');
  await enviar(adm, '#notas form[action$="/cancelar"] button');
  // Desfazer devolve à pilha.
  await enviar(adm, '#notas form[action$="/apagar"] button');
  ok(/Baixa da nota desfeita/.test(await txt(adm)) && /2\.112,00 m³/.test(await txt(adm)) && sql('SELECT COUNT(*) FROM estoque_saidas') === '0', 'desfazer devolve o material à pilha');
  // 146 XMLs de uma vez, com a mesma nota repetida: chegam todos e só um baixa.
  const xml = require('fs').readFileSync(path.join(T.NOTAS, 'nota1.xml'));
  await adm.setInputFiles('#notas input[name="xmls[]"]', Array.from({ length: 146 }, (_, i) => ({ name: `nota-${i + 1}.xml`, mimeType: 'text/xml', buffer: xml })));
  await enviar(adm, '#notas form[action$="/estoque/notas"] button[type=submit]');
  ok(await adm.locator('#notas tbody tr').count() === 146 && /Baixar 1 nota do estoque/.test(await txt(adm)) && (await txt(adm)).split('nota repetida nesta lista').length - 1 === 145, '146 XMLs de uma vez: todos lidos, a repetida não baixa duas vezes');
  await enviar(adm, '#notas form[action$="/cancelar"] button');
  // Material sem estoque: só "Iniciar carregamento"; forçar Estoque é recusado.
  sql('UPDATE materiais SET estoque=0 WHERE id=1');
  const semEstoque = await novaOrdem('9003');
  await maria.goto(BASE + `/carregamentos/${semEstoque}/iniciar`);
  ok(await maria.locator('button:has-text("Iniciar no Estoque")').count() === 0 && await maria.locator('button:has-text("Iniciar carregamento")').count() === 1, 'material sem estoque: só Iniciar carregamento');
  await maria.$eval(`form[action$="/carregamentos/${semEstoque}/iniciar"] button[name=origem]`, (b) => { b.value = 'estoque'; });
  await enviar(maria, `form[action$="/carregamentos/${semEstoque}/iniciar"] button[name=origem]`);
  ok(/Esse material não tem estoque/.test(await txt(maria)) && sql(`SELECT status FROM fila_carregamentos WHERE id=${semEstoque}`) === 'liberado', 'Estoque forçado em material sem estoque é recusado');
  T.resumo();
});
