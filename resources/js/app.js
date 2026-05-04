import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('salesInsight', () => ({
    filters: {
        startDate: '',
        endDate: '',
        hasEvent: '',
        rainfallThreshold: 10,
    },
    loading: false,
    charts: {},

    init() {
        requestAnimationFrame(() => {
            const d = window.SalesInsightData;
            if (d) {
                this.renderSalesTrend(d.salesTrend);
                this.renderEventImpact(d.eventImpact);
                this.renderRainfallImpact(d.rainfallImpact);
            }
            this.fetchTableData();
        });
    },

    buildQueryParams() {
        const params = new URLSearchParams();
        if (this.filters.startDate) params.set('start_date', this.filters.startDate);
        if (this.filters.endDate) params.set('end_date', this.filters.endDate);
        if (this.filters.hasEvent !== '') params.set('has_event', this.filters.hasEvent);
        if (this.filters.rainfallThreshold !== '') params.set('rainfall_threshold', this.filters.rainfallThreshold);
        return params;
    },

    async applyFilters() {
        this.loading = true;
        try {
            const params = this.buildQueryParams();
            const resp = await fetch(`/api/chart-data?${params}`);
            const data = await resp.json();
            this.renderSalesTrend(data.sales_trend);
            this.renderEventImpact(data.event_impact);
            this.renderRainfallImpact(data.rainfall_impact);
            this.fetchTableData();
        } finally {
            this.loading = false;
        }
    },

    resetFilters() {
        this.filters = { startDate: '', endDate: '', hasEvent: '', rainfallThreshold: 10 };
        this.applyFilters();
    },

    async fetchTableData(page = 1) {
        const params = this.buildQueryParams();
        params.set('per_page', 25);
        params.set('page', page);
        try {
            const resp = await fetch(`/api/sales-data?${params}`);
            const json = await resp.json();
            this.renderTable(json);
        } catch (e) {
            console.error('Gagal mengambil data tabel:', e);
        }
    },

    renderSalesTrend(data) {
        const canvas = document.getElementById('salesTrendChart');
        if (!canvas) return;
        const ctx2d = canvas.getContext('2d');
        if (!ctx2d) return;
        if (this.charts.salesTrend) this.charts.salesTrend.destroy();

        const labels = data.map(d => {
            const dt = new Date(d.date + 'T00:00:00');
            return dt.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        });
        const values = data.map(d => d.sales_qty);

        this.charts.salesTrend = new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Penjualan (pcs)',
                    data: values,
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.1,
                    spanGaps: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                scales: {
                    x: {
                        title: { display: true, text: 'Tanggal' },
                        ticks: { maxTicksLimit: 20, autoSkip: true }
                    },
                    y: { title: { display: true, text: 'Penjualan (pcs)' }, beginAtZero: true }
                }
            }
        });
    },

    renderEventImpact(data) {
        const ctx = document.getElementById('eventImpactChart');
        if (!ctx) return;
        if (this.charts.eventImpact) this.charts.eventImpact.destroy();

        this.charts.eventImpact = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [`Dengan Kegiatan\n(n=${data.with_event.count})`,
                         `Tanpa Kegiatan\n(n=${data.without_event.count})`],
                datasets: [{
                    label: 'Rata-rata Penjualan (pcs)',
                    data: [data.with_event.avg, data.without_event.avg],
                    backgroundColor: ['#10B981', '#EF4444'],
                    borderColor: ['#059669', '#DC2626'],
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { title: { display: true, text: 'Rata-rata Penjualan (pcs)' }, beginAtZero: true }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            afterLabel: (ctx) => {
                                const key = ctx.dataIndex === 0 ? 'with_event' : 'without_event';
                                return `Median: ${data[key].median}`;
                            }
                        }
                    }
                }
            }
        });
    },

    renderRainfallImpact(data) {
        const ctx = document.getElementById('rainfallImpactChart');
        if (!ctx) return;
        if (this.charts.rainfallImpact) this.charts.rainfallImpact.destroy();

        const threshold = data.high.threshold;
        this.charts.rainfallImpact = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [`Curah Hujan Tinggi (>${threshold}mm)\n(n=${data.high.count})`,
                         `Curah Hujan Rendah (\u2264${threshold}mm)\n(n=${data.low.count})`],
                datasets: [{
                    label: 'Rata-rata Penjualan (pcs)',
                    data: [data.high.avg, data.low.avg],
                    backgroundColor: ['#3B82F6', '#F59E0B'],
                    borderColor: ['#2563EB', '#D97706'],
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { title: { display: true, text: 'Rata-rata Penjualan (pcs)' }, beginAtZero: true }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            afterLabel: (ctx) => {
                                const key = ctx.dataIndex === 0 ? 'high' : 'low';
                                return `Median: ${data[key].median}`;
                            }
                        }
                    }
                }
            }
        });
    },

    renderTable(json) {
        const tbody = document.getElementById('dataTableBody');
        const pagination = document.getElementById('dataTablePagination');
        if (!tbody) return;
        const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        tbody.innerHTML = json.data.map((r, i) => `
            <tr class="${i % 2 === 0 ? 'bg-white' : 'bg-gray-50'} hover:bg-blue-50 transition">
                <td class="px-4 py-2 border-b border-gray-200 text-sm">${r.date}</td>
                <td class="px-4 py-2 border-b border-gray-200 text-sm">${dayNames[r.day_of_week]}</td>
                <td class="px-4 py-2 border-b border-gray-200 text-sm">
                    <span class="${r.has_event ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'} px-2 py-0.5 rounded text-xs font-medium">
                        ${r.has_event ? 'Ya' : 'Tidak'}
                    </span>
                </td>
                <td class="px-4 py-2 border-b border-gray-200 text-sm text-right">${r.rainfall_mm}</td>
                <td class="px-4 py-2 border-b border-gray-200 text-sm text-right font-medium">${r.sales_qty}</td>
            </tr>
        `).join('');

        const links = json.links || [];
        pagination.innerHTML = links.map(link => {
            if (link.url === null) {
                return `<span class="px-3 py-1 text-sm text-gray-400">${link.label}</span>`;
            }
            const active = link.active ? 'bg-blue-600 text-white' : 'bg-white text-blue-600 hover:bg-blue-50';
            const page = new URL(link.url).searchParams.get('page');
            return `<button @click="fetchTableData(${page})"
                class="px-3 py-1 text-sm rounded border border-gray-300 ${active} transition">${link.label}</button>`;
        }).join('');
    },
}));

Alpine.start();

// Export helpers (global scope for onclick handlers)
window.exportChart = function(chartId, format) {
    const el = document.querySelector('[x-data]');
    if (!el || !el._x_dataStack) return alert('Grafik belum tersedia.');
    const alpine = el._x_dataStack[0];
    const chart = alpine.charts[chartId === 'salesTrendChart' ? 'salesTrend' :
        chartId === 'eventImpactChart' ? 'eventImpact' : 'rainfallImpact'];

    if (!chart) return alert('Grafik belum tersedia.');

    if (format === 'png') {
        const link = document.createElement('a');
        link.download = `${chartId}.png`;
        link.href = chart.toBase64Image();
        link.click();
    } else if (format === 'pdf') {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('landscape', 'mm', 'a4');
        const img = chart.toBase64Image();
        pdf.addImage(img, 'PNG', 10, 10, 277, 150);
        pdf.save(`${chartId}.pdf`);
    }
};
