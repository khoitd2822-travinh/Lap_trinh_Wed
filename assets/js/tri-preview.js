(() => {
'use strict';
// Dữ liệu chỉ dùng để minh họa tại một máy, không gửi ra ngoài.
const root = document.querySelector('#tri-demo');
const $ = selector => root.querySelector(selector);
const esc = value => String(value).replace(/[&<>"']/g, c => ({
  '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
}[c]));
const money = n => n.toLocaleString('vi-VN')+' ₫';
const pad = n => String(n).padStart(2,'0');
const dateInput = d => [d.getFullYear(), pad(d.getMonth()+1), pad(d.getDate())].join('-');
const stamp = s => {
  const d=new Date(s);
  return pad(d.getHours())+':'+pad(d.getMinutes())+' · '+d.toLocaleDateString('vi-VN');
};
const labels = {free:'Trống',reserved:'Đã đặt',busy:'Đang phục vụ',closed:'Tạm ngưng',
  waiting:'Chờ bếp',cooking:'Đang chế biến',ready:'Chờ thanh toán',paid:'Đã thanh toán',cancel:'Đã hủy'};
const pages = {tables:'Sơ đồ bàn',bookings:'Đặt bàn',kitchen:'Bếp',cash:'Thu ngân',history:'Lịch sử'};
const paths = {
  tables:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
  bookings:'M4 5h16v16H4z M8 3v4 M16 3v4 M4 10h16 M8 15l2 2 5-4',
  kitchen:'M6 16v-3a5 5 0 0 1 0-10q2 0 3 1a5 5 0 0 1 7 0 5 5 0 1 1 2 9v3z M6 16v5h12v-5 M10 16v-5 M14 16v-5',
  cash:'M3 4h17v4H6a3 3 0 0 1-3-3v13q0 2 2 2h16V8h-1 M21 12h-6v4h6',
  history:'M3 11a9 9 0 1 1 2 7 M3 5v6h6 M12 7v5l4 2',
  free:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M8 12l3 3 5-6',
  closed:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M10 9v6 M14 9v6',
  busy:'M4 3v6q3 3 6 0V3 M7 3v18 M19 3q-5 4-5 11h5 M19 3v18',
  edit:'M4 16L17 3l4 4-13 13-5 1z M14 6l4 4',
  plus:'M12 4v16M4 12h16',close:'M5 5l14 14M19 5L5 19',
  seat:'M7 11V5q0-2 2-2h6q2 0 2 2v6 M4 11h16v5H4z M6 16v5 M18 16v5',
  pin:'M12 22s8-8 8-13a8 8 0 0 0-16 0c0 5 8 13 8 13 M15 9a3 3 0 1 1-6 0 3 3 0 1 1 6 0'
};
const icon = (id,size=18) => `<svg aria-hidden="true" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${paths[id]}"/></svg>`;
const dishes = [
  ['Gỏi cuốn tôm thịt',55000],['Cơm gà Hội An',78000],['Cá kho tộ',115000],
  ['Rau muống xào tỏi',45000],['Canh chua cá lóc',98000],['Trà sen',25000]
];
const total = items => items.reduce((sum,n,i)=>sum+n*dishes[i][1],0);
function sample(){
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate()+1);
  const tables=[4,6,2,8,4,6,4,2].map((seats,i)=>({
    id:i+1,name:'Bàn '+pad(i+1),area:i<2||i===4||i===5?'Sân vườn':'Tầng 1',seats,closed:i===3
  }));
  const bookings=[{id:1,table:3,guest:'Minh Anh',phone:'0900000000',count:2,time:dateInput(tomorrow)+'T18:30'}];
  const orders=[[2,'waiting'],[5,'cooking'],[7,'ready'],[8,'paid']].map(([id,status],i)=>({
    id:101+i,table:id,name:tables[id-1].name,area:tables[id-1].area,status,
    items:[1,2-i%2,0,i%2,0,2],note:i===0?'Ít cay, trà không đá.':'',
    created:Date.now()-(i+1)*900000,paid:i===3?Date.now()-300000:null
  }));
  return {tables,bookings,orders,nextTable:9,nextBooking:2,nextOrder:105};
}
const storageKey='huongviet.tri.preview.v1';
let data;
try { data=JSON.parse(sessionStorage.getItem(storageKey)) } catch {}
if(!data) data=sample();
let area='', filter='', page='tables', timer;
const table = id => data.tables.find(t=>t.id===id);
const booking = id => data.bookings.find(b=>b.table===id);
const openOrder = id => data.orders.find(o=>o.table===id && o.status!=='paid');
const state = t => t.closed?'closed':openOrder(t.id)?'busy':booking(t.id)?'reserved':'free';
const badge = key => `<span class="status ${key}">${labels[key]}</span>`;
const btn = (action,title,id=0,css='') => `<button type="button" class="${css}" data-action="${action}" data-id="${id}">${title}</button>`;
const actions = text => '<div class="actions">'+text+'</div>';
const empty = (title,desc) => `<div class="empty"><h2>${title}</h2><p>${desc}</p></div>`;
const title = (a,b,buttons='') => `<div class="tri-row title"><div><h1>${a}</h1><p>${b}</p></div>${actions(buttons)}</div>`;
const modal=$('#modal');
function save(message,target=page){
  modal.close();
  try { sessionStorage.setItem(storageKey,JSON.stringify(data)) } catch {}
  if(target!==page) location.hash=target;
  render();
  $('#toast').textContent=message;
  clearTimeout(timer); timer=setTimeout(()=>$('#toast').textContent='',3000);
}
function render(){
  page=Object.hasOwn(pages,location.hash.slice(1))?location.hash.slice(1):'tables';
  const counts={kitchen:data.orders.filter(o=>['waiting','cooking'].includes(o.status)).length,
    cash:data.orders.filter(o=>o.status==='ready').length};
  $('#nav').innerHTML=Object.entries(pages).map(([k,label])=>
    `<a href="#${k}" ${page===k?'class="current" aria-current="page"':''}>${icon(k)}${label}${counts[k]?'<b>'+counts[k]+'</b>':''}</a>`).join('');
  $('#app').innerHTML=page==='tables'?floorPlan():page==='bookings'?reservations():tickets();
}
function floorPlan(){
  const areas=[...new Set(data.tables.map(t=>t.area))];
  if(!areas.includes(area)) area='';
  const list=data.tables.filter(t=>!area||t.area===area);
  const states=['free','reserved','busy','closed'];
  const stats=states.map(k=>`<div class="stat ${k}"><div class="symbol">${icon(k==='reserved'?'bookings':k,24)}</div>
    <div><strong>${list.filter(t=>state(t)===k).length}</strong><span>${labels[k]}</span></div></div>`).join('');
  const chips=['',...areas].map((name,i)=>btn('area',esc(name||'Tất cả khu vực'),i,area===name?'active':'')).join('');
  const visible=list.filter(t=>!filter||state(t)===filter);
  return title('Sơ đồ bàn',list.length+' bàn · '+list.reduce((s,t)=>s+t.seats,0)+' chỗ ngồi · '+esc(area||'Toàn nhà hàng'),
    btn('edit',icon('plus')+'Thêm bàn')+btn('book',icon('bookings')+'Đặt bàn',0,'primary'))+
    `<div class="stats">${stats}</div><div class="tri-row filters"><div class="chips">${chips}</div>
    <select id="filter" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option>${states.map(k=>`<option value="${k}" ${k===filter?'selected':''}>${labels[k]}</option>`).join('')}</select></div>
    <div class="tri-grid">${visible.map(card).join('')||empty('Không tìm thấy bàn','Hãy đổi bộ lọc hoặc thêm bàn mới.')}</div>`;
}
function plan(t){
  // Tối đa 8 ghế minh họa. Sức chứa chính xác nằm ở dòng bên dưới.
  let chairs='';
  for(let i=0;i<Math.min(8,t.seats);i++){
    const n=i%2?Math.floor(Math.min(8,t.seats)/2):Math.ceil(Math.min(8,t.seats)/2);
    const x=80+(Math.floor(i/2)-(n-1)/2)*29;
    chairs+=`<rect x="${x-11}" y="${i%2?71:2}" width="22" height="17" rx="6" fill="var(--seat)"/>`;
  }
  return `<div class="plan ${t.name.length>9?'long':''}"><svg aria-hidden="true" width="160" height="90" viewBox="0 0 160 90">${chairs}
    <rect x="16" y="14" width="128" height="62" rx="15" fill="var(--bg)" stroke="var(--seat)" stroke-width="2"/></svg><b>${esc(t.name)}</b></div>`;
}
function card(t){
  const k=state(t), b=booking(t.id),o=openOrder(t.id);
  const detail=b?esc(b.guest)+' · '+stamp(b.time):o?'Đơn #'+o.id+' · '+labels[o.status]:t.closed?'Tạm ngưng đón khách':'Sẵn sàng đón khách';
  const links={
    free:btn('book','Đặt bàn',t.id)+btn('order','Tạo đơn',t.id,'primary'),
    busy:btn('showOrder',o?.status==='ready'?'Đến thu ngân':'Xem ở bếp',t.id),
    reserved:btn('rebook','Đổi lịch',t.id)+btn('order','Nhận bàn',t.id,'primary'),
    closed:btn('open','Mở lại bàn',t.id)
  };
  return `<article class="${k}"><div class="tri-row">${badge(k)}<button type="button" class="icon" data-action="edit" data-id="${t.id}" aria-label="Sửa ${esc(t.name)}">${icon('edit')}</button></div>
    ${plan(t)}<div class="meta">${icon('pin',15)}${esc(t.area)} &nbsp;·&nbsp; ${icon('seat',15)}${t.seats} ghế</div>
    <div class="detail">${detail}</div>${actions(links[k])}</article>`;
}
function reservations(){
  const cards=[...data.bookings].sort((a,b)=>a.time.localeCompare(b.time)).map(b=>{
    const t=table(b.table);
    return `<article><div class="tri-row"><h3>${esc(t.name)}</h3>${badge('reserved')}</div>
      <p>${esc(t.area)} · ${stamp(b.time)}</p><div><strong>${esc(b.guest)}</strong> · ${b.count} khách<p>${esc(b.phone)}</p></div>
      ${actions(btn('cancel','Hủy',t.id,'danger')+btn('rebook','Đổi lịch',t.id)+btn('order','Nhận bàn',t.id,'primary'))}</article>`;
  });
  return title('Lịch đặt bàn','Mỗi bàn giữ một lượt đặt cho đến khi khách nhận bàn hoặc hủy.',btn('book',icon('plus')+'Đặt bàn',0,'primary'))+
    '<div class="tri-grid list">'+(cards.join('')||empty('Chưa có lịch đặt','Chọn Đặt bàn để tạo lịch mới.'))+'</div>';
}
function lines(items){
  return items.map((n,i)=>n?`<div class="line"><span>${n} × ${dishes[i][0]}</span><span>${money(n*dishes[i][1])}</span></div>`:'').join('');
}
function receipt(o){
  return `<div class="ticket"><h3>${esc(root.dataset.restaurant)} · Đơn #${o.id}</h3><p>${esc(o.name)} · ${esc(o.area)}</p><p>${stamp(o.paid)}</p>
    ${lines(o.items)}<div class="tri-row total">Tổng cộng <span>${money(total(o.items))}</span></div>
    <p>Đã thanh toán · Hóa đơn mô phỏng</p></div>`;
}
function tickets(){
  const [heading,desc,states]={
    kitchen:['Bếp','Nhận đơn và báo hoàn thành khi đã làm xong tất cả món.',['waiting','cooking']],
    cash:['Thu ngân','Xác nhận sau khi đã nhận tiền của khách.',['ready']],
    history:['Lịch sử đơn','Xem và in lại các hóa đơn đã thanh toán.',['paid']]
  }[page];
  const entries=data.orders.filter(o=>states.includes(o.status)).sort((a,b)=>page==='history'?b.paid-a.paid:a.created-b.created);
  const cards=entries.map(o=>{
    const [action,label]={waiting:['start','Bắt đầu chế biến'],cooking:['finish','Hoàn thành món'],ready:['pay','Xác nhận thanh toán'],paid:['receipt','Xem hóa đơn']}[o.status];
    return `<article class="ticket"><div class="tri-row"><h3>Đơn #${o.id}</h3>${badge(o.status)}</div>
      <div><strong>${esc(o.name)} · ${esc(o.area)}</strong><p>${stamp(o.paid||o.created)}</p></div>
      <div>${lines(o.items)}${o.note?'<div class="note">'+esc(o.note)+'</div>':''}</div>
      <div class="tri-row total">Tổng tiền <span>${money(total(o.items))}</span></div>${actions(btn(action,label,o.id,'primary'))}</article>`;
  });
  return title(heading,desc,btn('back','Sơ đồ bàn'))+'<div class="tri-grid list">'+(cards.join('')||empty('Không có đơn',page==='kitchen'?'Tạo đơn từ một bàn trống.':page==='cash'?'Đơn hoàn thành ở bếp sẽ hiện tại đây.':'Hóa đơn đã thanh toán sẽ hiện tại đây.'))+'</div>';
}

