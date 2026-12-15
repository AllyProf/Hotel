<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlatformInsightsService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private PlatformInsightsService $insights) {}

    public function index(): View
    {
        $summary = $this->insights->reportSummary();

        return view('admin.reports.index', compact('summary'));
    }

    public function regional(): View
    {
        $rows = $this->insights->regionalRows();

        return view('admin.reports.regional', compact('rows'));
    }

    public function funnel(): View
    {
        $funnel = $this->insights->funnel();

        return view('admin.reports.funnel', $funnel);
    }

    public function exportSummary(): StreamedResponse
    {
        $summary = $this->insights->reportSummary();
        $filename = 'platform-report-summary-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($summary) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Metric', 'Value']);
            fputcsv($handle, ['Hotels', $summary['hotels']]);
            fputcsv($handle, ['Active hotels', $summary['active_hotels']]);
            fputcsv($handle, ['Inactive hotels', $summary['inactive_hotels']]);
            fputcsv($handle, ['New hotels (30d)', $summary['new_hotels_30d']]);
            fputcsv($handle, ['Leads', $summary['leads']]);
            fputcsv($handle, ['Converted leads', $summary['converted_leads']]);
            fputcsv($handle, ['Invoice paid', number_format($summary['invoice_paid'], 2, '.', '')]);
            fputcsv($handle, ['Invoice due', number_format($summary['invoice_due'], 2, '.', '')]);
            fputcsv($handle, ['Invoice overdue', number_format($summary['invoice_overdue'], 2, '.', '')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Plan', 'Hotels', 'Est. MRR']);
            foreach ($summary['plans'] as $row) {
                fputcsv($handle, [
                    $row['plan']->name,
                    $row['hotels'],
                    number_format($row['mrr'], 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportRegional(): StreamedResponse
    {
        $rows = $this->insights->regionalRows();
        $filename = 'platform-report-regional-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Region', 'Hotels', 'Cities', 'Open billing', 'Sample cities']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['region'],
                    $row['hotels'],
                    $row['cities'],
                    number_format($row['open_billing'], 2, '.', ''),
                    implode('; ', $row['sample_cities'] ?? []),
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportFunnel(): StreamedResponse
    {
        $funnel = $this->insights->funnel();
        $filename = 'platform-report-funnel-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($funnel) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Stage', 'Count', 'Conversion from previous %']);
            foreach ($funnel['stages'] as $stage) {
                fputcsv($handle, [
                    $stage['label'],
                    $stage['count'],
                    $stage['conversion_from_prev'],
                ]);
            }
            fputcsv($handle, []);
            fputcsv($handle, ['Hotel', 'Current stage']);
            foreach ($funnel['stuck'] as $row) {
                fputcsv($handle, [
                    $row['hotel']->name ?? '',
                    $row['stage'],
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
