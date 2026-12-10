<?php

namespace Tests\Feature\Master;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();

        $umumGroup = CustomerGroup::create(['code' => 'UMUM', 'name' => 'Umum', 'price_level' => 1, 'discount_percent' => 0, 'is_active' => true]);
        CustomerGroup::create(['code' => 'GROSIR', 'name' => 'Grosir', 'price_level' => 2, 'discount_percent' => 5, 'is_active' => true]);
        CustomerGroup::create(['code' => 'MEMBER', 'name' => 'Member', 'price_level' => 3, 'discount_percent' => 2, 'is_active' => true]);

        Customer::create([
            'customer_group_id' => $umumGroup->id,
            'code' => 'UMUM',
            'name' => 'Pelanggan Umum (Tunai)',
            'credit_limit' => 0,
            'term_days' => 0,
            'is_active' => true,
        ]);
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('data.csv', $content);
    }

    public function test_supplier_import_valid(): void
    {
        $csv = "kode,nama,kontak,telepon,alamat,kota,lama_tempo\n"
            .",PT Baru,Pak A,0811,Jl X,Bandung,14\n"
            .",CV Dua,Bu B,0812,Jl Y,Jakarta,30\n";

        $this->post(route('master-data.suppliers.import'), ['file' => $this->csv($csv)])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('suppliers', 2);
        $this->assertDatabaseHas('suppliers', ['name' => 'PT Baru', 'city' => 'Bandung', 'term_days' => 14]);
    }

    public function test_supplier_import_with_duplicate_code_rejects_everything(): void
    {
        Supplier::create(['code' => 'SUP-001', 'name' => 'Lama', 'term_days' => 0]);
        $csv = "kode,nama,kontak,telepon,alamat,kota,lama_tempo\n"
            .",PT Baru,,,,,14\n"
            ."SUP-001,CV Dobel,,,,,30\n";

        $this->post(route('master-data.suppliers.import'), ['file' => $this->csv($csv)])->assertSessionHasErrors('import');

        $this->assertDatabaseCount('suppliers', 1); // tidak ada yang masuk
    }

    public function test_supplier_import_invalid_row_aborts_all(): void
    {
        $csv = "kode,nama,kontak,telepon,alamat,kota,lama_tempo\n"
            .",PT Baik,,,,,14\n"
            .",PT Rusak,,,,,abc\n";

        $this->post(route('master-data.suppliers.import'), ['file' => $this->csv($csv)])->assertSessionHasErrors('import');

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_customer_import_valid_and_group_lookup(): void
    {
        $csv = "kode,nama,grup,telepon,alamat,batas_kredit,lama_tempo\n"
            .",Toko A,Grosir,0811,Jl A,5000000,14\n"
            .",Toko B,,0812,Jl B,0,0\n";

        $this->post(route('master-data.customers.import'), ['file' => $this->csv($csv)])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', ['name' => 'Toko A', 'credit_limit' => '5000000.00']);
        $this->assertSame('Umum', Customer::where('name', 'Toko B')->firstOrFail()->group->name);
    }

    public function test_customer_import_unknown_group_or_general_code_is_rejected(): void
    {
        $csv = "kode,nama,grup,telepon,alamat,batas_kredit,lama_tempo\n"
            .",Toko A,GrupGaib,,,0,0\n";
        $this->post(route('master-data.customers.import'), ['file' => $this->csv($csv)])->assertSessionHasErrors('import');

        $csv2 = "kode,nama,grup,telepon,alamat,batas_kredit,lama_tempo\n"
            ."UMUM,Penimpa Umum,Umum,,,0,0\n";
        $this->post(route('master-data.customers.import'), ['file' => $this->csv($csv2)])->assertSessionHasErrors('import');

        $this->assertSame('Pelanggan Umum (Tunai)', Customer::where('code', 'UMUM')->firstOrFail()->name);
    }
}
