<?php
function erp_render_dashboard_page() {
    if (!is_user_logged_in()) return '<p>Bitte anmelden.</p>';
    $user_id = get_current_user_id();
    $base_url = get_permalink(); $sep = (strpos($base_url, '?') !== false) ? '&' : '?';

    setlocale(LC_TIME, 'de_DE.UTF-8'); $current_month_name = date('F'); 
    $seven_days_ago = date('Ymd', strtotime('-7 days')); $first_day_month = date('Ymd', strtotime('first day of this month'));

    $kunden_query = new WP_Query(array('post_type'=>'erp_kunde', 'posts_per_page'=>-1, 'author'=>$user_id));
    $total_kunden = $kunden_query->found_posts;
    $doc_query = new WP_Query(array('post_type'=>'erp_dokument', 'posts_per_page'=>-1, 'author'=>$user_id));
    $total_docs = $doc_query->found_posts;
    $total_umsatz = 0; $umsatz_month = 0; $umsatz_7days = 0; $last_docs = array();

    if($doc_query->have_posts()){
        while($doc_query->have_posts()){
            $doc_query->the_post();
            $id = get_the_ID();
            $type = get_post_meta($id, 'doc_type', true);
            $gross = (float)get_post_meta($id, 'doc_total_gross', true);
            $doc_date = get_the_date('Ymd');

            if($type == 'Rechnung') {
                $total_umsatz += $gross;
                if($doc_date >= $first_day_month) $umsatz_month += $gross;
                if($doc_date >= $seven_days_ago) $umsatz_7days += $gross;
            }
            if(count($last_docs) < 5) {
                $last_docs[] = array('date'=>get_the_date('d.m.Y'), 'type'=>$type, 'kunde'=>get_post_meta($id, 'doc_kunde_name', true), 'amount'=>$gross);
            }
        }
    }
    wp_reset_postdata();

    ob_start(); 
    ?>
    <div class="erp-container" style="position:relative; padding-bottom:40px;">
        <div class="erp-nav">
            <a href="<?php echo $base_url . $sep; ?>erp_view=dashboard" class="active">Dashboard</a>
            <a href="<?php echo $base_url . $sep; ?>erp_view=kunden">Kunden</a>
            <a href="<?php echo $base_url . $sep; ?>erp_view=artikel">Artikel</a>
            <a href="<?php echo $base_url . $sep; ?>erp_view=dokumente">Dokumente</a>
            <a href="<?php echo $base_url . $sep; ?>erp_view=einstellungen">Einstellungen</a>
        </div>

        <div style="margin-bottom:25px;"><h2>Übersicht</h2></div>

        <div class="dash-grid">
            <div class="dash-card card-green">
                <div class="dash-icon">€</div>
                <div class="dash-content">
                    <span class="dash-label">Umsatz (Letzte 7 Tage)</span>
                    <span class="dash-value" style="font-size:28px; color:#28a745;"><?php echo number_format($umsatz_7days, 2, ',', '.'); ?> €</span>
                    <div class="dash-sub" style="margin-top:8px; font-size:12px; color:#666; display:flex; gap:15px;">
                        <span><?php echo $current_month_name; ?>: <strong><?php echo number_format($umsatz_month, 2, ',', '.'); ?> €</strong></span>
                        <span style="border-left:1px solid #ccc; padding-left:10px;">Gesamt: <strong><?php echo number_format($total_umsatz, 2, ',', '.'); ?> €</strong></span>
                    </div>
                </div>
            </div>

            <div class="dash-card card-blue"><div class="dash-icon">👥</div><div class="dash-content"><span class="dash-label">Kunden</span><span class="dash-value"><?php echo $total_kunden; ?></span></div></div>
            <div class="dash-card card-orange"><div class="dash-icon">📄</div><div class="dash-content"><span class="dash-label">Belege</span><span class="dash-value"><?php echo $total_docs; ?></span></div></div>
        </div>

        <br>

        <div style="display:flex; gap:30px; flex-wrap:wrap;">
            <div style="flex:2; min-width:300px;">
                <h3>Letzte Aktivitäten</h3>
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead><tr><th>Datum</th><th>Typ</th><th>Kunde</th><th style="text-align:right;">Betrag</th></tr></thead>
                        <tbody>
                            <?php foreach($last_docs as $d): $bg=($d['type']=='Rechnung')?'#d4edda':(($d['type']=='Angebot')?'#fff3cd':'#f8f9fa'); ?>
                            <tr>
                                <td><?php echo $d['date']; ?></td>
                                <td><span style="background:<?php echo $bg; ?>; padding:3px 6px; border-radius:4px; font-size:12px;"><?php echo $d['type']; ?></span></td>
                                <td><?php echo $d['kunde']; ?></td>
                                <td style="text-align:right; font-weight:bold;"><?php echo number_format($d['amount'], 2, ',', '.'); ?> €</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div style="flex:1; min-width:250px;">
                <h3>Schnellzugriff</h3>
                <div style="background:#fff; padding:20px; border:1px solid #ddd; border-radius:8px;">
                    <a href="<?php echo $base_url . $sep; ?>erp_view=dokumente&action=new" class="erp-btn" style="display:block; text-align:center; background:#0073aa; margin-bottom:10px;">📄 Neuer Beleg</a>
                    <a href="<?php echo $base_url . $sep; ?>erp_view=kunden" class="erp-btn" style="display:block; text-align:center; background:#6c757d; margin-bottom:10px;">👤 Neuer Kunde</a>
                    <a href="<?php echo $base_url . $sep; ?>erp_view=artikel" class="erp-btn" style="display:block; text-align:center; background:#6c757d;">📦 Neues Produkt</a>
                </div>
            </div>
        </div>
        
        <div style="text-align:center; margin-top:50px; font-size:11px; color:#aaa; border-top:1px solid #eee; padding-top:10px;">
            trcnmedia Rechnungssoftware - <a href="https://trcnmedia.de" target="_blank" style="color:#aaa; text-decoration:none;">trcnmedia.de</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}