<?php
function erp_render_settings_page() {
    if (!is_user_logged_in()) return '<p>Bitte anmelden.</p>';
    $base_url = get_permalink(); $sep = (strpos($base_url, '?') !== false) ? '&' : '?';
    $user_id = get_current_user_id();

    // KAYDETME
    if (isset($_POST['erp_save_settings'])) {
        $keys = ['company_name', 'company_owner', 'company_address', 'company_plz_city', 'company_country', 'company_tel', 'company_fax', 'company_email', 'company_web', 'company_bank_name', 'company_iban', 'company_bic', 'company_tax', 'company_ust', 'company_note', 'text_uberweisung', 'text_bar', 'text_karte', 'text_online'];
        foreach($keys as $k) update_option('erp_'.$k, sanitize_text_field($_POST[$k]));
        update_option('erp_is_kleinunternehmer', isset($_POST['is_kleinunternehmer']) ? 1 : 0);
        
        if (!empty($_FILES['company_logo_file']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $uploaded = wp_handle_upload($_FILES['company_logo_file'], array('test_form' => false));
            if (isset($uploaded['url'])) update_option('erp_company_logo_url', $uploaded['url']);
        }
        if (isset($_POST['delete_logo']) && $_POST['delete_logo'] == '1') delete_option('erp_company_logo_url');
        echo '<div style="background:#d4edda; color:#155724; padding:15px; margin-bottom:20px; border-radius:5px;">Einstellungen gespeichert!</div>';
    }

    // SIFIRLAMA
    if (isset($_POST['erp_hard_reset']) && $_POST['erp_hard_reset'] == '1') {
        $post_types = ['erp_kunde', 'erp_artikel', 'erp_dokument'];
        foreach ($post_types as $pt) { $all_posts = get_posts(array('post_type' => $pt, 'numberposts' => -1, 'author' => $user_id)); foreach ($all_posts as $p) wp_delete_post($p->ID, true); }
        delete_option('erp_cnt_kd_' . $user_id); delete_option('erp_cnt_art_' . $user_id); 
        delete_option('erp_cnt_doc_RE_' . $user_id); delete_option('erp_cnt_doc_AN_' . $user_id); delete_option('erp_cnt_doc_LI_' . $user_id); delete_option('erp_cnt_doc_KV_' . $user_id); delete_option('erp_cnt_doc_GU_' . $user_id);
        echo '<div style="background:#f8d7da; color:#721c24; padding:15px; margin-bottom:20px; border-radius:5px;"><strong>System zurückgesetzt!</strong> Alle Belege, Kunden und Artikel wurden gelöscht.</div>';
    }
    
    // VERİLER
    $v = []; $keys = ['company_name', 'company_owner', 'company_address', 'company_plz_city', 'company_country', 'company_tel', 'company_fax', 'company_email', 'company_web', 'company_bank_name', 'company_iban', 'company_bic', 'company_tax', 'company_ust', 'company_note', 'text_uberweisung', 'text_bar', 'text_karte', 'text_online'];
    foreach($keys as $k) $v[$k] = get_option('erp_'.$k);
    $is_klein = get_option('erp_is_kleinunternehmer', 0); $logo_url = get_option('erp_company_logo_url', '');

    ob_start(); 
    ?>
    <div class="erp-container">
        <div class="erp-nav"><a href="<?php echo $base_url . $sep; ?>erp_view=dashboard">Dashboard</a><a href="<?php echo $base_url . $sep; ?>erp_view=kunden">Kunden</a><a href="<?php echo $base_url . $sep; ?>erp_view=artikel">Artikel</a><a href="<?php echo $base_url . $sep; ?>erp_view=dokumente">Dokumente</a><a href="<?php echo $base_url . $sep; ?>erp_view=einstellungen" class="active">Einstellungen</a></div>
        <h2>Einstellungen</h2>
        <form method="post" enctype="multipart/form-data">
            <div style="background:#fff; padding:20px; border:1px solid #ddd; margin-bottom:20px;"><h3>Logo</h3><div style="display:flex; gap:20px; align-items:center;"><div style="flex:1;"><?php if($logo_url): ?><img src="<?php echo $logo_url; ?>" style="max-height:60px;"><br><label style="color:red;"><input type="checkbox" name="delete_logo" value="1"> Löschen</label><?php else: ?>Kein Logo<?php endif; ?></div><div style="flex:2;"><input type="file" name="company_logo_file" class="erp-input" accept="image/png, image/jpeg"></div></div></div>
            <div style="background:#fff; padding:20px; border:1px solid #ddd; margin-bottom:20px;"><h3>Firmendaten</h3><div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Firmenname</label><input type="text" name="company_name" class="erp-input" value="<?php echo $v['company_name']; ?>"></div><div style="flex:1;"><label class="erp-label">Inhaber / Geschäftsführer</label><input type="text" name="company_owner" class="erp-input" value="<?php echo $v['company_owner']; ?>"></div></div><div style="margin-top:10px;"><label class="erp-label">Adresse</label><input type="text" name="company_address" class="erp-input" value="<?php echo $v['company_address']; ?>"></div><div style="display:flex; gap:20px; margin-top:10px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">PLZ / Ort</label><input type="text" name="company_plz_city" class="erp-input" value="<?php echo $v['company_plz_city']; ?>"></div><div style="flex:1;"><label class="erp-label">Land</label><input type="text" name="company_country" class="erp-input" value="<?php echo $v['company_country']; ?>"></div></div></div>
            <div style="background:#fff; padding:20px; border:1px solid #ddd; margin-bottom:20px;"><h3>Kontakt & Steuer</h3><div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Tel</label><input type="text" name="company_tel" class="erp-input" value="<?php echo $v['company_tel']; ?>"></div><div style="flex:1;"><label class="erp-label">Fax</label><input type="text" name="company_fax" class="erp-input" value="<?php echo $v['company_fax']; ?>"></div></div><div style="display:flex; gap:20px; margin-top:10px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Email</label><input type="email" name="company_email" class="erp-input" value="<?php echo $v['company_email']; ?>"></div><div style="flex:1;"><label class="erp-label">Web</label><input type="text" name="company_web" class="erp-input" value="<?php echo $v['company_web']; ?>"></div></div><div style="display:flex; gap:20px; margin-top:10px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Steuer-Nr.</label><input type="text" name="company_tax" class="erp-input" value="<?php echo $v['company_tax']; ?>"></div><div style="flex:1;"><label class="erp-label">USt-IdNr.</label><input type="text" name="company_ust" class="erp-input" value="<?php echo $v['company_ust']; ?>"></div></div><div style="margin-top:10px;"><label class="erp-label">Footer Notiz (z.B. Registergericht/HRB)</label><input type="text" name="company_note" class="erp-input" value="<?php echo $v['company_note']; ?>"></div><label style="margin-top:10px; display:block;"><input type="checkbox" name="is_kleinunternehmer" value="1" <?php checked($is_klein, 1); ?>> Kleinunternehmerregelung (§ 19 UStG)</label></div>
            <div style="background:#fff; padding:20px; border:1px solid #ddd; margin-bottom:20px;"><h3>Bankverbindung</h3><div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Bank Name</label><input type="text" name="company_bank_name" class="erp-input" value="<?php echo $v['company_bank_name']; ?>"></div><div style="flex:1;"><label class="erp-label">IBAN</label><input type="text" name="company_iban" class="erp-input" value="<?php echo $v['company_iban']; ?>"></div><div style="flex:1;"><label class="erp-label">BIC</label><input type="text" name="company_bic" class="erp-input" value="<?php echo $v['company_bic']; ?>"></div></div></div>
            <div style="background:#fff; padding:20px; border:1px solid #ddd; border-radius:8px;"><h3>Zahlungstexte</h3><div class="erp-form-group"><label class="erp-label">Überweisung</label><textarea name="text_uberweisung" class="erp-input"><?php echo $v['text_uberweisung']; ?></textarea></div><div class="erp-form-group"><label class="erp-label">Barzahlung</label><textarea name="text_bar" class="erp-input"><?php echo $v['text_bar']; ?></textarea></div><div class="erp-form-group"><label class="erp-label">Kartenzahlung</label><textarea name="text_karte" class="erp-input"><?php echo $v['text_karte']; ?></textarea></div><div class="erp-form-group"><label class="erp-label">Online-Zahlung</label><textarea name="text_online" class="erp-input"><?php echo $v['text_online']; ?></textarea></div></div>
            <br><input type="hidden" name="erp_save_settings" value="1"><button type="submit" class="erp-btn" style="width:100%; margin-bottom:50px;">Einstellungen Speichern</button>
        </form>
        <div style="border:2px solid #dc3545; background:#fff5f5; padding:20px; border-radius:8px; margin-top:30px;"><h3 style="color:#dc3545; margin-top:0;">⚠️ System zurücksetzen</h3><p><strong>Achtung:</strong> Hier werden alle erstellten <strong>Belegen, Kunden und Artikel</strong> gelöscht.</p><form method="post" onsubmit="return confirm('Sind Sie ABSOLUT sicher?');"><input type="hidden" name="erp_hard_reset" value="1"><button type="submit" class="erp-btn" style="background:#dc3545;">ALLES LÖSCHEN & NEU STARTEN</button></form></div>
    </div>
    <?php return ob_get_clean();
}