// Một hộp thoại chung cho các biểu mẫu và bước xác nhận.
function dialog(heading,body,submit,onSubmit,extra=''){
  modal.innerHTML=`<div class="tri-row top"><h2 id="heading">${heading}</h2>
    <button type="button" class="icon" data-action="close" aria-label="Đóng">${icon('close')}</button></div>
    <form>${body}<p class="error" role="alert"></p><div class="actions">${extra}${btn('close','Đóng')}<button class="primary">${submit}</button></div></form>`;
  modal.querySelector('form').onsubmit=e=>{
    e.preventDefault();
    const error=onSubmit(Object.fromEntries(new FormData(e.target)));
    if(error) modal.querySelector('.error').textContent=error;
  };
  if(!modal.open) modal.showModal();
}
function edit(t){
  const locked=t&&(booking(t.id)||openOrder(t.id));
  const extra=t&&!locked?btn('remove','Xóa bàn',t.id,'danger'):'';
  dialog(t?'Thông tin bàn':'Thêm bàn',`<div class="fields">
    <label>Tên bàn<input name="name" required maxlength="18" value="${esc(t?.name||'')}" placeholder="Bàn 09"></label>
    <label>Khu vực<input name="area" required maxlength="40" list="areas" value="${esc(t?.area||area)}" placeholder="Tầng 2"></label>
    <datalist id="areas">${[...new Set(data.tables.map(v=>v.area))].map(n=>'<option value="'+esc(n)+'"></option>').join('')}</datalist>
    <label>Số ghế<input type="number" name="seats" required min="1" max="100" value="${t?.seats||4}"></label>
    <label>Trạng thái<select name="status" ${locked?'disabled':''}>${(locked?[state(t)]:['free','closed']).map(k=>`<option value="${k}" ${t&&state(t)===k?'selected':''}>${labels[k]}</option>`).join('')}</select></label></div>
    ${locked?'<p class="note">Bàn có lịch hoặc đơn đang mở. Chỉ có thể sửa thông tin sau khi kết thúc lượt phục vụ hoặc hủy lịch.</p>':''}`,
    locked?'Đã hiểu':'Lưu bàn',f=>{
      if(locked){modal.close();return;}
      const name=f.name.trim(), room=f.area.trim();
      if(!name||!room) return 'Hãy nhập tên bàn và khu vực.';
      const norm=s=>s.normalize('NFC').toLocaleLowerCase('vi');
      if(data.tables.some(v=>v!==t&&norm(v.name)===norm(name)&&norm(v.area)===norm(room))) return 'Tên bàn đã có trong khu vực này.';
      const row={name,area:room,seats:Number(f.seats),closed:f.status==='closed'};
      if(t) Object.assign(t,row); else data.tables.push({...row,id:data.nextTable++});
      if(area) area=room;
      filter='';
      save('Đã lưu '+name);
    },extra);
  if(locked) modal.querySelectorAll('input').forEach(i=>i.disabled=true);
}
function reserve(t,old){
  const available=data.tables.filter(v=>state(v)==='free'||(old&&v===t));
  if(!available.length) return dialog('Đã hết bàn','<p>Hãy mở lại bàn hoặc thêm bàn mới.</p>','Về sơ đồ',()=>{modal.close();location.hash='tables'});
  const target=t||available.find(v=>v.area===area)||available[0];
  const nextDay=new Date();
  nextDay.setDate(nextDay.getDate()+1);
  dialog(old?'Đổi lịch đặt':'Đặt bàn',`<div class="fields">
    <label class="wide">Bàn và khu vực<select name="table">${available.map(v=>`<option value="${v.id}" ${v===target?'selected':''}>${esc(v.name)} · ${esc(v.area)} · ${v.seats} ghế</option>`).join('')}</select></label>
    <label>Tên khách<input name="guest" required maxlength="50" placeholder="Khách mẫu" value="${esc(old?.guest||'')}"></label>
    <label>Điện thoại mẫu<input type="tel" name="phone" required pattern="0[0-9]{9}" title="10 chữ số, bắt đầu bằng 0" placeholder="0900000000" value="${esc(old?.phone||'')}"></label>
    <label>Ngày đến<input type="date" name="date" required min="${dateInput(new Date())}" value="${old?.time.slice(0,10)||dateInput(nextDay)}"></label>
    <label>Giờ đến<input type="time" name="hour" required value="${old?.time.slice(11)||'19:00'}"></label>
    <label class="wide">Số khách<input type="number" name="count" min="1" max="100" required value="${old?.count||Math.min(target.seats,2)}"></label></div>
    <p class="note">Bản mẫu giữ bàn ngay khi lưu. Dùng thông tin giả để thử.</p>`,old?'Lưu thay đổi':'Xác nhận đặt',f=>{
      const time=f.date+'T'+f.hour, selected=table(Number(f.table));
      if(!f.guest.trim()) return 'Vui lòng nhập tên khách.';
      if(!(new Date(time).getTime()>Date.now())) return 'Hãy chọn thời gian trong tương lai.';
      if(Number(f.count)>selected.seats) return 'Số khách vượt quá số ghế. Hãy chọn bàn lớn hơn.';
      const b={table:selected.id,time,count:Number(f.count),guest:f.guest.trim(),phone:f.phone};
      if(old) Object.assign(old,b); else data.bookings.push({...b,id:data.nextBooking++});
      save('Đã lưu lịch cho '+selected.name,'bookings');
    },old?btn('cancel','Hủy lịch',t.id,'danger'):'');
}
function order(t){
  const items=dishes.map(()=>0);
  dialog('Tạo đơn · '+esc(t.name),`<p>${esc(t.area)} · ${booking(t.id)?esc(booking(t.id).guest):'Khách tại quán'}</p>
    ${dishes.map(([name,price],i)=>`<div class="menu-line"><div>${name}<br><small>${money(price)}</small></div>
    <div class="qty"><button type="button" data-step="-1" data-index="${i}" aria-label="Giảm ${name}">−</button><output id="q${i}">0</output>
    <button type="button" data-step="1" data-index="${i}" aria-label="Tăng ${name}">+</button></div></div>`).join('')}
    <div class="tri-row total">Tổng tiền <span id="sum">0 ₫</span></div>
    <label>Ghi chú cho bếp<textarea name="note" rows="2" maxlength="180" placeholder="Ví dụ: ít cay"></textarea></label>`,'Gửi bếp',f=>{
      if(!total(items)) return 'Chọn ít nhất một món trước khi gửi bếp.';
      const id=data.nextOrder++;
      filter='';
      data.orders.push({id,table:t.id,name:t.name,area:t.area,items,note:f.note.trim(),status:'waiting',created:Date.now()});
      data.bookings=data.bookings.filter(b=>b.table!==t.id);
      save('Đã gửi đơn #'+id+' đến bếp','kitchen');
    });
  modal.querySelectorAll('[data-step]').forEach(button=>button.onclick=()=>{
    const i=Number(button.dataset.index);
    items[i]=Math.max(0,Math.min(99,items[i]+Number(button.dataset.step)));
    $('#q'+i).textContent=items[i];
    $('#sum').textContent=money(total(items));
    modal.querySelector('.error').textContent='';
  });
}
function showReceipt(o){
  dialog('Hóa đơn',receipt(o),'In hóa đơn',()=>{
    $('#paper').innerHTML=receipt(o);
    modal.close();
    window.print();
    $('#paper').innerHTML='';
  });
}
root.addEventListener('click',e=>{
  const button=e.target.closest('[data-action]');
  if(!button) return;
  const id=Number(button.dataset.id), t=table(id), o=data.orders.find(v=>v.id===id);
  switch(button.dataset.action){
    case 'close': modal.close();break;
    case 'back': location.hash='tables';break;
    case 'area': area=['',...new Set(data.tables.map(v=>v.area))][id];render();break;
    case 'edit': edit(t);break;
    case 'remove':
      if(t&&!booking(id)&&!openOrder(id)) dialog('Xóa bàn?',`<p>${esc(t.name)} · ${esc(t.area)} sẽ bị xóa khỏi sơ đồ.</p>`,'Xóa bàn',()=>{
        data.tables=data.tables.filter(v=>v.id!==id);save('Đã xóa bàn');
      });
      break;
    case 'open': t.closed=false;filter='';save('Bàn đã sẵn sàng');break;
    case 'book': reserve(t);break;
    case 'rebook': reserve(t,booking(id));break;
    case 'cancel':
      dialog('Hủy lịch đặt?',`<p>${esc(t.name)} · ${esc(booking(id).guest)} · ${stamp(booking(id).time)}</p>`,'Hủy lịch',()=>{
        data.bookings=data.bookings.filter(b=>b.table!==id);filter='';save('Đã hủy lịch');
      });break;
    case 'order': order(t);break;
    case 'showOrder': location.hash=openOrder(id).status==='ready'?'cash':'kitchen';break;
    case 'start': if(o.status==='waiting'){o.status='cooking';save('Bếp đã nhận đơn #'+id)}break;
    case 'finish': if(o.status==='cooking'){o.status='ready';save('Đã chuyển đơn #'+id+' sang thu ngân')}break;
    case 'pay':
      if(o.status!=='ready') break;
      dialog('Thanh toán đơn #'+id,`<p>${esc(o.name)} · ${esc(o.area)}</p><div class="tri-row total">Cần thu <span>${money(total(o.items))}</span></div>
        <p>Chỉ xác nhận khi đã nhận đủ tiền. Bàn sẽ trở về trạng thái trống.</p>`,'Đã nhận đủ tiền',()=>{
          o.status='paid';o.paid=Date.now();filter='';save('Đã thanh toán đơn #'+id);showReceipt(o);
        });break;
    case 'receipt': if(o.status==='paid') showReceipt(o);break;
  }
});
root.addEventListener('change',e=>{if(e.target.id==='filter'){filter=e.target.value;render()}});
$('#reset').onclick=()=>dialog('Đặt lại dữ liệu mẫu?','<p>Các thay đổi trong bản mẫu ở thẻ này sẽ bị xóa.</p>','Đặt lại',()=>{
  area='';filter='';data=sample();save('Đã khôi phục dữ liệu mẫu','tables');
});
window.addEventListener('hashchange',()=>{modal.close();render();window.scrollTo(0,0)});
render();
})();
