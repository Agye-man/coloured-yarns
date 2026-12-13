<?php
require_once __DIR__ . '/../classes/DashboardClass.php';
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CustomOrderClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: the admin dashboard. One period filter scopes every figure, the chart and the best sellers;
 * each figure is compared with the period just before it.
 */
class DashboardController
{
    public const PERIODS = [
        '7d'  => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
    ];
    public const DEFAULT_PERIOD = '30d';

    // Chart drawing area (SVG viewBox units)
    private const W = 540;
    private const H = 300;
    private const PAD_L = 50;
    private const PAD_R = 14;
    private const PAD_T = 18;
    private const PAD_B = 30;

    private DashboardClass $model;

    public function __construct()
    {
        $this->model = new DashboardClass();
    }

    public static function validPeriod(string $period): string
    {
        return array_key_exists($period, self::PERIODS) ? $period : self::DEFAULT_PERIOD;
    }

    /**
     * Everything the dashboard shows for one period.
     */
    public function getDashboard(string $period): array
    {
        $period = self::validPeriod($period);
        $w = self::window($period);
        $fmt = fn (DateTimeImmutable $d) => $d->format('Y-m-d H:i:s');

        $now = $this->model->salesBetween($fmt($w['from']), $fmt($w['to']));
        $before = $this->model->salesBetween($fmt($w['prev_from']), $fmt($w['from']));
        $newCustomers = $this->model->newCustomersBetween($fmt($w['from']), $fmt($w['to']));
        $newCustomersBefore = $this->model->newCustomersBetween($fmt($w['prev_from']), $fmt($w['from']));

        // Sum each day's sales into the chart's buckets.
        $daily = $this->model->dailySales($fmt($w['from']), $fmt($w['to']));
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

        $lowStock = (new ProductClass())->getLowStockProducts(LOW_STOCK_LIMIT);

        return [
            'period'        => $period,
            'period_label'  => self::PERIODS[$period],
            'sales'         => $now['sales'],
            'sales_change'  => self::change($now['sales'], $before['sales']),
            'orders'        => $now['orders'],
            'orders_change' => self::change($now['orders'], $before['orders']),
            'products'      => $this->model->countProducts(),
            'low_stock'     => $lowStock,
            'customers'     => $this->model->countCustomers(),
            'new_customers' => $newCustomers,
            'customers_change' => self::change($newCustomers, $newCustomersBefore),
            'chart'         => self::chart($series),
            'popular'       => $this->model->popularProducts($fmt($w['from']), $fmt($w['to']), 4),
            'recent'        => $this->model->recentOrders(5),
            'pending'       => (new OrderClass())->countByStatus()['pending'],
            'refunds_due'   => (new OrderClass())->countRefundsDue(),
            'custom_new'    => (new CustomOrderClass())->countByStatus()['requested'],
        ];
    }

    /**
     * The current window, the one before it, and the chart buckets.
     * 7 / 30 days: one point per day. 90 days: per week (13 weeks). 12 months: per calendar month.
     */
    public static function window(string $period): array
    {
        $tomorrow = new DateTimeImmutable('tomorrow');
        $buckets = [];

        if ($period === '12m') {
            $from = (new DateTimeImmutable('first day of this month'))->setTime(0, 0)->modify('-11 months');
            $prevFrom = $from->modify('-12 months');
            for ($i = 0; $i < 12; $i++) {
                $start = $from->modify("+$i months");
                $buckets[] = [
                    'from'  => $start->format('Y-m-d'),
                    'to'    => $start->modify('+1 month')->format('Y-m-d'),
                    'label' => $start->format('F Y'),
                    'axis'  => $start->format('M'),
                ];
            }
        } else {
            $days = ['7d' => 7, '30d' => 30, '90d' => 91][$period];
            $step = $period === '90d' ? 7 : 1;
            $from = $tomorrow->modify("-$days days");
            $prevFrom = $from->modify("-$days days");
            for ($i = 0; $i < $days; $i += $step) {
                $start = $from->modify("+$i days");
                $buckets[] = [
                    'from'  => $start->format('Y-m-d'),
                    'to'    => $start->modify("+$step days")->format('Y-m-d'),
                    'label' => $step === 7 ? 'Week of ' . $start->format('M j') : $start->format('D, M j'),
                    'axis'  => $period === '7d' ? $start->format('D') : $start->format('M j'),
                ];
            }
        }
        return ['from' => $from, 'to' => $tomorrow, 'prev_from' => $prevFrom, 'buckets' => $buckets];
    }

