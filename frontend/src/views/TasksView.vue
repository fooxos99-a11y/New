<template>
  <v-container class="py-8">
    <v-card outlined class="pa-6 page-card">
      <div class="d-flex flex-wrap align-center justify-space-between mb-4 page-gap">
        <div>
          <div class="text-overline mb-2">المهام</div>
          <h1 class="text-h5 font-weight-bold">المهام الأدائية</h1>
        </div>
        <v-btn text color="primary" :to="{ name: 'home' }">الرئيسية</v-btn>
      </div>

      <div v-if="tasks.length === 0" class="text-body-2 text--secondary">لا توجد مهام مضافة بعد.</div>
      <v-row v-else>
        <v-col v-for="task in tasks" :key="task.id" cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="font-weight-bold mb-2">{{ task.title }}</div>
            <div class="text-body-2 text--secondary mb-2">قالب المهمة: {{ task.taskTemplateName || 'غير محدد' }}</div>
            <div class="text-caption text--secondary">وضع المهمة: {{ task.taskMode || 'قياسي' }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-card>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'TasksView',
  computed: {
    ...mapState(['dashboardSnapshot']),
    tasks() {
      return (this.dashboardSnapshot?.courses || []).filter((course) => course.entityType === 'task');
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