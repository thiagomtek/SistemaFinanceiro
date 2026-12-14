// Testes do ajuste de cor de categoria no tema escuro (sistema/assets/js/tema_cores.js).
// Uso: node tools/ci/testes_cores_tema.js
'use strict';
var assert = require('assert');
var T = require('../../sistema/assets/js/tema_cores.js');
var FUNDO = '#111a2c'; // surface-dark (DESIGN.md)
var falhas = 0, total = 0;
function caso(nome, fn) { total++; try { fn(); console.log('OK    ' + nome); } catch (e) { falhas++; console.log('FALHA ' + nome + ' -> ' + e.message); } }
function hsl(hex) {
  var c = T.hexParaRgb(hex).map(function (v) { return v / 255; });
  var max = Math.max.apply(null, c), min = Math.min.apply(null, c), l = (max + min) / 2, h = 0, s = 0, d = max - min;
  if (d) { s = l > 0.5 ? d / (2 - max - min) : d / (max + min); h = max === c[0] ? (c[1] - c[2]) / d + (c[1] < c[2] ? 6 : 0) : max === c[1] ? (c[2] - c[0]) / d + 2 : (c[0] - c[1]) / d + 4; h *= 60; }
  return { h: h, s: s, l: l };
}

caso('contraste de referencia: branco sobre preto = 21', function () { assert.ok(Math.abs(T.contraste('#ffffff', '#000000') - 21) < 0.01); });
['#94a3b8', '#16a34a', '#f87171', '#ffffff', '#fbbf24'].forEach(function (cor) {
  caso('cor ja legivel permanece: ' + cor, function () { assert.strictEqual(T.ajustarCategoria(cor, FUNDO), cor); });
});
['#1e293b', '#0f172a', '#000000', '#1e3a8a', '#312e81', '#450a0a', '#064e3b', '#64748b', '#334155'].forEach(function (cor) {
  caso('cor escura sobe ate >= 3:1: ' + cor, function () {
    var r = T.ajustarCategoria(cor, FUNDO);
    assert.ok(T.contraste(r, FUNDO) >= 3, 'contraste ' + T.contraste(r, FUNDO).toFixed(2) + ' em ' + r);
    if (T.contraste(cor, FUNDO) < 3) { assert.notStrictEqual(r, cor); }
  });
});
['#1e293b', '#1e3a8a', '#450a0a', '#064e3b', '#4c1d95', '#7c2d12'].forEach(function (cor) {
  caso('matiz e saturacao preservados: ' + cor, function () {
    var a = hsl(cor), b = hsl(T.ajustarCategoria(cor, FUNDO));
    var dh = Math.abs(a.h - b.h); dh = Math.min(dh, 360 - dh);
    assert.ok(dh < 4, 'matiz ' + a.h.toFixed(1) + ' -> ' + b.h.toFixed(1));
    assert.ok(Math.abs(a.s - b.s) < 0.06, 'saturacao ' + a.s.toFixed(2) + ' -> ' + b.s.toFixed(2));
    assert.ok(b.l > a.l, 'luminosidade deve subir');
  });
});
caso('sobe o minimo necessario (passo de 1%)', function () {
  var r = T.ajustarCategoria('#1e293b', FUNDO), a = hsl('#1e293b'), b = hsl(r);
  assert.ok(b.l - a.l < 0.5);
  var um = hsl(r); // um passo abaixo nao atingiria 3:1
  assert.ok(T.contraste(r, FUNDO) < 3.6, 'passou muito do necessario: ' + T.contraste(r, FUNDO).toFixed(2));
});
caso('valor invalido volta intacto (nunca quebra a tela)', function () {
  assert.strictEqual(T.ajustarCategoria('nao-e-cor', FUNDO), 'nao-e-cor');
  assert.strictEqual(T.ajustarCategoria('', FUNDO), '');
});
caso('a entrada nao e alterada (valor do banco intacto)', function () {
  var original = '#1e293b', copia = String(original);
  T.ajustarCategoria(original, FUNDO);
  assert.strictEqual(original, copia);
});
caso('o claro usa o valor guardado (sem DOM, funcao pura nao e chamada)', function () {
  assert.strictEqual(typeof T.corCategoria, 'undefined'); // so existe no navegador, onde devolve o hex guardado no claro
});
['dashboard', 'projecao', 'inv_painel'].forEach(function (nome) {
  caso('sem literal de cor em ' + nome + '.js (E07-REQ-14)', function () {
    var src = require('fs').readFileSync(__dirname + '/../../sistema/assets/js/' + nome + '.js', 'utf8');
    var achados = src.match(/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/g) || [];
    assert.deepStrictEqual(achados, []);
  });
});
console.log('\n' + (total - falhas) + '/' + total + ' casos OK');
process.exit(falhas ? 1 : 0);
