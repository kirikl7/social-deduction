import {nextTick} from 'vue';
export function registerCalculationTools(draft) {
  if (!document.modelContext?.registerTool) return () => {};
  const lifecycle=new AbortController();
  const validate=input=>{if(!input||typeof input!=="object"||Array.isArray(input)||Object.keys(input).length)throw new Error('Ожидается пустой объект.');};
  const tools=[
    {name:'read_calculation_draft',title:'Прочитать текущий расчёт',description:'Прочитать период и расходы текущего черновика в этой вкладке.',annotations:{readOnlyHint:true,untrustedContentHint:true},execute(input){validate(input);return JSON.parse(JSON.stringify(draft.input));}},
    {name:'calculate_current_draft',title:'Рассчитать текущий черновик',description:'Выполнить предварительный расчёт по уже введённым сведениям. Не сохраняет расчёт в личном кабинете.',annotations:{readOnlyHint:false,untrustedContentHint:true},async execute(input){validate(input);if(!draft.input.year||!draft.input.expenses.length)throw new Error('Сначала выберите период и добавьте расходы.');await draft.calculate();await nextTick();return {year:draft.result.year,status:draft.result.status,refund:draft.result.refund};}},
  ];
  for(const tool of tools){try{Promise.resolve(document.modelContext.registerTool({...tool,inputSchema:{type:'object',properties:{},additionalProperties:false}},{signal:lifecycle.signal})).catch(()=>console.warn('WebMCP registration unavailable.'));}catch{console.warn('WebMCP registration unavailable.');}}
  return ()=>lifecycle.abort();
}
