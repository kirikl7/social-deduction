import {createRouter,createWebHistory} from 'vue-router';import {useAuth} from './stores/auth';
export const router=createRouter({history:createWebHistory(),scrollBehavior:()=>({top:0}),routes:[
  {path:'/',component:()=>import('./views/StartView.vue'),meta:{title:'Новый расчёт'}},
  {path:'/calculator',component:()=>import('./views/WizardView.vue'),meta:{title:'Расчёт'}},
  {path:'/result',component:()=>import('./views/ResultView.vue'),meta:{title:'Результат'}},
  {path:'/documents',component:()=>import('./views/ResultView.vue'),meta:{title:'Документы',documents:true}},
  {path:'/about',component:()=>import('./views/AboutView.vue'),meta:{title:'О вычетах'}},
  {path:'/login',component:()=>import('./views/AuthView.vue'),meta:{mode:'login',title:'Вход'}},
  {path:'/register',component:()=>import('./views/AuthView.vue'),meta:{mode:'register',title:'Регистрация'}},
  {path:'/forgot-password',component:()=>import('./views/AuthView.vue'),meta:{mode:'forgot',title:'Восстановление пароля'}},
  {path:'/reset-password',component:()=>import('./views/AuthView.vue'),meta:{mode:'reset',title:'Новый пароль'}},
  {path:'/account',component:()=>import('./views/HistoryView.vue'),meta:{auth:true,title:'Личный кабинет'}},
  {path:'/history',component:()=>import('./views/HistoryView.vue'),meta:{auth:true,title:'История расчётов'}},
  {path:'/cases/:id',component:()=>import('./views/ResultView.vue'),meta:{auth:true,title:'Сохранённый расчёт'}},
  {path:'/admin',component:()=>import('./views/AdminView.vue'),meta:{admin:true,auth:true,title:'Администрирование'}},
  {path:'/:pathMatch(.*)*',component:()=>import('./views/NotFoundView.vue'),meta:{title:'Страница не найдена'}},
]});
router.beforeEach(async to=>{const auth=useAuth();if(to.meta.auth&&!auth.ready){try{await auth.load();}catch{}}if(to.meta.auth&&!auth.user)return {path:'/login',query:{next:to.fullPath}};if(to.meta.admin&&!auth.isAdmin)return '/account';});
router.afterEach(to=>{document.title=`${to.meta.title||'Помощник'} · Вычет`;});
