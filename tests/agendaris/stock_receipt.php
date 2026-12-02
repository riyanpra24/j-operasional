<?php
namespace CodeIgniter\HTTP {
    class RedirectResponse {
        public array $flash = [];
        public function to($url) { return $this; }
        public function with($key, $value) { $this->flash[$key] = $value; return $this; }
    }
    interface ResponseInterface {}
}
namespace App\Controllers {
    class BaseController { public $request; }
}
namespace {
    class TestRequest { public function getPost($name) { return $GLOBALS['input'][$name] ?? null; } }
    class TestSession { public function get($name) { return $name === 'auth_display_name' ? 'Penguji' : ''; } }
    class TestDatabase {
        public array $items = [1 => ['id' => 1, 'persediaan_awal' => 100, 'persediaan_akhir' => 80, 'terpakai' => 20]];
        public array $receipts = [];
        public bool $failInsert = false;
        private array $snapshot = [];
        private string $table = '';
        private int $id = 0;
        public function tableExists($name) { return true; }
        public function transBegin() { $this->snapshot = [$this->items, $this->receipts]; }
        public function transRollback() { [$this->items, $this->receipts] = $this->snapshot; }
        public function transCommit() {}
        public function transStatus() { return true; }
        public function query($sql, $params) { $this->id = (int) $params[0]; return $this; }
        public function getRowArray() { return $this->items[$this->id] ?? null; }
        public function table($name) { $this->table = $name; return $this; }
        public function where($field, $value) { $this->id = (int) $value; return $this; }
        public function update($data) { $this->items[$this->id] = array_merge($this->items[$this->id], $data); return true; }
        public function insert($data) { if ($this->failInsert) return false; $this->receipts[] = $data; return true; }
    }
    function db_connect() { return $GLOBALS['db']; }
    function session() { return new TestSession(); }
    function redirect() { return new \CodeIgniter\HTTP\RedirectResponse(); }
    function site_url($path) { return '/' . $path; }
    function log_message($level, $message, $context = []) {}
    require __DIR__ . '/../../app/Modules/Agendaris/Controllers/SouvenirInventaris.php';
    $GLOBALS['db'] = new TestDatabase();
    $controller = new \App\Modules\Agendaris\Controllers\SouvenirInventaris();
    $controller->request = new TestRequest();
    $GLOBALS['input'] = ['item_id' => '1', 'jumlah' => '50', 'tanggal_masuk' => '2026-12-02', 'keterangan' => 'Pembelian'];
    $response = $controller->storeStockReceipt();
    $item = $GLOBALS['db']->items[1];
    if (! isset($response->flash['success']) || $item['persediaan_awal'] !== 150 || $item['persediaan_akhir'] !== 130 || $item['terpakai'] !== 20 || count($GLOBALS['db']->receipts) !== 1) throw new \RuntimeException('Penambahan stok atau riwayat tidak sesuai.');
    $GLOBALS['db']->failInsert = true;
    $response = $controller->storeStockReceipt();
    if (! isset($response->flash['error']) || $GLOBALS['db']->items[1]['persediaan_akhir'] !== 130 || count($GLOBALS['db']->receipts) !== 1) throw new \RuntimeException('Stok harus dibatalkan jika riwayat gagal disimpan.');
    $GLOBALS['input']['jumlah'] = '0';
    $response = $controller->storeStockReceipt();
    if (! isset($response->flash['error']) || $GLOBALS['db']->items[1]['persediaan_akhir'] !== 130) throw new \RuntimeException('Jumlah nol harus ditolak.');
    echo "Barang masuk souvenir/inventaris: passed\n";
}
