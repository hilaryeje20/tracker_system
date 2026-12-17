<?php

/**
 * @var array $stats
 */
?>
<?= view('templates/head', ['title' => 'System Usage Analytics']) ?>

<style>
    .clickable-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .clickable-card:hover {
        transform: scale(1.03);
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    }

    .timeframe-card.border-primary {
        border-width: 2px !important;
        box-shadow: 0 0 15px rgba(13, 110, 253, 0.2);
    }

    .legend-card:hover {
        transform: translateX(5px);
    }

    @keyframes spinIn {
        from {
            transform: rotate(-90deg) scale(0.8);
            opacity: 0;
        }

        to {
            transform: rotate(0deg) scale(1);
            opacity: 1;
        }
    }

    .pie-chart-anim {
        animation: spinIn 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
    }
</style>

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h3 class="mb-0 fw-bold"><i class="fa-solid fa-chart-pie me-2"></i> System Usage Analytics</h3>
        <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary d-flex align-items-center">
            <i class="fa-solid fa-arrow-left me-2"></i> Back
        </a>
    </div>

    <div class="row justify-content-center mb-3">
        <div class="col-md-4 col-lg-2 mt-3">
            <div class="card text-center clickable-card timeframe-card active-card border-primary" data-timeframe="daily" style="cursor: pointer; transition: all 0.2s;">
                <div class="card-body py-4">
                    <h4 class="mb-0 fw-bold text-primary">Today</h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2 mt-3">
            <div class="card text-center clickable-card timeframe-card" data-timeframe="weekly" style="cursor: pointer; transition: all 0.2s;">
                <div class="card-body py-4">
                    <h4 class="mb-0 fw-bold text-primary">Week</h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2 mt-3">
            <div class="card text-center clickable-card timeframe-card" data-timeframe="monthly" style="cursor: pointer; transition: all 0.2s;">
                <div class="card-body py-4">
                    <h4 class="mb-0 fw-bold text-primary">Month</h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2 mt-3">
            <div class="card text-center clickable-card timeframe-card" data-timeframe="yearly" style="cursor: pointer; transition: all 0.2s;">
                <div class="card-body py-4">
                    <h4 class="mb-0 fw-bold text-primary">Year</h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2 mt-3">
            <div class="card text-center clickable-card timeframe-card" data-timeframe="total" style="cursor: pointer; transition: all 0.2s;">
                <div class="card-body py-4">
                    <h4 class="mb-0 fw-bold text-primary">Total</h4>
                </div>
            </div>
        </div>
    </div>

    <div id="subFilterContainer" class="d-flex justify-content-center align-items-center gap-2 mb-4">
        <!-- Injected dynamically based on active timeframe -->
    </div>

    <div class="row justify-content-center mt-3">
        <div class="col-12 col-md-10">
            <h4 id="chartTitle" class="fw-bold mb-4 text-center text-primary">System Usage: Today</h4>

            <div id="noDataMessage" class="d-none text-center text-muted py-5 my-5">
                <i class="fa-solid fa-folder-open fa-3x mb-3"></i>
                <h5>No Activity</h5>
                <p>There are no transactions recorded for this timeframe.</p>
            </div>

            <div id="nativeGraphContainer" class="w-100 px-3"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const rawStats = <?= json_encode($stats ?? []) ?>;
    const filterUsageUrl = '<?= site_url("api/admin/system-usage/filter") ?>';

    document.addEventListener('DOMContentLoaded', () => {
        const noDataMessage = document.getElementById('noDataMessage');
        const chartTitle = document.getElementById('chartTitle');
        const graphContainer = document.getElementById('nativeGraphContainer');
        const subFilterContainer = document.getElementById('subFilterContainer');

        const pieColors = [
            '#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0',
            '#6610f2', '#fd7e14', '#20c997', '#6c757d', '#d63384'
        ];

        let currentActiveTimeframe = 'daily';

        function renderSubFilters(timeframe) {
            subFilterContainer.innerHTML = '';
            const currentYear = new Date().getFullYear();
            const currentMonth = new Date().getMonth() + 1;

            const monthOptions = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ].map((name, idx) => `<option value="${idx + 1}" ${currentMonth === idx + 1 ? 'selected' : ''}>${name}</option>`).join('');

            if (timeframe === 'weekly') {
                subFilterContainer.innerHTML = `
                    <label class="fw-bold small text-muted me-2">Select Week & Month:</label>
                    <select id="subWeekSelect" class="form-select form-select-sm w-auto me-2">
                        <option value="1">Week 1 (Days 1-7)</option>
                        <option value="2">Week 2 (Days 8-14)</option>
                        <option value="3">Week 3 (Days 15-21)</option>
                        <option value="4">Week 4+ (Days 22-End)</option>
                    </select>
                    <select id="subWeekMonthSelect" class="form-select form-select-sm w-auto me-2">
                        ${monthOptions}
                    </select>
                    <select id="subWeekYearSelect" class="form-select form-select-sm w-auto">
                        <option value="${currentYear}">${currentYear}</option>
                        <option value="${currentYear - 1}">${currentYear - 1}</option>
                    </select>
                `;
            } else if (timeframe === 'monthly') {
                subFilterContainer.innerHTML = `
                    <label class="fw-bold small text-muted me-2">Select Month & Year:</label>
                    <select id="subMonthSelect" class="form-select form-select-sm w-auto me-2">
                        ${monthOptions}
                    </select>
                    <select id="subMonthYearSelect" class="form-select form-select-sm w-auto">
                        <option value="${currentYear}">${currentYear}</option>
                        <option value="${currentYear - 1}">${currentYear - 1}</option>
                    </select>
                `;
            } else if (timeframe === 'yearly') {
                subFilterContainer.innerHTML = `
                    <label class="fw-bold small text-muted me-2">Select Year:</label>
                    <select id="subYearSelect" class="form-select form-select-sm w-auto">
                        <option value="${currentYear}">${currentYear}</option>
                        <option value="${currentYear - 1}">${currentYear - 1}</option>
                        <option value="${currentYear - 2}">${currentYear - 2}</option>
                    </select>
                `;
            }

            subFilterContainer.querySelectorAll('select').forEach(sel => {
                sel.addEventListener('change', () => fetchAndRenderChart(currentActiveTimeframe));
            });
        }

        function fetchAndRenderChart(timeframe) {
            currentActiveTimeframe = timeframe;
            const labels = {
                daily: 'Today',
                weekly: 'Week',
                monthly: 'Month',
                yearly: 'Year',
                total: 'Total'
            };

            chartTitle.innerText = `System Usage: ${labels[timeframe] || 'Today'}`;

            let url = `${filterUsageUrl}?timeframe=${timeframe}`;
            if (timeframe === 'weekly') {
                const weekVal = document.getElementById('subWeekSelect')?.value;
                const monthVal = document.getElementById('subWeekMonthSelect')?.value;
                const yearVal = document.getElementById('subWeekYearSelect')?.value;
                if (weekVal) url += `&week=${weekVal}`;
                if (monthVal) url += `&month=${monthVal}`;
                if (yearVal) url += `&year=${yearVal}`;
            } else if (timeframe === 'monthly') {
                const monthVal = document.getElementById('subMonthSelect')?.value;
                const yearVal = document.getElementById('subMonthYearSelect')?.value;
                if (monthVal) url += `&month=${monthVal}`;
                if (yearVal) url += `&year=${yearVal}`;
            } else if (timeframe === 'yearly') {
                const yearVal = document.getElementById('subYearSelect')?.value;
                if (yearVal) url += `&year=${yearVal}`;
            }

            fetch(url, {
                    credentials: 'same-origin'
                })
                .then(res => res.json())
                .then(statsData => renderChartData(statsData, timeframe))
                .catch(err => console.error("Error fetching filtered usage stats:", err));
        }

        function renderChartData(statsData, timeframe) {
            const activeOffices = statsData
                .map(stat => ({
                    ...stat,
                    count: Number(stat.count) || 0
                }))
                .filter(stat => stat.count > 0);

            if (activeOffices.length === 0) {
                noDataMessage.classList.remove('d-none');
                graphContainer.classList.add('d-none');
                return;
            }

            noDataMessage.classList.add('d-none');
            graphContainer.classList.remove('d-none');

            const grandTotal = activeOffices.reduce((sum, stat) => sum + stat.count, 0);

            let conicSegments = [];
            let currentDegree = 0;
            let legendHtml = '';

            activeOffices.forEach((stat, index) => {
                const val = stat.count;
                const pct = (val / grandTotal) * 100;
                const colorHex = pieColors[index % pieColors.length];

                conicSegments.push(`${colorHex} ${currentDegree}% ${currentDegree + pct}%`);
                currentDegree += pct;

                const textColor = (colorHex === '#ffc107' || colorHex === '#0dcaf0' || colorHex === '#20c997') ? '#212529' : '#ffffff';

                legendHtml += `
                    <div class="col-12 mb-3">
                        <div class="d-flex align-items-center p-3 rounded shadow-sm h-100 legend-card" style="background-color: var(--bs-tertiary-bg); border-left: 5px solid ${colorHex}; transition: transform 0.2s;">
                            <div class="me-auto">
                                <h6 class="mb-1 fw-bold">${stat.office}</h6>
                                <span class="badge border" style="background-color: ${colorHex}; color: ${textColor}; border-color: ${colorHex} !important;">
                                    <i class="fa-solid fa-file-lines me-1"></i> ${val} Transactions
                                </span>
                            </div>
                            <div class="fs-4 fw-bold ms-3" style="color: ${colorHex};">${pct.toFixed(1)}%</div>
                        </div>
                    </div>
                `;
            });

            const gradientString = `conic-gradient(${conicSegments.join(', ')})`;

            graphContainer.innerHTML = `
                <div class="row align-items-center">
                    <div class="col-md-5 d-flex justify-content-center mb-4 mb-md-0 pt-2">
                        <div class="shadow-lg pie-chart-anim" style="
                            width: 280px; 
                            height: 280px; 
                            border-radius: 50%; 
                            background: ${gradientString}; 
                            border: 6px solid var(--bs-body-bg);
                            transition: transform 0.4s ease-in-out;">
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="row px-2" style="max-height: 380px; overflow-y: auto; overflow-x: hidden;">
                            ${legendHtml}
                        </div>
                    </div>
                </div>
            `;
        }

        fetchAndRenderChart('daily');

        document.querySelectorAll('.timeframe-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.timeframe-card').forEach(c => {
                    c.classList.remove('border-primary');
                    c.style.transform = 'scale(1)';
                });

                this.classList.add('border-primary');
                this.style.transform = 'scale(1.03)';

                const timeframe = this.getAttribute('data-timeframe');
                renderSubFilters(timeframe);
                fetchAndRenderChart(timeframe);
            });
        });
    });
</script>
</body>

</html>