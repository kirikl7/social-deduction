<script setup>
defineProps({documents:Array,busy:[Number,String]});const emit=defineEmits(['toggle']);
</script>
<template><div class="document-list"><label v-for="doc in documents" :key="doc.id" :class="['document-item',{completed:doc.completed}]"><input type="checkbox" class="form-check-input" :checked="doc.completed" :disabled="busy===doc.id" @change="emit('toggle',doc,$event.target.checked)"><span><strong>{{doc.name}}</strong><span class="document-description">{{doc.description}}</span></span><i v-if="doc.completed" class="bi bi-check2 text-success"></i></label><p v-if="!documents.length" class="text-secondary">Нет расходов, для которых сформирован перечень. Уточните ответы.</p></div></template>
