<script setup>
import {computed,ref,watch} from 'vue';import {useCatalog} from '../stores/catalog';import MoneyField from './MoneyField.vue';import {recipients,matches,normalizedAmount} from '../lib/format';
const props=defineProps({entry:Object});const emit=defineEmits(['save','cancel']);const catalog=useCatalog();
const value=ref(JSON.parse(JSON.stringify(props.entry||{type:'',amount:'',recipient:'self',recipient_key:'',expense_date:null,params:{}}))),error=ref('');
const type=computed(()=>catalog.types.find(t=>t.code===value.value.type));
const child=computed(()=>value.value.type==='education'&&['child','ward','former_ward'].includes(value.value.recipient));
const questions=computed(()=>(type.value?.form_schema.questions||[]).filter(q=>matches(value.value,q.when)));
watch(()=>value.value.type,(next,prev)=>{if(next===prev)return;value.value.params={};value.value.recipient=type.value?.form_schema.recipients[0]||'self';});
function save(){error.value='';const amount=normalizedAmount(value.value.amount);if(!type.value||!amount||amount==='0.00'){error.value='Выберите вид расхода и введите сумму больше нуля.';return;}
 const data=JSON.parse(JSON.stringify(value.value));data.amount=amount;
 if(child.value){data.recipient_key=(data.recipient_key||'').trim();const other=normalizedAmount(data.params.other_parent_amount);if(!data.recipient_key||other===null){error.value='Укажите обозначение ребёнка и сумму другого родителя, в том числе ноль.';return;}data.params.other_parent_amount=other;}
 else{delete data.params.other_parent_amount;data.recipient_key=null;}
 emit('save',data);
}
</script>
<template><form class="expense-editor" @submit.prevent="save"><div class="d-flex justify-content-between align-items-center mb-4"><h3 class="mb-0">{{entry?'Редактирование расхода':'Новый расход'}}</h3><button type="button" class="btn btn-light" @click="emit('cancel')" aria-label="Закрыть форму расхода"><i class="bi bi-x-lg"></i></button></div>
<div class="field"><label class="form-label" for="expense-type">На что потрачены деньги?</label><select id="expense-type" class="form-select" v-model="value.type" required><option disabled value="">Выберите категорию</option><option v-for="t in catalog.types" :key="t.id" :value="t.code">{{t.name}}</option></select></div>
<template v-if="type"><p class="text-secondary small">{{type.description}}</p><div class="row g-3"><div class="col-md-6"><MoneyField v-model="value.amount" label="Сумма расхода" required/></div><div class="col-md-6 field"><label for="expense-date" class="form-label">Дата оплаты <span class="text-secondary">(необязательно)</span></label><input id="expense-date" class="form-control" type="date" v-model="value.expense_date"></div></div>
<div class="field"><label for="expense-person" class="form-label">За кого произведена оплата?</label><select id="expense-person" class="form-select" v-model="value.recipient"><option v-for="r in type.form_schema.recipients" :key="r" :value="r">{{recipients[r]||r}}</option></select></div>
<div v-if="child" class="inset-panel mb-4"><label for="child-key" class="form-label">Обозначение ребёнка</label><input id="child-key" v-model="value.recipient_key" class="form-control mb-2" maxlength="80" placeholder="Например, Ребёнок 1" required><p class="form-text">Для одного ребёнка используйте одинаковое обозначение во всех расходах. ФИО не нужны.</p><MoneyField v-model="value.params.other_parent_amount" label="Расходы, заявляемые другим родителем" hint="Одна общая сумма за год на этого ребёнка. Укажите 0, если другой родитель вычет не заявляет." required/></div>
<div class="conditions-heading">Уточним условия</div>
<div v-for="q in questions" :key="q.key" class="question-field"><label :for="'q-'+q.key" class="form-label">{{q.label}}</label>
<select v-if="q.type==='boolean'" :id="'q-'+q.key" class="form-select" :value="value.params[q.key]==null?'unknown':String(value.params[q.key])" @change="value.params[q.key]=$event.target.value==='unknown'?null:$event.target.value==='true'"><option value="unknown">Не знаю / ещё не уточнено</option><option value="true">Да</option><option value="false">Нет</option></select>
<select v-else-if="q.type==='select'" :id="'q-'+q.key" class="form-select" v-model="value.params[q.key]"><option :value="undefined">Не знаю / ещё не уточнено</option><option v-for="(name,key) in q.options" :key="key" :value="String(key)">{{name}}</option></select>
<input v-else :id="'q-'+q.key" class="form-control" type="number" :min="q.min??0" :max="q.max??120" step="1" :value="value.params[q.key]" @input="value.params[q.key]=$event.target.value===''?null:Number($event.target.value)">
<p v-if="q.hint" class="form-text">{{q.hint}}</p></div></template>
<div v-if="error" class="alert alert-danger" role="alert">{{error}}</div><div class="d-flex flex-wrap gap-2 mt-4"><button class="btn btn-primary" type="submit">{{entry?'Сохранить изменения':'Добавить расход'}}</button><button type="button" class="btn btn-light" @click="emit('cancel')">Отмена</button></div>
</form></template>
