<!-- Reuse the overview CSS to keep the design consistent -->
<link rel="stylesheet" href="{{ asset('CSS/Administrator/overview.css') }}">
<link rel="stylesheet" href="{{ asset('CSS/Administrator/salerep.css') }}">

<!-- Filter Bar for Sales Reports (Date, Month, Year) -->
<div class="card border rounded p-3 mb-3 shadow-sm sales-reports-filter-bar" style="background-color: #443627; border-color: #443627;">
    <div class="sales-filter-bar-inner d-flex flex-wrap align-items-center justify-content-between gap-2 gap-md-3">
        <div class="d-flex align-items-center gap-2 sales-filter-title-wrapper" style="min-width: 0; max-width: 320px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#FAF8F5" viewBox="0 0 16 16" class="flex-shrink-0">
                <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
            </svg>
            <div class="sales-filter-title-text" style="min-width: 0;">
                <h6 class="fw-bold m-0" style="color: #FAF8F5;">Sales Reports Filter</h6>
                <small id="salesFilterSubtitle" class="d-block" style="color: rgba(245, 247, 223, 0.9);" title="Showing live sales data for Today">Showing live sales data for Today</small>
            </div>
        </div>

        <div class="sales-filter-controls-wrapper d-flex flex-wrap align-items-center gap-2">
            <!-- Year & Month Selectors (Always side-by-side in the same row) -->
            <div class="sales-filter-ym-row d-flex align-items-center gap-2 flex-nowrap">
                <!-- Year Selector -->
                <div class="sales-filter-year-col">
                    <select id="salesFilterYear" class="form-select form-select-sm border-0 fw-semibold" style="min-width: 88px; background-color: #FAF8F5; color: #443627;" aria-label="Filter Year">
                        @php
                            $currentYear = (int) now()->setTimezone('Asia/Manila')->format('Y');
                        @endphp
                        @for($y = $currentYear + 1; $y >= $currentYear - 4; $y--)
                            <option value="{{ $y }}" {{ $y === $currentYear ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <!-- Month Selector -->
                <div class="sales-filter-month-col">
                    <select id="salesFilterMonth" class="form-select form-select-sm border-0 fw-semibold" style="min-width: 120px; background-color: #FAF8F5; color: #443627;" aria-label="Filter Month">
                        @php
                            $currentMonth = (int) now()->setTimezone('Asia/Manila')->format('n');
                            $months = [
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                            ];
                        @endphp
                        <option value="all">All Months</option>
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}" {{ $num === $currentMonth ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Main Sales Reports Filter Buttons: This Month, Today, Yearly, Monthly, Weekly, Custom (M/D/Y) -->
            <div class="sales-filter-nav-group position-relative d-inline-flex align-items-center p-1 rounded" id="salesFilterGroup" role="group" aria-label="Sales Reports Filter Controls" style="background-color: #FAF8F5; border: 1px solid rgba(68, 54, 39, 0.3);">
                <!-- Sliding highlight pill element -->
                <div class="sales-filter-slider position-absolute" id="salesFilterSlider" aria-hidden="true"></div>

                <button type="button" id="salesFilterThisMonthBtn" class="btn btn-sm sales-filter-btn position-relative" data-filter="this_month">
                    This Month
                </button>
                <button type="button" id="salesFilterTodayBtn" class="btn btn-sm sales-filter-btn active" data-filter="today">
                    Today
                </button>
                <button type="button" id="salesFilterYearlyBtn" class="btn btn-sm sales-filter-btn position-relative" data-filter="yearly">
                    Yearly
                </button>
                <button type="button" id="salesFilterMonthlyBtn" class="btn btn-sm sales-filter-btn position-relative" data-filter="monthly">
                    Monthly
                </button>
                <button type="button" id="salesFilterWeeklyBtn" class="btn btn-sm sales-filter-btn position-relative" data-filter="weekly">
                    Weekly
                </button>
                <button type="button" id="salesFilterCustomBtn" class="btn btn-sm sales-filter-btn position-relative d-inline-flex align-items-center gap-1" data-filter="custom">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
                    </svg>
                    Custom
                </button>
            </div>

            <!-- Single Calendar Date Picker for Custom Filter (M/D/Y format) -->
            <div class="d-flex align-items-center gap-1 position-relative" id="salesCustomDatePickerWrapper">
                <div class="input-group input-group-sm" style="width: 145px;">
                    <button type="button" class="input-group-text border-0 px-2" id="salesCustomCalIcon" title="Open Calendar Picker" style="background-color: #FAF8F5 !important; color: #443627;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="#443627" viewBox="0 0 16 16">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
                        </svg>
                    </button>
                    <input type="text" id="salesCustomDateInput" class="form-control form-control-sm border-0 text-center fw-semibold" placeholder="M/D/Y" title="Select single date (M/D/Y format)" style="background-color: #FAF8F5; color: #443627;">
                    <!-- Native date input backing calendar picker -->
                    <input type="date" id="salesFilterDate" class="position-absolute" style="opacity: 0; width: 1px; height: 1px; pointer-events: none; left: 0; top: 0;" tabindex="-1">
                </div>
                <button type="button" id="salesFilterClearDateBtn" class="btn btn-sm btn-outline-light text-nowrap d-none" title="Clear specific day filter">
                    &times;
                </button>
            </div>

            <!-- Export to PDF Button (Direct .pdf Download with Charts) -->
            {{-- Original:
            <button type="button" id="salesExportExcelBtn" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1" title="Export Sales Reports data and charts to Excel (.xlsx)">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                    <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                </svg>
                Export to Excel
            </button>
            --}}
            <button type="button" id="salesExportPdfBtn" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1" title="Export Sales Reports data and charts to PDF (.pdf)">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/>
                    <path d="M4.603 14.087a.81.81 0 0 1-.438-.42c-.195-.388-.13-.776.08-1.143.244-.427.721-.68 1.48-.762.69-.074 1.564.04 2.588.315.65.175 1.32.41 1.98.694.464-.32.887-.69 1.258-1.1.518-.574.912-1.228 1.17-1.942.12-.333.179-.652.179-.948 0-.47-.14-.853-.418-1.142-.28-.29-.65-.436-1.1-.436-.462 0-.877.172-1.233.513-.357.34-.633.805-.82 1.383-.17.525-.28 1.11-.33 1.74-.53.21-1.077.447-1.636.708-.56.26-1.127.545-1.696.852-.51-.318-.934-.658-1.265-1.015z"/>
                </svg>
                Export to PDF
            </button>
        </div>
    </div>
</div>

<!-- Step 1: Top Row Key Financial Metrics -->
<div class="row g-2 mb-3">
    <!-- Card 1: Total Revenue (Month/Filtered) -->
    <div class="col-6 col-lg-3">
        <div class="card h-100 rounded p-2 p-sm-3 highlight-pink-flat">
            <h4 id="salesTotalRevenueTitle" class="text-dark mt-0 mb-1 mb-sm-2 fs-6" style="line-height: 1.25;">Total Revenue (Nov)</h4>
            <div id="salesTotalRevenueValue" class="fs-4 fs-sm-3 fw-bold text-dark">₱124,500</div>
        </div>
    </div>

    <!-- Card 2: Average Daily Rate (ADR) -->
    <div class="col-6 col-lg-3">
        <div class="card h-100 rounded p-2 p-sm-3 highlight-pink-flat">
            <h4 class="text-dark mt-0 mb-1 mb-sm-2 fs-6" style="line-height: 1.25;">Avg. Daily Rate</h4>
            <div id="salesAdrValue" class="fs-4 fs-sm-3 fw-bold text-dark">₱1,850</div>
        </div>
    </div>

    <!-- Card 3: Total Bookings -->
    <div class="col-6 col-lg-3">
        <div class="card h-100 rounded p-2 p-sm-3 highlight-pink-flat">
            <h4 class="text-dark mt-0 mb-1 mb-sm-2 fs-6" style="line-height: 1.25;">Total Bookings</h4>
            <div id="salesTotalBookingsValue" class="fs-4 fs-sm-3 fw-bold text-dark">86</div>
        </div>
    </div>

    <!-- Card 4: Monthly Target Goal -->
    @php
        $initialTargetNow = now()->setTimezone('Asia/Manila');
        $initialTargetRecord = \App\Models\MonthlyTarget::where('year', (int) $initialTargetNow->format('Y'))
            ->where('month', (int) $initialTargetNow->format('n'))
            ->first();
        $initialTargetAmount = $initialTargetRecord ? (float) $initialTargetRecord->target_amount : 150000.00;
        $initialTargetFormatted = '₱'.number_format($initialTargetAmount, 2);
        $initialTargetPeriod = $initialTargetNow->format('M Y');
    @endphp
    <div class="col-6 col-lg-3">
        <div class="card h-100 rounded p-2 p-sm-3 highlight-pink-flat monthly-target-card">
            <div class="monthly-target-header d-flex justify-content-between align-items-center mb-1 mb-sm-2 gap-1 flex-wrap">
                <h4 class="text-dark m-0 fs-6 text-truncate monthly-target-title">Monthly Target</h4>
                <button type="button"
                    class="btn text-white text-nowrap d-inline-flex align-items-center justify-content-center btn-set-target-monthly"
                    data-bs-toggle="modal" data-bs-target="#setTargetModal"
                    style="background-color: #B86B52; border-color: #C47D65;">
                    Set Target
                </button>
            </div>
            {{-- Original: <div id="monthlyTargetValue" class="fs-4 fs-sm-3 fw-bold text-dark monthly-target-amount">₱150,000</div> --}}
            <div id="monthlyTargetValue" class="fs-4 fs-sm-3 fw-bold text-dark monthly-target-amount">{{ $initialTargetFormatted }}</div>
            <small id="monthlyTargetPeriodLabel" class="text-muted d-block mt-1" style="font-size: 0.75rem;">{{ $initialTargetPeriod }}</small>
        </div>
    </div>
</div>

<!-- Step 2: Middle Row Charts (Occupancy Trend & Revenue Target Gauge) -->
<div class="row g-3 mb-3">
    <!-- Left Side: Occupancy Trend Line Chart (Takes up 8 columns) -->
    <div class="col-12 col-lg-8">
        <div class="card border rounded p-3 p-sm-4 h-100" style="background-color: #F4EFEA;">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mb-sm-4 gap-2">
                <div>
                    <h5 class="fw-bold m-0" style="color: #443627;">Occupancy & Revenue Trend</h5>
                    <small id="occupancyTrendSubtitle" class="text-muted">Synchronized with Sales Reports Filter</small>
                </div>
                <span id="occupancyTrendScopeBadge" class="badge text-bg-light border text-secondary fw-semibold">
                    Today
                </span>
            </div>
            <div class="salerep-chart-wrap" style="position: relative; height: 320px; width: 100%;">
                <canvas id="occupancyTrendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Right Side: Revenue Target Gauge Chart (Takes up 4 columns) -->
    <div class="col-12 col-lg-4">
        <div class="card border rounded p-3 p-sm-4 h-100 d-flex flex-column monthly-target-progress-card" style="background-color: #FAF8F5;">
            <h5 class="fw-bold m-0 mb-3" style="color: #443627;">Monthly Target Progress</h5>
            <div class="flex-grow-1 d-flex flex-column align-items-center justify-content-center salerep-gauge-wrap" style="position: relative; min-height: 320px; width: 100%;">
                <!-- ApexCharts Gauge container -->
                <div id="revenueGaugeChart" style="width: 100%; min-height: 270px;"></div>
                <!-- Repositioned Achieved Goal Label directly below the Arc Progress Chart -->
                {{-- Original: <div id="monthlyTargetAchievedLabel" class="text-center fw-bold monthly-target-achieved-text mt-1" style="color: #443627;">Achieved of ₱150,000.00 Goal</div> --}}
                <div id="monthlyTargetAchievedLabel" class="text-center fw-bold monthly-target-achieved-text mt-1" style="color: #443627;">
                    Achieved of {{ $initialTargetFormatted }} Goal
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Step 3: Cancellation & Pending Balances vs Revenue Breakdown -->
<div class="row g-3 mb-3">
    <!-- Left Side: Stacked Metric Cards (Takes up 4 columns) -->
    <div class="col-12 col-lg-4 d-flex flex-column gap-3">

        <!-- Top Card: Cancellations -->
        <div class="card rounded p-3 p-sm-4 highlight-pink-flat" style="background-color: #FAF8F5; border-left: 5px solid #B86B52 !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-1 mb-2">
                <h4 class="text-dark mt-0 mb-0 fs-6" style="line-height: 1.25;">Lost Revenue (Cancellations)</h4>
                <span id="salesCancellationsBadge" class="badge bg-danger rounded-pill">5 Bookings</span>
            </div>
            <div id="salesCancellationsLost" class="fs-4 fs-sm-3 fw-bold text-danger">-₱12,500</div>
            <small class="text-dark mt-2 d-block" style="font-size: 0.8rem;">
                *Potential revenue lost from cancelled reservations in this period.
            </small>
        </div>

        <!-- Bottom Card: Pending / Unsettled Balances -->
        <!-- flex-grow-1 ensures it stretches slightly to match the exact height of the chart next to it -->
        <div class="card rounded p-3 p-sm-4 border flex-grow-1" style="border-left: 5px solid #443627 !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-1 mb-2">
                <h4 class="mt-0 mb-0 fs-6" style="color: #443627; font-weight: 600; line-height: 1.25;">Pending Payments</h4>
                <span id="salesPendingGuestsBadge" class="badge rounded-pill" style="background-color: #443627; color: white;">3 Guests</span>
            </div>
            <div id="salesPendingAmount" class="fs-4 fs-sm-3 fw-bold" style="color: #443627;">₱8,400</div>
            <small class="text-muted mt-2 d-block" style="font-size: 0.8rem;">
                *Unsettled balances from Receptionist Billing pending payments table.
            </small>
        </div>

    </div>

    <!-- Right Side: Revenue Breakdown Stacked Bar Chart (8 Columns) -->
    <div class="col-12 col-lg-8">
        <div class="card border rounded p-3 p-sm-4 h-100" style="background-color: #FAF8F5; border-color: #D6B8AA !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mb-sm-4 gap-2">
                <h5 class="fw-bold m-0">Revenue Breakdown: Room Rates vs Extra Charges</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="btn-group" role="group" aria-label="Revenue breakdown period filter">
                        <button type="button" class="btn btn-sm fw-semibold revenue-breakdown-btn active"
                            data-period="weekly"
                            style="background-color: #443627; border-color: #443627; color: #ffffff;">
                            Weekly
                        </button>
                        <button type="button" class="btn btn-sm fw-semibold revenue-breakdown-btn" data-period="monthly"
                            style="background-color: transparent; border-color: #734F46; color: #734F46;">
                            Monthly
                        </button>
                    </div>
                </div>
            </div>
            <div class="salerep-chart-wrap" style="position: relative; height: 320px; width: 100%;">
                <canvas id="revenueBreakdownChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Step 4: Amenities Comparison (Ranked Horizontal Bar Chart) -->
<div class="row g-3 mb-3">
    <div class="col-12">
        <div class="card border rounded p-3 p-sm-4" style="background-color: #F4EFEA;">
            <!-- Header: Title, Dynamic Date Subtitle, and Weekly/Monthly Filter Buttons -->
            <div class="d-flex flex-wrap justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
                <div>
                    <h5 class="fw-bold m-0" style="color: #443627;">Amenities Comparison</h5>
                    <small id="amenitiesDateSubtitle" class="text-muted">Nov 11 – Nov 17, 2026</small>
                </div>

                <div class="btn-group" role="group" aria-label="Amenities period filter">
                    <button type="button" class="btn btn-sm fw-semibold amenities-filter-btn active"
                        data-period="weekly" style="background-color: #443627; border-color: #443627; color: #ffffff;">
                        Weekly
                    </button>
                    <button type="button" class="btn btn-sm fw-semibold amenities-filter-btn" data-period="monthly"
                        style="background-color: transparent; border-color: #734F46; color: #734F46;">
                        Monthly
                    </button>
                    <button type="button" class="btn btn-sm fw-semibold amenities-filter-btn" data-period="yearly"
                        style="background-color: transparent; border-color: #734F46; color: #734F46;">
                        Yearly
                    </button>
                </div>
            </div>

            <!-- Ranked Horizontal Bars Container -->
            <div id="amenitiesChartList" class="d-flex flex-column gap-3"></div>
        </div>
    </div>
</div>

@include('Administrator.modals.settarget')
{{-- Original: @include('Administrator.modals.exportexcel') --}}

<!-- Scripts for the charts -->
<!-- 1. Local Chart.js for the Line Chart -->
<script src="{{ asset('js/Administrator JS/chart.min.js') }}"></script>

<!-- 2. ApexCharts CDN for the Gauge Chart -->
<script src="{{ asset('js/Administrator JS/apexcharts.min.js') }}"></script>
