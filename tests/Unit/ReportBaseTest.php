<?php

namespace AlwaysOpen\ReportEngine\Tests\Unit;

use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Dollar;
use AlwaysOpen\ReportEngine\BaseFeatures\Traits\Exportable;
use AlwaysOpen\ReportEngine\Tests\TestCase;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class ReportBaseTest extends TestCase
{
    /**
     * @var Request|null
     */
    protected ?Request $fakeRequest = null;

    /**
     * @var DummyReport|null
     */
    protected ?DummyReport $dummyReport = null;

    public function setUp(): void
    {
        $this->fakeRequest = Request::create('/fakeTest.json?_format=json', 'GET', ['name' => 'Bob', '_format' => 'json']);

        $this->dummyReport = new DummyReport($this->fakeRequest);

        parent::setUp();
    }

    public function testBasicReportAttributes(): void
    {
        $this->assertNotEmpty($this->dummyReport->title());
        $this->assertNotEmpty($this->dummyReport->description());
        $this->assertNotEmpty($this->dummyReport->availableColumns());
        $this->assertCount(1, $this->dummyReport->availableColumns());
        $this->assertInstanceOf(Builder::class, $this->dummyReport->baseQuery());
    }

    public function testMultiformatRouteRecognizesExportSuffixes(): void
    {
        Route::get('reports/example', function (Request $request) {
            return $request->route('_format') ?? 'html';
        })->multiformat();

        $this->get('/reports/example')->assertOk()->assertSeeText('html');

        foreach (['csv', 'xlsx', 'pdf', 'json'] as $format) {
            $this->get('/reports/example.' . $format)->assertOk()->assertSeeText($format);
        }
    }

    public function testCsvExportUsesRowCurrencyAndEscapesFormulaLikeText(): void
    {
        $this->registerSpreadsheetReport();

        $response = $this->get('/reports/spreadsheet.csv')->assertOk();
        $response->assertStreamedContent(
            "\"Amount\",\"\t=Note\",\"Reference\"\n"
            . "\"€\u{00A0}12.34\",\"\t=1+1\",\"1E3\"\n"
            . "\"¥\u{00A0}12\",\"\t  ＋Note\",\"-12.34\"\n"
            . "\"\$\u{00A0}12.34\",\"\t\tNote, \"\"quoted\"\"\",\"0007\"\n"
        );
    }

    public function testXlsxExportUsesRowCurrencyAndWritesTextCellsLiterally(): void
    {
        $this->registerSpreadsheetReport();

        $response = $this->get('/reports/spreadsheet.xlsx')->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'report-spreadsheet-');

        try {
            file_put_contents($file, $response->streamedContent());
            $sheet = (new Xlsx())->load($file)->getActiveSheet();

            $this->assertSame([
                ['Amount', '=Note', 'Reference'],
                ["€\u{00A0}12.34", '=1+1', '1E3'],
                ["¥\u{00A0}12", '  ＋Note', '-12.34'],
                ["\$\u{00A0}12.34", "\tNote, \"quoted\"", '0007'],
            ], $sheet->toArray(calculateFormulas: false, formatData: false));
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B1')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        } finally {
            unlink($file);
        }
    }

    private function registerSpreadsheetReport(): void
    {
        Route::get('reports/spreadsheet', function (Request $request) {
            return new class($request) extends DummyReport {
                use Exportable;

                public function availableColumns(): array
                {
                    return [
                        'amount' => ['label' => 'Amount', 'type' => new Dollar(['currency_column' => 'currency'])],
                        'note' => ['label' => '=Note'],
                        'reference' => ['label' => 'Reference'],
                    ];
                }

                protected function runQuery(Builder $query, ?int $perPageLimit = null): Collection
                {
                    return collect([
                        (object) ['amount' => '12.34', 'currency' => 'EUR', 'note' => '=1+1', 'reference' => '1E3'],
                        (object) ['amount' => '12.34', 'currency' => 'JPY', 'note' => '  ＋Note', 'reference' => '-12.34'],
                        (object) ['amount' => '12.34', 'currency' => null, 'note' => "\tNote, \"quoted\"", 'reference' => '0007'],
                    ]);
                }
            };
        })->multiformat();
    }
}
