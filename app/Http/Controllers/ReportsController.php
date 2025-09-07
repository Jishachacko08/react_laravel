<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Tax;
use App\Models\Tenant;
use App\Models\PmProperty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory;

use PhpOffice\PhpWord\PhpWord;


class ReportsController extends Controller
{
    public function generateReport(Request $request, $reportType)
    {
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');
        $propertyId = $request->query('propertyId');

        // Validate input parameters
        $request->validate([
            'startDate' => 'nullable|date',
            'endDate' => 'nullable|date|after_or_equal:startDate',
            'propertyId' => 'nullable|exists:pm_properties,id',
        ]);

        switch ($reportType) {
            case 'rent-collected':
                return $this->generateRentCollectedReport($startDate, $endDate, $propertyId);
            case 'rent-receivable':
                return $this->generateRentReceivableReport($startDate, $endDate, $propertyId);
            case 'tax-reports':
                return $this->generateTaxReport($startDate, $endDate, $propertyId);
            case 'property-performance':
                return $this->generatePropertyPerformanceReport($startDate, $endDate, $propertyId);
            case 'tenant-summary':
                return $this->generateTenantSummaryReport($startDate, $endDate, $propertyId);
            case 'financial-overview':
                return $this->generateFinancialOverviewReport($startDate, $endDate, $propertyId);
            default:
                return response()->json(['message' => 'Invalid report type'], 400);
        }
    }

    public function exportReport(Request $request, $reportType)
    {
        $format = $request->query('format');
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');
        $propertyId = $request->query('propertyId');

        // Validate input parameters
        $request->validate([
            'format' => 'required|in:pdf,excel,word,txt',
            'startDate' => 'nullable|date',
            'endDate' => 'nullable|date|after_or_equal:startDate',
            'propertyId' => 'nullable|exists:pm_properties,id',
        ]);

        // Generate report data
        $reportResponse = $this->generateReport($request, $reportType);
        $reportData = $reportResponse->getData();

        if (!$reportData) {
            return response()->json(['message' => 'No data available for export'], 400);
        }

        $title = $reportData->title;
        $filename = str_replace(' ', '_', strtolower($title)) . '_' . now()->toDateString();

        switch ($format) {
            case 'pdf':
                return $this->exportToPdf($reportData, $filename);
            case 'excel':
                return $this->exportToExcel($reportData, $filename);
            case 'word':
                return $this->exportToWord($reportData, $filename);
            case 'txt':
                return $this->exportToText($reportData, $filename);
            default:
                return response()->json(['message' => 'Invalid export format'], 400);
        }
    }

    private function generateRentCollectedReport($startDate, $endDate, $propertyId)
    {
        $user = Auth::user();
        $query = Collection::where('company_id', $user->company_id)
        ->with(['tenant', 'property'])
         ->where('payment_status', 1); // Paid status

        if ($startDate) {
            $query->where('payment_date', '>=', Carbon::parse($startDate));
        }
        if ($endDate) {
            $query->where('payment_date', '<=', Carbon::parse($endDate));
        }
        if ($propertyId) {
            $query->where('property_id', $propertyId);
        }

        $collections = $query->get();

        $totalCollected = $collections->sum('rent_amount');

        $data = $collections->map(function ($c) {
            return [
                'id' => $c->id,
                'tenantName' => $c->tenant ? $c->tenant->name : 'Unknown',
                'propertyName' => $c->property ? $c->property->name : 'Unknown',
                'amount' => $c->rent_amount,
                'paidDate' => $c->payment_date ? $c->payment_date->format('d/m/Y') : null,
                'dueDate' => $c->due_date ? $c->due_date->format('d/m/Y') : null,
            ];
        });

        return response()->json([
            'title' => 'Rent Collected Report',
            'summary' => [
                'totalAmount' => $totalCollected,
                'totalTransactions' => $collections->count(),
                'averagePayment' => $collections->count() > 0 ? $totalCollected / $collections->count() : 0,
            ],
            'data' => $data,
        ]);
    }

