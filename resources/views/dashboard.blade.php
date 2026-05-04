<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SalesInsight — Visualisasi Data Penjualan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
    <style>
        body { background: #f5f6fa; font-size: .95rem; }
        .navbar { background: linear-gradient(135deg, #1e3a5f, #2c5282) !important; }
        .card { border: none; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .card-header { background: #fff; border-bottom: 1px solid #eef0f5; font-weight: 600; font-size: .95rem; }
        .table { font-size: .92rem; }
        .table th { font-size: .8rem; text-transform: uppercase; letter-spacing: .5px; color: #6c757d; }
        .form-control, .form-select { font-size: .9rem; }
        .btn { font-size: .875rem; }
        .btn-sm { font-size: .825rem; }
        .form-label { font-size: .85rem; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark mb-4">
    <div class="container-fluid px-4" style="max-width:1400px">
        <span class="navbar-brand fs-5 fw-semibold">
            <i class="bi bi-graph-up-arrow me-2"></i>SalesInsight
        </span>
        <span class="text-white-50 small d-none d-sm-inline">Visualisasi Data Penjualan</span>
    </div>
</nav>

<div class="container-fluid px-4" style="max-width:1400px">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Row: Import + Filter --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body py-3">
                    <h6 class="card-title mb-2"><i class="bi bi-upload me-1"></i>Unggah Data</h6>
                    <form action="{{ route('import.upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="input-group input-group-sm">
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="form-control">
                            <button type="submit" class="btn btn-primary">Unggah</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body py-3">
                    <h6 class="card-title mb-2"><i class="bi bi-funnel me-1"></i>Filter</h6>
                    <div class="row g-2 align-items-end">
                        <div class="col-auto">
                            <label class="form-label small mb-1 fw-medium">Dari</label>
                            <input type="date" id="filterStart" class="form-control form-control-sm" style="width:140px">
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-1 fw-medium">Sampai</label>
                            <input type="date" id="filterEnd" class="form-control form-control-sm" style="width:140px">
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-1 fw-medium">Kegiatan</label>
                            <select id="filterEvent" class="form-select form-select-sm" style="width:150px">
                                <option value="">Semua</option>
                                <option value="1">Dengan Kegiatan</option>
                                <option value="0">Tanpa Kegiatan</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-1 fw-medium">Batas Hujan (mm)</label>
                            <input type="number" id="filterRain" value="10" step="0.1" min="0" class="form-control form-control-sm" style="width:85px">
                        </div>
                        <div class="col-auto">
                            <button onclick="applyFilters()" class="btn btn-primary btn-sm px-3"><i class="bi bi-check2 me-1"></i>Terapkan</button>
                            <button onclick="resetFilters()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </div>
                        <div class="col-auto">
                            <span id="loading" class="text-primary small d-none"><span class="spinner-border spinner-border-sm me-1"></span>Memuat</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-3">
        {{-- Line Chart --}}
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <span><i class="bi bi-graph-up text-primary me-1"></i>Tren Penjualan</span>
                    <div class="btn-group btn-group-sm">
                        <button onclick="exportChart('salesTrendChart','png')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-image"></i> PNG</button>
                        <a href="{{ route('export.csv') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-text"></i> CSV</a>
                        <button onclick="exportChart('salesTrendChart','pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf"></i> PDF</button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div style="height: 420px;"><canvas id="salesTrendChart"></canvas></div>
                </div>
            </div>
        </div>
        {{-- Bar Charts --}}
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <span><i class="bi bi-bar-chart text-success me-1"></i>Dampak Kegiatan</span>
                    <div class="btn-group btn-group-sm">
                        <button onclick="exportChart('eventImpactChart','png')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-image"></i></button>
                        <button onclick="exportChart('eventImpactChart','pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf"></i></button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div style="height: 340px;"><canvas id="eventImpactChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <span><i class="bi bi-bar-chart text-warning me-1"></i>Dampak Curah Hujan</span>
                    <div class="btn-group btn-group-sm">
                        <button onclick="exportChart('rainfallImpactChart','png')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-image"></i></button>
                        <button onclick="exportChart('rainfallImpactChart','pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf"></i></button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div style="height: 340px;"><canvas id="rainfallImpactChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card mb-4">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table me-1"></i>Data Penjualan</span>
            <small class="text-muted" id="tableInfo"></small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3 py-2">Tanggal</th>
                        <th class="py-2">Hari</th>
                        <th class="py-2">Kegiatan</th>
                        <th class="text-end py-2">Curah Hujan (mm)</th>
                        <th class="text-end pe-3 py-2">Penjualan (pcs)</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <tr><td colspan="5" class="text-center text-muted py-5">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="pagination" class="card-footer bg-white d-flex justify-content-center gap-1 flex-wrap py-2"></div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const charts = {};

function q(id) { return document.getElementById(id); }
function buildParams() {
    const p = new URLSearchParams();
    const s = q('filterStart').value, e = q('filterEnd').value, ev = q('filterEvent').value, r = q('filterRain').value;
    if (s) p.set('start_date', s);
    if (e) p.set('end_date', e);
    if (ev !== '') p.set('has_event', ev);
    if (r !== '') p.set('rainfall_threshold', r);
    return p;
}

async function applyFilters() {
    q('loading').classList.remove('d-none');
    try {
        const p = buildParams();
        const [cr, tr] = await Promise.all([
            fetch('/api/chart-data?' + p),
            fetch('/api/sales-data?per_page=25&' + p)
        ]);
        const cd = await cr.json(), td = await tr.json();
        renderSalesTrend(cd.sales_trend);
        renderEventImpact(cd.event_impact);
        renderRainfallImpact(cd.rainfall_impact);
        renderTable(td);
    } finally { q('loading').classList.add('d-none'); }
}

function resetFilters() {
    q('filterStart').value = '';
    q('filterEnd').value = '';
    q('filterEvent').value = '';
    q('filterRain').value = '10';
    applyFilters();
}

function renderSalesTrend(data) {
    if (charts.salesTrend) charts.salesTrend.destroy();
    charts.salesTrend = new Chart(q('salesTrendChart'), {
        type: 'line',
        data: {
            labels: data.map(d => new Date(d.date + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })),
            datasets: [{
                label: 'Penjualan (pcs)',
                data: data.map(d => d.sales_qty),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13,110,253,0.08)',
                fill: true,
                tension: 0.15,
                pointRadius: 0,
                pointHoverRadius: 4,
                spanGaps: false,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { maxTicksLimit: 15, autoSkip: true }, grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#f0f0f0' } }
            }
        }
    });
}

function renderEventImpact(data) {
    if (charts.eventImpact) charts.eventImpact.destroy();
    charts.eventImpact = new Chart(q('eventImpactChart'), {
        type: 'bar',
        data: {
            labels: ['Dengan Kegiatan', 'Tanpa Kegiatan'],
            datasets: [{
                data: [data.with_event.avg, data.without_event.avg],
                backgroundColor: ['#198754', '#dc3545'],
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: {
                    label: (ctx) => 'Rata-rata: ' + ctx.raw + ' pcs',
                    afterLabel: (ctx) => 'Median: ' + (ctx.dataIndex === 0 ? data.with_event.median : data.without_event.median) + ' | n=' + (ctx.dataIndex === 0 ? data.with_event.count : data.without_event.count)
                }}
            },
            scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } } }
        }
    });
}

function renderRainfallImpact(data) {
    if (charts.rainfallImpact) charts.rainfallImpact.destroy();
    const t = data.high.threshold;
    charts.rainfallImpact = new Chart(q('rainfallImpactChart'), {
        type: 'bar',
        data: {
            labels: ['Curah Hujan Tinggi', 'Curah Hujan Rendah'],
            datasets: [{
                data: [data.high.avg, data.low.avg],
                backgroundColor: ['#0d6efd', '#ffc107'],
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: {
                    label: (ctx) => 'Rata-rata: ' + ctx.raw + ' pcs',
                    afterLabel: (ctx) => 'Median: ' + (ctx.dataIndex === 0 ? data.high.median : data.low.median) + ' | n=' + (ctx.dataIndex === 0 ? data.high.count : data.low.count) + ' (batas: ' + t + 'mm)'
                }}
            },
            scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } } }
        }
    });
}

