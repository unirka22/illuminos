// Скрипты сайта

// Оплата: показываем нужные поля для выбранного способа
(function () {
  var form = document.getElementById('pay-form');
  if (!form) return;
  var card = document.getElementById('box-card'), phone = document.getElementById('box-phone');
  function sync() {
    var m = form.querySelector('input[name=method]:checked');
    var isCard = !m || m.value === 'card';
    card.hidden = !isCard;
    phone.hidden = isCard;
  }
  form.addEventListener('change', sync);
  sync();

  // Номер карты — группы по 4 цифры
  var num = document.getElementById('card_number');
  num.addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 ');
  });
  // Срок действия — ММ/ГГ
  var exp = document.getElementById('card_exp');
  exp.addEventListener('input', function () {
    var v = this.value.replace(/\D/g, '').slice(0, 4);
    this.value = v.length > 2 ? v.slice(0, 2) + '/' + v.slice(2) : v;
  });
})();

// Личный кабинет: открываем вкладку по якорю (#history)
(function () {
  if (location.hash === '#history') {
    var b = document.getElementById('history-btn');
    if (b && window.bootstrap) new bootstrap.Tab(b).show();
  }
})();
