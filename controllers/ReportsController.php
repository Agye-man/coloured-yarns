<?php
require_once __DIR__ . '/../classes/ReportsClass.php';
require_once __DIR__ . '/../classes/DashboardClass.php';
require_once __DIR__ . '/DashboardController.php';

/**
 * Controller: Admin > Reports. One period (a preset or a custom date range) scopes every figure,
 * the chart, the breakdowns and the CSV downloads. Figures are compared with the period just before.
 */
class ReportsController
{
    public const PERIODS = DashboardController::PERIODS + ['custom' => 'Custom dates'];
    public const MAX_DAYS = 1100; // about three years in one report

    public const EXPORTS = [
        'orders'   => ['Orders', 'One row per order: date, status, customer, region, payment and totals'],
        'lines'    => ['Order lines', 'One row per piece sold: product, category, size, colour, kind and price'],
        'products' => ['Products', 'One row per product: category, pieces sold, orders and sales'],
    ];

    private ReportsClass $model;

    public function __construct()
    {
        $this->model = new ReportsClass();
    }

    /**
     * Read the period from the query string. Returns the window plus what the page needs to show it.
     * A bad custom range falls back to the default period with an error message.
     */
    public static function readPeriod(array $q): array
    {
        $period = (string) ($q['period'] ?? '');
        $period = array_key_exists($period, self::PERIODS) ? $period : DashboardController::DEFAULT_PERIOD;
        $error = null;

        if ($period === 'custom') {
            $from = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($q['from'] ?? ''));
            $to = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($q['to'] ?? ''));
            if (!$from || !$to) {
                $error = 'Please choose both a start and an end date.';
            } elseif ($to < $from) {
                $error = 'The end date must be on or after the start date.';
            } elseif ($from->diff($to)->days + 1 > self::MAX_DAYS) {
                $error = 'Please choose a range of up to three years.';
            }
            if ($error === null) {
                $w = self::customWindow($from, $to);
                return $w + ['period' => 'custom', 'error' => null,
                    'label' => $from->format('j M Y') . ' – ' . $to->format('j M Y'),
                    'from_input' => $from->format('Y-m-d'), 'to_input' => $to->format('Y-m-d')];
            }
            $period = DashboardController::DEFAULT_PERIOD;
        }

        $w = DashboardController::window($period);
        $last = $w['to']->modify('-1 day');
        return $w + ['period' => $period, 'error' => $error, 'label' => self::PERIODS[$period],
            'from_input' => $w['from']->format('Y-m-d'), 'to_input' => $last->format('Y-m-d')];
    }

    /**
     * A custom window [from, to + 1 day), the same length just before it, and chart buckets:
     * per day up to 2 months, per week up to about 6 months, otherwise per month.
     */
    private static function customWindow(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $end = $to->modify('+1 day');
        $days = $from->diff($end)->days;
        $buckets = [];
        if ($days <= 62) {
            for ($d = $from; $d < $end; $d = $d->modify('+1 day')) {
                $buckets[] = ['from' => $d->format('Y-m-d'), 'to' => $d->modify('+1 day')->format('Y-m-d'),
                    'label' => $d->format('D, M j'), 'axis' => $d->format('M j')];
            }
        } elseif ($days <= 190) {
            for ($d = $from; $d < $end; $d = $d->modify('+7 days')) {
                $stop = min($d->modify('+7 days'), $end);
                $buckets[] = ['from' => $d->format('Y-m-d'), 'to' => $stop->format('Y-m-d'),
                    'label' => 'Week of ' . $d->format('M j'), 'axis' => $d->format('M j')];
            }
        } else {
            for ($d = $from; $d < $end; $d = $d->modify('first day of next month')) {
                $stop = min($d->modify('first day of next month'), $end);
                $buckets[] = ['from' => $d->format('Y-m-d'), 'to' => $stop->format('Y-m-d'),
                    'label' => $d->format('F Y'), 'axis' => $d->format('M y')];
            }
        }
        return ['from' => $from, 'to' => $end, 'prev_from' => $from->modify("-$days days"), 'buckets' => $buckets];
    }

    /** The query string that keeps the chosen period (for links and downloads). */
    public static function periodQuery(array $w): string
    {
        $q = ['period' => $w['period']];
        if ($w['period'] === 'custom') {
            $q += ['from' => $w['from_input'], 'to' => $w['to_input']];
        }
        return http_build_query($q);
    }

    /** Everything the Reports page shows for one window. */
    public function getReport(array $w): array
    {
        [$from, $to, $prevFrom] = [self::sql($w['from']), self::sql($w['to']), self::sql($w['prev_from'])];
        $now = $this->model->summary($from, $to);
        $before = $this->model->summary($prevFrom, $from);
        $aov = fn (array $s) => $s['orders'] ? $s['sales'] / $s['orders'] : 0.0;

        // Sum each day's sales into the chart buckets (same chart as the dashboard)
        $daily = (new DashboardClass())->dailySales($from, $to);
        $series = [];
        foreach ($w['buckets'] as $b) {
            $sum = 0.0;
            foreach ($daily as $day => $sales) {
                if ($day >= $b['from'] && $day < $b['to']) {
                    $sum += $sales;
                }
            }
            $series[] = ['label' => $b['label'], 'axis' => $b['axis'], 'value' => round($sum, 2)];
        }

        return [
            'summary'  => $now,
            'aov'      => $aov($now),
            'changes'  => [
                'sales'  => DashboardController::change($now['sales'], $before['sales']),
                'orders' => DashboardController::change($now['orders'], $before['orders']),
                'aov'    => DashboardController::change($aov($now), $aov($before)),
                'pieces' => DashboardController::change($now['pieces'], $before['pieces']),
            ],
            'chart'    => DashboardController::chart($series),
            'category' => self::withShare($this->model->byCategory($from, $to)),
            'kind'     => self::withShare($this->model->byKind($from, $to)),
            'payment'  => self::withShare(array_map(function ($r) {
                $r['name'] = ['momo' => 'Mobile Money', 'card' => 'Card'][$r['name']] ?? ucfirst($r['name']);
                return $r;
            }, $this->model->byPayment($from, $to))),
            'region'   => self::withShare($this->model->byRegion($from, $to)),
            'status'   => $this->model->statusCounts($from, $to),
            'products' => $this->model->products($from, $to, 10),
        ];
    }

    /** Add each row's share of the total revenue (percent) and its bar length against the biggest row. */
    private static function withShare(array $rows): array
    {
        $total = array_sum(array_map(fn ($r) => (float) $r['revenue'], $rows));
        $max = max(array_map(fn ($r) => (float) $r['revenue'], $rows) ?: [0]);
        foreach ($rows as &$r) {
            $r['share'] = $total > 0 ? round((float) $r['revenue'] / $total * 100, 1) : 0;
            $r['bar'] = $max > 0 ? round((float) $r['revenue'] / $max * 100, 2) : 0;
        }
        return $rows;
    }

    /**
     * One CSV download: [file name, header row, rows]. Money is written as plain numbers (2 decimals)
     * so spreadsheets can add them up.
     */
    public function export(string $type, array $w): ?array
    {
        if (!isset(self::EXPORTS[$type])) {
            return null;
        }
        [$from, $to] = [self::sql($w['from']), self::sql($w['to'])];
        $num = fn ($v) => number_format((float) $v, 2, '.', '');
        $name = 'colouredyarns-' . $type . '-' . $w['from_input'] . '-to-' . $w['to_input'] . '.csv';

        if ($type === 'orders') {
            $rows = array_map(fn ($o) => [
                $o['order_ref'], $o['invoice_no'], $o['order_date'], ucfirst($o['order_status']),
                $o['ship_name'], $o['customer_email'] ?? '', $o['ship_phone'], $o['ship_region'],
                $o['payment_method'] === 'momo' ? 'Mobile Money' . ($o['momo_provider'] ? ' (' . $o['momo_provider'] . ')' : '') : 'Card',
                (int) $o['pieces'], $num($o['subtotal']), $num($o['gift_wrap_total']), $num($o['delivery_fee']), $num($o['total']),
            ], $this->model->ordersForExport($from, $to));
            return [$name, ['Order', 'Invoice no', 'Date', 'Status', 'Customer', 'Email', 'Phone', 'Region', 'Payment',
                'Pieces', 'Pieces value', 'Gift wrapping', 'Delivery', 'Total (' . CURRENCY_SYMBOL . ')'], $rows];
        }
        if ($type === 'lines') {
            $rows = array_map(fn ($l) => [
                $l['order_ref'], $l['order_date'], ucfirst($l['order_status']), $l['product_title'], $l['cat_name'],
                $l['size'], $l['color_name'] ?? '', $l['kind'], (int) $l['qty'], $num($l['unit_price']), $num($l['line_total']),
            ], $this->model->linesForExport($from, $to));
            return [$name, ['Order', 'Date', 'Status', 'Product', 'Category', 'Size', 'Colour', 'Kind', 'Qty',
                'Unit price', 'Line total (' . CURRENCY_SYMBOL . ')'], $rows];
        }
        $rows = array_map(fn ($p) => [
            $p['product_title'], $p['cat_name'], (int) $p['pieces'], (int) $p['orders'], $num($p['revenue']),
        ], $this->model->products($from, $to));
        return [$name, ['Product', 'Category', 'Pieces sold', 'Orders', 'Sales (' . CURRENCY_SYMBOL . ')'], $rows];
    }

    private static function sql(DateTimeImmutable $d): string
    {
        return $d->format('Y-m-d H:i:s');
    }
}
