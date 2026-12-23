<script setup>
import {useId} from 'vue';defineProps({modelValue:[String,Number],label:String,hint:String,required:Boolean});const emit=defineEmits(['update:modelValue']);const id=useId();
</script>
<template><div class="field"><label :for="id" class="form-label">{{label}}<span v-if="required" class="text-danger"> *</span></label><div class="input-group"><input :id="id" type="text" inputmode="decimal" autocomplete="off" class="form-control" :value="modelValue" :required="required" :aria-describedby="hint?id+'-hint':undefined" placeholder="Не указано" @input="emit('update:modelValue',$event.target.value)"><span class="input-group-text">₽</span></div><p v-if="hint" :id="id+'-hint'" class="form-text">{{hint}}</p></div></template>
