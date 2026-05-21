<script setup>
import { useLeagueStore } from '../stores/league'

const store = useLeagueStore()
</script>

<template>
  <div class="card">
    <header class="card-head">
      <h2>League Table</h2>
      <span class="sub">Standings · live</span>
    </header>

    <div v-if="store.leagueTable.length === 0" class="empty">
      No data yet.
    </div>

    <table v-else class="table">
      <thead>
        <tr>
          <th class="num">#</th>
          <th class="team">Team</th>
          <th>P</th>
          <th>W</th>
          <th>D</th>
          <th>L</th>
          <th>GD</th>
          <th class="pts">PTS</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(row, idx) in store.leagueTable"
          :key="row.team_id"
          :class="{ leader: idx === 0 }"
        >
          <td class="num">{{ idx + 1 }}</td>
          <td class="team">{{ row.name }}</td>
          <td>{{ row.played }}</td>
          <td>{{ row.won }}</td>
          <td>{{ row.drawn }}</td>
          <td>{{ row.lost }}</td>
          <td :class="{ pos: row.goal_difference > 0, neg: row.goal_difference < 0 }">
            {{ row.goal_difference > 0 ? '+' : '' }}{{ row.goal_difference }}
          </td>
          <td class="pts">{{ row.points }}</td>
        </tr>
      </tbody>
    </table>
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

.table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.table th,
.table td {
  padding: 12px 8px;
  text-align: center;
  border-bottom: 1px solid var(--border);
}

.table th {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-faint);
  font-weight: 600;
}

.table tbody tr:last-child td {
  border-bottom: none;
}

.table tbody tr:hover {
  background: var(--surface-2);
}

.team {
  text-align: left;
  font-weight: 500;
  color: var(--text);
}

.num {
  width: 32px;
  color: var(--text-dim);
  font-variant-numeric: tabular-nums;
}

.pts {
  font-weight: 700;
  color: var(--accent-2);
  font-variant-numeric: tabular-nums;
}

.pos {
  color: var(--accent-2);
}

.neg {
  color: var(--warn);
}

.leader td {
  background: linear-gradient(
    90deg,
    var(--accent-2-dim) 0%,
    transparent 100%
  );
}

.leader .team {
  color: var(--accent-2);
  font-weight: 600;
}
</style>
