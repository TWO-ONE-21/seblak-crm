<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReplyFieldsToOrderRatings extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('order_ratings') && ! $this->db->fieldExists('admin_reply', 'order_ratings')) {
            $this->forge->addColumn('order_ratings', [
                'admin_reply' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'review_text',
                ],
                'replied_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'admin_reply',
                ],
                'replied_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'replied_by',
                ],
                'replied_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'replied_role',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('order_ratings') && $this->db->fieldExists('admin_reply', 'order_ratings')) {
            $this->forge->dropColumn('order_ratings', ['admin_reply', 'replied_by', 'replied_role', 'replied_at']);
        }
    }
}
