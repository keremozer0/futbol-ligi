<script setup>
import { computed } from 'vue'
import { useLeagueStore } from '../stores/league'

const store = useLeagueStore()

const teamById = computed(() => {
  const map = {}
  for (const t of store.teams) map[t.id] = t
  return map
})

function teamName(id) {
  return teamById.value[id]?.name ?? `#${id}`
}
</script>

<template>
  <div class="card">
    <header class="card-head">
      <h2>Match Results</h2>
      <div class="week-picker">
        <button
          v-for="w in store.weeks"
          :key="w"
          class="week-btn"
          :class="{ active: w === store.selectedWeek }"
          @click="store.setWeek(w)"
        >
          W{{ w }}
        </button>
      </div>
    </header>

    <div v-if="store.matchesForSelectedWeek.length === 0" class="empty">
      No matches for this week.
    </div>

    <ul v-else class="match-list">
      <li
        v-for="match in store.matchesForSelectedWeek"
        :key="match.id"
        class="match"
        :class="{ played: match.played }"
      >
        <span class="team-label home">{{ teamName(match.home_team_id) }}</span>
        <span class="score">
          <template v-if="match.played">
            <span class="score-num">{{ match.home_score }}</span>
            <span class="score-sep">–</span>
            <span class="score-num">{{ match.away_score }}</span>
          </template>
          <template v-else>
            <span class="score-pending">vs</span>
          </template>
        </span>
        <span class="team-label away">{{ teamName(match.away_team_id) }}</span>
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
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
  gap: 12px;
  flex-wrap: wrap;
}

.card-head h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  letter-spacing: 0.02em;
  text-transform: uppercase;
}

.week-picker {
  display: flex;
  gap: 4px;
  background: var(--surface-2);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 4px;
}

.week-btn {
  background: transparent;
  color: var(--text-dim);
  border: none;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  transition: background 0.15s ease, color 0.15s ease;
}

.week-btn:hover {
  color: var(--text);
}

.week-btn.active {
  background: var(--accent);
  color: #fff;
}

.empty {
  padding: 24px 0;
  text-align: center;
  color: var(--text-dim);
  font-size: 14px;
}

.match-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.match {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  background: var(--surface-2);
  border: 1px solid var(--border);
  border-radius: 8px;
}

.match.played {
  border-color: rgba(0, 255, 135, 0.25);
}

.team-label {
  font-size: 14px;
  font-weight: 500;
}

.team-label.home {
  text-align: right;
}

.team-label.away {
  text-align: left;
}

.score {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 64px;
  justify-content: center;
  font-variant-numeric: tabular-nums;
}

.score-num {
  font-size: 18px;
  font-weight: 700;
  color: var(--accent-2);
}

.score-sep {
  color: var(--text-faint);
}

.score-pending {
  font-size: 12px;
  color: var(--text-faint);
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
</style>
