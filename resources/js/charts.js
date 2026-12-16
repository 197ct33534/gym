import ApexCharts from 'apexcharts/line';

const formatDay = new Intl.DateTimeFormat('vi-VN', {day:'2-digit',month:'2-digit',timeZone:'UTC'});

for (const node of document.querySelectorAll('[data-trend]')) {
    const {unit, label, trend} = node.dataset;
    const data = JSON.parse(trend).map(({x, y}) => ({x: Date.parse(x + 'T00:00:00Z'), y}));
    const chart = new ApexCharts(node, {
        chart: {
            fontFamily: 'JetBrains Mono Variable, monospace', type: 'line', height: 240, background: 'transparent', foreColor: '#aeb1b6',
            toolbar: {show: false}, zoom: {enabled: false}, animations: {enabled: false},
        },
        series: [{name: label, data}],
        colors: [unit === 'kg' ? '#E84C22' : '#F2F1ED'],
        stroke: {width: 3, curve: 'straight'},
        markers: {size: data.length > 30 ? 3 : 5, showNullDataPoints: false, strokeWidth: 0},
        grid: {borderColor: '#26292E'},
        xaxis: {
            type: 'datetime', min: data[0].x, max: data.at(-1).x,
            labels: {formatter: (value, time) => formatDay.format(time)},
            axisTicks: {show: false}, axisBorder: {show: false},
        },
        yaxis: {labels: {formatter: value => Number(value.toFixed(2)) + ' ' + unit}},
        tooltip: {theme: 'dark', x: {format: 'dd/MM/yyyy'}, y: {formatter: value => value + ' ' + unit}},
    });
    chart.render().catch(() => { node.textContent = 'Không tải được biểu đồ. Xem số đo trong lịch sử bên dưới.'; });
}
