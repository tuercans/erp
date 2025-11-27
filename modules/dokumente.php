<?php
function erp_render_dokumente_page() {
    if (!is_user_logged_in()) return '<p>Bitte anmelden.</p>';
    $user_id = get_current_user_id();
    $base_url = get_permalink(); $sep = (strpos($base_url, '?') !== false) ? '&' : '?';
    $page_link = $base_url . $sep . 'erp_view=dokumente';

    $kunden_args = array('post_type'=>'erp_kunde', 'posts_per_page'=>-1, 'author'=>$user_id);
    $kunden_query = new WP_Query($kunden_args); $kunden_data = array();
    while($kunden_query->have_posts()){ $kunden_query->the_post(); $id=get_the_ID(); $kunden_data[] = array('id'=>$id, 'name'=>get_post_meta($id,'firma_name',true).' ('.get_post_meta($id,'inhaber',true).')', 'steuerfrei'=>get_post_meta($id,'steuerfrei',true)); } wp_reset_postdata();

    $artikel_args = array('post_type'=>'erp_artikel', 'posts_per_page'=>-1, 'author'=>$user_id);
    $artikel_query = new WP_Query($artikel_args); $artikel_data = array();
    while($artikel_query->have_posts()){ $artikel_query->the_post(); $artikel_data[] = array('id'=>get_the_ID(), 'name'=>get_the_title(), 'price'=>get_post_meta(get_the_ID(),'vk_preis',true), 'mwst'=>get_post_meta(get_the_ID(),'mwst',true), 'unit'=>get_post_meta(get_the_ID(),'einheit',true)); } wp_reset_postdata();
    
    $is_klein = get_option('erp_is_kleinunternehmer', 0);
    ?>
    <script>var kundenListe=<?php echo json_encode($kunden_data); ?>; var artikelListe=<?php echo json_encode($artikel_data); ?>; var globalKleinunternehmer=<?php echo $is_klein; ?>;</script>

    <div class="erp-container">
        <div class="erp-nav"><a href="<?php echo $base_url . $sep; ?>erp_view=dashboard">Dashboard</a><a href="<?php echo $base_url . $sep; ?>erp_view=kunden">Kunden</a><a href="<?php echo $base_url . $sep; ?>erp_view=artikel">Artikel</a><a href="<?php echo $base_url . $sep; ?>erp_view=dokumente" class="active">Dokumente</a><a href="<?php echo $base_url . $sep; ?>erp_view=einstellungen">Einstellungen</a></div>
        <?php 
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        $copy_data = null;
        if ($action == 'copy' && isset($_GET['id'])) {
            $old_id = intval($_GET['id']);
            $copy_data = array('type'=>'Rechnung', 'kunde_id'=>get_post_meta($old_id,'doc_kunde_id',true), 'kunde_name'=>get_post_meta($old_id,'doc_kunde_name',true), 'items'=>get_post_meta($old_id,'doc_items',true), 'bestell_nr'=>get_post_meta($old_id,'doc_bestell_nr',true), 'shop_source'=>get_post_meta($old_id,'doc_shop_source',true), 'shipping'=>get_post_meta($old_id,'doc_shipping',true));
            $action = 'new';
        }
        if ($action == 'new') { erp_dokument_form_render($kunden_data, $page_link, $copy_data); } 
        else { erp_dokument_list_render($page_link, $base_url, $sep); }
        ?>
    </div>
    <?php return ob_get_clean();
}

