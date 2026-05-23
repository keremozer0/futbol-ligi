<script setup>
import { computed } from 'vue'
import { useLeagueStore } from '../stores/league'

const store = useLeagueStore()

const nextWeek = computed(() => store.nextUnplayedWeek)
const playNextLabel = computed(() =>
  nextWeek.value ? `Play Week ${nextWeek.value}` : 'Season complete'
)
const playNextDisabled = computed(
  () => store.loading || nextWeek.value === null
)
const playAllDisabled = computed(
  () => store.loading || store.allMatchesPlayed
)
const resetDisabled = computed(() => store.loading)

function onPlayNext() {
  if (nextWeek.value) store.playWeek(nextWeek.value)
}
function onPlayAll() {
  store.playAll()
}
function onReset() {
  store.reset()
}
</script>

<template>
  <div class="bar">
    <button
      class="btn btn-primary"
      :disabled="playNextDisabled"
      @click="onPlayNext"
    >
      {{ playNextLabel }}
    </button>
    <button
      class="btn btn-secondary"
      :disabled="playAllDisabled"
      @click="onPlayAll"
    >
      Play All
    </button>
    <button
      class="btn btn-ghost"
      :class="{ 'btn-restart': store.allMatchesPlayed }"
      :disabled="resetDisabled"
      @click="onReset"
    >
      Reset League
    </button>
    <span v-if="store.loading" class="loading">Working…</span>
  </div>
</template>

<style scoped>
.bar {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
  padding: 16px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}

.btn {
  padding: 10px 18px;
  border-radius: 8px;
  border: 1px solid transparent;
  font-size: 14px;
  font-weight: 600;
  letter-spacing: 0.01em;
  transition: transform 0.04s ease, background 0.15s ease, border-color 0.15s ease;
}

.btn:active:not(:disabled) {
  transform: translateY(1px);
}

.btn-primary {
  background: var(--accent-2);
  color: #00211a;
  box-shadow: 0 4px 18px rgba(0, 255, 135, 0.18);
}

.btn-primary:hover:not(:disabled) {
  background: #1aff95;
}

.btn-secondary {
  background: var(--accent);
  color: #fff;
}

.btn-secondary:hover:not(:disabled) {
  background: #4d2270;
}

.btn-ghost {
  background: transparent;
  color: var(--text-dim);
  border-color: var(--border);
}

.btn-ghost:hover:not(:disabled) {
  color: var(--text);
  border-color: var(--text-dim);
}

/* Sezon bitince Reset, net bir "yeniden başlat" CTA'sına dönüşür */
.btn-ghost.btn-restart {
  background: var(--warn);
  color: #fff;
  border-color: var(--warn);
  box-shadow: 0 4px 18px rgba(255, 40, 130, 0.3);
  animation: restart-pulse 1.8s ease-in-out infinite;
}

.btn-ghost.btn-restart:hover:not(:disabled) {
  background: #ff4d9a;
  border-color: #ff4d9a;
  color: #fff;
}

@keyframes restart-pulse {
  0%,
  100% {
    box-shadow: 0 4px 18px rgba(255, 40, 130, 0.22);
  }
  50% {
    box-shadow: 0 4px 26px rgba(255, 40, 130, 0.45);
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-ghost.btn-restart {
    animation: none;
  }
}

.loading {
  margin-left: auto;
  font-size: 13px;
  color: var(--text-dim);
}
</style>
