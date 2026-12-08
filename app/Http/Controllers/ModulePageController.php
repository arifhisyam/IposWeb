<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class ModulePageController extends Controller
{
    public function dashboard(): Response
    {
        return Inertia::render('dashboard');
    }

    public function pos(): Response
    {
        return Inertia::render('pos/index');
    }

    public function masterData(): Response
    {
        return $this->renderModule(
            title: 'Master Data',
            subtitle: 'Kelola daftar item, supplier, pelanggan, sales, dan data referensi lainnya.',
            activeMenu: 'master-data',
        );
    }

    public function items(): Response
    {
        return $this->renderModule(
            title: 'Item',
            subtitle: 'Master barang, jasa, rakitan, non inventory, multi satuan, harga, dan serial.',
            activeMenu: 'master-data',
            activeSubmenu: 'master-data.items',
        );
    }

    public function suppliers(): Response
    {
        return $this->renderModule(
            title: 'Supplier',
            subtitle: 'Daftar pemasok, kontak, lama tempo, dan pantauan hutang beredar.',
            activeMenu: 'master-data',
            activeSubmenu: 'master-data.suppliers',
        );
    }

    public function customers(): Response
    {
        return $this->renderModule(
            title: 'Pelanggan & Grup',
            subtitle: 'Daftar pelanggan, grup harga, batas kredit, piutang, dan saldo point.',
            activeMenu: 'master-data',
            activeSubmenu: 'master-data.customers',
        );
    }

    public function salesmen(): Response
    {
        return $this->renderModule(
            title: 'Sales',
            subtitle: 'Daftar tenaga penjualan dan aturan perhitungan komisi.',
            activeMenu: 'master-data',
            activeSubmenu: 'master-data.salesmen',
        );
    }

    public function references(): Response
    {
        return $this->renderModule(
            title: 'Satuan, Jenis, Bank, Gudang',
            subtitle: 'Pengelolaan satuan dasar, jenis item, bank pembayaran, dan gudang.',
            activeMenu: 'master-data',
            activeSubmenu: 'master-data.references',
        );
    }

    public function purchases(): Response
    {
        return $this->renderModule(
            title: 'Pembelian',
            subtitle: 'Kelola pesanan pembelian, penerimaan barang, retur beli, dan pembayaran hutang.',
            activeMenu: 'purchases',
        );
    }

    public function purchaseOrders(): Response
    {
        return $this->renderModule(
            title: 'Pesanan Pembelian',
            subtitle: 'Buat dan kelola PO ke supplier beserta uang muka (DP).',
            activeMenu: 'purchases',
            activeSubmenu: 'purchases.orders',
        );
    }

    public function purchaseInvoices(): Response
    {
        return $this->renderModule(
            title: 'Pembelian',
            subtitle: 'Pencatatan faktur pembelian langsung atau dari PO, biaya, dan histori harga beli.',
            activeMenu: 'purchases',
            activeSubmenu: 'purchases.invoices',
        );
    }

    public function purchaseReturns(): Response
    {
        return $this->renderModule(
            title: 'Retur Pembelian',
            subtitle: 'Pengembalian barang ke supplier dengan pemotongan hutang atau pengembalian kas.',
            activeMenu: 'purchases',
            activeSubmenu: 'purchases.returns',
        );
    }

    public function payablePayments(): Response
    {
        return $this->renderModule(
            title: 'Pembayaran Hutang',
            subtitle: 'Pelunasan hutang supplier untuk satu atau beberapa nota sekaligus.',
            activeMenu: 'purchases',
            activeSubmenu: 'purchases.payments',
        );
    }

    public function sales(): Response
    {
        return $this->renderModule(
            title: 'Penjualan',
            subtitle: 'Kelola pesanan jual, faktur penjualan back office, retur jual, dan piutang.',
            activeMenu: 'sales',
        );
    }

    public function salesOrders(): Response
    {
        return $this->renderModule(
            title: 'Pesanan Penjualan & Penawaran',
            subtitle: 'Pembuatan pesanan jual, penawaran harga, dan pencatatan uang muka.',
            activeMenu: 'sales',
            activeSubmenu: 'sales.orders',
        );
    }

    public function saleInvoices(): Response
    {
        return $this->renderModule(
            title: 'Penjualan',
            subtitle: 'Transaksi penjualan back office dengan multi diskon, sales, dan batas kredit.',
            activeMenu: 'sales',
            activeSubmenu: 'sales.invoices',
        );
    }

    public function saleReturns(): Response
    {
        return $this->renderModule(
            title: 'Retur Penjualan',
            subtitle: 'Pengembalian barang pelanggan dengan koreksi HPP, piutang, dan komisi.',
            activeMenu: 'sales',
            activeSubmenu: 'sales.returns',
        );
    }

    public function receivablePayments(): Response
    {
        return $this->renderModule(
            title: 'Pembayaran Piutang',
            subtitle: 'Penerimaan pembayaran piutang pelanggan untuk banyak nota.',
            activeMenu: 'sales',
            activeSubmenu: 'sales.payments',
        );
    }

    public function inventory(): Response
    {
        return $this->renderModule(
            title: 'Persediaan',
            subtitle: 'Saldo awal, item masuk, item keluar, perakitan, transfer gudang, opname, dan kartu stok.',
            activeMenu: 'inventory',
        );
    }

    public function accounting(): Response
    {
        return $this->renderModule(
            title: 'Akuntansi',
            subtitle: 'Daftar perkiraan, setting akun, jurnal umum, kas masuk, kas keluar, dan transfer kas.',
            activeMenu: 'accounting',
        );
    }

    public function dataProcess(): Response
    {
        return $this->renderModule(
            title: 'Proses Data',
            subtitle: 'Tutup periode bulanan/tahunan, impor Excel/iPos 3.x, serta backup dan restore database.',
            activeMenu: 'data-process',
        );
    }

    public function reports(): Response
    {
        return $this->renderModule(
            title: 'Laporan',
            subtitle: 'Ringkasan laporan master, pembelian, penjualan, hutang piutang, persediaan, dan keuangan.',
            activeMenu: 'reports',
        );
    }

    public function reportSales(): Response
    {
        return $this->renderModule(
            title: 'Laporan Penjualan',
            subtitle: 'Rekap dan rincian penjualan, per item, per supplier, komisi sales, dan biaya kartu.',
            activeMenu: 'reports',
            activeSubmenu: 'reports.sales',
        );
    }

    public function reportPayablesReceivables(): Response
    {
        return $this->renderModule(
            title: 'Laporan Hutang Piutang',
            subtitle: 'Daftar beredar, umur hutang piutang, buku bantu, dan riwayat pembayaran.',
            activeMenu: 'reports',
            activeSubmenu: 'reports.payables-receivables',
        );
    }

    public function reportInventory(): Response
    {
        return $this->renderModule(
            title: 'Laporan Persediaan',
            subtitle: 'Mutasi stok, item masuk/keluar, transfer gudang, serial, dan kontrol saldo.',
            activeMenu: 'reports',
            activeSubmenu: 'reports.inventory',
        );
    }

    public function reportProfitLoss(): Response
    {
        return $this->renderModule(
            title: 'Laporan Laba Rugi',
            subtitle: 'Laporan laba rugi periode berjalan dengan pembanding periode sebelumnya.',
            activeMenu: 'reports',
            activeSubmenu: 'reports.profit-loss',
        );
    }

    public function settings(): Response
    {
        return $this->renderModule(
            title: 'Pengaturan',
            subtitle: 'Pengguna, grup akses, profil perusahaan, tema, format nomor transaksi, dan perangkat.',
            activeMenu: 'settings',
        );
    }

    private function renderModule(
        string $title,
        string $subtitle,
        string $activeMenu,
        ?string $activeSubmenu = null,
    ): Response {
        return Inertia::render('module/placeholder', [
            'title' => $title,
            'subtitle' => $subtitle,
            'activeMenu' => $activeMenu,
            'activeSubmenu' => $activeSubmenu,
        ]);
    }
}
