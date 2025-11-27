<?php
function erp_render_artikel_page() {
    if (!is_user_logged_in()) return '<p>Bitte anmelden.</p>';
    $base_url = get_permalink(); $sep = (strpos($base_url, '?') !== false) ? '&' : '?';
    $page_link = $base_url . $sep . 'erp_view=artikel';

    if(isset($_GET['action']) && $_GET['action']=='delete' && isset($_GET['id'])) { wp_delete_post(intval($_GET['id']), true); echo "<script>window.location.href='$page_link';</script>"; }

    $edit_mode = false; $e_val = [];
    if(isset($_GET['action']) && $_GET['action']=='edit' && isset($_GET['id'])) {
        $edit_mode = true; $eid = intval($_GET['id']);
        $e_val['name'] = get_the_title($eid); $e_val['nr'] = get_post_meta($eid, 'artikel_nr', true);
        $e_val['einheit'] = get_post_meta($eid, 'einheit', true); $e_val['mwst'] = get_post_meta($eid, 'mwst', true); $e_val['preis'] = get_post_meta($eid, 'vk_preis', true);
    }

    ob_start(); 
    ?>
    <div class="erp-container">
        <div class="erp-nav"><a href="<?php echo $base_url . $sep; ?>erp_view=dashboard">Dashboard</a><a href="<?php echo $base_url . $sep; ?>erp_view=kunden">Kunden</a><a href="<?php echo $base_url . $sep; ?>erp_view=artikel" class="active">Artikel</a><a href="<?php echo $base_url . $sep; ?>erp_view=dokumente">Dokumente</a><a href="<?php echo $base_url . $sep; ?>erp_view=einstellungen">Einstellungen</a></div>
        <div style="margin-bottom:20px;"><h2 style="margin-bottom:10px;">Artikel</h2><button class="erp-btn" onclick="document.getElementById('artikel-form').style.display='block'"><?php echo $edit_mode ? '✏️ Bearbeiten' : '+ Neuer Artikel'; ?></button></div>
        <div id="artikel-form" style="display:<?php echo $edit_mode ? 'block' : 'none'; ?>; margin-bottom:30px; background:#fff; padding:25px; border:1px solid #ddd; border-radius:5px;">
            <form method="post">
                <div style="display:flex; gap:20px;" class="flex-mobile-col"><div style="flex:2;"><label class="erp-label">Artikelname *</label><input type="text" name="artikel_name" class="erp-input" value="<?php echo $e_val['name']??''; ?>" required></div><div style="flex:1;"><label class="erp-label">Artikel-Nr. (Optional)</label><input type="text" name="custom_art_nr" class="erp-input" value="<?php echo $e_val['nr']??''; ?>" placeholder="Leer = Auto"></div></div>
                <div style="display:flex; gap:20px; margin-top:15px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Einheit</label><select name="einheit" class="erp-input"><?php $u=['Stk','Std','Psch','m','kg','cm','l']; foreach($u as $x) echo "<option value='$x' ".selected($e_val['einheit']??'',$x,false).">$x</option>"; ?></select></div><div style="flex:1;"><label class="erp-label">MwSt.</label><select name="mwst" class="erp-input"><option value="19" <?php selected($e_val['mwst']??'',19); ?>>19%</option><option value="7" <?php selected($e_val['mwst']??'',7); ?>>7%</option><option value="0" <?php selected($e_val['mwst']??'',0); ?>>0%</option></select></div><div style="flex:1;"><label class="erp-label">Preis (€)</label><input type="number" step="0.01" name="vk_preis" class="erp-input" value="<?php echo $e_val['preis']??''; ?>" required></div></div>
                <br><input type="hidden" name="erp_action" value="save_artikel"><?php if($edit_mode): ?><input type="hidden" name="edit_id" value="<?php echo $eid; ?>"><?php endif; ?><button type="submit" class="erp-btn">Speichern</button>
            </form>
        </div>
        <input type="text" id="searchA" placeholder="🔍 Suchen..." class="erp-input" style="margin-bottom:10px;">
        <div class="table-responsive"><table class="erp-table" id="aTable"><thead><tr><th>Nr.</th><th>Bezeichnung</th><th>Einheit</th><th>MwSt.</th><th>Preis</th><th>Aktion</th></tr></thead><tbody><?php $q=new WP_Query(array('post_type'=>'erp_artikel','posts_per_page'=>-1,'author'=>get_current_user_id())); if($q->have_posts()): while($q->have_posts()): $q->the_post(); $pid=get_the_ID(); ?><tr><td>#<?php echo get_post_meta($pid,'artikel_nr',true); ?></td><td><strong><?php echo get_the_title(); ?></strong></td><td><?php echo get_post_meta($pid,'einheit',true); ?></td><td>%<?php echo get_post_meta($pid,'mwst',true); ?></td><td><?php echo number_format((float)get_post_meta($pid,'vk_preis',true),2,',','.'); ?> €</td><td><a href="<?php echo $page_link; ?>&action=edit&id=<?php echo $pid; ?>">✏️</a> | <a href="<?php echo $page_link; ?>&action=delete&id=<?php echo $pid; ?>" onclick="return confirm('Löschen?');" style="color:red;">🗑️</a></td></tr><?php endwhile; endif; wp_reset_postdata(); ?></tbody></table></div>
        <script>document.getElementById('searchA').addEventListener('keyup',function(){var v=this.value.toLowerCase();document.querySelectorAll('#aTable tbody tr').forEach(r=>{r.style.display=r.innerText.toLowerCase().includes(v)?'':'none';})});</script>
    </div>
    <?php
    if (isset($_POST['erp_action']) && $_POST['erp_action'] == 'save_artikel') {
        $uid = get_current_user_id();
        if(isset($_POST['edit_id'])) {
            $pid = intval($_POST['edit_id']); wp_update_post(array('ID'=>$pid, 'post_title'=>$_POST['artikel_name']));
            $art_nr = sanitize_text_field($_POST['custom_art_nr']);
        } else {
            $pid = wp_insert_post(array('post_title'=>$_POST['artikel_name'], 'post_type'=>'erp_artikel', 'post_status'=>'publish', 'post_author'=>$uid));
            if(!empty($_POST['custom_art_nr'])) $art_nr = sanitize_text_field($_POST['custom_art_nr']); else { $ck='erp_cnt_art_'.$uid; $cn=get_option($ck,1000)+1; update_option($ck,$cn); $art_nr='A-'.$cn; }
        }
        if ($pid) { update_post_meta($pid,'einheit',sanitize_text_field($_POST['einheit'])); update_post_meta($pid,'mwst',sanitize_text_field($_POST['mwst'])); update_post_meta($pid,'vk_preis',sanitize_text_field($_POST['vk_preis'])); update_post_meta($pid,'artikel_nr',$art_nr); echo "<script>window.location.href='$page_link';</script>"; }
    } return ob_get_clean();
}