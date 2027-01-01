<?php
namespace ProjectPress\Admin\Manager\Projects;
if (!defined('ABSPATH')) { exit; }
final class ComponentVendorModal {
 public static function render(): void {
  if (!current_user_can('manage_options')) { return; }
  ?>
  <div class="modal fade" id="projectpress-component-vendors" tabindex="-1" aria-labelledby="pp-vendors-title" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="pp-vendors-title"><?php esc_html_e('Manage Component Vendors','projectpress'); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Name</th><th>Adapter</th><th>Type</th><th>Website</th><th>Enabled</th><th>Action</th></tr></thead><tbody id="pp-vendor-rows"></tbody></table></div>
  <hr><h6>Add or edit vendor</h6><form id="pp-vendor-form"><input type="hidden" name="id" value="0"><div class="row g-2">
  <div class="col-md-6"><label class="form-label" for="pp-vendor-name">Name</label><input required class="form-control" id="pp-vendor-name" name="name" maxlength="191"></div>
  <div class="col-md-6"><label class="form-label" for="pp-vendor-slug">Slug</label><input required class="form-control" id="pp-vendor-slug" name="slug" maxlength="100" pattern="[a-z0-9_-]+"></div>
  <div class="col-md-4"><label class="form-label" for="pp-vendor-adapter">Adapter</label><select class="form-select" id="pp-vendor-adapter" name="adapter"><option value="manual">Manual</option><option value="npm">npm</option><option value="packagist">Packagist</option><option value="wordpress">WordPress.org</option><option value="github">GitHub</option><option value="website">Website</option></select></div>
  <div class="col-md-4"><label class="form-label" for="pp-vendor-kind">Type</label><select class="form-select" id="pp-vendor-kind" name="kind"><option value="registry">Registry</option><option value="marketplace">Marketplace</option><option value="repository">Repository</option><option value="direct">Direct</option></select></div>
  <div class="col-md-4"><label class="form-label" for="pp-vendor-url">Website</label><input type="url" class="form-control" id="pp-vendor-url" name="website_url"></div>
  <div class="col-12"><label><input type="checkbox" name="enabled" value="1" checked> Enabled</label></div>
  </div><div class="mt-3"><button type="submit" class="btn btn-primary">Save Vendor</button><button type="reset" class="btn btn-outline-secondary ms-2">Clear</button></div></form><p class="small mt-2" id="pp-vendor-feedback" role="status" aria-live="polite"></p></div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
  <script>
  document.addEventListener('DOMContentLoaded',function(){
   const modal=document.getElementById('projectpress-component-vendors'),form=document.getElementById('pp-vendor-form'),rows=document.getElementById('pp-vendor-rows'),feedback=document.getElementById('pp-vendor-feedback');
   const cfg=window.ProjectPressSbomImport||{}; if(!modal||!form||!cfg.ajaxUrl||!cfg.nonce)return;
   const call=async(action,fields={})=>{const body=new FormData();body.set('action',action);body.set('nonce',cfg.nonce);Object.entries(fields).forEach(([k,v])=>body.set(k,v));const response=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body});const data=await response.json();if(!response.ok||!data.success)throw Error(data.data?.message||'Request failed');return data.data;};
   const cell=(tr,value)=>{const td=document.createElement('td');td.textContent=String(value??'');tr.append(td);return td;};
   const load=async()=>{try{const data=await call('projectpress_sbom_vendors_list');rows.replaceChildren();(data.vendors||[]).forEach(v=>{const tr=document.createElement('tr');cell(tr,v.name);cell(tr,v.adapter);cell(tr,v.kind);cell(tr,v.website_url);cell(tr,Number(v.enabled)?'Yes':'No');const td=document.createElement('td'),edit=document.createElement('button');edit.type='button';edit.className='btn btn-sm btn-outline-primary';edit.textContent='Edit';edit.addEventListener('click',()=>{['id','name','slug','adapter','kind','website_url'].forEach(k=>{form.elements[k].value=v[k]??'';});form.elements.enabled.checked=Number(v.enabled)===1;form.elements.name.focus();});td.append(edit);tr.append(td);rows.append(tr);});}catch(e){feedback.textContent=e.message;}};
   modal.addEventListener('show.bs.modal',load);
   form.addEventListener('submit',async(e)=>{e.preventDefault();const button=form.querySelector('[type=submit]');button.disabled=true;try{const data=Object.fromEntries(new FormData(form));data.enabled=form.elements.enabled.checked?'1':'0';await call('projectpress_sbom_vendors_save',data);feedback.textContent='Vendor saved.';form.reset();form.elements.id.value='0';await load();}catch(err){feedback.textContent=err.message;}finally{button.disabled=false;}});
   const launch=document.createElement('button');launch.type='button';launch.className='btn btn-outline-secondary ms-2';launch.textContent='Manage Vendors';launch.addEventListener('click',()=>{if(window.bootstrap?.Modal)window.bootstrap.Modal.getOrCreateInstance(modal).show();});const heading=document.querySelector('h1, .page-title, .component-library-header');if(heading)heading.insertAdjacentElement('afterend',launch);
  });
  </script>
  <?php
 }
}
