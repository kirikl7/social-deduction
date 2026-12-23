import axios from 'axios';
const http=axios.create({baseURL:'/api',withCredentials:true,withXSRFToken:true,headers:{Accept:'application/json'}});
export const api={
  get:(url,options)=>http.get(url,options),
  async request(method,url,data,options={}) {
    await axios.get('/sanctum/csrf-cookie',{withCredentials:true});
    return http.request({method,url,data,...options});
  },
  post(url,data,options){return this.request('post',url,data,options);},
  put(url,data){return this.request('put',url,data);},
  patch(url,data){return this.request('patch',url,data);},
  delete(url){return this.request('delete',url);},
};
export async function downloadReport(url,payload) {
  const response=payload?await api.post(url,payload,{responseType:'blob'}):await api.get(url,{responseType:'blob'});
  const href=URL.createObjectURL(response.data), a=document.createElement('a');a.href=href;a.download='social-deduction-report.pdf';a.click();setTimeout(()=>URL.revokeObjectURL(href),1000);
}