function erp_dokument_list_render($page_link, $base_url, $sep) {
    ?>
    <div style="margin-bottom:20px;">
        <h2 style="margin-bottom:10px;">Dokumente</h2>
        <a href="<?php echo $page_link; ?>&action=new" class="erp-btn" style="display:inline-block;">+ Neues Dokument</a>
    </div>
    <input type="text" id="tableSearch" placeholder="🔍 Suchen..." class="erp-input" style="margin:15px 0;">
    <div class="table-responsive"><table class="erp-table" id="docTable"><thead><tr><th>Datum</th><th>Nr.</th><th>Typ</th><th>Kunde</th><th style="text-align:right;">Betrag</th><th>Status</th><th>Aktion</th></tr></thead><tbody>
    <?php $q = new WP_Query(array('post_type'=>'erp_dokument','posts_per_page'=>50,'author'=>get_current_user_id())); 
    if($q->have_posts()): while($q->have_posts()): $q->the_post();
        $id=get_the_ID(); $typ=get_post_meta($id,'doc_type',true); $st=get_post_meta($id,'doc_status',true); 
        $bg=($typ=='Rechnung')?'#d4edda':(($typ=='Lieferschein')?'#cce5ff':(($typ=='Kostenvoranschlag')?'#ffe5b4':'#fff3cd')); ?>
        <tr><td><?php echo get_the_date('d.m.Y'); ?></td><td><strong><?php echo get_post_meta($id,'doc_nr',true); ?></strong></td><td><span style="background:<?php echo $bg; ?>; padding:3px 6px; border-radius:4px; font-size:12px;"><?php echo $typ; ?></span></td><td><?php echo get_post_meta($id,'doc_kunde_name',true); ?></td><td style="text-align:right;"><?php echo ($typ!='Lieferschein')?number_format((float)get_post_meta($id,'doc_total_gross',true),2,',','.').' €':''; ?></td>
        <td><?php if($typ=='Rechnung'){ if($st=='paid'){ echo '<span style="color:green; font-weight:bold;">✔ Bezahlt</span>'; } else { echo "<a href='$page_link&mark_paid=$id' onclick=\"return confirm('Als bezahlt markieren?');\" style='color:#dc3545; font-weight:bold; text-decoration:none;'>&gt; Offen</a>"; } } ?></td>
        <td><a href="<?php echo $base_url . $sep; ?>erp_view=print&id=<?php echo $id; ?>" target="_blank" class="erp-btn" style="padding:5px 10px; font-size:12px; background:#333; text-decoration:none;">🖨 PDF</a> <a href="<?php echo $page_link; ?>&action=copy&id=<?php echo $id; ?>" title="Kopieren" style="margin-left:5px; font-size:20px; text-decoration:none;">🔄</a></td></tr>
    <?php endwhile; else: echo '<tr><td colspan="7">Keine Dokumente.</td></tr>'; endif; wp_reset_postdata(); ?>
    </tbody></table></div>
    <script>document.getElementById('tableSearch').addEventListener('keyup', function(){ var v=this.value.toLowerCase(); document.querySelectorAll('#docTable tbody tr').forEach(r=>{ r.style.display=r.innerText.toLowerCase().includes(v)?'':'none'; }); });</script>
    <?php if(isset($_GET['mark_paid'])){ update_post_meta(intval($_GET['mark_paid']),'doc_status','paid'); echo "<script>window.location.href='$page_link';</script>"; }
}

