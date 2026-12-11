<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransferFieldsToOrdersTable extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('transfer_bank', 'orders')) {
            $this->forge->addColumn('orders', [
                'transfer_bank' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                    'after'      => 'payment_token',
                ],
                'transfer_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'transfer_bank',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('transfer_bank', 'orders')) {
            $this->forge->dropColumn('orders', ['transfer_bank', 'transfer_code']);
        }
    }
}
