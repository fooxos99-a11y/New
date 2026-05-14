<template>
  <v-container class="py-8">
    <v-card outlined class="pa-6 page-card">
      <div class="d-flex flex-wrap align-center justify-space-between mb-4 page-gap">
        <div>
          <div class="text-overline mb-2">الطالب</div>
          <h1 class="text-h5 font-weight-bold">واجهة الطلاب</h1>
        </div>
        <v-btn text color="primary" :to="{ name: 'home' }">الرئيسية</v-btn>
      </div>

      <v-row>
        <v-col v-for="student in students" :key="student.id" cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="font-weight-bold mb-1">{{ student.name }}</div>
            <div class="text-caption text--secondary mb-2">{{ student.loginId }} | {{ student.branchId }}</div>
            <div class="text-body-2">الأجزاء المنجزة: {{ student.completedParts.length ? student.completedParts.join('، ') : 'لا يوجد' }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-card>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'StudentView',
  computed: {
    ...mapState(['dashboardSnapshot']),
    students() {
      return this.dashboardSnapshot?.students || [];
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