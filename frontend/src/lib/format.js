export const money = value => value == null ? 'Не определено' : new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 2 }).format(Number(value));
export const date = value => new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: 'long', year: 'numeric' }).format(new Date(value));
export const recipients = {self:'За себя',child:'За ребёнка',spouse:'За супруга / супругу',parent:'За родителя',sibling:'За брата / сестру',ward:'За подопечного',former_ward:'За бывшего подопечного',other:'За другое лицо',organization:'Организации'};
export const statuses = {eligible:'Предварительно соответствует',ineligible:'Не соответствует условиям',insufficient_data:'Недостаточно данных',needs_review:'Требуется проверка'};
export const icons = {education:'mortarboard',treatment:'heart-pulse',expensive_treatment:'hospital',medicines:'capsule',dms:'shield-plus',fitness:'activity',charity:'suit-heart',pension_insurance:'umbrella',life_insurance:'shield-check'};
export function errorText(error) {
  if (error.response?.data?.errors) return [...new Set(Object.values(error.response.data.errors).flat())].join(' ');
  const status=error.response?.status;
  if(status===419) return 'Сессия обновилась. Повторите действие.';
  if(status===429) return 'Слишком много запросов. Повторите через минуту.';
  if(status===401) return 'Для этого действия нужно войти.';
  if(status===403) return 'Нет доступа к этим данным.';
  if(status===404) return 'Запись не найдена.';
  if(status>=500) return 'Сервис временно недоступен. Повторите попытку.';
  return error.response?.data?.message || error.message || 'Не удалось связаться с сервером.';
}
export function matches(context, conditions = {}) {
  return Object.entries(conditions).every(([path, expected]) => {
    const actual=path.split('.').reduce((o,k)=>o?.[k],context);
    if(expected && !Array.isArray(expected) && typeof expected==='object' && 'gte' in expected) return actual!=null && actual>=expected.gte;
    return (Array.isArray(expected)?expected:[expected]).includes(actual);
  });
}
export function normalizedAmount(value) {
  const s=String(value??'').replace(/[\s\u00a0]/g,'').replace(',','.');
  if (!/^\d{1,10}(\.\d{1,2})?$/.test(s)) return null;
  const [whole,part='']=s.split('.');return `${BigInt(whole)}.${part.padEnd(2,'0')}`;
}
export function totalAmounts(items) {
  const sum=items.reduce((n,e)=>{const s=normalizedAmount(e.amount);return n+(s?BigInt(s.replace('.','')):0n);},0n);
  return `${sum/100n}.${String(sum%100n).padStart(2,'0')}`;
}