    /**
     * Change against the previous period.
     * @return array{dir: string, pct: float}  dir is up, down, flat, new (nothing before) or none (nothing either time)
     */
    public static function change(float $now, float $before): array
    {
        if ($before <= 0) {
            return ['dir' => $now > 0 ? 'new' : 'none', 'pct' => 0.0];
        }
        $pct = ($now - $before) / $before * 100;
        $dir = abs($pct) < 0.05 ? 'flat' : ($pct > 0 ? 'up' : 'down');
        return ['dir' => $dir, 'pct' => round(abs($pct), 1)];
    }

    /** 1234 -> "GH₵1.2K", 850 -> "GH₵850" (axis labels) */
    public static function compactMoney(float $value): string
    {
        if ($value >= 1000) {
            return CURRENCY_SYMBOL . rtrim(rtrim(number_format($value / 1000, 1), '0'), '.') . 'K';
        }
        return CURRENCY_SYMBOL . number_format($value);
    }

    /**
     * Geometry for the sales line chart: points, a smooth line that never overshoots (monotone cubic),
     * the area under it, and four y gridlines on a rounded scale.
     */
    public static function chart(array $series): array
    {
        $n = count($series);
        $plotW = self::W - self::PAD_L - self::PAD_R;
        $plotH = self::H - self::PAD_T - self::PAD_B;
        $base = self::PAD_T + $plotH;
        $max = self::niceMax(max(array_column($series, 'value') ?: [0]));

        $points = [];
        foreach ($series as $i => $s) {
            $points[] = $s + [
                'x' => round(self::PAD_L + ($n > 1 ? $i * $plotW / ($n - 1) : $plotW / 2), 2),
                'y' => round($base - $s['value'] / $max * $plotH, 2),
            ];
        }

        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $v = $max * $i / 4;
            $ticks[] = ['y' => round($base - $v / $max * $plotH, 2), 'label' => self::compactMoney($v)];
        }

        // Show about seven axis labels, evenly spaced.
        $every = max(1, (int) ceil($n / 7));
        foreach ($points as $i => &$p) {
            $p['show_axis'] = $i % $every === 0;
        }
        unset($p);

        $line = self::monotonePath($points);
        $area = $n > 0 ? $line . sprintf(' L%.2f %.2f L%.2f %.2f Z', end($points)['x'], $base, $points[0]['x'], $base) : '';

        return [
            'w' => self::W, 'h' => self::H, 'left' => self::PAD_L, 'right' => self::W - self::PAD_R,
            'top' => self::PAD_T, 'base' => $base,
            'points' => $points, 'ticks' => $ticks, 'line' => $line, 'area' => $area,
            'total' => array_sum(array_column($series, 'value')),
        ];
    }

    private static function niceMax(float $v): float
    {
        if ($v <= 0) {
            return 100.0;
        }
        $exp = 10 ** floor(log10($v));
        $f = $v / $exp;
        foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $nice) {
            if ($f <= $nice) {
                return $nice * $exp;
            }
        }
        return 10 * $exp;
    }

    /** Fritsch-Carlson monotone cubic: smooth, but never dips below zero or above a peak. */
    private static function monotonePath(array $pts): string
    {
        $n = count($pts);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            return sprintf('M%.2f %.2f', $pts[0]['x'], $pts[0]['y']);
        }
        $d = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $d[$i] = ($pts[$i + 1]['y'] - $pts[$i]['y']) / ($pts[$i + 1]['x'] - $pts[$i]['x']);
        }
        $m = [$d[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            $m[$i] = $d[$i - 1] * $d[$i] <= 0 ? 0 : ($d[$i - 1] + $d[$i]) / 2;
        }
        $m[$n - 1] = $d[$n - 2];
        for ($i = 0; $i < $n - 1; $i++) {
            if ($d[$i] == 0) {
                $m[$i] = $m[$i + 1] = 0;
                continue;
            }
            $a = $m[$i] / $d[$i];
            $b = $m[$i + 1] / $d[$i];
            $s = $a * $a + $b * $b;
            if ($s > 9) {
                $t = 3 / sqrt($s);
                $m[$i] = $t * $a * $d[$i];
                $m[$i + 1] = $t * $b * $d[$i];
            }
        }
        $path = sprintf('M%.2f %.2f', $pts[0]['x'], $pts[0]['y']);
        for ($i = 0; $i < $n - 1; $i++) {
            $h = $pts[$i + 1]['x'] - $pts[$i]['x'];
            $path .= sprintf(
                ' C%.2f %.2f %.2f %.2f %.2f %.2f',
                $pts[$i]['x'] + $h / 3, $pts[$i]['y'] + $m[$i] * $h / 3,
                $pts[$i + 1]['x'] - $h / 3, $pts[$i + 1]['y'] - $m[$i + 1] * $h / 3,
                $pts[$i + 1]['x'], $pts[$i + 1]['y']
            );
        }
        return $path;
    }
}
