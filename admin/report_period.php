<?php

function getReportPeriod(): array
{
    $validFilters = ['hari', 'minggu', 'bulan', 'tahun'];
    $filter = $_GET['filter'] ?? 'tahun';
    if (!in_array($filter, $validFilters, true)) {
        $filter = 'tahun';
    }

    $startInput = $_GET['tgl_awal'] ?? '';
    $endInput = $_GET['tgl_akhir'] ?? '';
    $startDate = is_string($startInput) ? trim($startInput) : '';
    $endDate = is_string($endInput) ? trim($endInput) : '';
    $error = (!is_string($startInput) || !is_string($endInput))
        ? 'Rentang tanggal tidak valid'
        : '';

    if ($error !== '' || $startDate !== '' || $endDate !== '') {
        $isValidDate = static function (string $date): bool {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                return false;
            }

            $parts = explode('-', $date);
            $year = (int) $parts[0];
            $month = (int) $parts[1];
            $day = (int) $parts[2];
            return checkdate($month, $day, $year);
        };

        if (
            $error !== ''
            || $startDate === ''
            || $endDate === ''
            || !$isValidDate($startDate)
            || !$isValidDate($endDate)
            || $startDate > $endDate
        ) {
            $error = 'Rentang tanggal tidak valid';
            $startDate = '';
            $endDate = '';
        } else {
            return [
                'filter' => $filter,
                'where' => "DATE(tanggal) BETWEEN '$startDate' AND '$endDate'",
                'label' => $startDate . ' s/d ' . $endDate,
                'start' => $startDate,
                'end' => $endDate,
                'error' => ''
            ];
        }
    }

    switch ($filter) {
        case 'hari':
            $where = 'DATE(tanggal)=CURDATE()';
            $label = 'Hari Ini';
            break;
        case 'minggu':
            $where = 'YEARWEEK(tanggal,1)=YEARWEEK(CURDATE(),1)';
            $label = 'Minggu Ini';
            break;
        case 'bulan':
            $where = 'MONTH(tanggal)=MONTH(CURDATE()) AND YEAR(tanggal)=YEAR(CURDATE())';
            $label = 'Bulan Ini';
            break;
        default:
            $where = 'YEAR(tanggal)=YEAR(CURDATE())';
            $label = 'Tahun Ini';
    }

    return [
        'filter' => $filter,
        'where' => $where,
        'label' => $label,
        'start' => '',
        'end' => '',
        'error' => $error
    ];
}
