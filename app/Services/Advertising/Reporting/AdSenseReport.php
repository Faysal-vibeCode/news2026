<?php

namespace App\Services\Advertising\Reporting;

final class AdSenseReport
{
    public const DIMENSIONS = ['DATE', 'AD_UNIT_ID'];

    public const METRICS = ['IMPRESSIONS', 'CLICKS', 'ESTIMATED_EARNINGS'];

    public const MAX_ROWS = 1000;

    public function validatedRows(array $report, string $start, string $end): array
    {
        $rows = $report['rows'] ?? [];
        $total = $report['totalMatchedRows'] ?? '0';
        $headers = $report['headers'] ?? [];
        if (! is_array($rows) || ! array_is_list($rows) || ! is_array($headers) || ! array_is_list($headers)
            || count($rows) > self::MAX_ROWS || (string) count($rows) !== $total
            || $this->date($report['startDate'] ?? null) !== $start || $this->date($report['endDate'] ?? null) !== $end) {
            throw new ReportingFailure('invalid_report');
        }
        $names = [...self::DIMENSIONS, ...self::METRICS];
        $types = ['DIMENSION', 'DIMENSION', 'METRIC_TALLY', 'METRIC_TALLY', 'METRIC_CURRENCY'];
        if (array_column($headers, 'name') !== $names || array_column($headers, 'type') !== $types) {
            throw new ReportingFailure('invalid_report_headers');
        }
        $currency = $headers[4]['currencyCode'] ?? null;
        if (! is_string($currency) || ! preg_match('/\A[A-Z]{3}\z/', $currency)) {
            throw new ReportingFailure('invalid_report_currency');
        }
        $results = [];
        foreach ($rows as $row) {
            $cells = $row['cells'] ?? null;
            if (! is_array($cells) || ! array_is_list($cells) || count($cells) !== count($names)) {
                throw new ReportingFailure('invalid_report_row');
            }
            [$date, $unit, $impressions, $clicks, $earnings] = array_map(function ($cell) {
                if (! is_array($cell) || (isset($cell['value']) && ! is_string($cell['value']))) {
                    throw new ReportingFailure('invalid_report_cell');
                }

                return $cell['value'] ?? '';
            }, $cells);
            $parts = explode('-', $date);
            if (! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)
                || ! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])
                || $date < $start || $date > $end || ! preg_match('/\A[A-Za-z0-9:_-]{1,64}\z/', $unit)
                || isset($results[$date.':'.$unit])) {
                throw new ReportingFailure('invalid_report_dimension');
            }
            $results[$date.':'.$unit] = [
                'report_date' => $date, 'unit' => $unit, 'currency' => $currency,
                'impressions' => $this->metric($impressions, '/\A[0-9]{1,18}\z/'),
                'clicks' => $this->metric($clicks, '/\A[0-9]{1,18}\z/'),
                'estimated_earnings' => $this->metric($earnings, '/\A-?[0-9]{1,13}(?:\.[0-9]{1,9})?\z/'),
            ];
        }

        return array_values($results);
    }

    private function metric(string $value, string $pattern): ?string
    {
        if ($value === '') {
            return null;
        }
        if (! preg_match($pattern, $value)) {
            throw new ReportingFailure('invalid_report_metric');
        }

        return $value;
    }

    private function date(mixed $value): ?string
    {
        if (! is_array($value) || ! is_int($value['year'] ?? null) || ! is_int($value['month'] ?? null)
            || ! is_int($value['day'] ?? null) || ! checkdate($value['month'], $value['day'], $value['year'])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $value['year'], $value['month'], $value['day']);
    }
}
