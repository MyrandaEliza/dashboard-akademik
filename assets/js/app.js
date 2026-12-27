(function () {
  var COLORS = ['#60A5FA', '#2563EB', '#164A9B', '#BFDBFE'];
  var PIE = ['#164A9B', '#60A5FA', '#BFDBFE'];
  var LINE = ['#2563EB', '#60A5FA', '#164A9B', '#0EA5E9', '#93C5FD', '#1E3A8A'];
  document.querySelectorAll('canvas[data-chart]').forEach(function (cv) {
    var c = JSON.parse(cv.dataset.chart);
    var line = c.type === 'line', pie = c.type === 'doughnut';
    var datasets = c.datasets.map(function (d, i) {
      var o = { label: d.label, data: d.data };
      if (pie) { o.backgroundColor = PIE; o.borderWidth = 2; }
      else if (line) { o.borderColor = LINE[i % LINE.length]; o.backgroundColor = o.borderColor; o.tension = .3; o.pointRadius = 4; o.spanGaps = true; }
      else { o.backgroundColor = COLORS[i === 0 ? 0 : i]; o.borderRadius = 6; }
      return o;
    });
    var opt = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: pie || datasets.length > 1, position: pie ? 'right' : 'bottom' } } };
    if (!pie) {
      opt.scales = { y: { beginAtZero: !c.min, grid: { color: '#E2E8F0' }, ticks: c.int ? { precision: 0 } : {} }, x: { grid: { display: false } } };
      if (c.max) opt.scales.y.max = c.max;
      if (c.min) opt.scales.y.min = c.min;
    }
    new Chart(cv, { type: c.type, data: { labels: c.labels, datasets: datasets }, options: opt });
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });
  var b = document.getElementById('menuBtn'), s = document.getElementById('sidebar');
  if (b) b.addEventListener('click', function () { s.classList.toggle('open'); });
})();
