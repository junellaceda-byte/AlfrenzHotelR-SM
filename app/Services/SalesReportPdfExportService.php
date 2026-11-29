<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class SalesReportPdfExportService
{
    // Vintage Brown Color Palette
    private const BROWN_DARK = '#443627';

    private const BROWN_PRIMARY = '#6A4435';

    private const BROWN_TERRACOTTA = '#734F46';

    private const BROWN_CHESTNUT = '#B86B52';

    private const BROWN_TAN = '#C47D65';

    private const BROWN_SAND = '#E3CFC5';

    private const BROWN_RUST = '#A64B3B';

    private const BG_PARCHMENT = '#FAF8F5';

    private const GRID_LINE = '#E6DFD3';

    public function __construct(
        protected SalesReportExcelExportService $reportDataService
    ) {}

    /**
     * Generate and download a chart-only PDF sales report using Vintage Brown vector charts.
     *
     * @param  array<string, mixed>  $filterParams
     */
    public function export(array $filterParams): Response
    {
        $data = $this->reportDataService->collectReportData($filterParams);
        $data['charts'] = $this->buildChartSvgs($data);

        $cacheDir = storage_path('framework/cache');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $pdf = Pdf::loadView('Administrator.pdf.sales-report', [
            'data' => $data,
            'generatedAt' => now()->setTimezone('Asia/Manila')->format('F j, Y h:i A'),
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('tempDir', $cacheDir);

        $filename = 'Sales_Report_'.$data['period_file_slug'].'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Generate base64-encoded SVG data URIs for every independent chart.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected function buildChartSvgs(array $data): array
    {
        $revenueColSvg = $this->renderRevenueColumnChartSvg($data['occupancy_rows'] ?? []);
        $compositionDonutSvg = $this->renderRevenueCompositionDonutSvg(
            (float) ($data['total_room_charges'] ?? 0),
            (float) ($data['total_extra_charges'] ?? 0)
        );
        $targetPieSvg = $this->renderTargetAchievementPieSvg(
            (float) ($data['total_revenue'] ?? 0),
            (float) ($data['monthly_target'] ?? 150000)
        );
        $cashflowBarSvg = $this->renderFinancialCashflowBarSvg(
            (float) ($data['total_revenue'] ?? 0),
            (float) ($data['pending_amount'] ?? 0),
            (float) ($data['lost_revenue'] ?? 0),
            (int) ($data['total_bookings'] ?? 0),
            (int) ($data['pending_guests_count'] ?? 0),
            (int) ($data['cancellations_count'] ?? 0)
        );
        $occupancyBarSvg = $this->renderOccupancyBarChartSvg($data['occupancy_rows'] ?? []);
        $amenitiesHBarSvg = $this->renderAmenitiesHorizontalBarSvg($data['amenities_ranked'] ?? collect());
        $invoicesStackedSvg = $this->renderPaidInvoicesStackedBarSvg($data['invoice_rows'] ?? collect());

        return [
            'revenue_column_uri' => 'data:image/svg+xml;base64,'.base64_encode($revenueColSvg),
            'composition_donut_uri' => 'data:image/svg+xml;base64,'.base64_encode($compositionDonutSvg),
            'target_pie_uri' => 'data:image/svg+xml;base64,'.base64_encode($targetPieSvg),
            'cashflow_bar_uri' => 'data:image/svg+xml;base64,'.base64_encode($cashflowBarSvg),
            'occupancy_bar_uri' => 'data:image/svg+xml;base64,'.base64_encode($occupancyBarSvg),
            'amenities_hbar_uri' => 'data:image/svg+xml;base64,'.base64_encode($amenitiesHBarSvg),
            'invoices_stacked_uri' => 'data:image/svg+xml;base64,'.base64_encode($invoicesStackedSvg),
        ];
    }

    /**
     * Chart 1: Vertical Column Chart — Revenue Performance by Reporting Interval.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function renderRevenueColumnChartSvg(array $rows): string
    {
        $w = 680;
        $h = 195;
        $padL = 62;
        $padR = 20;
        $padT = 26;
        $padB = 42;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $baseY = $padT + $plotH;

        $count = count($rows);
        $maxRev = 1000.0;
        foreach ($rows as $r) {
            if ((float) ($r['revenue'] ?? 0) > $maxRev) {
                $maxRev = (float) $r['revenue'];
            }
        }
        $mag = pow(10, max(1, floor(log10($maxRev))));
        $maxY = max(1000, ceil($maxRev / $mag) * $mag);

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        for ($step = 0; $step <= 4; $step++) {
            $gy = $padT + ($plotH * ($step / 4));
            $val = $maxY * (1 - ($step / 4));
            $stroke = ($step === 4) ? self::BROWN_DARK : self::GRID_LINE;
            $svg .= '<line x1="'.$padL.'" y1="'.$gy.'" x2="'.($padL + $plotW).'" y2="'.$gy.'" stroke="'.$stroke.'" stroke-width="1"/>';
            $svg .= '<text x="'.($padL - 6).'" y="'.($gy + 3).'" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_DARK.'" text-anchor="end">₱'.number_format($val, 0).'</text>';
        }

        if ($count > 0) {
            $colW = $plotW / $count;
            $barW = min(34, max(12, $colW * 0.52));

            foreach ($rows as $i => $row) {
                $cx = round($padL + ($i * $colW) + ($colW / 2), 2);
                $rev = (float) ($row['revenue'] ?? 0);
                $barH = $maxY > 0 ? (($rev / $maxY) * $plotH) : 0;
                $barY = round($baseY - $barH, 2);
                $barX = round($cx - ($barW / 2), 2);
                $fill = ($i % 2 === 0) ? self::BROWN_PRIMARY : self::BROWN_DARK;

                if ($barH > 0.5) {
                    $svg .= '<rect x="'.$barX.'" y="'.$barY.'" width="'.$barW.'" height="'.round($barH, 2).'" fill="'.$fill.'"/>';
                    $svg .= '<text x="'.$cx.'" y="'.max(14, $barY - 4).'" font-family="DejaVu Sans" font-size="7.5" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="middle">₱'.number_format($rev, 0).'</text>';
                } else {
                    $svg .= '<rect x="'.$barX.'" y="'.($baseY - 2).'" width="'.$barW.'" height="2" fill="'.self::BROWN_SAND.'"/>';
                    $svg .= '<text x="'.$cx.'" y="'.($baseY - 6).'" font-family="DejaVu Sans" font-size="7" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">₱0</text>';
                }

                $label = $this->shortenIntervalLabel((string) ($row['period'] ?? ''), $count);
                $svg .= '<text x="'.$cx.'" y="'.($baseY + 13).'" font-family="DejaVu Sans" font-size="7.5" fill="'.self::BROWN_DARK.'" text-anchor="middle">'.$this->esc($label).'</text>';
            }
        }

        // Legend
        $legY = $h - 9;
        $svg .= '<rect x="265" y="'.($legY - 7).'" width="10" height="8" fill="'.self::BROWN_PRIMARY.'"/>';
        $svg .= '<text x="280" y="'.$legY.'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'">Collected Revenue (₱)</text>';
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 2: Donut Chart — Revenue Composition (Room Charges vs Extra Charges & Add-ons).
     */
    protected function renderRevenueCompositionDonutSvg(float $roomCharges, float $extraCharges): string
    {
        $w = 330;
        $h = 185;
        $cx = 92;
        $cy = 92;
        $outerR = 64;
        $innerR = 36;

        $total = $roomCharges + $extraCharges;
        if ($total <= 0) {
            $roomPct = 0.0;
            $extraPct = 0.0;
        } else {
            $roomPct = round(($roomCharges / $total) * 100, 1);
            $extraPct = round(100 - $roomPct, 1);
        }

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        if ($total <= 0) {
            $svg .= $this->donutRingPolygon($cx, $cy, $outerR, $innerR, 0, 360, self::BROWN_SAND);
        } else {
            $roomDeg = ($roomCharges / $total) * 360;
            if ($roomDeg > 0.5) {
                $svg .= $this->donutRingPolygon($cx, $cy, $outerR, $innerR, 0, $roomDeg, self::BROWN_DARK);
            }
            if ($roomDeg < 359.5) {
                $svg .= $this->donutRingPolygon($cx, $cy, $outerR, $innerR, $roomDeg, 360, self::BROWN_TAN);
            }
        }

        // Center total
        $svg .= '<text x="'.$cx.'" y="'.($cy - 2).'" font-family="DejaVu Sans" font-size="9.5" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="middle">₱'.number_format($total, 0).'</text>';
        $svg .= '<text x="'.$cx.'" y="'.($cy + 10).'" font-family="DejaVu Sans" font-size="7" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">Total Split</text>';

        // Legend on the right
        $lx = 176;
        $svg .= '<rect x="'.$lx.'" y="50" width="10" height="10" fill="'.self::BROWN_DARK.'"/>';
        $svg .= '<text x="'.($lx + 15).'" y="58" font-family="DejaVu Sans" font-size="8.5" font-weight="bold" fill="'.self::BROWN_DARK.'">Room Charges</text>';
        $svg .= '<text x="'.($lx + 15).'" y="70" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_PRIMARY.'">₱'.number_format($roomCharges, 2).' ('.$roomPct.'%)</text>';

        $svg .= '<rect x="'.$lx.'" y="96" width="10" height="10" fill="'.self::BROWN_TAN.'"/>';
        $svg .= '<text x="'.($lx + 15).'" y="104" font-family="DejaVu Sans" font-size="8.5" font-weight="bold" fill="'.self::BROWN_DARK.'">Extra Charges</text>';
        $svg .= '<text x="'.($lx + 15).'" y="116" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_PRIMARY.'">₱'.number_format($extraCharges, 2).' ('.$extraPct.'%)</text>';

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 3: Pie Chart — Monthly Target Achievement vs Remaining Gap.
     */
    protected function renderTargetAchievementPieSvg(float $revenue, float $target): string
    {
        $w = 330;
        $h = 185;
        $cx = 92;
        $cy = 92;
        $r = 64;

        $pct = $target > 0 ? min(100.0, round(($revenue / $target) * 100, 1)) : 0.0;
        $remaining = max(0.0, $target - $revenue);
        $remPct = round(max(0.0, 100.0 - $pct), 1);

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        $achievedDeg = ($pct / 100) * 360;
        if ($achievedDeg <= 0.5) {
            $svg .= $this->pieWedgePolygon($cx, $cy, $r, 0, 360, self::BROWN_SAND);
        } elseif ($achievedDeg >= 359.5) {
            $svg .= $this->pieWedgePolygon($cx, $cy, $r, 0, 360, self::BROWN_PRIMARY);
        } else {
            $svg .= $this->pieWedgePolygon($cx, $cy, $r, 0, $achievedDeg, self::BROWN_PRIMARY);
            $svg .= $this->pieWedgePolygon($cx, $cy, $r, $achievedDeg, 360, self::BROWN_SAND);
        }

        // Legend on the right
        $lx = 176;
        $svg .= '<rect x="'.$lx.'" y="50" width="10" height="10" fill="'.self::BROWN_PRIMARY.'"/>';
        $svg .= '<text x="'.($lx + 15).'" y="58" font-family="DejaVu Sans" font-size="8.5" font-weight="bold" fill="'.self::BROWN_DARK.'">Achieved Revenue</text>';
        $svg .= '<text x="'.($lx + 15).'" y="70" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_PRIMARY.'">₱'.number_format($revenue, 2).' ('.$pct.'%)</text>';

        $svg .= '<rect x="'.$lx.'" y="96" width="10" height="10" fill="'.self::BROWN_SAND.'"/>';
        $svg .= '<text x="'.($lx + 15).'" y="104" font-family="DejaVu Sans" font-size="8.5" font-weight="bold" fill="'.self::BROWN_DARK.'">Remaining Target</text>';
        $svg .= '<text x="'.($lx + 15).'" y="116" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_TERRACOTTA.'">₱'.number_format($remaining, 2).' ('.$remPct.'%)</text>';

        $svg .= '<text x="'.($lx + 15).'" y="142" font-family="DejaVu Sans" font-size="7.5" font-weight="bold" fill="'.self::BROWN_DARK.'">Goal: ₱'.number_format($target, 2).'</text>';
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 4: Vertical Bar Chart — Financial Cashflow Comparison (Collected vs Pending vs Cancellations).
     */
    protected function renderFinancialCashflowBarSvg(
        float $collected,
        float $pending,
        float $lost,
        int $bookingsCount,
        int $pendingCount,
        int $cancelCount
    ): string {
        $w = 680;
        $h = 170;
        $padL = 62;
        $padR = 24;
        $padT = 24;
        $padB = 34;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $baseY = $padT + $plotH;

        $bars = [
            ['label' => 'Collected Revenue ('.$bookingsCount.' Paid)', 'value' => $collected, 'color' => self::BROWN_DARK],
            ['label' => 'Pending Balances ('.$pendingCount.' Unpaid)', 'value' => $pending, 'color' => self::BROWN_CHESTNUT],
            ['label' => 'Lost Revenue ('.$cancelCount.' Cancelled)', 'value' => $lost, 'color' => self::BROWN_RUST],
        ];

        $maxVal = max(1000.0, $collected, $pending, $lost);
        $mag = pow(10, max(1, floor(log10($maxVal))));
        $maxY = max(1000, ceil($maxVal / $mag) * $mag);

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        for ($step = 0; $step <= 4; $step++) {
            $gy = $padT + ($plotH * ($step / 4));
            $val = $maxY * (1 - ($step / 4));
            $stroke = ($step === 4) ? self::BROWN_DARK : self::GRID_LINE;
            $svg .= '<line x1="'.$padL.'" y1="'.$gy.'" x2="'.($padL + $plotW).'" y2="'.$gy.'" stroke="'.$stroke.'" stroke-width="1"/>';
            $svg .= '<text x="'.($padL - 6).'" y="'.($gy + 3).'" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_DARK.'" text-anchor="end">₱'.number_format($val, 0).'</text>';
        }

        $colW = $plotW / 3;
        $barW = 58;
        foreach ($bars as $i => $b) {
            $cx = round($padL + ($i * $colW) + ($colW / 2), 2);
            $barX = round($cx - ($barW / 2), 2);
            $barH = $maxY > 0 ? (($b['value'] / $maxY) * $plotH) : 0;
            $barY = round($baseY - $barH, 2);

            if ($barH > 0.5) {
                $svg .= '<rect x="'.$barX.'" y="'.$barY.'" width="'.$barW.'" height="'.round($barH, 2).'" fill="'.$b['color'].'"/>';
                $svg .= '<text x="'.$cx.'" y="'.max(14, $barY - 5).'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.$b['color'].'" text-anchor="middle">₱'.number_format($b['value'], 2).'</text>';
            } else {
                $svg .= '<rect x="'.$barX.'" y="'.($baseY - 2).'" width="'.$barW.'" height="2" fill="'.self::BROWN_SAND.'"/>';
                $svg .= '<text x="'.$cx.'" y="'.($baseY - 6).'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">₱0.00</text>';
            }

            $svg .= '<text x="'.$cx.'" y="'.($baseY + 14).'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="middle">'.$this->esc($b['label']).'</text>';
        }

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 5: Vertical Bar Chart — Room Occupancy Rate (%) by Interval.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function renderOccupancyBarChartSvg(array $rows): string
    {
        $w = 680;
        $h = 185;
        $padL = 50;
        $padR = 20;
        $padT = 24;
        $padB = 40;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $baseY = $padT + $plotH;

        $count = count($rows);
        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        for ($step = 0; $step <= 4; $step++) {
            $gy = $padT + ($plotH * ($step / 4));
            $pct = 100 - ($step * 25);
            $stroke = ($step === 4) ? self::BROWN_DARK : self::GRID_LINE;
            $svg .= '<line x1="'.$padL.'" y1="'.$gy.'" x2="'.($padL + $plotW).'" y2="'.$gy.'" stroke="'.$stroke.'" stroke-width="1"/>';
            $svg .= '<text x="'.($padL - 6).'" y="'.($gy + 3).'" font-family="DejaVu Sans" font-size="8" fill="'.self::BROWN_DARK.'" text-anchor="end">'.$pct.'%</text>';
        }

        if ($count > 0) {
            $colW = $plotW / $count;
            $barW = min(34, max(12, $colW * 0.52));

            foreach ($rows as $i => $row) {
                $cx = round($padL + ($i * $colW) + ($colW / 2), 2);
                $occ = min(100, max(0, (float) ($row['occupancy_rate'] ?? 0)));
                $barH = ($occ / 100) * $plotH;
                $barY = round($baseY - $barH, 2);
                $barX = round($cx - ($barW / 2), 2);

                if ($barH > 0.5) {
                    $svg .= '<rect x="'.$barX.'" y="'.$barY.'" width="'.$barW.'" height="'.round($barH, 2).'" fill="'.self::BROWN_TERRACOTTA.'"/>';
                    $svg .= '<text x="'.$cx.'" y="'.max(14, $barY - 4).'" font-family="DejaVu Sans" font-size="7.5" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="middle">'.$occ.'%</text>';
                } else {
                    $svg .= '<rect x="'.$barX.'" y="'.($baseY - 2).'" width="'.$barW.'" height="2" fill="'.self::BROWN_SAND.'"/>';
                    $svg .= '<text x="'.$cx.'" y="'.($baseY - 6).'" font-family="DejaVu Sans" font-size="7" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">0%</text>';
                }

                $label = $this->shortenIntervalLabel((string) ($row['period'] ?? ''), $count);
                $svg .= '<text x="'.$cx.'" y="'.($baseY + 13).'" font-family="DejaVu Sans" font-size="7.5" fill="'.self::BROWN_DARK.'" text-anchor="middle">'.$this->esc($label).'</text>';
            }
        }

        // Legend
        $legY = $h - 8;
        $svg .= '<rect x="275" y="'.($legY - 7).'" width="10" height="8" fill="'.self::BROWN_TERRACOTTA.'"/>';
        $svg .= '<text x="290" y="'.$legY.'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'">Room Occupancy Rate (%)</text>';
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 6: Horizontal Bar Chart — Best-Selling Amenities by Order Volume & Revenue.
     */
    protected function renderAmenitiesHorizontalBarSvg(mixed $amenities): string
    {
        $items = collect($amenities)->take(6)->values();
        $count = $items->count();

        $w = 680;
        $rowH = 27;
        $padT = 18;
        $padB = 26;
        $h = max(110, $padT + (max(1, $count) * $rowH) + $padB);

        $maxCount = 1;
        foreach ($items as $item) {
            if ((int) ($item['count'] ?? 0) > $maxCount) {
                $maxCount = (int) $item['count'];
            }
        }

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        if ($count === 0) {
            $svg .= '<text x="'.($w / 2).'" y="'.($h / 2).'" font-family="DejaVu Sans" font-size="9" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">No amenity purchases recorded for the selected period.</text>';
            $svg .= '</svg>';

            return $svg;
        }

        $barStartX = 180;
        $barMaxW = 320;
        $chartBottom = $padT + ($count * $rowH);

        // Vertical axis gridlines
        for ($step = 0; $step <= 4; $step++) {
            $gx = round($barStartX + ($barMaxW * ($step / 4)), 2);
            $tickVal = round($maxCount * ($step / 4), 0);
            $svg .= '<line x1="'.$gx.'" y1="'.$padT.'" x2="'.$gx.'" y2="'.$chartBottom.'" stroke="'.self::GRID_LINE.'" stroke-width="1"/>';
            $svg .= '<text x="'.$gx.'" y="'.($chartBottom + 13).'" font-family="DejaVu Sans" font-size="7.5" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">'.$tickVal.'</text>';
        }

        foreach ($items as $idx => $item) {
            $y = $padT + ($idx * $rowH);
            $name = (string) ($item['name'] ?? 'Item');
            $cnt = (int) ($item['count'] ?? 0);
            $rev = (float) ($item['revenue'] ?? 0);
            $share = (float) ($item['share_percent'] ?? 0);

            $fillW = $maxCount > 0 ? round(($cnt / $maxCount) * $barMaxW, 2) : 0;
            $barColor = ($idx % 2 === 0) ? self::BROWN_PRIMARY : self::BROWN_CHESTNUT;

            $shortName = mb_strlen($name) > 24 ? mb_substr($name, 0, 22).'..' : $name;
            $svg .= '<text x="'.($barStartX - 8).'" y="'.($y + 15).'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="end">#'.($idx + 1).' '.$this->esc($shortName).'</text>';

            $svg .= '<rect x="'.$barStartX.'" y="'.($y + 5).'" width="'.$barMaxW.'" height="13" fill="#EAE3D2"/>';
            if ($fillW > 0) {
                $svg .= '<rect x="'.$barStartX.'" y="'.($y + 5).'" width="'.$fillW.'" height="13" fill="'.$barColor.'"/>';
            }

            $svg .= '<text x="'.($barStartX + $barMaxW + 10).'" y="'.($y + 15).'" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'">'.$cnt.' orders • ₱'.number_format($rev, 2).' ('.$share.'%)</text>';
        }

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Chart 7: Horizontal Stacked Bar Chart — Paid Transactions (Room vs Extra Charges per Invoice).
     */
    protected function renderPaidInvoicesStackedBarSvg(mixed $invoices): string
    {
        $items = collect($invoices)->take(6)->values();
        $count = $items->count();

        $w = 680;
        $rowH = 26;
        $padT = 24;
        $padB = 26;
        $h = max(115, $padT + (max(1, $count) * $rowH) + $padB);

        $svg = $this->svgHeader($w, $h);
        $svg .= '<rect x="0" y="0" width="'.$w.'" height="'.$h.'" fill="'.self::BG_PARCHMENT.'"/>';

        // Legend at top
        $svg .= '<rect x="200" y="6" width="9" height="9" fill="'.self::BROWN_DARK.'"/>';
        $svg .= '<text x="213" y="14" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'">Room Charges (₱)</text>';
        $svg .= '<rect x="330" y="6" width="9" height="9" fill="'.self::BROWN_TAN.'"/>';
        $svg .= '<text x="343" y="14" font-family="DejaVu Sans" font-size="8" font-weight="bold" fill="'.self::BROWN_DARK.'">Extra Charges (₱)</text>';

        if ($count === 0) {
            $svg .= '<text x="'.($w / 2).'" y="'.($h / 2 + 5).'" font-family="DejaVu Sans" font-size="9" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">No paid transactions recorded for the selected period.</text>';
            $svg .= '</svg>';

            return $svg;
        }

        $maxTotal = 1000.0;
        foreach ($items as $inv) {
            $tot = (float) ($inv['room_charges'] ?? 0) + (float) ($inv['extra_charges'] ?? 0);
            if ($tot > $maxTotal) {
                $maxTotal = $tot;
            }
        }
        $mag = pow(10, max(1, floor(log10($maxTotal))));
        $maxX = max(1000, ceil($maxTotal / $mag) * $mag);

        $barStartX = 160;
        $barMaxW = 370;
        $chartBottom = $padT + ($count * $rowH);

        for ($step = 0; $step <= 4; $step++) {
            $gx = round($barStartX + ($barMaxW * ($step / 4)), 2);
            $val = $maxX * ($step / 4);
            $svg .= '<line x1="'.$gx.'" y1="'.$padT.'" x2="'.$gx.'" y2="'.$chartBottom.'" stroke="'.self::GRID_LINE.'" stroke-width="1"/>';
            $svg .= '<text x="'.$gx.'" y="'.($chartBottom + 13).'" font-family="DejaVu Sans" font-size="7.5" fill="'.self::BROWN_TERRACOTTA.'" text-anchor="middle">₱'.number_format($val, 0).'</text>';
        }

        foreach ($items as $idx => $inv) {
            $y = $padT + ($idx * $rowH);
            $invNum = (string) ($inv['invoice_number'] ?? ('INV-'.($idx + 1)));
            $guest = (string) ($inv['guest_name'] ?? 'Guest');
            $shortGuest = mb_strlen($guest) > 12 ? mb_substr($guest, 0, 10).'..' : $guest;
            $label = $invNum.' ('.$shortGuest.')';

            $roomVal = (float) ($inv['room_charges'] ?? 0);
            $extraVal = (float) ($inv['extra_charges'] ?? 0);
            $totalVal = (float) ($inv['grand_total'] ?? ($roomVal + $extraVal));

            $roomW = $maxX > 0 ? round(($roomVal / $maxX) * $barMaxW, 2) : 0;
            $extraW = $maxX > 0 ? round(($extraVal / $maxX) * $barMaxW, 2) : 0;

            $svg .= '<text x="'.($barStartX - 8).'" y="'.($y + 15).'" font-family="DejaVu Sans" font-size="7.5" font-weight="bold" fill="'.self::BROWN_DARK.'" text-anchor="end">'.$this->esc($label).'</text>';

            if ($roomW > 0.5) {
                $svg .= '<rect x="'.$barStartX.'" y="'.($y + 5).'" width="'.$roomW.'" height="13" fill="'.self::BROWN_DARK.'"/>';
            }
            if ($extraW > 0.5) {
                $svg .= '<rect x="'.($barStartX + $roomW).'" y="'.($y + 5).'" width="'.$extraW.'" height="13" fill="'.self::BROWN_TAN.'"/>';
            }

            $svg .= '<text x="'.($barStartX + $roomW + $extraW + 8).'" y="'.($y + 15).'" font-family="DejaVu Sans" font-size="7.5" font-weight="bold" fill="'.self::BROWN_PRIMARY.'">₱'.number_format($totalVal, 2).'</text>';
        }

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Build a solid pie wedge SVG <polygon> from startDeg to endDeg (0 deg = 12 o'clock, clockwise).
     */
    protected function pieWedgePolygon(float $cx, float $cy, float $r, float $startDeg, float $endDeg, string $fill): string
    {
        $steps = max(8, (int) ceil(abs($endDeg - $startDeg) / 5));
        $pts = [$cx.','.$cy];
        for ($i = 0; $i <= $steps; $i++) {
            $deg = $startDeg + (($endDeg - $startDeg) * ($i / $steps));
            $rad = deg2rad($deg - 90);
            $pts[] = round($cx + ($r * cos($rad)), 2).','.round($cy + ($r * sin($rad)), 2);
        }

        return '<polygon points="'.implode(' ', $pts).'" fill="'.$fill.'"/>';
    }

    /**
     * Build a donut ring sector SVG <polygon> from startDeg to endDeg (0 deg = 12 o'clock, clockwise).
     */
    protected function donutRingPolygon(float $cx, float $cy, float $outerR, float $innerR, float $startDeg, float $endDeg, string $fill): string
    {
        $steps = max(8, (int) ceil(abs($endDeg - $startDeg) / 5));
        $pts = [];

        // Outer arc forward
        for ($i = 0; $i <= $steps; $i++) {
            $deg = $startDeg + (($endDeg - $startDeg) * ($i / $steps));
            $rad = deg2rad($deg - 90);
            $pts[] = round($cx + ($outerR * cos($rad)), 2).','.round($cy + ($outerR * sin($rad)), 2);
        }
        // Inner arc backward
        for ($i = $steps; $i >= 0; $i--) {
            $deg = $startDeg + (($endDeg - $startDeg) * ($i / $steps));
            $rad = deg2rad($deg - 90);
            $pts[] = round($cx + ($innerR * cos($rad)), 2).','.round($cy + ($innerR * sin($rad)), 2);
        }

        return '<polygon points="'.implode(' ', $pts).'" fill="'.$fill.'"/>';
    }

    protected function svgHeader(int $w, int $h): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><svg width="'.$w.'" height="'.$h.'" viewBox="0 0 '.$w.' '.$h.'" xmlns="http://www.w3.org/2000/svg">';
    }

    protected function shortenIntervalLabel(string $label, int $totalCount): string
    {
        if (str_contains($label, 'Week ') && str_contains($label, '(')) {
            return trim(explode('(', $label)[0]);
        }
        if (str_contains($label, ' (')) {
            return substr(trim(explode('(', $label)[0]), 0, 3);
        }
        if ($totalCount >= 10 && mb_strlen($label) > 4) {
            return mb_substr($label, 0, 3);
        }
        if (preg_match('/^(\d{2}:\d{2}\s*[AP]M)\s*-\s*(\d{2}:\d{2}\s*[AP]M)$/', $label, $m)) {
            return str_replace(':00 ', '', $m[1]).'-'.str_replace([':00 ', ':59 '], '', $m[2]);
        }

        return $label;
    }

    protected function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
