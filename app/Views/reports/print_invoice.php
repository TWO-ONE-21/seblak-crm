<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Struk Pesanan') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/print.css') ?>">
</head>
<body>
    <div class="print-toolbar receipt no-print">
        <a href="javascript:history.back()" class="print-btn">&larr; Kembali</a>
        <button type="button" class="print-btn primary" onclick="window.print()">Cetak Struk</button>
    </div>

    <main class="print-sheet receipt">
        <header class="letterhead" style="flex-direction:column; align-items:flex-start;">
            <h1><?= esc($store['store_name']) ?></h1>
            <p><?= esc($store['address']) ?> &bull; WA <?= esc($store['contact_whatsapp']) ?></p>
        </header>

        <p style="margin:0.2rem 0;"><strong>Faktur:</strong> <?= esc($order['invoice_code']) ?></p>
        <p style="margin:0.2rem 0;"><strong>Tanggal:</strong> <?= esc(indo_date($order['created_at'], true)) ?></p>
        <p style="margin:0.2rem 0;"><strong>Pelanggan:</strong> <?= esc($order['customer_name']) ?></p>
        <p style="margin:0.2rem 0 0.9rem;"><strong>Layanan:</strong> <?= $order['fulfillment_type'] === 'delivery' ? 'Antar Lokal (' . esc($order['courier_service']) . ')' : 'Ambil Sendiri / Kasir' ?> &bull; <?= esc(payment_method_label($order['payment_method'])) ?> (<?= esc(payment_status_badge($order['payment_status'] ?? 'unpaid')['label']) ?>)</p>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Item &amp; Catatan</th>
                    <th>Qty</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $it): ?>
                    <tr>
                        <td>
                            <strong><?= esc($it['product_name']) ?></strong>
                            <?php if (! empty($it['notes'])): ?>
                                <div style="font-size:11px; color:#4b5563;"><?= esc($it['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $it['quantity'] ?>x</td>
                        <td class="text-right"><?= rupiah($it['item_subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">Subtotal</td>
                    <td class="text-right"><?= rupiah($order['subtotal']) ?></td>
                </tr>
                <?php if ((int) $order['discount_amount'] > 0): ?>
                    <tr>
                        <td colspan="2" class="text-right">Diskon (<?= esc($order['promo_code']) ?>)</td>
                        <td class="text-right">-<?= rupiah($order['discount_amount']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ((int) $order['shipping_cost'] > 0): ?>
                    <tr>
                        <td colspan="2" class="text-right">Ongkos Kirim</td>
                        <td class="text-right"><?= rupiah($order['shipping_cost']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <th colspan="2" class="text-right">TOTAL BAYAR</th>
                    <th class="text-right"><?= rupiah($order['total_amount']) ?></th>
                </tr>
            </tfoot>
        </table>

        <p style="text-align:center; font-size:12px; color:#4b5563; margin-top:1rem;">
            Terima kasih telah berbelanja di <?= esc($store['store_name']) ?>!
        </p>
    </main>
</body>
</html>