async function fetchTable(page) {
    const p = buildParams();
    p.set('per_page', 25);
    if (page) p.set('page', page);
    const td = await (await fetch('/api/sales-data?' + p)).json();
    renderTable(td);
}

function renderTable(json) {
    q('tableInfo').textContent = 'Total: ' + json.total + ' baris';
    q('tableBody').innerHTML = json.data.map(r =>
        `<tr>
            <td class="ps-3 py-1">${r.date.split('T')[0]}</td>
            <td class="py-1">${dayNames[r.day_of_week]}</td>
            <td class="py-1"><span class="badge ${r.has_event ? 'bg-success' : 'bg-secondary bg-opacity-50'}">${r.has_event ? 'Ya' : 'Tidak'}</span></td>
            <td class="text-end py-1">${r.rainfall_mm}</td>
            <td class="text-end pe-3 py-1 fw-medium">${r.sales_qty}</td>
        </tr>`
    ).join('');

    const links = json.links || [];
    q('pagination').innerHTML = links.map(link => {
        if (link.url === null) return `<span class="btn btn-sm btn-light disabled">${link.label}</span>`;
        const cls = link.active ? 'btn btn-sm btn-primary' : 'btn btn-sm btn-light';
        const page = new URL(link.url).searchParams.get('page');
        return `<button onclick="fetchTable(${page})" class="${cls}">${link.label}</button>`;
    }).join('');
}

function exportChart(id, format) {
    const map = { salesTrendChart: 'salesTrend', eventImpactChart: 'eventImpact', rainfallImpactChart: 'rainfallImpact' };
    const chart = charts[map[id]];
    if (!chart) return alert('Grafik belum tersedia.');
    if (format === 'png') {
        const a = document.createElement('a');
        a.download = id + '.png';
        a.href = chart.toBase64Image();
        a.click();
    } else if (format === 'pdf') {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('landscape', 'mm', 'a4');
        pdf.addImage(chart.toBase64Image(), 'PNG', 10, 10, 277, 150);
        pdf.save(id + '.pdf');
    }
}

// Init
renderSalesTrend(@json($salesTrend));
renderEventImpact(@json($eventImpact));
renderRainfallImpact(@json($rainfallImpact));
fetchTable();
</script>
</body>
</html>
