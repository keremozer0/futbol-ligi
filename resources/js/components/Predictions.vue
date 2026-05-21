<script setup>
import { useLeagueStore } from '../stores/league'

const store = useLeagueStore()

function barWidth(pct) {
  return `${Math.max(0, Math.min(100, pct))}%`
}
</script>

<template>
  <div class="card">
    <header class="card-head">
      <h2>Championship Odds</h2>
      <span class="sub">Monte Carlo · 1000 sims</span>
    </header>

    <div v-if="store.predictions.length === 0" class="empty">
      No predictions yet.
    </div>

    <ul v-else class="pred-list">
      <li v-for="row in store.predictions" :key="row.team_id" class="pred-row">
        <div class="pred-meta">
          <span class="pred-name">{{ row.name }}</span>
          <span class="pred-pct">{{ row.championship_chance.toFixed(1) }}%</span>
        </div>
        <div class="bar-track">
          <div class="bar-fill" :style="{ width: barWidth(row.championship_chance) }"></div>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 20px;
}

.card-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 16px;
}

.card-head h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  letter-spacing: 0.02em;
  text-transform: uppercase;
}

.sub {
  font-size: 11px;
  color: var(--text-faint);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.empty {
  padding: 24px 0;
  text-align: center;
  color: var(--text-dim);
  font-size: 14px;
}

.pred-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.pred-meta {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  margin-bottom: 6px;
}

.pred-name {
  font-size: 14px;
  font-weight: 500;
}

.pred-pct {
  font-size: 14px;
  font-weight: 700;
  color: var(--accent-2);
  font-variant-numeric: tabular-nums;
}

.bar-track {
  width: 100%;
  height: 8px;
  background: var(--surface-2);
  border-radius: 6px;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--accent) 0%, var(--accent-2) 100%);
  border-radius: 6px;
  transition: width 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
