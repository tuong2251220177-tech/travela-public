document.addEventListener('DOMContentLoaded',()=>{
 const form=document.querySelector('.updateUser'); if(!form)return;
 const status=document.createElement('p');status.setAttribute('role','status');form.append(status);
 form.addEventListener('submit',async event=>{
  event.preventDefault();const button=form.querySelector('[type="submit"]');if(button.disabled)return;
  form.querySelectorAll('.profile-error').forEach(el=>el.remove());form.querySelectorAll('[aria-invalid]').forEach(el=>el.removeAttribute('aria-invalid'));
  button.disabled=true;status.dataset.state='loading';status.textContent='Đang lưu…';
  try {
   const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});
   if(response.status===419){status.dataset.state='error';status.textContent='Phiên đã hết hạn. Vui lòng tải lại trang.';return;}
   const data=await response.json();
   status.dataset.state='error';
   if(response.ok&&data.success){status.dataset.state='success';status.textContent=data.message;form.elements.currentPassword.value='';form.dispatchEvent(new Event('profile:saved'));}
   else if(data.errors){status.textContent='Vui lòng kiểm tra thông tin bên dưới.';Object.entries(data.errors).forEach(([key,errors])=>{const input=form.elements[key];if(!input)return;const text=document.createElement('p');text.className='profile-error';text.id='error-'+key;text.textContent=errors[0];input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',text.id);input.insertAdjacentElement('afterend',text);});form.querySelector('[aria-invalid]')?.focus();}
   else status.textContent='Chưa lưu được thông tin. Vui lòng thử lại.';
  }catch{status.dataset.state='error';status.textContent='Không kết nối được máy chủ. Thông tin đã nhập vẫn được giữ lại.';}finally{button.disabled=false;}
 });
});
