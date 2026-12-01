<script setup>
defineProps({ size: { type: Number, default: 44 } })
const id = 'g' + Math.random().toString(36).slice(2, 7)
</script>
<template>
  <svg :width="size" :height="size" viewBox="0 0 120 120" aria-label="ذاكرلي">
    <defs><linearGradient :id="id" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#14868C"/><stop offset="1" stop-color="#0B4A57"/></linearGradient></defs>
    <rect width="120" height="120" rx="30" :fill="`url(#${id})`"/>
    <path d="M60 40c-9-7-21-8-32-5v47c11-3 23-2 32 5 9-7 21-8 32-5V35c-11-3-23-2-32 5z" fill="#fff" opacity=".18"/>
    <text x="60" y="76" text-anchor="middle" font-family="Noto Kufi Arabic" font-weight="800" font-size="52" fill="#fff">ذ</text>
    <path d="M84 12h14v26l-7-6-7 6z" fill="#F2B544"/>
  </svg>
</template>
