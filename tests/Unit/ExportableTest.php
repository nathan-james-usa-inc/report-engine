<?php

namespace AlwaysOpen\ReportEngine\Tests\Unit;

use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Integer;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Text;
use AlwaysOpen\ReportEngine\BaseFeatures\Traits\Exportable;
use AlwaysOpen\ReportEngine\Tests\TestCase;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class ExportableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.sqlite.database', ':memory:');
        $database = DB::connection('sqlite');
        $database->getSchemaBuilder()->create('export_rows', function (Blueprint $table) {
            $table->string('name');
            $table->integer('quantity');
            $table->string('note')->nullable();
        });
        $database->table('export_rows')->insert([
            ['name' => 'Alice, Inc.', 'quantity' => 0, 'note' => null],
            ['name' => 'Bob', 'quantity' => 5, 'note' => 'In stock'],
        ]);

        Route::get('reports/export', function (Request $request) {
            return new class($request) extends DummyReport {
                use Exportable;

                public function baseQuery(): Builder
                {
                    return DB::connection('sqlite')->table('export_rows')->orderBy('name');
                }

                public function availableColumns(): array
                {
                    return [
                        'name' => ['label' => 'Name', 'type' => new Text(), 'filterable' => true],
                        'display_name' => [
                            'label' => 'Name',
                            'value_formatter' => static fn (object $result) => 'Display: ' . $result->name,
                            'type' => new class extends Text {
                                public function exportFormat($value)
                                {
                                    return strtoupper($value);
                                }
                            },
                        ],
                        'quantity' => [
                            'label' => 'Quantity',
                            'type' => new class extends Integer {
                                public function exportFormat($value)
                                {
                                    return (int) $value;
                                }
                            },
                        ],
                        'note' => ['label' => 'Note', 'type' => new Text()],
                    ];
                }
            };
        })->multiformat();
    }

    public function testCsvExportsFilteredRowsInColumnOrder(): void
    {
        $response = $this->get('/reports/export.csv?filters[name][equals]=Alice%2C+Inc.')
            ->assertOk()
            ->assertDownload();

        $this->assertSame('text/csv; charset=utf-8', strtolower($response->headers->get('Content-Type', '')));
        $response->assertStreamedContent("\"Name\",\"Name\",\"Quantity\",\"Note\"\n\"Alice, Inc.\",\"DISPLAY: ALICE, INC.\",\"0\",\"\"\n");
    }

    public function testXlsxExportsFormattedValuesAndKeepsZeros(): void
    {
        $response = $this->get('/reports/export.xlsx')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload();

        $this->assertSame([
            ['Name', 'Name', 'Quantity', 'Note'],
            ['Alice, Inc.', 'DISPLAY: ALICE, INC.', 0, null],
            ['Bob', 'DISPLAY: BOB', 5, 'In stock'],
        ], $this->readXlsx($response));
    }

    public function testEmptyExportsIncludeColumnHeaders(): void
    {
        $this->get('/reports/export.csv?filters[name][equals]=Missing')
            ->assertOk()
            ->assertStreamedContent("\"Name\",\"Name\",\"Quantity\",\"Note\"\n");

        $response = $this->get('/reports/export.xlsx?filters[name][equals]=Missing')->assertOk();
        $this->assertSame([['Name', 'Name', 'Quantity', 'Note']], $this->readXlsx($response));
    }

    private function readXlsx(TestResponse $response): array
    {
        $file = tempnam(sys_get_temp_dir(), 'report-export-');

        try {
            file_put_contents($file, $response->streamedContent());

            return (new Xlsx())->load($file)->getActiveSheet()->toArray(formatData: false);
        } finally {
            unlink($file);
        }
    }
}
