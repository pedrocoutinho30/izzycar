/* Formulário de pedido de legalização (/formulario-legalizacao).
   Melhoria progressiva: a data de entrada em Portugal só aparece quando o carro já está em Portugal.
   Sem JS o campo fica sempre visível (opcional; o servidor só o exige quando a resposta é "sim"). */
(function () {
  var form = document.querySelector('[data-legalization-form]');
  if (!form) return;
  var select = form.querySelector('[data-legalization-in-pt]');
  var box = form.querySelector('[data-legalization-entry]');
  if (!select || !box) return;

  function update() { box.hidden = select.value === 'nao'; }
  select.addEventListener('change', update);
  update();
})();
