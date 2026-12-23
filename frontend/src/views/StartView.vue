<script setup>
import {onMounted,ref} from 'vue';import {useRouter} from 'vue-router';import {useCatalog} from '../stores/catalog';import {useDraft} from '../stores/draft';import ProgressSteps from '../components/ProgressSteps.vue';import {errorText,icons} from '../lib/format';
const catalog=useCatalog(),draft=useDraft(),router=useRouter(),error=ref(''),loading=ref(true);
async function load(){loading.value=true;error.value='';try{await catalog.load();if(!catalog.periods.some(p=>p.year===draft.input.year))draft.input.year=catalog.periods[0]?.year;}catch(e){error.value=errorText(e);}finally{loading.value=false;}}
onMounted(load);
function start(){draft.invalidate();router.push('/calculator');}
</script>
<template>
<div class="page-heading"><div><div class="eyebrow">СОЦИАЛЬНЫЙ НАЛОГОВЫЙ ВЫЧЕТ</div><h1>Расчёт начинается здесь</h1><p class="lead-text">Узнайте, какие расходы можно учесть, и подготовьте документы.</p></div><span class="soft-tag"><i class="bi bi-unlock"></i> Доступно без регистрации</span></div>
<ProgressSteps :step="1"/>
<div v-if="error" class="alert alert-danger" role="alert">{{error}} <button class="btn btn-outline-danger btn-sm" @click="load">Повторить</button></div>
<div v-if="loading" class="loading-panel" role="status">Загружаем налоговые периоды…</div>
<div v-else-if="!error" class="start-grid">
<section class="panel start-panel"><span class="section-index">01 / ПЕРИОД</span><h2>За какой год вы оплатили расходы?</h2><p class="text-secondary">Вычет относится к году оплаты, даже если обучение или лечение продолжалось дольше.</p>
<div class="year-options" role="radiogroup" aria-label="Налоговый период"><label v-for="p in catalog.periods" :key="p.id" :class="['year-option',{selected:draft.input.year===p.year}]"><input type="radio" name="period" :value="p.year" v-model="draft.input.year"><span class="year-value">{{p.year}}</span><span class="year-label">налоговый период</span><i class="bi" :class="draft.input.year===p.year?'bi-check-circle-fill':'bi-circle'"></i></label></div>
<div class="notice subtle"><i class="bi bi-info-circle"></i><span>Правила и документы подбираются для выбранного года. В справочник включены проверенные завершённые периоды.</span></div>
<div class="panel-actions"><button class="btn btn-primary btn-lg" :disabled="!draft.input.year" @click="start">{{draft.input.expenses.length?'Продолжить расчёт':'Далее, мои данные'}} <i class="bi bi-arrow-right ms-3"></i></button><span class="small text-secondary">4 коротких этапа</span></div>
</section>
<aside class="guide-panel"><div class="guide-icon"><i class="bi bi-receipt-cutoff"></i></div><h2>От расходов<br>к понятному результату</h2><div class="guide-item"><span>1</span><div><strong>Ответьте на вопросы</strong><p>О доходах, расходах и получателях услуг.</p></div></div><div class="guide-item"><span>2</span><div><strong>Разберитесь в расчёте</strong><p>Увидите ограничения и объяснение суммы.</p></div></div><div class="guide-item"><span>3</span><div><strong>Соберите документы</strong><p>Получите чек-лист и сохраните PDF.</p></div></div><div class="guide-bottom"><i class="bi bi-shield-check"></i> Сканы документов загружать не нужно</div></aside>
</div>
<section class="supported" v-if="catalog.types.length"><h2>Какие расходы можно добавить</h2><div class="category-chips"><span v-for="type in catalog.types" :key="type.id"><i :class="'bi bi-'+(icons[type.code]||'receipt')"></i>{{type.name}}</span></div></section>
</template>
