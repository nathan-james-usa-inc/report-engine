<?php

namespace AlwaysOpen\ReportEngine\BaseFeatures\Traits;

use AlwaysOpen\ReportEngine\BaseFeatures\Data\Column;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Bases\BaseType;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Csv as CsvWriter;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use ReflectionMethod;

trait Exportable
{
    private static $EXCEL_FORMAT = 'xlsx';
    private static $PDF_FORMAT = 'pdf';
    private static $CSV_FORMAT = 'csv';

    /**
     * @return string
     */
    public function exportTitle(): string
    {
        return $this->title() . ' - ' . Carbon::now()->toDayDateTimeString();
    }

    /**
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function toCsv()
    {
        $spreadsheet = $this->buildSpreadsheet();
        $sheet = $spreadsheet->getSheet(0);

        // CSV has no cell types. Keep the protective tab inside the quoted field.
        foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $value = $cell->getValue();
            if ($value instanceof RichText) {
                $value = $value->getPlainText();
            }

            if (is_string($value) && ! is_numeric($value)
                && preg_match('/\A(?:[\t\r\n]|[\s\p{Z}\p{Cf}]*[=+@＝＋－＠-])/u', $value) !== 0) {
                $cell->setValueExplicit("\t" . $value, DataType::TYPE_STRING);
            }
        }

        $writer = (new CsvWriter($spreadsheet))->setEnclosureRequired(true);

        return $this->downloadSpreadsheet(
            $writer,
            $this->exportTitle() . '.' . self::$CSV_FORMAT,
            'text/csv',
        );
    }

    /**
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function toXlsx()
    {
        $writer = new XlsxWriter($this->buildSpreadsheet());

        return $this->downloadSpreadsheet(
            $writer,
            $this->exportTitle() . '.' . self::$EXCEL_FORMAT,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
    }

    /**
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function toPdf()
    {
        $writer = new Dompdf($this->buildSpreadsheet());

        return $this->downloadSpreadsheet(
            $writer,
            $this->exportTitle() . '.' . self::$PDF_FORMAT,
            'application/pdf',
        );
    }

    /**
     * Build the response for spreadsheets of all types (csv, xls, xlsx, pdf).
     */
    protected function buildSpreadsheet(): Spreadsheet
    {
        $columns = $this->getColumns()->values();
        $this->initFeatures()->fetchData();

        $formatters = $columns->map(function (Column $column) {
            $type = $column->type();
            // Preserve custom one-argument export methods while supplying the row to the default formatter.
            $customExportFormat = (new ReflectionMethod($type, 'exportFormat'))->getDeclaringClass()->getName() !== BaseType::class;

            return static function (object $result) use ($column, $type, $customExportFormat) {
                $value = $column->formattedValue($result);
                if ($value === null) {
                    return null;
                }

                return $customExportFormat ? $type->exportFormat($value) : $type->format($value, $result);
            };
        });

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
                        ->setCreator('SupplyBrain')
                        ->setTitle($this->title());

        $spreadsheet->getDefaultStyle()->getFont()->setSize(12);

        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setShowGridlines(true);

        foreach ($columns as $index => $column) {
            $sheet->setCellValueExplicit([$index + 1, 1], $column->label(), DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($index + 1)->setAutoSize(true);
        }

        $sheetRow = 2;
        foreach ($this->results as $result) {
            foreach ($formatters as $index => $format) {
                $value = $format($result);
                if ($value === null) {
                    continue;
                }

                $coordinate = [$index + 1, $sheetRow];
                if (is_string($value)) {
                    $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($coordinate, $value);
                }
            }

            $sheetRow++;
        }

        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)
                              ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

        $sheet->getPageMargins()->setTop(0.125)
                                ->setRight(0.125)
                                ->setLeft(0.125)
                                ->setBottom(0.125);

        return $spreadsheet;
    }

    /**
     * @param        $writer
     * @param string $filename
     * @param string $contentType
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    protected function downloadSpreadsheet($writer, string $filename, string $contentType)
    {
        $callback = function () use ($writer) {
            $writer->save('php://output');
        };

        $headers = [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Expires' => 'Mon, 26 Jul 1997 05:00:00 GMT', // Date in the past
            'Last-Modified' => Carbon::now()->format('D, d M Y H:i:s'),
            'Cache-Control' => 'cache, must-revalidate',
            'Pragma' => 'public',
        ];

        return response()->stream($callback, 200, $headers);
    }

    /**
     * @return bool
     */
    public function isExporting(): bool
    {
        return in_array($this->getCurrentRequest()->route('_format'), [
            self::$CSV_FORMAT,
            self::$PDF_FORMAT,
            self::$EXCEL_FORMAT,
        ]);
    }
}
