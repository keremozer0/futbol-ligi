<script setup>
import { onMounted, computed } from 'vue'
import { useLeagueStore } from './stores/league'
import LeagueTable from './components/LeagueTable.vue'
import WeeklyMatches from './components/WeeklyMatches.vue'
import Predictions from './components/Predictions.vue'
import ActionBar from './components/ActionBar.vue'

const store = useLeagueStore()

onMounted(() => {
  store.fetchInitialData()
})

const playedCount = computed(() => store.matches.filter((m) => m.played).length)
const totalCount = computed(() => store.matches.length)
</script>

<template>
  <div class="page">
    <header class="header">
      <div class="header-inner">
        <div class="brand">
          <div class="brand-mark"></div>
          <div>
            <h1 class="brand-title">Premier League Simulator</h1>
            <p class="brand-sub">Futbol Ligi · Season Dashboard</p>
          </div>
        </div>
        <div class="season-meta">
          <div class="meta-item">
            <span class="meta-label">Played</span>
            <span class="meta-value">{{ playedCount }} / {{ totalCount }}</span>
          </div>
        </div>
      </div>
    </header>

    <main class="main">
      <ActionBar />

      <div v-if="store.error" class="error-banner">{{ store.error }}</div>

      <div class="grid">
        <section class="grid-left">
          <LeagueTable />
        </section>
        <section class="grid-right">
          <WeeklyMatches />
          <Predictions />
        </section>
      </div>
    </main>
  </div>
</template>

<style scoped>
.page {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 24px 64px;
}

.header {
  padding: 32px 0 24px;
  border-bottom: 1px solid var(--border);
  margin-bottom: 24px;
}

.header-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
}

.brand {
  display: flex;
  align-items: center;
  gap: 16px;
}

.brand-mark {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 140%);
  box-shadow: 0 4px 24px rgba(61, 25, 91, 0.5);
}

.brand-title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.brand-sub {
  margin: 2px 0 0;
  font-size: 13px;
  color: var(--text-dim);
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.season-meta {
  display: flex;
  gap: 24px;
}

.meta-item {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
}

.meta-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-faint);
}

.meta-value {
  font-size: 18px;
  font-weight: 600;
  color: var(--text);
  margin-top: 2px;
}

.main {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.error-banner {
  padding: 12px 16px;
  background: rgba(255, 40, 130, 0.12);
  border: 1px solid rgba(255, 40, 130, 0.4);
  border-radius: 8px;
  color: #ffb0d0;
  font-size: 14px;
}

.grid {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 20px;
}

.grid-right {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

@media (max-width: 960px) {
  .grid {
    grid-template-columns: 1fr;
  }
}
</style>
