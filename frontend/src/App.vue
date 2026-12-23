<script setup>
import {onMounted,onUnmounted,ref} from 'vue';import {useRouter} from 'vue-router';import {useAuth} from './stores/auth';import {useDraft} from './stores/draft';import {errorText} from './lib/format';
import {registerCalculationTools} from './lib/webmcp';
let stopTools=()=>{};onUnmounted(()=>stopTools());
const auth=useAuth(),draft=useDraft(),router=useRouter(),menu=ref(false),error=ref('');
onMounted(async()=>{stopTools=registerCalculationTools(draft);if(!auth.ready){try{await auth.load();}catch(e){error.value=errorText(e);}}});
async function logout(){try{await auth.logout();draft.reset();router.push('/');}catch(e){error.value=errorText(e);}}
</script>
<template>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header"><div class="shell nav-wrap">
<RouterLink to="/" class="brand" aria-label="Вычет — главная"><span class="brand-mark"><i class="bi bi-intersect"></i></span><span>вычет<span class="brand-caption">информационный помощник</span></span></RouterLink>
<button class="btn btn-light menu-toggle" @click="menu=!menu" :aria-expanded="menu" aria-label="Открыть меню"><i class="bi bi-list"></i></button>
<nav :class="['main-nav',{open:menu}]" aria-label="Основная навигация" @click="menu=false"><RouterLink to="/">Новый расчёт</RouterLink><RouterLink to="/about">О вычетах</RouterLink><RouterLink to="/history">История</RouterLink><RouterLink v-if="auth.isAdmin" to="/admin">Управление</RouterLink></nav>
<div class="auth-nav"><template v-if="auth.user"><RouterLink to="/account" class="account-link"><i class="bi bi-person-circle"></i><span>{{auth.user.name}}</span></RouterLink><button class="btn btn-link logout" @click="logout" aria-label="Выйти"><i class="bi bi-box-arrow-right"></i></button></template><RouterLink v-else to="/login" class="btn btn-outline-primary">Войти <i class="bi bi-arrow-up-right ms-1"></i></RouterLink></div>
</div></header>
<main id="main" class="shell page"><div v-if="error" class="alert alert-warning" role="alert">{{error}} <button class="btn btn-sm btn-outline-secondary ms-2" @click="error=''">Закрыть</button></div><RouterView/></main>
<footer class="shell site-footer"><span>Вычет © {{new Date().getFullYear()}} · учебный проект</span><span>Оценка предварительная. Решение принимает ФНС.</span><RouterLink to="/about">Правила и источники</RouterLink></footer>
</template>
