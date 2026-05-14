<template>
  <v-container class="py-8">
    <v-card outlined class="pa-6 page-card">
      <div class="d-flex flex-wrap align-center justify-space-between mb-4 page-gap">
        <div>
          <div class="text-overline mb-2">المقرئ</div>
          <h1 class="text-h5 font-weight-bold">واجهة المقرئين</h1>
        </div>
        <v-btn text color="primary" :to="{ name: 'home' }">الرئيسية</v-btn>
      </div>

      <v-row>
        <v-col v-for="reciter in reciters" :key="reciter.id" cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="font-weight-bold mb-1">{{ reciter.name }}</div>
            <div class="text-caption text--secondary mb-2">{{ reciter.loginCode }} | {{ reciter.branchId }}</div>
            <div class="text-body-2">عدد الطلاب المرتبطين: {{ reciter.studentIds.length }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-card>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'ReciterView',
  computed: {
    ...mapState(['dashboardSnapshot']),
    reciters() {
      return this.dashboardSnapshot?.reciters || [];
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot']),
  },
};
</script>

<style scoped>
.page-card,
.item-card {
  border-radius: 24px;
}

.page-gap {
  gap: 12px;
}
</style>