function erp_dokument_form_render($kunden, $page_link, $copy_data) {
    if(isset($_POST['save_doc'])) { erp_save_document($_POST, $page_link); }
    $dt=$copy_data?$copy_data['type']:'Rechnung'; $dkn=$copy_data?$copy_data['kunde_name']:''; $dkid=$copy_data?$copy_data['kunde_id']:''; $db=$copy_data?$copy_data['bestell_nr']:''; $ds=$copy_data?$copy_data['shop_source']:''; 
    $d_ship = $copy_data?$copy_data['shipping']:'0';
    $today = date('Y-m-d');
    ?>
    <div style="display:flex; justify-content:space-between;"><h3><?php echo $copy_data?'Aus Vorlage':'Neues Dokument'; ?></h3> <a href="<?php echo $page_link; ?>">&laquo; Zurück</a></div>
    <form method="post" id="docForm">
        <div style="background:#fff; padding:20px; border:1px solid #ddd; border-radius:8px; margin-bottom:20px;">
             <div style="display:flex; gap:20px;" class="flex-mobile-col">
                 <div style="flex:1;"><label class="erp-label">Typ</label><select name="doc_type" id="docType" class="erp-input" onchange="toggleFields()"><option value="Rechnung" <?php selected($dt,'Rechnung'); ?>>Rechnung</option><option value="Angebot" <?php selected($dt,'Angebot'); ?>>Angebot</option><option value="Kostenvoranschlag" <?php selected($dt,'Kostenvoranschlag'); ?>>Kostenvoranschlag</option><option value="Lieferschein" <?php selected($dt,'Lieferschein'); ?>>Lieferschein</option><option value="Gutschrift" <?php selected($dt,'Gutschrift'); ?>>Gutschrift</option></select></div>
                 <div style="flex:1;"><label class="erp-label">Belegdatum</label><input type="date" name="doc_date" class="erp-input" value="<?php echo $today; ?>"></div>
             </div>
             <div style="display:flex; gap:20px; margin-top:15px;" class="flex-mobile-col"><div style="flex:1;"><label class="erp-label">Bestell-Nr.</label><input type="text" name="bestell_nr" class="erp-input" value="<?php echo $db; ?>"></div>
             <div style="flex:1;" id="shopField"><label class="erp-label">Shop / Herkunft</label><input type="text" name="shop_source" class="erp-input" value="<?php echo $ds; ?>"></div></div>
             <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
             
             <label class="erp-label">Kunde suchen</label><input type="text" id="kundeSearch" name="kunde_name" class="erp-input" list="kundenList" value="<?php echo $dkn; ?>" placeholder="Tippen..."><datalist id="kundenList"><?php foreach($kunden as $k) echo "<option data-id='{$k['id']}' value='{$k['name']}'>"; ?></datalist><input type="hidden" name="kunde_id" id="kundeId" value="<?php echo $dkid; ?>"><input type="hidden" id="kundeSteuerfrei" value="0">
             
             <div id="newKundeDetails" style="display:none; margin-top:15px; padding:15px; background:#e3f2fd; border:1px solid #90caf9; border-radius:5px;">
                 <strong style="color:#0d47a1;">ℹ️ Neuer Kunde wird angelegt:</strong>
                 <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-top:10px;">
                     <input type="text" name="new_firma" placeholder="Firmenname *" class="erp-input">
                     <input type="text" name="new_inhaber" placeholder="Ansprechpartner" class="erp-input">
                     <input type="text" name="new_adresse" placeholder="Straße & Nr." class="erp-input">
                     <input type="text" name="new_plz_stadt" placeholder="PLZ / Stadt" class="erp-input">
                     <input type="text" name="new_steuer_id" placeholder="Steuer-Nr / USt-Id" class="erp-input">
                     <input type="email" name="new_email" placeholder="Email" class="erp-input">
                     <label style="display:flex; align-items:center; cursor:pointer;"><input type="checkbox" name="new_steuerfrei" value="1" style="margin-right:5px;"> Steuerbefreit?</label>
                 </div>
             </div>
             
             <div id="lieferOption" style="margin-top:15px; display:none;">
                 <label class="erp-label" style="cursor:pointer; color:#555;"><input type="checkbox" id="chkLiefer" onchange="document.getElementById('lieferDetails').style.display=this.checked?'block':'none'"> Abweichende Lieferadresse?</label>
                 <div id="lieferDetails" style="display:none; margin-top:10px; padding:15px; border:1px dashed #ccc; background:#f9f9f9;">
                     <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                         <input type="text" name="ship_name" placeholder="Firma / Name" class="erp-input">
                         <input type="text" name="ship_address" placeholder="Straße & Nr." class="erp-input">
                         <input type="text" name="ship_plz" placeholder="PLZ / Stadt" class="erp-input">
                     </div>
                 </div>
             </div>
        </div>
        
        <div id="paymentOptions" style="background:#fff; padding:20px; border:1px solid #ddd; margin-bottom:20px; border-left:5px solid #28a745;">
            <div style="display:flex; gap:20px;" class="flex-mobile-col">
                <div style="flex:1;"><label class="erp-label">Zahlungsart</label><select name="payment_method" class="erp-input"><option value="uberweisung">Überweisung (Offen)</option><option value="bar">Barzahlung (Bezahlt)</option><option value="karte">Kartenzahlung (Bezahlt)</option><option value="online">Online-Zahlung (Bezahlt)</option></select></div>
                <div style="flex:1; display:flex; align-items:center;"><label class="erp-label"><input type="checkbox" name="create_delivery" value="1" style="transform:scale(1.5); margin-right:10px;"> Auch Lieferschein erstellen?</label></div>
            </div>
        </div>
        
        <div class="table-responsive"><table class="erp-table" id="posTable"><thead><tr><th>Artikel</th><th>Menge</th><th>Einh.</th><th class="price-col">Preis</th><th class="price-col">MwSt</th><th class="price-col">Gesamt</th><th></th></tr></thead><tbody></tbody></table></div>
        <button type="button" class="erp-btn" style="margin-top:10px;" onclick="addPosition()">+ Position</button>
        
        <div class="price-col" style="text-align:right; margin-top:20px;">
            <div style="margin-bottom:10px;">
                <label style="font-weight:bold; margin-right:10px;">Versand (€): </label>
                <input type="number" id="versandInput" name="doc_shipping" value="<?php echo $d_ship; ?>" class="erp-input" style="width:100px; display:inline-block; text-align:right;" step="0.01" oninput="calc()">
            </div>
            <p id="mwstHint" style="display:none; color:orange; font-weight:bold;">Kleinunternehmer (§ 19 UStG)</p>
            <h3>Brutto: <span id="sumBrutto">0.00</span> €</h3>
        </div>
        
        <input type="hidden" name="save_doc" value="1"><button type="submit" class="erp-btn" style="width:100%; margin-top:20px;">Speichern</button>
    </form>
    <script>
        var preloadedItems = <?php echo $copy_data ? json_encode($copy_data['items']) : '[]'; ?>;
        function toggleFields() { 
            var t=document.getElementById('docType').value; var p=document.querySelectorAll('.price-col'); var o=document.getElementById('paymentOptions'); var l=document.getElementById('lieferOption'); var s=document.getElementById('shopField');
            if(t==='Lieferschein'){ p.forEach(e=>e.style.visibility='hidden'); o.style.display='none'; l.style.display='none'; s.style.visibility='hidden'; } 
            else if(t==='Rechnung'){ p.forEach(e=>e.style.visibility='visible'); o.style.display='block'; l.style.display='block'; s.style.visibility='visible'; } 
            else{ p.forEach(e=>e.style.visibility='visible'); o.style.display='none'; l.style.display='none'; s.style.visibility='hidden'; } 
        }
        document.getElementById('kundeSearch').addEventListener('input', function() { var v=this.value; var f=kundenListe.find(k=>k.name===v); if(f){ document.getElementById('kundeId').value=f.id; document.getElementById('newKundeDetails').style.display='none'; document.getElementById('kundeSteuerfrei').value=f.steuerfrei; }else{ document.getElementById('kundeId').value=''; document.getElementById('newKundeDetails').style.display='block'; } calc(); });
        function addPosition(d={}) {
            var tb=document.querySelector('#posTable tbody'); var r=document.createElement('tr'); var n=d.name||'', q=d.qty||1, p=d.price||0, m=d.mwst||19, u=d.unit||'Stk';
            if(globalKleinunternehmer == 1) m = 0; var mwstOptions = globalKleinunternehmer == 1 ? '<option value="0" selected>0%</option>' : `<option value="19" ${m==19?'selected':''}>19%</option><option value="7" ${m==7?'selected':''}>7%</option><option value="0" ${m==0?'selected':''}>0%</option>`;
            r.innerHTML=`<td><input type="text" name="items[name][]" class="erp-input" list="artList" value="${n}" onchange="checkArtikel(this)"></td><td><input type="number" name="items[qty][]" class="erp-input calc" value="${q}"></td><td><input type="text" name="items[unit][]" class="erp-input" value="${u}"></td><td class="price-col"><input type="number" name="items[price][]" class="erp-input calc" value="${p}"></td><td class="price-col"><select name="items[mwst][]" class="erp-input calc mwst">${mwstOptions}</select></td><td class="price-col"><span class="row-total">0.00</span></td><td>X</td>`;
            tb.appendChild(r); r.querySelectorAll('.calc').forEach(e=>e.addEventListener('input',calc)); toggleFields();
        }
        window.checkArtikel=function(e){ var f=artikelListe.find(a=>a.name===e.value); if(f){ var r=e.closest('tr'); r.querySelector('[name="items[price][]"]').value=f.price; r.querySelector('[name="items[unit][]"]').value=f.unit; if(globalKleinunternehmer == 1) { r.querySelector('.mwst').value = 0; } else { r.querySelector('.mwst').value=(document.getElementById('kundeSteuerfrei').value!='1')?f.mwst:0; } calc(); } }
        window.calc=function(){ var t=0; document.querySelectorAll('#posTable tbody tr').forEach(r=>{ var q=parseFloat(r.querySelector('[name="items[qty][]"]').value)||0; var p=parseFloat(r.querySelector('[name="items[price][]"]').value)||0; var m=parseInt(r.querySelector('.mwst').value)||0; var l=q*p*(1+m/100); r.querySelector('.row-total').innerText=l.toFixed(2); t+=l; }); var ship = parseFloat(document.getElementById('versandInput').value) || 0; t += ship; document.getElementById('sumBrutto').innerText=t.toFixed(2); if(globalKleinunternehmer == 1) document.getElementById('mwstHint').style.display = 'block'; }
        var dl=document.createElement('datalist'); dl.id='artList'; artikelListe.slice(0,20).forEach(a=>{ var o=document.createElement('option'); o.value=a.name; dl.appendChild(o); }); document.body.appendChild(dl);
        if(preloadedItems.length>0) { preloadedItems.forEach(i=>addPosition(i)); setTimeout(calc, 200); } else { addPosition(); }
    </script>
    <?php
}

