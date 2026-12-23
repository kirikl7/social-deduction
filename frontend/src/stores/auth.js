import {defineStore} from 'pinia';
import {api} from '../lib/api';
export const useAuth=defineStore('auth',{
  state:()=>({user:null,ready:false}),getters:{isAdmin:s=>s.user?.role==='ADMIN'},
  actions:{
    async load(){try{this.user=(await api.get('/auth/me')).data.data;}catch(e){if(e.response?.status!==401)throw e;this.user=null;}finally{this.ready=true;}},
    async login(data){this.user=(await api.post('/auth/login',data)).data.data;},
    async register(data){this.user=(await api.post('/auth/register',data)).data.data;},
    async logout(){await api.post('/auth/logout');this.user=null;},
  }
});
