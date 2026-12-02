<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAgendarisStockReceipts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'item_id' => ['type' => 'INT', 'unsigned' => true],
            'jumlah' => ['type' => 'INT', 'unsigned' => true],
            'tanggal_masuk' => ['type' => 'DATE'],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_by' => ['type' => 'VARCHAR', 'constraint' => 150],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('item_id');
        $this->forge->addForeignKey('item_id', 'agendaris_souvenir_inventaris', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('agendaris_stock_receipts', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('agendaris_stock_receipts', true);
    }
}