    private function generateRentReceivableReport($startDate, $endDate, $propertyId)
    {
        $user = Auth::user();
        $query = Collection::where('company_id', $user->company_id)
        ->with(['tenant', 'property'])
        ->whereIn('payment_status', [0, 2]); // Pending or Overdue

        if ($startDate) {
            $query->where('due_date', '>=', Carbon::parse($startDate));
        }
        if ($endDate) {
            $query->where('due_date', '<=', Carbon::parse($endDate));
        }
        if ($propertyId) {
            $query->where('property_id', $propertyId);
        }

        $collections = $query->get();

        $totalReceivable = $collections->sum('rent_amount');
        $overdueAmount = $collections->where('payment_status', 2)->sum('rent_amount');

        $data = $collections->map(function ($c) {
            return [
                'id' => $c->id,
                'tenantName' => $c->tenant ? $c->tenant->name : 'Unknown',
                'propertyName' => $c->property ? $c->property->name : 'Unknown',
                'amount' => $c->rent_amount,
                'dueDate' => $c->due_date ? $c->due_date->format('d/m/Y') : null,
                'status' => $this->mapPaymentStatus($c->payment_status),
            ];
        });

        return response()->json([
            'title' => 'Rent Receivable Report',
            'summary' => [
                'totalAmount' => $totalReceivable,
                'totalTransactions' => $collections->count(),
                'overdueAmount' => $overdueAmount,
            ],
            'data' => $data,
        ]);
    }

    private function generateTaxReport($startDate, $endDate, $propertyId)
    {
        $user = Auth::user();
        $query = Tax::where('company_id', $user->company_id)
        ->with(['property']);

        if ($startDate) {
            $query->where('payment_date', '>=', Carbon::parse($startDate));
        }
        if ($endDate) {
            $query->where('payment_date', '<=', Carbon::parse($endDate));
        }
        if ($propertyId) {
            $query->where('property_id', $propertyId);
        }

        $taxes = $query->get();

        $totalTaxes = $taxes->sum('tax_amount');
        $paidTaxes = $taxes->where('status', 'paid')->sum('tax_amount');

        $data = $taxes->map(function ($t) {
            return [
                'id' => $t->id,
                'propertyName' => $t->property ? $t->property->name : 'Unknown',
                'type' => $this->taxTypeMap[$t->tax_type] ?? 'other',
                'amount' => $t->tax_amount,
                'dueDate' => $t->payment_date ? $t->payment_date->format('d/m/Y') : null,
                'status' => $t->status,
            ];
        });

        return response()->json([
            'title' => 'Tax Report',
            'summary' => [
                'totalAmount' => $totalTaxes,
                'paidAmount' => $paidTaxes,
                'pendingAmount' => $totalTaxes - $paidTaxes,
            ],
            'data' => $data,
        ]);
    }

