/* LapFlow — SweetAlert2 Validation v4 */
const LF = {
  toast(icon, title, timer=3500) {
    Swal.fire({ toast:true, position:'top-end', icon, title,
      showConfirmButton:false, timer, timerProgressBar:true });
  },
  error(msg, title='Validation Error') {
    return Swal.fire({ icon:'error', title, text:msg, confirmButtonColor:'#f59e0b' });
  },
  confirm(title='Delete this record?', text='This action cannot be undone.') {
    return Swal.fire({ title, text, icon:'warning', showCancelButton:true,
      confirmButtonColor:'#ef4444', cancelButtonColor:'#64748b',
      confirmButtonText:'<i class="bi bi-trash3"></i> Yes, delete!',
      cancelButtonText:'Cancel', reverseButtons:true });
  },
  editConfirm(title='Save changes?', text='This will update the record.') {
    return Swal.fire({ title, text, icon:'question', showCancelButton:true,
      confirmButtonColor:'#f59e0b', cancelButtonColor:'#64748b',
      confirmButtonText:'<i class="bi bi-check-lg"></i> Yes, update!',
      cancelButtonText:'Cancel', reverseButtons:true });
  }
};

function isPhone(v){ return /^\d{10}$/.test(v.replace(/[\s\-]/g,'')); }
function isPhoneLength(v){ return v.replace(/[\s\-]/g,'').length; }
function isEmail(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }
function isTextOnly(v){ return /^[a-zA-Z\s]+$/.test(v); }

document.addEventListener('DOMContentLoaded', function () {
  // Toast from URL ?msg=
  const msgs = {
    created:  {icon:'success', title:'✓ Record created successfully!'},
    updated:  {icon:'success', title:'✓ Record updated successfully!'},
    deleted:  {icon:'info',    title:'🗑 Record deleted.'},
    adjusted: {icon:'success', title:'✓ Stock adjusted!'},
    error:    {icon:'error',   title:'✗ Something went wrong.'},
    access_denied:{icon:'error',title:'🔒 Admin access required.'}
  };
  const p = new URLSearchParams(window.location.search).get('msg');
  if (p && msgs[p]) LF.toast(msgs[p].icon, msgs[p].title);

  // Wire delete links
  document.querySelectorAll('a[data-confirm]').forEach(function(link){
    link.addEventListener('click', function(e){
      e.preventDefault();
      const href  = this.href;
      const title = this.dataset.confirm     || 'Delete this record?';
      const text  = this.dataset.confirmText || 'This action cannot be undone.';
      LF.confirm(title, text).then(function(r){ if(r.isConfirmed) window.location.href=href; });
    });
  });

  // Real-time phone digit restriction: block non-numeric input on phone fields
  document.querySelectorAll('input[name="mobile"],input[name="alt_mobile"],input[name="phone_no"]').forEach(function(el){
    el.addEventListener('input', function(){
      this.value = this.value.replace(/\D/g,'');
      if(this.value.length > 10) this.value = this.value.slice(0,10);
    });
  });

  // Real-time text-only restriction for contact_person
  document.querySelectorAll('input[name="contact_person"]').forEach(function(el){
    el.addEventListener('input', function(){
      this.value = this.value.replace(/[^a-zA-Z\s]/g,'');
    });
  });
});

function lfMarkInvalid(name){
  const el = document.querySelector('[name="'+name+'"]');
  if(!el) return;
  el.style.borderColor='#ef4444';
  el.style.boxShadow='0 0 0 3px rgba(239,68,68,.15)';
  el.addEventListener('input',function(){ el.style.borderColor=''; el.style.boxShadow=''; },{once:true});
}

function lfValidateForm(formId, rules, opts){
  const form = document.getElementById(formId);
  if(!form) return;
  form.addEventListener('submit', function(e){
    for(const rule of rules){
      const el  = form.querySelector('[name="'+rule.name+'"]');
      if(!el) continue;
      const val = el.value.trim();
      if(rule.required && !val){
        e.preventDefault(); lfMarkInvalid(rule.name);
        LF.error(rule.label+' is required.'); el.focus(); return;
      }
      if(val && rule.phone){
        const digits = val.replace(/[\s\-]/g,'');
        if(digits.length < 10){
          e.preventDefault(); lfMarkInvalid(rule.name);
          LF.error(rule.label+' must be exactly 10 digits. You entered '+digits.length+' digit'+(digits.length===1?'':'s')+'.'); el.focus(); return;
        } else if(digits.length > 10){
          e.preventDefault(); lfMarkInvalid(rule.name);
          LF.error(rule.label+' must be exactly 10 digits. You entered '+digits.length+' digits (too many).'); el.focus(); return;
        } else if(!/^\d{10}$/.test(digits)){
          e.preventDefault(); lfMarkInvalid(rule.name);
          LF.error(rule.label+' must contain digits only (no spaces, dashes or letters).'); el.focus(); return;
        }
      }
      if(val && rule.email && !isEmail(val)){
        e.preventDefault(); lfMarkInvalid(rule.name);
        LF.error(rule.label+' must be a valid email address.'); el.focus(); return;
      }
      if(val && rule.textOnly && !isTextOnly(val)){
        e.preventDefault(); lfMarkInvalid(rule.name);
        LF.error(rule.label+' must contain only letters and spaces — no numbers or special characters allowed.'); el.focus(); return;
      }
      if(rule.positive){ const n=parseFloat(val); if(isNaN(n)||n<=0){ e.preventDefault(); lfMarkInvalid(rule.name); LF.error(rule.label+' must be > 0.'); el.focus(); return; } }
    }
    if(opts && opts.confirmEdit){
      e.preventDefault();
      LF.editConfirm(opts.confirmTitle||'Save changes?', opts.confirmText||'This will update the record.').then(function(r){
        if(r.isConfirmed) form.submit();
      });
    }
  });
}
