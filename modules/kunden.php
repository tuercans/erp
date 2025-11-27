<?php
function erp_render_kunden_page() {
    if (!is_user_logged_in()) return '<p>Bitte anmelden.</p>';
    $base_url = get_permalink(); $sep = (strpos($base_url, '?') !== false) ? '&' : '?';
    $page_link = $base_url . $sep . 'erp_view=kunden';
    $is_global_klein = get_option('erp_is_kleinunternehmer', 0);

    if(isset($_GET['action']) && $_GET['action']=='delete' && isset($_GET['id'])) { wp_delete_post(intval($_GET['id']), true); echo "<script>window.location.href='$page_link';</script>"; }

    $edit_mode = false; $e_val = [];
    if(isset($_GET['action']) && $_GET['action']=='edit' && isset($_GET['id'])) {
        $edit_mode = true; $eid = intval($_GET['id']);
        $fields = ['firma_name'=>'firma','inhaber'=>'inhaber','adresse'=>'adresse','plz_stadt'=>'plz_stadt','steuernummer'=>'steuernummer','ust_id'=>'ust_id','email'=>'email','tel'=>'tel','fax'=>'fax','steuerfrei'=>'steuerfrei'];
        foreach($fields as $meta=>$key) $e_val[$key] = get_post_meta($eid, $meta, true);
    }

    ob_start(); 
    ?>
    <div class="erp-container">
        <div class="erp-nav"><a href="<?php echo $base_url . $sep; ?>erp_view=dashboard">Dashboard</a><a href="<?php echo $base_url . $sep; ?>erp_view=kunden" class="active">Kunden</a><a href="<?php echo $base_url . $sep; ?>erp_view=artikel">Artikel</a><a href="<?php echo $base_url . $sep; ?>erp_view=dokumente">Dokumente</a><a href="<?php echo $base_url . $sep; ?>erp_view=einstellungen">Einstellungen</a></div>
        <div style="margin-bottom:20px;"><h2 style="margin-bottom:10px;">Kundenverwaltung</h2><button class="erp-btn" onclick="document.getElementById('kunde-form').style.display='block'"><?php echo $edit_mode ? '✏️ Bearbeiten' : '+ Neuer Kunde'; ?></button></div>
        <div id="kunde-form" style="display:<?php echo $edit_mode ? 'block' : 'none'; ?>; margin-bottom:30px; background:#fff; padding:25px; border:1px solid #ddd; border-radius:5px;">
            <form method="post">
                <div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Firmenname *</label><input type="text" name="firma" class="erp-input" value="<?php echo $e_val['firma']??''; ?>" required></div><div style="flex:1;"><label class="erp-label">Ansprechpartner</label><input type="text" name="inhaber" class="erp-input" value="<?php echo $e_val['inhaber']??''; ?>"></div></div>
                <div class="erp-form-group"><label class="erp-label">Adresse</label><input type="text" name="adresse" class="erp-input" value="<?php echo $e_val['adresse']??''; ?>"></div>
                <div class="erp-form-group"><label class="erp-label">PLZ / Stadt</label><input type="text" name="plz_stadt" class="erp-input" value="<?php echo $e_val['plz_stadt']??''; ?>"></div>
                <div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Telefon</label><input type="text" name="tel" class="erp-input" value="<?php echo $e_val['tel']??''; ?>"></div><div style="flex:1;"><label class="erp-label">Fax</label><input type="text" name="fax" class="erp-input" value="<?php echo $e_val['fax']??''; ?>"></div><div style="flex:1;"><label class="erp-label">E-Mail</label><input type="email" name="email" class="erp-input" value="<?php echo $e_val['email']??''; ?>"></div></div>
                <div style="display:flex; gap:20px; margin-top:15px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Steuernummer</label><input type="text" name="steuernummer" class="erp-input" value="<?php echo $e_val['steuernummer']??''; ?>"></div><div style="flex:1;"><label class="erp-label">USt-IdNr.</label><input type="text" name="ust_id" class="erp-input" value="<?php echo $e_val['ust_id']??''; ?>"></div></div>
                <?php if(!$is_global_klein): ?><div class="erp-form-group" style="margin-top:10px;"><label class="erp-label"><input type="checkbox" name="steuerfrei" value="1" <?php checked($e_val['steuerfrei']??0, 1); ?>> Steuerbefreit (Keine MwSt.)</label></div><?php endif; ?>
                <br><input type="hidden" name="erp_action" value="save_kunde"><?php if($edit_mode): ?><input type="hidden" name="edit_id" value="<?php echo $eid; ?>"><?php endif; ?><button type="submit" class="erp-btn">Speichern</button>
            </form>
        </div>
        <input type="text" id="searchK" placeholder="🔍 Kunden suchen..." class="erp-input" style="margin-bottom:10px;">
        <div class="table-responsive"><table class="erp-table" id="kTable"><thead><tr><th>Nr.</th><th>Firma</th><th>Name</th><th>Ort</th><th>Tel</th><th>Aktion</th></tr></thead><tbody><?php $q=new WP_Query(array('post_type'=>'erp_kunde','posts_per_page'=>-1,'author'=>get_current_user_id())); if($q->have_posts()): while($q->have_posts()): $q->the_post(); $id=get_the_ID(); ?><tr><td><strong>KD-<?php echo get_post_meta($id,'kunden_nr',true); ?></strong></td><td><?php echo get_post_meta($id,'firma_name',true); ?></td><td><?php echo get_post_meta($id,'inhaber',true); ?></td><td><?php echo get_post_meta($id,'plz_stadt',true); ?></td><td><?php echo get_post_meta($id,'tel',true); ?></td><td><a href="<?php echo $page_link; ?>&action=edit&id=<?php echo $id; ?>">✏️</a> | <a href="<?php echo $page_link; ?>&action=delete&id=<?php echo $id; ?>" onclick="return confirm('Löschen?');" style="color:red;">🗑️</a></td></tr><?php endwhile; endif; wp_reset_postdata(); ?></tbody></table></div>
        <script>document.getElementById('searchK').addEventListener('keyup',function(){var v=this.value.toLowerCase();document.querySelectorAll('#kTable tbody tr').forEach(r=>{r.style.display=r.innerText.toLowerCase().includes(v)?'':'none';})});</script>
    </div>
    <?php
    if (isset($_POST['erp_action']) && $_POST['erp_action'] == 'save_kunde') {
        $uid = get_current_user_id();
        if(isset($_POST['edit_id'])) { $pid = intval($_POST['edit_id']); wp_update_post(array('ID'=>$pid, 'post_title'=>$_POST['firma'])); } 
        else { $ck='erp_cnt_kd_'.$uid; $cn=get_option($ck,1000)+1; $pid = wp_insert_post(array('post_title'=>$_POST['firma'], 'post_type'=>'erp_kunde', 'post_status'=>'publish', 'post_author'=>$uid)); update_post_meta($pid,'kunden_nr',$cn); update_option($ck,$cn); }
        if ($pid) { $fs=['firma','inhaber','adresse','plz_stadt','steuernummer','ust_id','email','tel','fax']; foreach($fs as $f){ if(isset($_POST[$f])) update_post_meta($pid, ($f=='firma'?'firma_name':$f), sanitize_text_field($_POST[$f])); } update_post_meta($pid,'steuerfrei',isset($_POST['steuerfrei'])?1:0); echo "<script>window.location.href='$page_link';</script>"; }
    } return ob_get_clean();
}