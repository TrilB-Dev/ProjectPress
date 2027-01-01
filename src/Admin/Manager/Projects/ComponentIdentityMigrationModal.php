<?php
namespace ProjectPress\Admin\Manager\Projects;
if (!defined('ABSPATH')) { exit; }
final class ComponentIdentityMigrationModal {
    public static function render(): void {
        if (!current_user_can('manage_options')) { return; }
        $nonce = wp_create_nonce('projectpress_sbom_import');
        ?>
        <button type="button" class="btn btn-outline-secondary ms-2" data-bs-toggle="modal" data-bs-target="#pp-identity-migration">Identity Migration</button>
        <div class="modal fade" id="pp-identity-migration" tabindex="-1" aria-labelledby="pp-identity-title" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="pp-identity-title">Canonical Identity Migration</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><p>Preview existing npm and Composer identities before registering them. Conflicting components are never merged automatically.</p>
              <div id="pp-identity-summary" role="status" aria-live="polite"></div>
              <div id="pp-identity-conflicts" class="small"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-primary" id="pp-identity-preview">Preview</button><button type="button" class="btn btn-primary" id="pp-identity-apply" disabled>Register next 50</button></div>
          </div></div>
        </div>
        <script>
        (function(){
          const root=document.getElementById('pp-identity-migration'); if(!root || root.dataset.ready) return; root.dataset.ready='1';
          const summary=root.querySelector('#pp-identity-summary'), conflicts=root.querySelector('#pp-identity-conflicts');
          const preview=root.querySelector('#pp-identity-preview'), apply=root.querySelector('#pp-identity-apply');
          const ajax=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
          const nonce=<?php echo wp_json_encode($nonce); ?>;
          async function request(action,extra={}){
            const form=new URLSearchParams({action,nonce,...extra});
            const response=await fetch(ajax,{method:'POST',credentials:'same-origin',body:form});
            const json=await response.json(); if(!json.success) throw new Error(json.data?.message||'Request failed'); return json.data;
          }
          function render(data){
            const ready=Array.isArray(data.ready)?data.ready.length:Number(data.remaining_estimate||0);
            const blocked=Array.isArray(data.conflicts)?data.conflicts:[];
            summary.textContent='Ready: '+ready+' | Conflicts: '+blocked.length+(data.added!==undefined?' | Registered this batch: '+data.added:'');
            conflicts.replaceChildren();
            if(blocked.length){const title=document.createElement('p');title.textContent='Conflicts requiring manual review:';conflicts.append(title);
              const list=document.createElement('ul');blocked.slice(0,100).forEach(row=>{const item=document.createElement('li');item.textContent=String(row.ecosystem)+' / '+String(row.package_name);list.append(item)});conflicts.append(list);}
            apply.disabled=ready===0;
          }
          preview.addEventListener('click',async()=>{preview.disabled=true;summary.textContent='Checking identities...';try{render(await request('projectpress_sbom_identity_preview'))}catch(e){summary.textContent=e.message}finally{preview.disabled=false}});
          apply.addEventListener('click',async()=>{if(!window.confirm('Register up to 50 non-conflicting identities?'))return;apply.disabled=true;summary.textContent='Registering...';try{render(await request('projectpress_sbom_identity_apply',{confirm:'BACKFILL',limit:'50'}))}catch(e){summary.textContent=e.message}finally{preview.disabled=false}});
        })();
        </script>
        <?php
    }
}