function erp_save_document($data, $page_link) {
    $uid=get_current_user_id(); $kid=$data['kunde_id']; $kn=sanitize_text_field($data['kunde_name']);
    
    if(empty($kid)&&!empty($kn)){ 
        $kn_new = !empty($data['new_firma']) ? sanitize_text_field($data['new_firma']) : $kn; 
        $kid=wp_insert_post(array('post_title'=>$kn_new,'post_type'=>'erp_kunde','post_status'=>'publish','post_author'=>$uid)); 
        update_post_meta($kid,'firma_name',$kn_new); update_post_meta($kid,'adresse',sanitize_text_field($data['new_adresse'])); update_post_meta($kid,'plz_stadt',sanitize_text_field($data['new_plz_stadt'])); update_post_meta($kid,'inhaber',sanitize_text_field($data['new_inhaber'])); update_post_meta($kid,'steuernummer',sanitize_text_field($data['new_steuer_id'])); update_post_meta($kid,'email',sanitize_text_field($data['new_email'])); update_post_meta($kid,'steuerfrei',isset($data['new_steuerfrei'])?1:0); 
        $ck='erp_cnt_kd_'.$uid; $cn=get_option($ck,1000)+1; update_post_meta($kid,'kunden_nr',$cn); update_option($ck,$cn); 
    }
    
    $typ=$data['doc_type']; $did=wp_insert_post(array('post_title'=>"$typ - $kn",'post_type'=>'erp_dokument','post_status'=>'publish','post_author'=>$uid));
    $prefix = ($typ=='Kostenvoranschlag') ? 'KV' : strtoupper(substr($typ,0,2)); 
    $counter_key = 'erp_cnt_doc_'.$prefix.'_'.$uid; 
    $dn=get_option($counter_key, 1000)+1; update_option($counter_key, $dn); $doc_nr=$prefix.'-'.date('Y').'-'.$dn;

    $items=[]; $tot=0; for($i=0;$i<count($data['items']['name']);$i++){ if($data['items']['name'][$i]){ $q=$data['items']['qty'][$i]; $p=$data['items']['price'][$i]; $m=$data['items']['mwst'][$i]; $u=$data['items']['unit'][$i]; $items[]=['name'=>$data['items']['name'][$i],'qty'=>$q,'price'=>$p,'mwst'=>$m,'unit'=>$u]; $tot+=($q*$p)*(1+$m/100); } }
    
    $ship = isset($data['doc_shipping']) ? floatval($data['doc_shipping']) : 0;
    $tot += $ship;

    update_post_meta($did,'doc_type',$typ); update_post_meta($did,'doc_nr',$doc_nr); update_post_meta($did,'doc_kunde_id',$kid); update_post_meta($did,'doc_kunde_name',$kn); update_post_meta($did,'doc_items',$items); update_post_meta($did,'doc_total_gross',$tot); update_post_meta($did,'doc_bestell_nr',sanitize_text_field($data['bestell_nr'])); update_post_meta($did,'doc_shop_source',sanitize_text_field($data['shop_source']));
    update_post_meta($did,'doc_shipping',$ship);

    if(isset($data['payment_method'])) { update_post_meta($did,'payment_method',$data['payment_method']); if($data['payment_method'] != 'uberweisung') update_post_meta($did, 'doc_status', 'paid'); }
    if(isset($data['doc_date'])) update_post_meta($did,'doc_date',$data['doc_date']);
    if(isset($data['doc_delivery_date'])) update_post_meta($did,'doc_delivery_date',$data['doc_delivery_date']);
    if(!empty($data['ship_name'])) { $ship_info = ['name'=>$data['ship_name'], 'address'=>$data['ship_address'], 'plz'=>$data['ship_plz']]; update_post_meta($did, 'shipping_address', $ship_info); }
    
    if(isset($data['create_delivery'])&&$data['create_delivery']=='1'&&$typ=='Rechnung'){ 
        $lid=wp_insert_post(array('post_title'=>"Lieferschein - $kn",'post_type'=>'erp_dokument','post_status'=>'publish','post_author'=>$uid)); 
        $ck_li = 'erp_cnt_doc_LI_'.$uid; $dn2=get_option($ck_li,1000)+1; update_option($ck_li,$dn2); 
        update_post_meta($lid,'doc_type','Lieferschein'); update_post_meta($lid,'doc_nr','LI-'.date('Y').'-'.$dn2); update_post_meta($lid,'doc_kunde_name',$kn); update_post_meta($lid,'doc_items',$items); update_post_meta($lid,'doc_bestell_nr',sanitize_text_field($data['bestell_nr'])); 
        if(!empty($data['ship_name'])) update_post_meta($lid, 'shipping_address', $ship_info);
        if(isset($data['doc_delivery_date'])) update_post_meta($lid,'doc_delivery_date',$data['doc_delivery_date']);
        // REFERANS FATURA NO KAYDI
        update_post_meta($lid, 'ref_invoice_nr', $doc_nr);
    }
    echo "<script>window.location.href='$page_link';</script>";
}