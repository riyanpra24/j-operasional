<?php
namespace App\Controllers { class BaseController {} }
namespace {
    require __DIR__ . '/../../app/Modules/Agendaris/Controllers/SouvenirInventaris.php';

    class MovementDatabase
    {
        public array $item;
        public array $movements = [];
        private string $table = '';
        private int $whereId = 0;

        public function query($sql) { return new MovementRows([$this->item]); }
        public function table($table) { $this->table = $table; return $this; }
        public function select($value) { return $this; }
        public function join($table, $condition) { return $this; }
        public function whereIn($field, $ids) { return $this; }
        public function where($field, $value) { if ($field === 'id') $this->whereId = $value; return $this; }
        public function groupBy($field) { return $this; }
        public function get() { return new MovementRows([['item_id' => $this->item['id'], 'quantity' => $this->movements[explode(' as ', $this->table)[0]] ?? 0]]); }
        public function update($values) { if ($this->whereId !== $this->item['id']) return false; $this->item = array_merge($this->item, $values); return true; }
    }
    class MovementRows
    {
        public function __construct(private array $rows) {}
        public function getResultArray() { return $this->rows; }
    }

    $controller = new \App\Modules\Agendaris\Controllers\SouvenirInventaris();
    $lock = new \ReflectionMethod($controller, 'lockPickupStockItems');
    $sync = new \ReflectionMethod($controller, 'syncMovementStock');
    foreach (['Souvenir' => false, 'Inventaris' => true] as $kind => $inventory) {
        $db = new MovementDatabase();
        $db->item = ['id' => 1, 'nama_item' => $kind, 'jenis' => $kind, 'persediaan_awal' => 634, 'persediaan_akhir' => 462, 'terpakai' => 172];
        $prefix = $inventory ? 'agendaris_inventaris_' : 'agendaris_souvenir_';
        $returned = $prefix . 'pengembalian_item';
        $outgoing = $prefix . ($inventory ? 'peminjaman' : 'pengambilan') . '_item';
        $before = $lock->invoke($controller, $db, [1]);
        $db->movements[$returned] = 10;
        $sync->invoke($controller, $db, $before, $inventory);
        if ($db->item['persediaan_akhir'] !== 472 || $db->item['terpakai'] !== 162) throw new \RuntimeException("Pengembalian $kind salah.");
        $before = $lock->invoke($controller, $db, [1]);
        $db->movements[$returned] = 15;
        $sync->invoke($controller, $db, $before, $inventory);
        if ($db->item['persediaan_akhir'] !== 477 || $db->item['terpakai'] !== 157) throw new \RuntimeException("Edit pengembalian $kind salah.");
        $before = $lock->invoke($controller, $db, [1]);
        $db->movements[$returned] = 0;
        $sync->invoke($controller, $db, $before, $inventory);
        if ($db->item['persediaan_akhir'] !== 462 || $db->item['terpakai'] !== 172) throw new \RuntimeException("Hapus pengembalian $kind salah.");
        $before = $lock->invoke($controller, $db, [1]);
        $db->movements[$returned] = 173;
        try { $sync->invoke($controller, $db, $before, $inventory); throw new \LogicException('Pengembalian berlebih diterima.'); }
        catch (\RuntimeException $e) { if ($e instanceof \LogicException) throw $e; }
        $db->movements[$returned] = 0;
        $before = $lock->invoke($controller, $db, [1]);
        $db->movements[$outgoing] = 3;
        $sync->invoke($controller, $db, $before, $inventory);
        if ($db->item['persediaan_akhir'] !== 459 || $db->item['terpakai'] !== 175) throw new \RuntimeException("Pengambilan $kind salah.");
    }
    echo "Perhitungan pengembalian souvenir dan inventaris: passed\n";
}
