import {defineStore} from 'pinia';import {api} from '../lib/api';
export const useCatalog=defineStore('catalog',{state:()=>({periods:[],types:[],loaded:false}),actions:{async load(force=false){if(this.loaded&&!force)return;const {data}=await api.get('/catalog');this.periods=data.data.periods;this.types=data.data.types;this.loaded=true;}}});
