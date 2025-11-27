<?php
function erp_render_print_page() {
    if (!is_user_logged_in() || !isset($_GET['id'])) return 'Fehler.';
    $doc_id = intval($_GET['id']);
    
    // Veriler
    $typ         = get_post_meta($doc_id, 'doc_type', true);
    $nr          = get_post_meta($doc_id, 'doc_nr', true);
    $date        = get_post_meta($doc_id, 'doc_date', true);
    $delivery_date = get_post_meta($doc_id, 'doc_delivery_date', true); 
    $items       = get_post_meta($doc_id, 'doc_items', true);
    $bestell_nr  = get_post_meta($doc_id, 'doc_bestell_nr', true); 
    $shipping_addr = get_post_meta($doc_id, 'shipping_address', true);
    $ship_cost   = floatval(get_post_meta($doc_id, 'doc_shipping', true));
    $ref_inv     = get_post_meta($doc_id, 'ref_invoice_nr', true); // İrsaliye Referansı
    
    $kid         = get_post_meta($doc_id, 'doc_kunde_id', true);
    $k_firma     = get_post_meta($kid, 'firma_name', true);
    $k_adrs      = get_post_meta($kid, 'adresse', true);
    $k_plz       = get_post_meta($kid, 'plz_stadt', true);
    $k_country   = get_post_meta($kid, 'land', true);
    $k_steuerfrei= get_post_meta($kid, 'steuerfrei', true);
    $k_nr        = get_post_meta($kid, 'kunden_nr', true);

    $c_name      = get_option('erp_company_name');
    $c_owner     = get_option('erp_company_owner');
    $c_address   = get_option('erp_company_address');
    $c_plz       = get_option('erp_company_plz_city');
    $c_tel       = get_option('erp_company_tel');
    $c_fax       = get_option('erp_company_fax');
    $c_email     = get_option('erp_company_email');
    $c_web       = get_option('erp_company_web');
    $c_iban      = get_option('erp_company_iban');
    $c_bic       = get_option('erp_company_bic');
    $c_bank      = get_option('erp_company_bank_name');
    $c_tax       = get_option('erp_company_tax'); 
    $c_ust       = get_option('erp_company_ust');
    $c_note      = get_option('erp_company_note');
    $logo_url    = get_option('erp_company_logo_url');

    $pay_method  = get_post_meta($doc_id, 'payment_method', true);
    $footer_text = "";
    if ($typ == 'Rechnung') {
        if      ($pay_method == 'uberweisung') $footer_text = get_option('erp_text_uberweisung');
        elseif  ($pay_method == 'bar')         $footer_text = get_option('erp_text_bar');
        elseif  ($pay_method == 'karte')       $footer_text = get_option('erp_text_karte');
        elseif  ($pay_method == 'online')      $footer_text = get_option('erp_text_online');
    } elseif ($typ == 'Angebot') {
        $footer_text = get_option('erp_text_uberweisung');
    }

    $is_klein = get_option('erp_is_kleinunternehmer', 0);

    // --- ADRES MANTIĞI (3 SÜTUN) ---
    // SOL sütun varsayılan: Müşteri adresi
    $disp_name    = $k_firma;
    $disp_addr    = $k_adrs;
    $disp_plz     = $k_plz;
    $disp_country = $k_country;
    $show_middle_col = false;

    if (!empty($shipping_addr) && !empty($shipping_addr['address'])) {
        if ($typ == 'Lieferschein') {
            // Lieferschein: Teslimat adresi SOLA geçer
            $disp_name    = $shipping_addr['name'];
            $disp_addr    = $shipping_addr['address'];
            $disp_plz     = $shipping_addr['plz'];
        } else {
            // Rechnung: Orta sütunda Lieferanschrift gösterilecek
            $show_middle_col = true;
        }
    }

    ob_start(); 
    ?>
    <html>
    <head>
        <title><?php echo $typ . ' ' . $nr; ?></title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <style>
            @page { margin: 0; size: A4; } 
            body {
                background: #555;
                font-family: 'Open Sans', Helvetica, Arial, sans-serif;
                font-size: 10pt;
                margin: 0;
                padding: 0; /* PDF için ekstra boşluk yok */
            }
            
            .page {
                background: #fff;
                width: 210mm;
                min-height: 297mm;        /* Sabit A4 yüksekliği */
                margin: 0 auto;
                padding: 10mm 15mm;
                position: relative;
                box-sizing: border-box;
            }
            #loading {
                position:fixed;
                top:50%;
                left:50%;
                transform:translate(-50%,-50%);
                font-size:20px;
                font-weight:bold;
                color:#fff;
                text-shadow:0 0 5px #000;
            }

            .header {
                display: flex;
                justify-content: space-between;
                margin-bottom: 8mm;
                align-items: flex-start;
            }
            .company-logo img {
                max-height: 20mm;
                max-width: 80mm;
                object-fit: contain;
            }
            .company-logo h1 {
                margin: 0;
                color: #333;
                font-size: 22pt;
            }
            .company-details {
                text-align: right;
                font-size: 8pt;
                color: #555;
                line-height: 1.3;
            }
            
            /* 3 sütunlu adres yapısı */
            .address-row {
                display: flex;
                justify-content: space-between;
                gap: 8mm;
                margin-bottom: 8mm;
            }
            .address-col {
                font-size: 10pt;
                line-height: 1.3;
                padding-top: 3mm;
            }
            .address-left {
                flex: 1.2;
            }
            .address-middle {
                flex: 1;
            }
            .address-right {
                min-width: 45mm;
                text-align: right;
                font-size: 9pt;
            }
            .sender-line {
                font-size: 6pt;
                color: #777;
                text-decoration: underline;
                margin-bottom: 3mm;
            }

            .doc-info {
                border-bottom: 2px solid #000;
                padding-bottom: 2mm;
                margin-bottom: 5mm;
            }
            .doc-title {
                font-size: 18pt;
                font-weight: bold;
                color: #000;
            }
            .doc-meta table {
                text-align: right;
                font-size: 9pt;
                margin-left: auto;
            }
            .doc-meta td {
                padding: 1px 0 1px 15px;
            }
            
            .items-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 5mm;
                margin-top: 5mm;
            }
            .items-table th {
                border-bottom: 1px solid #000;
                text-align: left;
                padding: 2mm;
                font-weight: bold;
                font-size: 9pt;
            }
            .items-table td {
                border-bottom: 1px solid #eee;
                padding: 2mm;
                font-size: 10pt;
                vertical-align: top;
            }
            .text-right { text-align: right; } 
            
            .line-separator td {
                border-top: 1px solid #000 !important;
                padding-top: 5px;
            }
            .total-row td {
                font-weight: bold;
                font-size: 11pt;
                padding-top: 3mm;
                border-top: 1px solid #000;
            }
            
            .footer {
                position: absolute;
                bottom: 10mm;
                left: 15mm;
                right: 15mm;
                border-top: 1px solid #ccc;
                padding-top: 2mm;
                font-size: 7pt;
                color: #444;
                display: flex;
                justify-content: space-between;
            }
            .footer-col {
                width: 24%;
                vertical-align: top;
            }
            
            .actions {
                position: fixed;
                top: 20px;
                right: 20px;
                display: flex;
                gap: 10px;
                z-index: 999;
            }
            .btn {
                background: #333;
                color: white;
                padding: 12px 20px;
                text-decoration: none;
                font-weight: bold;
                border-radius: 5px;
                cursor: pointer;
                border: none;
                font-size: 14px;
            }
            .btn-blue { background: #0073aa; }

            @media print {
                body {
                    background: #fff;
                    padding: 0;
                    margin: 0;
                }
                .page {
                    box-shadow: none;
                    margin: 0;
                    width: 100%;
                    height: 100%;
                    padding: 15mm;
                }
                .actions, #loading { display: none; }
            }
        </style>
        
<script>
    var pdfOptions = {
        margin: 0,
        filename: '<?php echo $typ . "_" . $nr; ?>.pdf',
        image: { type: 'jpeg', quality: 1 },                     // kalite tam
        html2canvas: { 
            scale: 1,                                           // taşmayı engeller (2 sayfa sorunu çözer)
            useCORS: true,
            scrollX: 0,
            scrollY: 0
        },
        jsPDF: { 
            unit: 'mm',
            format: [210, 297],                                 // gerçek A4 sabitlendi
            orientation: 'portrait'
        },
        pagebreak: { mode: ['avoid-all','css','legacy'] }       // gereksiz sayfa kırılmasını önler
    };

    function generatePDF() {
        const element = document.getElementById('invoice-content');
        html2pdf().set(pdfOptions).from(element).save().then(function(){
            var loading = document.getElementById('loading');
            if (loading) loading.innerHTML = '';
        });
    }

    window.onload = function() {
        generatePDF();
    };
</script>
    </head>
    <body>
        <div id="loading">PDF wird erstellt...</div>
        <div class="actions">
            <button onclick="generatePDF()" class="btn btn-blue">⬇️ PDF DOWNLOAD</button>
            <button onclick="window.print()" class="btn">🖨 DRUCKEN</button>
        </div>

        <div class="page" id="invoice-content">
            <div class="header">
                <div class="company-logo">
                    <?php if($logo_url): ?>
                        <img src="<?php echo $logo_url; ?>" alt="Logo">
                    <?php else: ?>
                        <h1><?php echo $c_name; ?></h1>
                        <small><?php echo $c_owner; ?></small>
                    <?php endif; ?>
                </div>
                <div class="company-details">
                    <strong><?php echo $c_name; ?></strong><br>
                    <?php echo $c_address; ?>, <?php echo $c_plz; ?><br>
                    Tel: <?php echo $c_tel; ?> | Fax: <?php echo $c_fax; ?><br>
                    <?php echo $c_email; ?> | <?php echo $c_web; ?>
                </div>
            </div>
            
            <!-- 3 SÜTUNLU ADRES + SAĞDA META BLOĞU -->
            <div class="address-row">
                <!-- SOL: Standart adres (Rechnung’da müşteri, Lieferschein’de teslimat adresi) -->
                <div class="address-col address-left">
                    <div class="sender-line">
                        <?php echo $c_name; ?> • <?php echo $c_address; ?> • <?php echo $c_plz; ?>
                    </div>
                    <strong><?php echo $disp_name; ?></strong><br>
                    <?php echo $disp_addr; ?><br>
                    <?php echo $disp_plz; ?><br>
                    <?php echo $disp_country; ?>
                </div>

                <!-- ORTA: Yalnızca Rechnung + Lieferadresse varsa -->
                <?php if ($typ == 'Rechnung' && $show_middle_col && !empty($shipping_addr) && !empty($shipping_addr['address'])): ?>
                    <div class="address-col address-middle">
                        <strong>Lieferanschrift:</strong><br>
                        <?php echo $shipping_addr['name']; ?><br>
                        <?php echo $shipping_addr['address']; ?><br>
                        <?php echo $shipping_addr['plz']; ?>
                    </div>
                <?php endif; ?>

                <!-- SAĞ: Her belge tipinde numara / tarih / kunden-nr bloğu -->
                <div class="address-col address-right doc-meta">
                    <table>
                        <tr>
                            <td><strong>Nr.:</strong></td>
                            <td><?php echo $nr; ?></td>
                        </tr>
                        <tr>
                            <td>Datum:</td>
                            <td><?php echo date('d.m.Y', strtotime($date)); ?></td>
                        </tr>
                        <?php if($typ == 'Rechnung' && !empty($delivery_date)): ?>
                            <tr>
                                <td>Leistungsdatum:</td>
                                <td><?php echo date('d.m.Y', strtotime($delivery_date)); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td>Kunden-Nr.:</td>
                            <td><?php echo $k_nr; ?></td>
                        </tr>
                        <?php if($bestell_nr): ?>
                            <tr>
                                <td>Bestell-Nr.:</td>
                                <td><?php echo $bestell_nr; ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if($typ == 'Lieferschein' && !empty($ref_inv)): ?>
                            <tr>
                                <td>Rechnung-Nr.:</td>
                                <td><?php echo $ref_inv; ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- BAŞLIK -->
            <div class="doc-info">
                <div class="doc-title"><?php echo $typ; ?></div>
            </div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="5%">Pos.</th>
                        <?php if($typ == 'Lieferschein'): ?>
                            <th width="15%">Art-Nr.</th>
                        <?php endif; ?>
                        <th width="45%">Beschreibung</th>
                        <th class="text-right">Menge</th>
                        <th class="text-right" style="text-align:left;">Einh.</th>
                        <?php if($typ != 'Lieferschein'): ?>
                            <th class="text-right">Einzelpreis</th>
                            <th class="text-right">Gesamt</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $sum_netto = 0;
                    $sum_mwst  = 0;
                    $pos = 1; 
                    if (is_array($items)) :
                        foreach($items as $item):
                            $line_total = $item['qty'] * $item['price'];
                            $tax = ($is_klein || $k_steuerfrei) ? 0 : $item['mwst'];
                            $line_tax = $line_total * ($tax / 100);
                            $sum_netto += $line_total;
                            $sum_mwst  += $line_tax;
                    ?>
                    <tr>
                        <td><?php echo $pos++; ?></td>
                        <?php if($typ=='Lieferschein'): ?>
                            <td>-</td>
                        <?php endif; ?>
                        <td><?php echo $item['name']; ?></td>
                        <td class="text-right">
                            <?php echo number_format($item['qty'], 2, ',', '.'); ?>
                        </td>
                        <td class="text-right" style="text-align:left;">
                            <?php echo $item['unit']; ?>
                        </td>
                        <?php if($typ!='Lieferschein'): ?>
                            <td class="text-right">
                                <?php echo number_format($item['price'], 2, ',', '.'); ?> €
                            </td>
                            <td class="text-right">
                                <?php echo number_format($line_total + $line_tax, 2, ',', '.'); ?> €
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php
                        endforeach;
                    endif;
                    ?>
                    
                    <?php if($typ!='Lieferschein'): ?>
                        <tr class="line-separator">
                            <td colspan="4"></td>
                            <td class="text-right" style="padding-top:10px;">Netto:</td>
                            <td class="text-right" style="padding-top:10px;">
                                <?php echo number_format($sum_netto, 2, ',', '.'); ?> €
                            </td>
                        </tr>
                        <?php if($ship_cost > 0): ?>
                            <tr>
                                <td colspan="4"></td>
                                <td class="text-right">Versand:</td>
                                <td class="text-right">
                                    <?php echo number_format($ship_cost, 2, ',', '.'); ?> €
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php if($is_klein): ?>
                            <tr>
                                <td colspan="6" class="text-right" style="font-size:8pt;">
                                    Gemäß § 19 UStG keine MwSt.
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="4"></td>
                                <td class="text-right">zzgl. MwSt:</td>
                                <td class="text-right">
                                    <?php echo number_format($sum_mwst, 2, ',', '.'); ?> €
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td colspan="4"></td>
                            <td class="text-right">Gesamtbetrag:</td>
                            <td class="text-right">
                                <?php echo number_format($sum_netto + $sum_mwst + $ship_cost, 2, ',', '.'); ?> €
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div style="margin-top:20px;">
                <?php if($typ!='Lieferschein'): ?>
                    <p><?php echo nl2br($footer_text); ?></p>
                <?php endif; ?>
                <?php if($typ=='Rechnung'): ?>
                    <p style="font-size:8pt; margin-top:5px;">
                        Sofern nicht anders angegeben, entspricht das Leistungsdatum dem Rechnungsdatum.
                    </p>
                <?php endif; ?>
                <p style="margin-top:10px;">Vielen Dank für Ihren Auftrag.</p>
            </div>

            <div class="footer">
                <div class="footer-col">
                    <strong>Geschäftsführung</strong><br>
                    <?php echo $c_name; ?><br>
                    Gf./Inh.: <?php echo $c_owner; ?><br>
                    <?php echo $c_address; ?><br>
                    <?php echo $c_plz; ?>
                </div>
                <div class="footer-col" style="width:30%;">
                    <strong>Bankverbindung</strong><br>
                    <?php echo $c_bank; ?><br>
                    <?php echo $c_iban; ?><br>
                    <?php echo $c_bic; ?>
                </div>
                <div class="footer-col">
                    <strong>Kontakt</strong><br>
                    Tel: <?php echo $c_tel; ?><br>
                    Fax: <?php echo $c_fax; ?><br>
                    Email: <?php echo $c_email; ?><br>
                    Web: <?php echo $c_web; ?>
                </div>
                <div class="footer-col">
                    <strong>Finanzamt / Register</strong><br>
                    St-Nr: <?php echo $c_tax; ?><br>
                    USt-Id: <?php echo $c_ust; ?><br>
                    <?php echo $c_note; ?>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}
