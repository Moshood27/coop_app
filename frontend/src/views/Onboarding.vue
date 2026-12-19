<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import brand from '../brand'
import { useAppStatusStore } from '../stores/appStatus'

const router = useRouter()
const route = useRoute()
const appStatusStore = useAppStatusStore()

const finishOnboarding = () => {
  try { 
    localStorage.setItem('has_seen_onboarding', 'true')
    localStorage.setItem('has_seen_dashboard_swiper', 'true')
  } catch (_) {}
  const token = localStorage.getItem('token')
  const redirect = route.query.redirect || (token ? '/dashboard' : '/login')
  router.replace(String(redirect))
}

onMounted(() => {
  finishOnboarding()
})
</script>

<template>
  <div class="min-h-screen flex flex-col items-center justify-center p-6 text-center">
    <img :src="brand.logo" :alt="brand.name" class="h-12 mb-8 animate-pulse" />
    <p class="text-slate-500">Loading your experience...</p>
  </div>
</template>

<style scoped>
</style>
