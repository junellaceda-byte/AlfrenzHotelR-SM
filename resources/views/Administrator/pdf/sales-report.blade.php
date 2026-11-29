<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales and Reports - {{ $data['period_title'] }}</title>
    <style>
        @page {
            margin: 28px 30px 38px 30px;
            size: a4 portrait;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #2C221A;
            background-color: #FFFFFF;
            font-size: 8.5px;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        .page-break {
            page-break-before: always;
        }

        .avoid-break {
            page-break-inside: avoid;
        }

        /* Minimal Report Header */
        .report-header {
            width: 100%;
            border-bottom: 2.5px solid #6A4435;
            padding-bottom: 7px;
            margin-bottom: 10px;
        }
        .report-header table {
            width: 100%;
            border-collapse: collapse;
        }
        .hotel-title {
            font-size: 15px;
            font-weight: bold;
            color: #443627;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 0 0 2px 0;
        }
        .report-title {
            font-size: 12px;
            font-weight: bold;
            color: #6A4435;
            margin: 0 0 4px 0;
        }
        .meta-pill {
            display: inline-block;
            background-color: #F4EFEA;
            border: 1px solid #734F46;
            color: #443627;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 8px;
        }
        .header-right {
            text-align: right;
            font-size: 8px;
            color: #6A4435;
            line-height: 1.45;
        }

        /* Chart Containers */
        .chart-card {
            background-color: #FAF8F5;
            border: 1px solid #E3CFC5;
            border-radius: 6px;
            padding: 7px 9px;
            margin-bottom: 10px;
        }
        .chart-title {
            font-size: 9px;
            font-weight: bold;
            color: #443627;
            border-left: 3.5px solid #6A4435;
            padding-left: 6px;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .chart-img {
            display: block;
            width: 100%;
            height: auto;
        }

        /* Two Column Grid for Side-by-Side Charts */
        .chart-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px -8px;
        }
        .chart-grid-cell {
            width: 50%;
            vertical-align: top;
        }
    </style>
</head>
<body>

    <!-- Running Page Number Footer -->
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}   •   Alfrenz Hotel Reservation & Sales   •   Visual Sales Analytics Report";
            $font = $fontMetrics->get_font("DejaVu Sans", "normal");
            $size = 7.5;
            $color = array(0.45, 0.31, 0.27);
            $pdf->page_text(30, 812, $text, $font, $size, $color, 0.0, 0.0, 0.0);
        }
    </script>

    <!-- ===================================================== -->
    <!-- PAGE 1: Revenue, Target & Financial Overview Charts   -->
    <!-- ===================================================== -->
    <div class="report-header">
        <table>
            <tr>
                <td style="width: 62%; vertical-align: top;">
                    <div class="hotel-title">Alfrenz Hotel Reservation &amp; Sales</div>
                    <div class="report-title">Sales &amp; Reports Visual Analytics</div>
                    <span class="meta-pill">Filter: {{ $data['filter_name'] }} &bull; {{ $data['period_title'] }}</span>
                </td>
                <td class="header-right" style="width: 38%; vertical-align: top;">
                    <div><strong>Generated:</strong> {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Chart 1: Vertical Column Chart (Revenue Performance by Interval) -->
    <div class="chart-card avoid-break">
        <div class="chart-title">1. Revenue Performance by Interval (Column Chart)</div>
        <img src="{{ $data['charts']['revenue_column_uri'] }}" class="chart-img" alt="Revenue Performance Column Chart" />
    </div>

    <!-- Charts 2 & 3: Donut Chart (Revenue Composition) & Pie Chart (Target Achievement) -->
    <table class="chart-grid avoid-break">
        <tr>
            <td class="chart-grid-cell">
                <div class="chart-card" style="margin-bottom: 0;">
                    <div class="chart-title">2. Revenue Composition (Donut Chart)</div>
                    <img src="{{ $data['charts']['composition_donut_uri'] }}" class="chart-img" alt="Revenue Composition Donut Chart" />
                </div>
            </td>
            <td class="chart-grid-cell">
                <div class="chart-card" style="margin-bottom: 0;">
                    <div class="chart-title">3. Monthly Target Achievement (Pie Chart)</div>
                    <img src="{{ $data['charts']['target_pie_uri'] }}" class="chart-img" alt="Monthly Target Achievement Pie Chart" />
                </div>
            </td>
        </tr>
    </table>

    <!-- Chart 4: Vertical Bar Chart (Financial Cashflow Comparison) -->
    <div class="chart-card avoid-break">
        <div class="chart-title">4. Financial Cashflow Comparison: Collected vs Pending vs Lost (Bar Chart)</div>
        <img src="{{ $data['charts']['cashflow_bar_uri'] }}" class="chart-img" alt="Financial Cashflow Bar Chart" />
    </div>

    <!-- ===================================================== -->
    <!-- PAGE 2: Occupancy, Amenities & Transaction Charts     -->
    <!-- ===================================================== -->
    <div class="page-break"></div>

    <div class="report-header">
        <table>
            <tr>
                <td style="width: 62%; vertical-align: top;">
                    <div class="hotel-title">Alfrenz Hotel Reservation &amp; Sales</div>
                    <div class="report-title">Occupancy, Amenities &amp; Transaction Charts</div>
                    <span class="meta-pill">Filter: {{ $data['filter_name'] }} &bull; {{ $data['period_title'] }}</span>
                </td>
                <td class="header-right" style="width: 38%; vertical-align: top;">
                    <div><strong>Generated:</strong> {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Chart 5: Vertical Bar Chart (Occupancy Rate by Interval) -->
    <div class="chart-card avoid-break">
        <div class="chart-title">5. Room Occupancy Rate by Interval (Vertical Bar Chart)</div>
        <img src="{{ $data['charts']['occupancy_bar_uri'] }}" class="chart-img" alt="Room Occupancy Bar Chart" />
    </div>

    <!-- Chart 6: Horizontal Bar Chart (Best-Selling Amenities) -->
    <div class="chart-card avoid-break">
        <div class="chart-title">6. Best-Selling Amenities Performance (Horizontal Bar Chart)</div>
        <img src="{{ $data['charts']['amenities_hbar_uri'] }}" class="chart-img" alt="Amenities Horizontal Bar Chart" />
    </div>

    <!-- Chart 7: Horizontal Stacked Bar Chart (Paid Transactions Breakdown) -->
    <div class="chart-card avoid-break">
        <div class="chart-title">7. Paid Transactions Breakdown: Room vs Extra Charges (Stacked Bar Chart)</div>
        <img src="{{ $data['charts']['invoices_stacked_uri'] }}" class="chart-img" alt="Paid Transactions Stacked Bar Chart" />
    </div>

</body>
</html>
