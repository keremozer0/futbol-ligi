import { defineStore } from 'pinia'

async function request(path, options = {}) {
  const res = await fetch(path, {
    headers: { 'Accept': 'application/json', ...(options.headers || {}) },
    ...options,
  })
  if (!res.ok) {
    throw new Error(`${options.method || 'GET'} ${path} failed: ${res.status}`)
  }
  return res.json()
}

export const useLeagueStore = defineStore('league', {
  state: () => ({
    teams: [],
    matches: [],
    leagueTable: [],
    predictions: [],
    selectedWeek: 1,
    loading: false,
    error: null,
  }),

  getters: {
    weeks: (state) => {
      const set = new Set(state.matches.map((m) => m.week))
      return [...set].sort((a, b) => a - b)
    },
    matchesForSelectedWeek: (state) =>
      state.matches.filter((m) => m.week === state.selectedWeek),
    nextUnplayedWeek: (state) => {
      const unplayed = state.matches.filter((m) => !m.played)
      if (unplayed.length === 0) return null
      return Math.min(...unplayed.map((m) => m.week))
    },
    allMatchesPlayed: (state) =>
      state.matches.length > 0 && state.matches.every((m) => m.played),
  },

  actions: {
    async fetchInitialData() {
      this.loading = true
      this.error = null
      try {
        const [teams, matches, leagueTable, predictions] = await Promise.all([
          request('/api/teams'),
          request('/api/matches'),
          request('/api/league-table'),
          request('/api/predictions'),
        ])
        this.teams = teams
        this.matches = matches
        this.leagueTable = leagueTable
        this.predictions = predictions
        if (this.nextUnplayedWeek) {
          this.selectedWeek = this.nextUnplayedWeek
        }
      } catch (e) {
        this.error = e.message
      } finally {
        this.loading = false
      }
    },

    async refreshDerived() {
      const [matches, leagueTable, predictions] = await Promise.all([
        request('/api/matches'),
        request('/api/league-table'),
        request('/api/predictions'),
      ])
      this.matches = matches
      this.leagueTable = leagueTable
      this.predictions = predictions
    },

    async playWeek(week) {
      this.loading = true
      this.error = null
      try {
        await request(`/api/matches/play/${week}`, { method: 'POST' })
        await this.refreshDerived()
        if (this.nextUnplayedWeek) {
          this.selectedWeek = this.nextUnplayedWeek
        } else {
          this.selectedWeek = week
        }
      } catch (e) {
        this.error = e.message
      } finally {
        this.loading = false
      }
    },

    async playAll() {
      this.loading = true
      this.error = null
      try {
        await request('/api/matches/play-all', { method: 'POST' })
        await this.refreshDerived()
      } catch (e) {
        this.error = e.message
      } finally {
        this.loading = false
      }
    },

    async reset() {
      this.loading = true
      this.error = null
      try {
        await request('/api/matches/reset', { method: 'POST' })
        await this.refreshDerived()
        this.selectedWeek = this.nextUnplayedWeek || 1
      } catch (e) {
        this.error = e.message
      } finally {
        this.loading = false
      }
    },

    setWeek(week) {
      this.selectedWeek = week
    },
  },
})
