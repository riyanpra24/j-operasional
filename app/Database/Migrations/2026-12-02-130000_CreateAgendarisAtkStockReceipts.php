<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAgendarisAtkStockReceipts extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'atk_id' => ['type' => 'INT', 'unsigned' => true],
            'jumlah' => ['type' => 'INT', 'unsigned' => true],
            'tanggal_masuk' => ['type' => 'DATE'],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_by' => ['type' => 'VARCHAR', 'constraint' => 150],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('atk_id');
        $this->forge->addForeignKey('atk_id', 'agendaris_atk_kantor', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('agendaris_atk_stock_receipts', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('agendaris_atk_stock_receipts', true);
    }
}