    private function generatePropertyPerformanceReport($startDate, $endDate, $propertyId)
    {
        $user = Auth::user();
        $query = PmProperty::where('company_id', $user->company_id);
        if ($propertyId) {
            $query->where('id', $propertyId)->where('company_id', $user->company_id);
        }
        $properties = $query->get();

        $propertyData = $properties->map(function ($property) use ($startDate, $endDate) {
            $user = Auth::user();
            $collectionsQuery = Collection::where('company_id', $user->company_id)
            ->where('property_id', $property->id)
            ->select('id', 'rent_amount', 'amount_pending', 'payment_status', 'payment_date', 'due_date', 'property_id');;
            if ($startDate) {
                $collectionsQuery->where('due_date', '>=', Carbon::parse($startDate));
            }
            if ($endDate) {
                $collectionsQuery->where('due_date', '<=', Carbon::parse($endDate));
            }
            $collections = $collectionsQuery->get();

            $totalRevenue = $collections->where('payment_status', 1)->sum('rent_amount');
            $pendingRevenue = $collections->where('payment_status', 0)->sum('amount_pending');

            $tenants = Tenant::where('company_id', $user->company_id)->where('property_id', $property->id)->get();

            return [
                // 'property' => [
                //     'id' => $property->id,
                //     'name' => $property->name,
                // ],
                'property' => $property->name,
                'totalRevenue' => $totalRevenue,
                'pendingRevenue' => $pendingRevenue,
                'tenantCount' => $tenants->count(),
                'occupancyRate' => $tenants->count() > 0 ? 100 : 0,
            ];
        });

        \Log::info('Property Performance Report Data', $propertyData->toArray());

        return response()->json([
            'title' => 'Property Performance Report',
            'summary' => [
                'totalProperties' => $properties->count(),
                'totalRevenue' => $propertyData->sum('totalRevenue'),
                'averageOccupancy' => $properties->count() > 0 ? $propertyData->sum('occupancyRate') / $properties->count() : 0,
            ],
            'data' => $propertyData,

        ]);
    }


