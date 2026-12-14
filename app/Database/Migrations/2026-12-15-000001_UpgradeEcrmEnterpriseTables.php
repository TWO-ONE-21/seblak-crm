<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradeEcrmEnterpriseTables extends Migration
{
    public function up()
    {
        // 1. Perluas tabel users untuk E-CRM (role CS/Sales, tanggal lahir, kategori, pipeline, aktif/nonaktif)
        $this->forge->modifyColumn('users', [
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['owner', 'admin', 'cs', 'customer'],
                'default'    => 'customer',
            ],
        ]);

        $this->forge->addColumn('users', [
            'birth_date' => [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'address',
            ],
            'customer_category' => [
                'type'       => 'ENUM',
                'constraint' => ['Baru', 'Loyal', 'VIP'],
                'default'    => 'Baru',
                'after'      => 'role',
            ],
            'pipeline_stage' => [
                'type'       => 'ENUM',
                'constraint' => ['prospek', 'negosiasi', 'deal', 'loyal'],
                'default'    => 'prospek',
                'after'      => 'customer_category',
            ],
            'pipeline_notes' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'pipeline_stage',
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'pipeline_notes',
            ],
            'last_login_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'is_active',
            ],
        ]);

        // 2. Perluas store_profiles untuk kontak omnichannel & konfigurasi otomatisasi SMTP
        $this->forge->addColumn('store_profiles', [
            'contact_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'contact_whatsapp_2',
            ],
            'contact_instagram' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'contact_email',
            ],
            'automation_config_json' => [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'rfm_config_json',
            ],
        ]);

        // 3. Tabel customer_interactions (Jejak Interaksi & Komunikasi Pelanggan)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'staff_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'channel' => [
                'type'       => 'ENUM',
                'constraint' => ['web', 'whatsapp', 'instagram', 'email', 'telepon', 'outlet'],
                'default'    => 'outlet',
            ],
            'interaction_type' => [
                'type'       => 'ENUM',
                'constraint' => ['chat', 'komplain', 'janji', 'follow_up', 'penawaran'],
                'default'    => 'chat',
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'follow_up_date' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['open', 'scheduled', 'done'],
                'default'    => 'done',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('staff_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('customer_interactions', true);

        // 4. Tabel complaints (Tiket Komplain Pelanggan terhubung ke users & orders)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'ticket_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'unique'     => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'order_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'channel' => [
                'type'       => 'ENUM',
                'constraint' => ['web', 'whatsapp', 'instagram', 'email', 'outlet'],
                'default'    => 'web',
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'Pesanan & Menu',
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
            ],
            'description' => [
                'type' => 'TEXT',
            ],
            'attachment_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'priority' => [
                'type'       => 'ENUM',
                'constraint' => ['rendah', 'normal', 'tinggi'],
                'default'    => 'normal',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['terbuka', 'diproses', 'selesai'],
                'default'    => 'terbuka',
            ],
            'assigned_to' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'resolved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'status']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('assigned_to', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('complaints', true);

        // 5. Tabel complaint_replies (Balasan Thread Tiket Komplain)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'complaint_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'sender_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'sender_role' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'customer',
            ],
            'channel' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'web',
            ],
            'message' => [
                'type' => 'TEXT',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('complaint_id');
        $this->forge->addForeignKey('complaint_id', 'complaints', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sender_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('complaint_replies', true);

        // 6. Tabel omnichannel_messages (Form Kontak, Live Chat, WA, Email, IG Terpadu)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'channel' => [
                'type'       => 'ENUM',
                'constraint' => ['contact_form', 'live_chat', 'whatsapp', 'email', 'instagram'],
                'default'    => 'contact_form',
            ],
            'direction' => [
                'type'       => 'ENUM',
                'constraint' => ['inbound', 'outbound'],
                'default'    => 'inbound',
            ],
            'sender_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'sender_contact' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'default'    => '',
            ],
            'session_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
                'null'       => true,
            ],
            'message' => [
                'type' => 'TEXT',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['unread', 'replied', 'resolved'],
                'default'    => 'unread',
            ],
            'replied_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'complaint_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['channel', 'status']);
        $this->forge->addKey('session_token');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('replied_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('complaint_id', 'complaints', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('omnichannel_messages', true);

        // 7. Tabel email_logs (Otomatisasi Email & Outbox)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'order_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'trigger_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'recipient_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'body_html' => [
                'type' => 'LONGTEXT',
            ],
            'delivery_mode' => [
                'type'       => 'ENUM',
                'constraint' => ['smtp', 'outbox_sim'],
                'default'    => 'outbox_sim',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['sent', 'simulated', 'failed'],
                'default'    => 'simulated',
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['trigger_type', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('email_logs', true);

        // 8. Tabel activity_logs (Keamanan Data & Jejak Audit Aktivitas)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'actor_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'default'    => 'System',
            ],
            'actor_role' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'system',
            ],
            'module' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'action' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'target_table' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
            ],
            'target_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'changes_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'default'    => '127.0.0.1',
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['module', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('activity_logs', true);
    }

    public function down()
    {
        $this->forge->dropTable('activity_logs', true);
        $this->forge->dropTable('email_logs', true);
        $this->forge->dropTable('omnichannel_messages', true);
        $this->forge->dropTable('complaint_replies', true);
        $this->forge->dropTable('complaints', true);
        $this->forge->dropTable('customer_interactions', true);

        $this->forge->dropColumn('store_profiles', [
            'contact_email',
            'contact_instagram',
            'automation_config_json',
        ]);

        $this->forge->dropColumn('users', [
            'birth_date',
            'customer_category',
            'pipeline_stage',
            'pipeline_notes',
            'is_active',
            'last_login_at',
        ]);

        $this->forge->modifyColumn('users', [
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['owner', 'admin', 'customer'],
                'default'    => 'customer',
            ],
        ]);
    }
}
