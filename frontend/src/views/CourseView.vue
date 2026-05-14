<template>
  <v-container class="py-8">
    <v-card outlined class="pa-6 page-card">
      <div class="d-flex flex-wrap align-center justify-space-between mb-4 page-gap">
        <div>
          <div class="text-overline mb-2">الدورات</div>
          <h1 class="text-h5 font-weight-bold">الدورات في الهيكل الجديد</h1>
        </div>
        <v-btn text color="primary" :to="{ name: 'home' }">الرئيسية</v-btn>
      </div>

      <v-row>
        <v-col v-for="course in courses" :key="course.id" cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="d-flex align-center justify-space-between mb-2 page-gap">
              <div class="font-weight-bold">{{ course.title }}</div>
              <v-chip x-small :color="course.isActive ? 'green' : 'grey'" text-color="white">
                {{ course.isActive ? 'نشط' : 'غير نشط' }}
              </v-chip>
            </div>
            <div class="text-body-2 text--secondary mb-2">النوع: {{ course.entityType === 'task' ? 'مهمة' : 'دورة' }}</div>
            <div class="text-caption text--secondary">قبلي: {{ course.isPreEnabled ? 'مفعل' : 'مغلق' }} | بعدي: {{ course.isPostEnabled ? 'مفعل' : 'مغلق' }} | مهام: {{ course.isTasksEnabled ? 'مفعل' : 'مغلق' }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-card>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'CourseView',
  computed: {
    ...mapState(['dashboardSnapshot']),
    courses() {
      return this.dashboardSnapshot?.courses || [];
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