    private function generateTenantSummaryReport($startDate, $endDate, $propertyId)
    {
         $user = Auth::user();
        $query = Tenant::where('company_id', $user->company_id)
        ->with(['agreement']);
        if ($propertyId) {
            $query->where('property_id', $propertyId);
        }
        $tenants = $query->get();

        $tenantData = $tenants->map(function ($tenant) use ($startDate, $endDate) {
            $user = Auth::user();
            $collectionsQuery = Collection::where('company_id', $user->company_id)
            ->where('tenants_id', $tenant->id);
            if ($startDate) {
                $collectionsQuery->where('due_date', '>=', Carbon::parse($startDate));
            }
            if ($endDate) {
                $collectionsQuery->where('due_date', '<=', Carbon::parse($endDate));
            }
            $collections = $collectionsQuery->get();

            $totalPaid = $collections->where('payment_status', 1)->sum('rent_amount');
            $totalPending = $collections->where('payment_status', 0)->sum('rent_amount');
            $totalOverdue = $collections->where('payment_status', 2)->sum('rent_amount');

            return [
                // 'tenant' => [
                //     'id' => $tenant->id,
                //     'name' => $tenant->name,
                // ],
                'tenant' => $tenant->name,
                'propertyName' => $tenant->property ? $tenant->property->name : 'Unknown',
                'totalPaid' => $totalPaid,
                'totalPending' => $totalPending,
                'totalOverdue' => $totalOverdue,
                'paymentCount' => $collections->count(),
            ];
        });

        return response()->json([
            'title' => 'Tenant Summary Report',
            'summary' => [
                'totalTenants' => $tenants->count(),
                'activeTenants' => $tenants->where('status', 'active')->count(),
                'totalCollected' => $tenantData->sum('totalPaid'),
            ],
            'data' => $tenantData,
        ]);
    }
    private function generateFinancialOverviewReports($startDate, $endDate, $propertyId)
    {
        $user = Auth::user();
        $collectionsQuery = Collection::where('company_id', $user->company_id )->query();
        $taxesQuery = Tax::where('company_id', $user->company_id);

        // Use due_date for collections to include pending and overdue records
        if ($startDate) {
            $collectionsQuery->where('due_date', '>=', Carbon::parse($startDate));
            $taxesQuery->where('payment_date', '>=', Carbon::parse($startDate));
        }
        if ($endDate) {
            $collectionsQuery->where('due_date', '<=', Carbon::parse($endDate));
            $taxesQuery->where('payment_date', '<=', Carbon::parse($endDate));
        }
        if ($propertyId) {
            $collectionsQuery->where('property_id', $propertyId);
            $taxesQuery->where('property_id', $propertyId);
        }

        $collections = $collectionsQuery->select('id', 'rent_amount', 'amount_pending', 'payment_status', 'payment_date', 'due_date', 'property_id')->get();
        $taxes = $taxesQuery->get();

        \Log::info('Collections for Financial Overview', [
            'collections' => $collections->toArray(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'propertyId' => $propertyId
        ]);

        $totalRevenue = $collections->where('payment_status', 1)->sum('rent_amount');
        $totalPending = $collections->where('payment_status', 0)->sum('amount_pending');
        $totalOverdue = $collections->where('payment_status', 2)->sum('amount_pending');
        $totalTaxes = $taxes->sum('tax_amount');
        $paidTaxes = $taxes->where('status', 'paid')->sum('tax_amount');

        \Log::info('Financial Overview Calculations', [
            'totalRevenue' => $totalRevenue,
            'totalPending' => $totalPending,
            'totalOverdue' => $totalOverdue,
            'totalTaxes' => $totalTaxes,
            'paidTaxes' => $paidTaxes
        ]);

        $propertyBreakdown = PmProperty::where('company_id', $user->company_id)->get()->map(function ($p) use ($startDate, $endDate) {
            $user = Auth::user();
            $query = Collection::where('company_id', $user->company_id)->where('property_id', $p->id);
            if ($startDate) {
                $query->where('due_date', '>=', Carbon::parse($startDate));
            }
            if ($endDate) {
                $query->where('due_date', '<=', Carbon::parse($endDate));
            }
            $collections = $query->get();

            return [
                'property' => [
                    'id' => $p->id,
                    'name' => $p->name,
                ],
                'revenue' => $collections->where('payment_status', 1)->sum('rent_amount'),
                'pending' => $collections->where('payment_status', 0)->sum('amount_pending'),
                'overdue' => $collections->where('payment_status', 2)->sum('amount_pending'),
            ];
        });

        return response()->json([
            'title' => 'Financial Overview Report',
            'summary' => [
                'totalRevenue' => $totalRevenue,
                'totalPending' => $totalPending,
                'totalOverdue' => $totalOverdue,
                'totalTaxes' => $totalTaxes,
                'paidTaxes' => $paidTaxes,
                'netIncome' => $totalRevenue - $paidTaxes,
            ],
            'data' => [
                'monthlyBreakdown' => [], // Implement if needed
                'propertyBreakdown' => $propertyBreakdown,
            ],
        ]);
    }
    private function generateFinancialOverviewReport($startDate, $endDate, $propertyId)
    {
         $user = Auth::user();
        $collectionsQuery = Collection::where('company_id', $user->company_id);
        $taxesQuery = Tax::where('company_id', $user->company_id);

        if ($startDate) {
            $collectionsQuery->where('due_date', '>=', Carbon::parse($startDate));
            $taxesQuery->where('payment_date', '>=', Carbon::parse($startDate));
        }
        if ($endDate) {
            $collectionsQuery->where('due_date', '<=', Carbon::parse($endDate));
            $taxesQuery->where('payment_date', '<=', Carbon::parse($endDate));
        }
        if ($propertyId) {
            $collectionsQuery->where('property_id', $propertyId);
            $taxesQuery->where('property_id', $propertyId);
        }

        $collections = $collectionsQuery->select('id', 'rent_amount', 'amount_pending', 'payment_status', 'payment_date', 'due_date', 'property_id')->get();
        $taxes = $taxesQuery->get();

        \Log::info('Collections for Financial Overview', [
            'collections' => $collections->toArray(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'propertyId' => $propertyId
        ]);

        $totalRevenue = $collections->where('payment_status', 1)->sum('rent_amount');
        $totalPending = $collections->where('payment_status', 0)->sum('amount_pending');
        $totalOverdue = $collections->where('payment_status', 2)->sum('amount_pending');
        $totalTaxes = $taxes->sum('tax_amount');
        $paidTaxes = $taxes->where('status', 'paid')->sum('tax_amount');

        \Log::info('Financial Overview Calculations', [
            'totalRevenue' => $totalRevenue,
            'totalPending' => $totalPending,
            'totalOverdue' => $totalOverdue,
            'totalTaxes' => $totalTaxes,
            'paidTaxes' => $paidTaxes
        ]);

        $propertyBreakdown = PmProperty::where('company_id', $user->company_id)->get()->map(function ($p) use ($startDate, $endDate) {
            $user = Auth::user();
            $query = Collection::where('company_id', $user->company_id)->where('property_id', $p->id);
            if ($startDate) {
                $query->where('due_date', '>=', Carbon::parse($startDate));
            }
            if ($endDate) {
                $query->where('due_date', '<=', Carbon::parse($endDate));
            }
            $collections = $query->get();

            return [
                'property' => $p->name, // Flatten to match other reports
                'revenue' => $collections->where('payment_status', 1)->sum('rent_amount'),
                'pending' => $collections->where('payment_status', 0)->sum('amount_pending'),
                'overdue' => $collections->where('payment_status', 2)->sum('amount_pending'),
            ];
        });

        return response()->json([
            'title' => 'Financial Overview Report',
            'summary' => [
                'totalRevenue' => $totalRevenue,
                'totalPending' => $totalPending,
                'totalOverdue' => $totalOverdue,
                'totalTaxes' => $totalTaxes,
                'paidTaxes' => $paidTaxes,
                'netIncome' => $totalRevenue - $paidTaxes,
            ],
            'data' => $propertyBreakdown, // Use propertyBreakdown directly
        ]);
    }
    private function exportToPdf($reportData, $filename)
    {
        $pdf = Pdf::loadView('reports.pdf', ['report' => $reportData]);
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "$filename.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function exportToExcel($reportData, $filename)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $sheet->setCellValue('A1', $reportData->title);
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);

        // Summary
        $sheet->setCellValue('A3', 'Summary');
        $sheet->getStyle('A3')->getFont()->setBold(true);
        $row = 4;
        foreach ($reportData->summary as $key => $value) {
            $label = ucwords(preg_replace('#([A-Z])#', ' $1', $key));
            $value = is_numeric($value) && strpos($key, 'Amount') !== false ? '$' . number_format($value, 2) : $value;
            $sheet->setCellValue("A$row", $label);
            $sheet->setCellValue("B$row", $value);
            $row++;
        }

        // Data
        if (!empty($reportData->data)) {
            $sheet->setCellValue("A$row", 'Details');
            $sheet->getStyle("A$row")->getFont()->setBold(true);
            $row++;
            $headers = array_keys((array) $reportData->data[0]);
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue("$col$row", ucwords(preg_replace('#([A-Z])#', ' $1', $header)));
                $col++;
            }
            $row++;
            foreach ($reportData->data as $dataRow) {
                $col = 'A';
                foreach ($dataRow as $value) {
                    if (is_array($value)) {
                        $value = isset($value['name']) ? $value['name'] : json_encode($value);
                    }
                    $sheet->setCellValue("$col$row", $value);
                    $col++;
                }
                $row++;
            }
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'excel');
        $writer->save($tempFile);

        return response()->streamDownload(function () use ($tempFile) {
            readfile($tempFile);
        }, "$filename.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ], 'attachment');
    }

    // private function exportToWord($reportData, $filename)
    // {
    //     $content = "<html><body>";
    //     $content .= "<h1>{$reportData->title}</h1>";
    //     $content .= "<h2>Summary</h2><table border='1'>";
    //     foreach ($reportData->summary as $key => $value) {
    //         $label = ucwords(preg_replace('#([A-Z])#', ' $1', $key));
    //         $value = is_numeric($value) && strpos($key, 'Amount') !== false ? '$' . number_format($value, 2) : $value;
    //         $content .= "<tr><td>$label</td><td>$value</td></tr>";
    //     }
    //     $content .= "</table>";

    //     if (!empty($reportData->data)) {
    //         $content .= "<h2>Details</h2><table border='1'>";
    //         $headers = array_keys((array) $reportData->data[0]);
    //         $content .= "<tr>";
    //         foreach ($headers as $header) {
    //             $content .= "<th>" . ucwords(preg_replace('#([A-Z])#', ' $1', $header)) . "</th>";
    //         }
    //         $content .= "</tr>";

    //         // ✅ Fixed loop
    //         foreach ($reportData->data as $row) {
    //             $content .= "<tr>";
    //             foreach ($row as $value) {
    //                 if (is_array($value)) {
    //                     $value = isset($value['name']) ? $value['name'] : json_encode($value);
    //                 }
    //                 $content .= "<td>$value</td>";
    //             }
    //             $content .= "</tr>";
    //         }
    //         $content .= "</table>";
    //     }

    //     $content .= "</body></html>";

    //     return response($content)
    //         ->header('Content-Type', 'application/msword')
    //         ->header('Content-Disposition', "attachment;filename=$filename.doc");
    // }

    private function exportToWord($reportData, $filename)
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        // Title
        $section->addTitle($reportData->title, 1);

        // Summary
        $section->addText("Summary", ['bold' => true]);
        $table = $section->addTable();
        foreach ($reportData->summary as $key => $value) {
            $label = ucwords(preg_replace('/([A-Z])/', ' $1', $key));
            $formatted = is_numeric($value) && str_contains($key, 'Amount')
                ? '$' . number_format($value, 2)
                : $value;
            $table->addRow();
            $table->addCell(3000)->addText($label);
            $table->addCell(3000)->addText($formatted);
        }

        // Details
        if (!empty($reportData->data)) {
            $section->addTextBreak();
            $section->addText("Details", ['bold' => true]);
            $table = $section->addTable();

            $headers = array_keys((array) $reportData->data[0]);
            $table->addRow();
            foreach ($headers as $header) {
                $table->addCell(3000)->addText(ucwords(preg_replace('/([A-Z])/', ' $1', $header)));
            }

            foreach ($reportData->data as $row) {
                $table->addRow();
                foreach ($row as $value) {
                    $value = is_array($value) ? ($value['name'] ?? json_encode($value)) : $value;
                    $table->addCell(3000)->addText((string)$value);
                }
            }
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'word_export');
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempFile);

