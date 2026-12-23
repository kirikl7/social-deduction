import {defineStore} from 'pinia';
import {api} from '../lib/api';
export const emptyProfile=()=>({resident:'unknown',income_scope:'ordinary',income:null,tax_paid:null,other_deductions:'0',social_used:'0',tax_refunded:'0',charity_income:null});
const initial=()=>({year:null,profile:emptyProfile(),expenses:[],title:''});
export const useDraft=defineStore('draft',{
  state:()=>({input:initial(),result:null,savedId:null}),
  actions:{
    restore(){try{const data=JSON.parse(sessionStorage.getItem('deduction-draft'));if(data?.profile&&Array.isArray(data.expenses))this.input=data;}catch{}},
    persist(){try{sessionStorage.setItem('deduction-draft',JSON.stringify(this.input));}catch{}},
    invalidate(){this.result=null;this.savedId=null;this.persist();},
    reset(){this.input=initial();this.invalidate();},
    async calculate(){this.result=(await api.post('/calculations/preview',this.input)).data.data;this.savedId=null;this.persist();},
    async save(title){const payload={...this.input,prepared_document_ids:(this.result?.documents||[]).filter(d=>d.completed).map(d=>d.id),title:title||`Расчёт за ${this.input.year} год`};const {data}=await api.post('/cases',payload);this.savedId=data.data.id;return this.savedId;},
  }
});