        return response()->streamDownload(function () use ($tempFile) {
            readfile($tempFile);
        }, "$filename.docx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"$filename.docx\"",
        ]);
    }

    private function exportToText($reportData, $filename)
    {
        $content = $reportData->title . "\n\nSummary:\n";
        foreach ($reportData->summary as $key => $value) {
            $label = ucwords(preg_replace('#([A-Z])#', ' $1', $key));
            $value = is_numeric($value) && strpos($key, 'Amount') !== false ? '$' . number_format($value, 2) : $value;
            $content .= "$label: $value\n";
        }

        if (!empty($reportData->data)) {
            $content .= "\nDetails:\n";
            $headers = array_keys((array) $reportData->data[0]);
            $content .= implode("\t", array_map(fn($h) => ucwords(preg_replace('#([A-Z])#', ' $1', $h)), $headers)) . "\n";
            foreach ($reportData->data as $row) {
                $values = [];
                foreach ($row as $value) {
                    if (is_array($value)) {
                        $value = isset($value['name']) ? $value['name'] : json_encode($value);
                    }
                    $values[] = $value;
                }
                $content .= implode("\t", $values) . "\n";
            }
        }

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', "attachment;filename=$filename.txt");
    }

    private function mapPaymentStatus($status)
    {
        switch ($status) {
            case 0:
                return 'pending';
            case 1:
                return 'paid';
            case 2:
                return 'overdue';
            default:
                return 'pending';
        }
    }

    private $taxTypeMap = [
        1 => 'property',
        2 => 'income',
        3 => 'other',
    ];
}
